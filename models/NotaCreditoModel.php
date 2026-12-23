<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Notas de crédito / devoluciones (POS_SMARTVENTA).
 *
 * La lógica pesada vive en la base (sp_nc_iniciar, sp_nc_agregar_item, sp_nc_finalizar):
 * valida lo ya devuelto por línea, sube el stock con kardex, rebaja el crédito o saca
 * el dinero de la caja. Aquí se abre UNA transacción y se llama a los tres en orden.
 */
class NotaCreditoModel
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

    private static function llamar(PDO $pdo, string $sql, array $params): ?array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: null;
        $stmt->closeCursor();
        return $row;
    }

    private static function transaccional(callable $fn): array
    {
        $pdo = self::pdo();
        for ($intento = 1;; $intento++) {
            try {
                $pdo->beginTransaction();
                $r = $fn($pdo);
                $pdo->commit();
                return $r;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e instanceof PDOException) {
                    if (($e->errorInfo[0] ?? '') === '45000') {
                        throw new InvalidArgumentException((string) ($e->errorInfo[2] ?? 'No se pudo registrar la devolución.'));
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

    /* =====================================================================
     *  LISTADO
     * ===================================================================== */

    private static function where(array $f, bool $conEstado): array
    {
        $w = ['n.Fecha >= :desde', 'n.Fecha < :hasta + INTERVAL 1 DAY'];
        $p = [':desde' => $f['desde'], ':hasta' => $f['hasta']];
        if ($f['buscar'] !== '') {
            $like = '%' . addcslashes($f['buscar'], '%_\\') . '%';
            $w[] = '(n.NoNotaCredito LIKE :b1 OR fa.NoFactura LIKE :b2 OR n.ClienteNombre LIKE :b3 OR n.ClienteIdentificacion LIKE :b4)';
            $p[':b1'] = $p[':b2'] = $p[':b3'] = $p[':b4'] = $like;
        }
        if ($conEstado && $f['estado'] !== '') {
            $w[] = 'n.Estado = :estado';
            $p[':estado'] = $f['estado'];
        }
        return [implode(' AND ', $w), $p];
    }

    public static function listar(array $f, int $limite = 500): array
    {
        [$w, $p] = self::where($f, true);
        $stmt = self::pdo()->prepare(
            "SELECT n.IdNotaCredito, n.NoNotaCredito, n.Fecha, n.Estado, n.ClienteNombre,
                    n.Total, n.AplicadoCredito, n.Reembolso, n.ReingresaStock, n.Motivo,
                    fa.NoFactura, mp.Nombre AS MetodoPago, u.Usuario AS Cajero
             FROM NotaCredito n
             JOIN Factura fa ON fa.IdFactura = n.IdFactura
             JOIN Usuario u  ON u.IdUsuario  = n.user_create
             LEFT JOIN MetodoPago mp ON mp.IdMetodoPago = n.IdMetodoPago
             WHERE $w
             ORDER BY n.Fecha DESC, n.IdNotaCredito DESC
             LIMIT " . max(1, $limite)
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public static function resumen(array $f): array
    {
        [$w, $p] = self::where($f, false);
        $stmt = self::pdo()->prepare(
            "SELECT COUNT(*)                                   AS Notas,
                    COALESCE(SUM(n.Total), 0)                  AS Total,
                    COALESCE(SUM(n.Impuesto), 0)               AS Impuesto,
                    COALESCE(SUM(n.AplicadoCredito), 0)        AS AplicadoCredito,
                    COALESCE(SUM(n.Reembolso), 0)              AS Reembolso
             FROM NotaCredito n
             JOIN Factura fa ON fa.IdFactura = n.IdFactura
             WHERE n.Estado = 'Emitida' AND $w"
        );
        $stmt->execute($p);
        return $stmt->fetch();
    }

    /* =====================================================================
     *  BUSCAR FACTURA A DEVOLVER
     * ===================================================================== */

    /** Facturas emitidas que coinciden con el texto (No. factura, cliente o identificación). Máx. 10. */
    public static function buscarFacturas(string $texto): array
    {
        $like = '%' . addcslashes($texto, '%_\\') . '%';
        $stmt = self::pdo()->prepare(
            "SELECT f.IdFactura, f.NoFactura, f.Fecha, f.ClienteNombre, f.Total, v.TipoVenta
             FROM Factura f
             JOIN Venta v ON v.IdFactura = f.IdFactura
             WHERE f.Estado = 'Emitida'
               AND (f.NoFactura LIKE :a OR f.ClienteNombre LIKE :b OR f.ClienteIdentificacion LIKE :c)
             ORDER BY (f.NoFactura = :d) DESC, f.Fecha DESC, f.IdFactura DESC
             LIMIT 10"
        );
        $stmt->execute([':a' => $like, ':b' => $like, ':c' => $like, ':d' => $texto]);
        return $stmt->fetchAll();
    }

    /** Factura con sus líneas y lo que aún se puede devolver de cada una. */
    public static function facturaDevolvible(int $idFactura): ?array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            "SELECT f.IdFactura, f.NoFactura, f.Fecha, f.Estado, f.ClienteNombre, f.ClienteIdentificacion,
                    f.Total, v.TipoVenta, mp.Nombre AS MetodoPago,
                    cr.Saldo AS SaldoCredito
             FROM Factura f
             JOIN Venta v        ON v.IdFactura     = f.IdFactura
             JOIN MetodoPago mp  ON mp.IdMetodoPago = v.IdMetodoPago
             LEFT JOIN Credito cr ON cr.IdFactura   = f.IdFactura
             WHERE f.IdFactura = :id"
        );
        $stmt->execute([':id' => $idFactura]);
        $factura = $stmt->fetch();
        if (!$factura) {
            return null;
        }

        $stmt = $pdo->prepare(
            "SELECT d.IdDetalleFactura, d.IdPresentacion, p.Codigo, p.Nombre AS Producto,
                    pp.Nombre AS Presentacion, d.Cantidad, d.PrecioUnitario, d.Impuesto, d.Subtotal,
                    COALESCE((SELECT SUM(dn.Cantidad)
                                FROM DetalleNotaCredito dn
                                JOIN NotaCredito n ON n.IdNotaCredito = dn.IdNotaCredito AND n.Estado = 'Emitida'
                               WHERE dn.IdDetalleFactura = d.IdDetalleFactura), 0) AS Devuelto,
                    COALESCE((SELECT SUM(dn.Subtotal)
                                FROM DetalleNotaCredito dn
                                JOIN NotaCredito n ON n.IdNotaCredito = dn.IdNotaCredito AND n.Estado = 'Emitida'
                               WHERE dn.IdDetalleFactura = d.IdDetalleFactura), 0) AS DevueltoSub,
                    COALESCE((SELECT SUM(dn.Impuesto)
                                FROM DetalleNotaCredito dn
                                JOIN NotaCredito n ON n.IdNotaCredito = dn.IdNotaCredito AND n.Estado = 'Emitida'
                               WHERE dn.IdDetalleFactura = d.IdDetalleFactura), 0) AS DevueltoImp
             FROM DetalleFactura d
             JOIN Producto p ON p.IdProducto = d.IdProducto
             LEFT JOIN ProductoPresentacion pp ON pp.IdPresentacion = d.IdPresentacion
             WHERE d.IdFactura = :id
             ORDER BY d.IdDetalleFactura"
        );
        $stmt->execute([':id' => $idFactura]);
        $lineas = $stmt->fetchAll();
        foreach ($lineas as &$l) {
            $l['Disponible'] = round((float) $l['Cantidad'] - (float) $l['Devuelto'], 3);
            $l['Entera']     = $l['IdPresentacion'] !== null;
        }
        return ['factura' => $factura, 'lineas' => $lineas];
    }

    /* =====================================================================
     *  DETALLE / IMPRESIÓN
     * ===================================================================== */

    public static function obtener(int $idNota): ?array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            "SELECT n.IdNotaCredito, n.NoNotaCredito, n.Fecha, n.Estado, n.ClienteIdentificacion, n.ClienteNombre,
                    n.Subtotal, n.Impuesto, n.Total, n.AplicadoCredito, n.Reembolso, n.ReingresaStock, n.Motivo,
                    fa.NoFactura, v.TipoVenta, mp.Nombre AS MetodoPago, u.Usuario AS Cajero
             FROM NotaCredito n
             JOIN Factura fa ON fa.IdFactura = n.IdFactura
             JOIN Venta v    ON v.IdFactura  = n.IdFactura
             JOIN Usuario u  ON u.IdUsuario  = n.user_create
             LEFT JOIN MetodoPago mp ON mp.IdMetodoPago = n.IdMetodoPago
             WHERE n.IdNotaCredito = :id"
        );
        $stmt->execute([':id' => $idNota]);
        $nota = $stmt->fetch();
        if (!$nota) {
            return null;
        }

        $stmt = $pdo->prepare(
            "SELECT dn.Cantidad, dn.PrecioUnitario, dn.Impuesto, dn.Subtotal,
                    p.Codigo, p.Nombre AS Producto, pp.Nombre AS Presentacion
             FROM DetalleNotaCredito dn
             JOIN Producto p ON p.IdProducto = dn.IdProducto
             LEFT JOIN ProductoPresentacion pp ON pp.IdPresentacion = dn.IdPresentacion
             WHERE dn.IdNotaCredito = :id
             ORDER BY dn.IdDetalleNotaCredito"
        );
        $stmt->execute([':id' => $idNota]);

        $negocio = $pdo->query(
            'SELECT Nombre, Telefono, Direccion, RTN, CAI FROM Configuracion ORDER BY IdConfiguracion LIMIT 1'
        )->fetch();

        return ['negocio' => $negocio ?: null, 'nota' => $nota, 'detalle' => $stmt->fetchAll()];
    }

    /* =====================================================================
     *  ESCRITURA
     * ===================================================================== */

    /**
     * Registra la devolución completa (todo o nada).
     * @param array<int,array{id:int,cantidad:float}> $items  id = IdDetalleFactura
     * @return array{IdNotaCredito:int,NoNotaCredito:string,Total:string,AplicadoCredito:string,Reembolso:string}
     */
    public static function crear(int $idFactura, string $motivo, bool $reingresa, array $items, int $idCaja, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($idFactura, $motivo, $reingresa, $items, $idCaja, $idUsuario) {
            $n = self::llamar(
                $pdo,
                'CALL sp_nc_iniciar(?, ?, ?, ?, ?)',
                [$idFactura, $motivo, $reingresa ? 1 : 0, $idCaja, $idUsuario]
            );
            $idNota = (int) $n['IdNotaCredito'];

            foreach ($items as $it) {
                self::llamar(
                    $pdo,
                    'CALL sp_nc_agregar_item(?, ?, ?, ?)',
                    [$idNota, $it['id'], $it['cantidad'], $idUsuario]
                );
            }
            return self::llamar($pdo, 'CALL sp_nc_finalizar(?, ?, ?)', [$idNota, $idCaja, $idUsuario]);
        });
    }
}
