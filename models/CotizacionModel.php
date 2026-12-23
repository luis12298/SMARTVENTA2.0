<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Cotizaciones. La lógica (precios, ISV, numeración) vive en
 * cotizaciones_procedimientos.sql; aquí se llama dentro de UNA transacción.
 * Una cotización no mueve inventario, caja ni crédito.
 */
class CotizacionModel
{
    private const REINTENTOS = 3;

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Cantidad de caracteres UTF-8 (no depende de mbstring). */
    public static function largo(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    /**
     * $d: idCliente(?int), clienteNombre(?string), usarMayorista(0|1), diasValidez(int),
     *     observacion(?string), items[ {idProducto, idPresentacion, cantidad} ]
     */
    public static function crear(array $d, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($d, $idUsuario) {
            $c = self::llamar($pdo, 'CALL sp_cot_iniciar(?, ?, ?, ?, ?, ?)', [
                $d['idCliente'],
                $d['clienteNombre'],
                $d['usarMayorista'],
                $d['diasValidez'],
                $d['observacion'],
                $idUsuario,
            ]);
            $id = (int) $c['IdCotizacion'];

            foreach ($d['items'] as $it) {
                self::llamar($pdo, 'CALL sp_cot_agregar_item(?, ?, ?, ?, ?)', [
                    $id,
                    $it['idProducto'],
                    $it['idPresentacion'],
                    $it['cantidad'],
                    $idUsuario,
                ]);
            }
            return self::llamar($pdo, 'CALL sp_cot_finalizar(?, ?)', [$id, $idUsuario]);
        });
    }

    public static function anular(int $id, string $motivo, int $idUsuario): array
    {
        return self::transaccional(fn(PDO $pdo) => self::llamar($pdo, 'CALL sp_cot_anular(?, ?, ?)', [$id, $motivo, $idUsuario]));
    }

    /**
     * Dentro de la transacción de una venta: marca la cotización como Facturada.
     * Lo llama VentaModel::cobrar con su propio $pdo.
     */
    public static function facturarEn(PDO $pdo, int $idCotizacion, int $idFactura, int $idUsuario): void
    {
        $stmt = $pdo->prepare('CALL sp_cot_facturar(?, ?, ?)');
        $stmt->execute([$idCotizacion, $idFactura, $idUsuario]);
        $stmt->closeCursor();
    }

