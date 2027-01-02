<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Cuentas por pagar (compras a crédito a proveedores).
 * La lógica vive en cuentas_pagar_procedimientos.sql; aquí se llama dentro de UNA transacción.
 */
class CuentaPagarModel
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

    public static function metodosPago(): array
    {
        return self::pdo()->query(
            "SELECT IdMetodoPago, Nombre FROM MetodoPago WHERE Estado = 1 AND Nombre <> 'Mixto' ORDER BY IdMetodoPago"
        )->fetchAll();
    }

    public static function proveedores(): array
    {
        return self::pdo()->query(
            'SELECT IdProveedor, Nombre FROM Proveedor WHERE Estado = 1 ORDER BY Nombre'
        )->fetchAll();
    }

    /**
     * $f: estado ('Pendiente'|'Vencida'|'Pagada'|'Anulada'|''), buscar, idProveedor
     * "Vencida" = Pendiente con fecha de vencimiento anterior a hoy.
     */
    public static function listar(array $f): array
    {
        $where  = [];
        $params = [];

        switch ($f['estado'] ?? '') {
            case 'Pendiente':
                $where[] = "cp.Estado = 'Pendiente'";
                break;
            case 'Vencida':
                $where[] = "cp.Estado = 'Pendiente' AND cp.FechaVencimiento IS NOT NULL AND cp.FechaVencimiento < CURDATE()";
                break;
            case 'Pagada':
            case 'Anulada':
                $where[]           = 'cp.Estado = :estado';
                $params[':estado'] = $f['estado'];
                break;
        }
        if (!empty($f['idProveedor'])) {
            $where[]         = 'cp.IdProveedor = :prov';
            $params[':prov'] = (int) $f['idProveedor'];
        }
        if (($f['buscar'] ?? '') !== '') {
            $where[]       = '(pr.Nombre LIKE :b1 OR c.NoDocumento LIKE :b2)';
            $like          = '%' . addcslashes($f['buscar'], '%_\\') . '%';
            $params[':b1'] = $like;
            $params[':b2'] = $like;
        }

        $sql = "SELECT cp.IdCuentaPagar, cp.IdCompra, cp.IdProveedor, pr.Nombre AS Proveedor,
                       c.NoDocumento, c.Fecha, cp.FechaVencimiento, cp.MontoTotal, cp.Saldo, cp.Estado,
                       (cp.Estado = 'Pendiente' AND cp.FechaVencimiento IS NOT NULL
                        AND cp.FechaVencimiento < CURDATE()) AS Vencida,
                       IF(cp.Estado = 'Pendiente' AND cp.FechaVencimiento < CURDATE(),
                          DATEDIFF(CURDATE(), cp.FechaVencimiento), 0) AS DiasVencida
                  FROM CuentaPagar cp
                  JOIN Compra c     ON c.IdCompra     = cp.IdCompra
                  JOIN Proveedor pr ON pr.IdProveedor = cp.IdProveedor"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY cp.IdCuentaPagar DESC LIMIT 500';

        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function resumen(): array
    {
        return self::pdo()->query(
            "SELECT COALESCE(SUM(Saldo), 0) AS SaldoPendiente,
                    COUNT(*) AS Cuentas,
                    COALESCE(SUM(IF(FechaVencimiento IS NOT NULL AND FechaVencimiento < CURDATE(), Saldo, 0)), 0) AS SaldoVencido,
                    COALESCE(SUM(FechaVencimiento IS NOT NULL AND FechaVencimiento < CURDATE()), 0) AS CuentasVencidas
               FROM CuentaPagar WHERE Estado = 'Pendiente'"
        )->fetch();
    }

    public static function obtener(int $id): ?array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            "SELECT cp.IdCuentaPagar, cp.IdCompra, c.NoDocumento, c.Fecha, c.Total AS TotalCompra,
                    pr.Nombre AS Proveedor, pr.RTN, pr.Telefono,
                    cp.FechaVencimiento, cp.MontoTotal, cp.Saldo, cp.Estado, cp.reason_delete,
                    (cp.Estado = 'Pendiente' AND cp.FechaVencimiento IS NOT NULL
                     AND cp.FechaVencimiento < CURDATE()) AS Vencida,
                    IF(cp.Estado = 'Pendiente' AND cp.FechaVencimiento < CURDATE(),
                       DATEDIFF(CURDATE(), cp.FechaVencimiento), 0) AS DiasVencida
               FROM CuentaPagar cp
               JOIN Compra c     ON c.IdCompra     = cp.IdCompra
               JOIN Proveedor pr ON pr.IdProveedor = cp.IdProveedor
              WHERE cp.IdCuentaPagar = :id"
        );
        $stmt->execute([':id' => $id]);
        $cuenta = $stmt->fetch();
        if (!$cuenta) {
            return null;
        }

        $stmt = $pdo->prepare(
            "SELECT pg.IdPago, pg.Fecha, pg.Monto, pg.Referencia, pg.Estado, pg.reason_delete,
                    mp.Nombre AS MetodoPago, u.Usuario AS Cajero
               FROM PagoProveedor pg
               JOIN MetodoPago mp ON mp.IdMetodoPago = pg.IdMetodoPago
               JOIN Usuario u     ON u.IdUsuario     = pg.user_create
              WHERE pg.IdCuentaPagar = :id
              ORDER BY pg.IdPago"
        );
        $stmt->execute([':id' => $id]);

        return ['cuenta' => $cuenta, 'pagos' => $stmt->fetchAll()];
    }

    public static function pagar(int $idCuenta, float $monto, int $idMetodo, ?string $ref, int $idCaja, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($idCuenta, $monto, $idMetodo, $ref, $idCaja, $idUsuario) {
            return self::llamar(
                $pdo,
                'CALL sp_pago_proveedor_registrar(?, ?, ?, ?, ?, ?)',
                [$idCuenta, $idCaja, $idMetodo, $monto, $ref, $idUsuario]
            );
        });
    }

    public static function anularPago(int $idPago, string $motivo, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($idPago, $motivo, $idUsuario) {
            return self::llamar($pdo, 'CALL sp_pago_proveedor_anular(?, ?, ?)', [$idPago, $motivo, $idUsuario]);
        });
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
