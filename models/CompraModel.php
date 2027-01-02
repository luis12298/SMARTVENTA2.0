<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Compras (POS_SMARTVENTA).
 *
 * Registrar una compra SUBE el stock, deja el kardex y actualiza el último costo.
 * Todo vive en los procedimientos de compras_procedimientos.sql; este modelo
 * los llama dentro de UNA transacción (todo o nada).
 */
class CompraModel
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

    /* =====================================================================
     *  DATOS PARA LAS PANTALLAS
     * ===================================================================== */

    public static function proveedores(): array
    {
        return self::pdo()->query(
            'SELECT IdProveedor, Nombre, RTN FROM Proveedor WHERE Estado = 1 ORDER BY Nombre'
        )->fetchAll();
    }

    /**
     * Productos comprables: la unidad base y cada presentación (caja).
     * cost = costo de ESA línea (por unidad o por caja); stock siempre en unidad base.
     */
    public static function productos(): array
    {
        return self::pdo()->query(
            "SELECT p.IdProducto, NULL AS IdPresentacion, p.Codigo AS code, p.Nombre AS name,
                    u.Nombre AS unit, p.PrecioCompra AS cost, p.Stock AS stock, 1 AS factor
               FROM Producto p
               JOIN Unidad u ON u.IdUnidad = p.IdUnidad
              WHERE p.Estado = 1 AND p.EsServicio = 0
             UNION ALL
             SELECT p.IdProducto, pp.IdPresentacion, pp.Codigo, CONCAT(p.Nombre, ' - ', pp.Nombre),
                    'Caja', pp.PrecioCompra, p.Stock, pp.Factor
               FROM ProductoPresentacion pp
               JOIN Producto p ON p.IdProducto = pp.IdProducto
              WHERE pp.Estado = 1 AND p.Estado = 1 AND p.EsServicio = 0
              ORDER BY name"
        )->fetchAll();
    }

    /* =====================================================================
     *  GUARDAR
     *  $d: idProveedor, noDocumento(?string), fecha(?string Y-m-d H:i:s),
     *      tipo ('Contado'|'Credito'), vence(?string Y-m-d, solo crédito),
     *      items[{idProducto, idPresentacion?, cantidad, precioCompra}]
     *  $idCaja: null = no se paga desde caja (siempre null si es a crédito)
     * ===================================================================== */
    public static function guardar(array $d, ?int $idCaja, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($d, $idCaja, $idUsuario) {
            $c = self::llamar($pdo, 'CALL sp_compra_iniciar(?, ?, ?, ?, ?, ?, ?)', [
                $d['idProveedor'],
                $d['noDocumento'],
                $d['fecha'],
                $idCaja,
                $d['tipo'],
                $d['vence'],
                $idUsuario,
            ]);
            $idCompra = (int) $c['IdCompra'];

            foreach ($d['items'] as $it) {
                self::llamar($pdo, 'CALL sp_compra_agregar_item(?, ?, ?, ?, ?, ?)', [
                    $idCompra,
                    $it['idProducto'],
                    $it['idPresentacion'],
                    $it['cantidad'],
                    $it['precioCompra'],
                    $idUsuario,
                ]);
            }

            return self::llamar($pdo, 'CALL sp_compra_finalizar(?, ?)', [$idCompra, $idUsuario]);
        });
    }

    public static function anular(int $idCompra, string $motivo, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($idCompra, $motivo, $idUsuario) {
            return self::llamar($pdo, 'CALL sp_compra_anular(?, ?, ?)', [$idCompra, $motivo, $idUsuario]);
        });
    }

    /* =====================================================================
     *  HISTORIAL
     *  $f: desde, hasta (Y-m-d), idProveedor, estado, buscar
     * ===================================================================== */
    public static function listar(array $f): array
    {
        $where  = [];
        $params = [];

        if (!empty($f['desde'])) {
            $where[]          = 'c.Fecha >= :desde';
            $params[':desde'] = $f['desde'] . ' 00:00:00';
        }
        if (!empty($f['hasta'])) {
            $where[]          = 'c.Fecha <= :hasta';
            $params[':hasta'] = $f['hasta'] . ' 23:59:59';
        }
        if (!empty($f['idProveedor'])) {
            $where[]        = 'c.IdProveedor = :prov';
            $params[':prov'] = (int) $f['idProveedor'];
        }
        if (in_array($f['tipo'] ?? '', ['Contado', 'Credito'], true)) {
            $where[]         = 'c.TipoCompra = :tipo';
            $params[':tipo'] = $f['tipo'];
        }
        if (in_array($f['estado'] ?? '', ['Registrada', 'Anulada'], true)) {
            $where[]           = 'c.Estado = :estado';
            $params[':estado'] = $f['estado'];
        }
        if (($f['buscar'] ?? '') !== '') {
            $where[]       = '(c.NoDocumento LIKE :b1 OR pr.Nombre LIKE :b2)';
            $like          = '%' . addcslashes($f['buscar'], '%_\\') . '%';
            $params[':b1'] = $like;
            $params[':b2'] = $like;
        }

        $sql = 'SELECT c.IdCompra, c.NoDocumento, c.Fecha, c.Total, c.Estado, c.TipoCompra,
                       cp.Saldo AS SaldoPendiente,
                       pr.Nombre AS Proveedor, u.Usuario AS Usuario,
                       (c.IdCaja IS NOT NULL) AS PagadaCaja,
                       (SELECT COUNT(*) FROM DetalleCompra d WHERE d.IdCompra = c.IdCompra) AS Lineas
                  FROM Compra c
                  JOIN Proveedor pr ON pr.IdProveedor = c.IdProveedor
                  JOIN Usuario u    ON u.IdUsuario    = c.user_create
             LEFT JOIN CuentaPagar cp ON cp.IdCompra = c.IdCompra'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY c.Fecha DESC, c.IdCompra DESC LIMIT 500';

        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function obtener(int $idCompra): ?array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            'SELECT c.IdCompra, c.NoDocumento, c.Fecha, c.Total, c.Estado, c.TipoCompra, c.reason_delete,
                    cp.IdCuentaPagar, cp.Saldo AS SaldoPendiente, cp.FechaVencimiento,
                    c.date_create, c.date_delete, (c.IdCaja IS NOT NULL) AS PagadaCaja,
                    pr.Nombre AS Proveedor, pr.RTN, pr.Telefono,
                    u.Usuario AS Usuario, ua.Usuario AS UsuarioAnulo
               FROM Compra c
               JOIN Proveedor pr ON pr.IdProveedor = c.IdProveedor
               JOIN Usuario u    ON u.IdUsuario    = c.user_create
          LEFT JOIN Usuario ua   ON ua.IdUsuario   = c.user_delete
          LEFT JOIN CuentaPagar cp ON cp.IdCompra  = c.IdCompra
              WHERE c.IdCompra = :id'
        );
        $stmt->execute([':id' => $idCompra]);
        $compra = $stmt->fetch();
        if (!$compra) {
            return null;
        }

        $stmt = $pdo->prepare(
            'SELECT d.Cantidad, d.Factor, d.CantidadBase, d.PrecioCompra, d.Subtotal,
                    p.Codigo, p.Nombre AS Producto, pp.Nombre AS Presentacion
               FROM DetalleCompra d
               JOIN Producto p ON p.IdProducto = d.IdProducto
          LEFT JOIN ProductoPresentacion pp ON pp.IdPresentacion = d.IdPresentacion
              WHERE d.IdCompra = :id
              ORDER BY d.IdDetalleCompra'
        );
        $stmt->execute([':id' => $idCompra]);

        return ['compra' => $compra, 'detalle' => $stmt->fetchAll()];
    }

    /* =====================================================================
     *  INTERNOS
     * ===================================================================== */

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
                return $r;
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