    /** $f: desde, hasta (Y-m-d), estado ('Vigente'|'Vencida'|'Facturada'|'Anulada'|''), buscar */
    public static function listar(array $f, int $limite = 500): array
    {
        [$where, $p] = self::filtroSql($f);
        $stmt = self::pdo()->prepare(
            "SELECT c.IdCotizacion, c.NoCotizacion, c.Fecha, c.ValidaHasta, c.ClienteNombre, c.Total, c.EsMayorista,
                    CASE WHEN c.Estado = 'Vigente' AND c.ValidaHasta < CURDATE() THEN 'Vencida' ELSE c.Estado END AS Estado,
                    fa.NoFactura, u.Usuario AS Vendedor
               FROM Cotizacion c
               JOIN Usuario u ON u.IdUsuario = c.user_create
               LEFT JOIN Factura fa ON fa.IdFactura = c.IdFactura
              WHERE $where
              ORDER BY c.IdCotizacion DESC LIMIT " . max(1, $limite)
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public static function resumen(array $f): array
    {
        // el resumen respeta fecha y búsqueda, pero no el filtro de estado (cuenta todos)
        [$where, $p] = self::filtroSql(array_merge($f, ['estado' => '']));
        $stmt = self::pdo()->prepare(
            "SELECT COALESCE(SUM(c.Estado = 'Vigente' AND c.ValidaHasta >= CURDATE()), 0) AS Vigentes,
                    COALESCE(SUM(IF(c.Estado = 'Vigente' AND c.ValidaHasta >= CURDATE(), c.Total, 0)), 0) AS MontoVigentes,
                    COALESCE(SUM(c.Estado = 'Vigente' AND c.ValidaHasta < CURDATE()), 0) AS Vencidas,
                    COALESCE(SUM(c.Estado = 'Facturada'), 0) AS Facturadas,
                    COALESCE(SUM(IF(c.Estado = 'Facturada', c.Total, 0)), 0) AS MontoFacturadas,
                    COALESCE(SUM(c.Estado <> 'Anulada'), 0) AS Total
               FROM Cotizacion c
              WHERE $where"
        );
        $stmt->execute($p);
        return $stmt->fetch();
    }

    /** Cotización con sus líneas, datos del cliente (para cargarla en ventas) y del negocio (para imprimir). */
    public static function obtener(int $id): ?array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            "SELECT c.IdCotizacion, c.NoCotizacion, c.IdCliente, c.ClienteIdentificacion, c.ClienteNombre, c.EsMayorista,
                    c.Subtotal, c.Impuesto, c.Total, c.Fecha, c.ValidaHasta, c.Observacion, c.IdFactura, c.reason_delete,
                    CASE WHEN c.Estado = 'Vigente' AND c.ValidaHasta < CURDATE() THEN 'Vencida' ELSE c.Estado END AS Estado,
                    fa.NoFactura, u.Usuario AS Vendedor,
                    cl.LimiteCredito, cl.EsMayorista AS ClienteEsMayorista, cl.Telefono AS ClienteTelefono,
                    COALESCE((SELECT SUM(cr.Saldo) FROM Credito cr WHERE cr.IdCliente = c.IdCliente AND cr.Estado = 'Pendiente'), 0) AS SaldoPendiente
               FROM Cotizacion c
               JOIN Usuario u   ON u.IdUsuario = c.user_create
               JOIN Cliente cl  ON cl.IdCliente = c.IdCliente
               LEFT JOIN Factura fa ON fa.IdFactura = c.IdFactura
              WHERE c.IdCotizacion = :id"
        );
        $stmt->execute([':id' => $id]);
        $cab = $stmt->fetch();
        if (!$cab) {
            return null;
        }

        $stmt = $pdo->prepare(
            "SELECT d.IdProducto, d.IdPresentacion, COALESCE(p.Codigo, '') AS Codigo, p.Nombre,
                    COALESCE(pp.Nombre, un.Prefijo, un.Nombre, 'Unidad') AS Unidad,
                    d.Cantidad, d.Factor, d.PrecioUnitario, d.Impuesto, d.Subtotal
               FROM DetalleCotizacion d
               JOIN Producto p      ON p.IdProducto = d.IdProducto
               LEFT JOIN Unidad un  ON un.IdUnidad = p.IdUnidad
               LEFT JOIN ProductoPresentacion pp ON pp.IdPresentacion = d.IdPresentacion
              WHERE d.IdCotizacion = :id
              ORDER BY d.IdDetalleCotizacion"
        );
        $stmt->execute([':id' => $id]);

        $neg = $pdo->query('SELECT Nombre, Telefono, Direccion, Correo, RTN FROM Configuracion ORDER BY IdConfiguracion LIMIT 1')->fetch() ?: [];
        return ['cotizacion' => $cab, 'detalle' => $stmt->fetchAll(), 'negocio' => $neg];
    }

    private static function filtroSql(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        if (($f['desde'] ?? '') !== '' && ($f['hasta'] ?? '') !== '') {
            $w[] = 'c.Fecha >= ? AND c.Fecha < ? + INTERVAL 1 DAY';
            $p[] = $f['desde'];
            $p[] = $f['hasta'];
        }
        switch ($f['estado'] ?? '') {
            case 'Vigente':
                $w[] = "c.Estado = 'Vigente' AND c.ValidaHasta >= CURDATE()";
                break;
            case 'Vencida':
                $w[] = "c.Estado = 'Vigente' AND c.ValidaHasta < CURDATE()";
                break;
            case 'Facturada':
            case 'Anulada':
                $w[] = 'c.Estado = ?';
                $p[] = $f['estado'];
                break;
        }
        if (($f['buscar'] ?? '') !== '') {
            $w[] = '(c.NoCotizacion LIKE ? OR c.ClienteNombre LIKE ?)';
            $like = '%' . addcslashes($f['buscar'], '%_\\') . '%';
            $p[] = $like;
            $p[] = $like;
        }
        return [implode(' AND ', $w), $p];
    }

    private static function llamar(PDO $pdo, string $sql, array $params): ?array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: null;
        $stmt->closeCursor();
        return $row;
    }

    /** UNA transacción; 45000 = mensaje al usuario; reintenta en interbloqueo (1213/1205). */
    private static function transaccional(callable $fn): array
    {
        $pdo = self::pdo();
        for ($intento = 1;; $intento++) {
            try {
                $pdo->beginTransaction();
                $r = $fn($pdo);
                $pdo->commit();
                return $r ?? [];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e instanceof PDOException) {
                    if (($e->errorInfo[0] ?? '') === '45000') {
                        throw new InvalidArgumentException((string) ($e->errorInfo[2] ?? 'No se pudo completar la operación.'));
                    }
                    if (in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true) && $intento < self::REINTENTOS) {
                        usleep(random_int(50, 150) * 1000);
                        continue;
                    }
                }
                throw $e;
            }
        }
    }
}
