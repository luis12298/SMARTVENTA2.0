<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Créditos y Abonos (POS_SMARTVENTA).
 * Los abonos usan los procedimientos de creditos_procedimientos.sql
 * dentro de UNA transacción (todo o nada).
 */
class CreditoModel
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

    /* ---------------------------- consultas ---------------------------- */

    /**
     * $f: estado ('Pendiente'|'Vencido'|'Pagado'|'Anulado'|''), buscar, idCliente
     * "Vencido" = Pendiente con fecha de vencimiento anterior a hoy.
     */
    public static function listar(array $f): array
    {
        $where  = [];
        $params = [];

        switch ($f['estado'] ?? '') {
            case 'Pendiente':
                $where[] = "c.Estado = 'Pendiente'";
                break;
            case 'Vencido':
                $where[] = "c.Estado = 'Pendiente' AND c.FechaVencimiento IS NOT NULL AND c.FechaVencimiento < CURDATE()";
                break;
            case 'Pagado':
            case 'Anulado':
                $where[]           = 'c.Estado = :estado';
                $params[':estado'] = $f['estado'];
                break;
        }
        if (!empty($f['idCliente'])) {
            $where[]              = 'c.IdCliente = :cli';
            $params[':cli']       = (int) $f['idCliente'];
        }
        if (($f['buscar'] ?? '') !== '') {
            $where[]          = "(CONCAT(cl.Nombre, ' ', COALESCE(cl.Apellido, '')) LIKE :b1
                                  OR cl.Identificacion LIKE :b2 OR f.NoFactura LIKE :b3)";
            $like             = '%' . $f['buscar'] . '%';
            $params[':b1']    = $like;
            $params[':b2']    = $like;
            $params[':b3']    = $like;
        }

        $sql = "SELECT c.IdCredito, c.IdCliente, c.IdFactura, f.NoFactura, f.Fecha,
                       TRIM(CONCAT(cl.Nombre, ' ', COALESCE(cl.Apellido, ''))) AS Cliente,
                       cl.Identificacion, c.FechaVencimiento, c.MontoTotal, c.Saldo, c.Estado,
                       (c.Estado = 'Pendiente' AND c.FechaVencimiento IS NOT NULL
                        AND c.FechaVencimiento < CURDATE()) AS Vencido,
                       IF(c.Estado = 'Pendiente' AND c.FechaVencimiento < CURDATE(),
                          DATEDIFF(CURDATE(), c.FechaVencimiento), 0) AS DiasVencido
                  FROM Credito c
                  JOIN Cliente cl ON cl.IdCliente = c.IdCliente
                  JOIN Factura f  ON f.IdFactura  = c.IdFactura"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY c.IdCredito DESC LIMIT 500';

        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function resumen(): array
    {
        $row = self::pdo()->query(
            "SELECT COALESCE(SUM(Saldo), 0) AS SaldoPendiente,
                    COUNT(*) AS Creditos,
                    COALESCE(SUM(IF(FechaVencimiento IS NOT NULL AND FechaVencimiento < CURDATE(), Saldo, 0)), 0) AS SaldoVencido,
                    COALESCE(SUM(FechaVencimiento IS NOT NULL AND FechaVencimiento < CURDATE()), 0) AS CreditosVencidos
               FROM Credito WHERE Estado = 'Pendiente'"
        )->fetch();
        return $row;
    }

    public static function obtener(int $idCredito): ?array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            "SELECT c.IdCredito, c.IdFactura, f.NoFactura, f.Fecha, f.Total AS TotalFactura,
                    TRIM(CONCAT(cl.Nombre, ' ', COALESCE(cl.Apellido, ''))) AS Cliente,
                    cl.Identificacion, cl.Telefono, c.FechaVencimiento, c.MontoTotal, c.Saldo, c.Estado,
                    c.reason_delete
               FROM Credito c
               JOIN Cliente cl ON cl.IdCliente = c.IdCliente
               JOIN Factura f  ON f.IdFactura  = c.IdFactura
              WHERE c.IdCredito = :id"
        );
        $stmt->execute([':id' => $idCredito]);
        $credito = $stmt->fetch();
        if (!$credito) {
            return null;
        }

        $stmt = $pdo->prepare(
            "SELECT a.IdAbonoCredito, a.date_create AS Fecha, a.Monto, a.Observacion, a.Estado,
                    a.reason_delete, mp.Nombre AS MetodoPago, u.Usuario AS Cajero
               FROM AbonoCredito a
               JOIN MetodoPago mp ON mp.IdMetodoPago = a.IdMetodoPago
               JOIN Usuario u     ON u.IdUsuario     = a.user_create
              WHERE a.IdCredito = :id
              ORDER BY a.IdAbonoCredito"
        );
        $stmt->execute([':id' => $idCredito]);

        return ['credito' => $credito, 'abonos' => $stmt->fetchAll()];
    }

    /* ----------------------------- escritura ---------------------------- */

    public static function abonar(int $idCredito, float $monto, int $idMetodoPago, ?string $obs, int $idCaja, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($idCredito, $monto, $idMetodoPago, $obs, $idCaja, $idUsuario) {
            return self::llamar($pdo, 'CALL sp_credito_abonar(?, ?, ?, ?, ?, ?)', [
                $idCredito,
                $idCaja,
                $idMetodoPago,
                $monto,
                $obs,
                $idUsuario,
            ]);
        });
    }

    public static function anularAbono(int $idAbono, string $motivo, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($idAbono, $motivo, $idUsuario) {
            return self::llamar($pdo, 'CALL sp_credito_anular_abono(?, ?, ?)', [$idAbono, $motivo, $idUsuario]);
        });
    }

    /* ----------------------------- internos ----------------------------- */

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
