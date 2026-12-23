<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Proveedor (POS_SMARTVENTA).
 *
 *  - Nunca se borra: la baja es Estado = 0 + user_delete + date_delete.
 *  - Un proveedor dado de baja se puede reactivar (limpia user_delete/date_delete).
 *  - El RTN se guarda solo con dígitos y no se repite entre proveedores
 *    (activos o dados de baja), porque la tabla no tiene índice único.
 *  - Toda escritura registra user_create / user_modify / user_delete.
 *    (date_create y date_modify los llena MySQL.)
 */
class ProveedorModel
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
     *  CONSULTAS
     * ===================================================================== */

    /** Compras Registradas por proveedor (las anuladas no cuentan). */
    private const SQL_COMPRAS = "LEFT JOIN (
                SELECT IdProveedor, COUNT(*) AS Compras, SUM(Total) AS TotalComprado, MAX(Fecha) AS UltimaCompra
                FROM Compra
                WHERE Estado = 'Registrada'
                GROUP BY IdProveedor
             ) cp ON cp.IdProveedor = p.IdProveedor";

    private const SQL_CAMPOS = 'p.IdProveedor, p.Nombre, p.RTN, p.Telefono, p.Correo, p.Direccion, p.Estado,
                    COALESCE(cp.Compras, 0)       AS Compras,
                    COALESCE(cp.TotalComprado, 0) AS TotalComprado,
                    cp.UltimaCompra';

    /** @param bool $bajas true = proveedores dados de baja; false = activos */
    public static function listar(bool $bajas = false): array
    {
        $stmt = self::pdo()->prepare(
            'SELECT ' . self::SQL_CAMPOS . ',
                    p.date_delete, u.Usuario AS UsuarioBaja
             FROM Proveedor p ' . self::SQL_COMPRAS . '
             LEFT JOIN Usuario u ON u.IdUsuario = p.user_delete
             WHERE p.Estado = :e
             ORDER BY p.Nombre'
        );
        $stmt->execute([':e' => $bajas ? 0 : 1]);
        return $stmt->fetchAll();
    }

    public static function resumen(): array
    {
        return self::pdo()->query(
            "SELECT
                (SELECT COUNT(*) FROM Proveedor WHERE Estado = 1)                       AS Activos,
                (SELECT COUNT(*) FROM Proveedor WHERE Estado = 0)                       AS Bajas,
                (SELECT COALESCE(SUM(Total), 0) FROM Compra
                  WHERE Estado = 'Registrada'
                    AND Fecha >= DATE_FORMAT(CURDATE(), '%Y-%m-01'))                    AS CompradoMes,
                (SELECT COUNT(*) FROM Proveedor p
                  WHERE p.Estado = 1
                    AND NOT EXISTS (SELECT 1 FROM Compra c
                                     WHERE c.IdProveedor = p.IdProveedor AND c.Estado = 'Registrada')) AS SinCompras"
        )->fetch();
    }

    public static function obtener(int $id): ?array
    {
        $stmt = self::pdo()->prepare(
            'SELECT ' . self::SQL_CAMPOS . '
             FROM Proveedor p ' . self::SQL_COMPRAS . '
             WHERE p.IdProveedor = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Últimas compras del proveedor (para el detalle). */
    public static function compras(int $id, int $limite = 20): array
    {
        $stmt = self::pdo()->prepare(
            'SELECT c.IdCompra, c.NoDocumento, c.Fecha, c.Total, c.Estado,
                    (c.IdCaja IS NOT NULL) AS PagadaDeCaja
             FROM Compra c
             WHERE c.IdProveedor = :id
             ORDER BY c.Fecha DESC, c.IdCompra DESC
             LIMIT ' . max(1, $limite)
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    /* =====================================================================
     *  ESCRITURA
     * ===================================================================== */

    /** @return int IdProveedor creado */
    public static function guardar(array $d, int $idUsuario): int
    {
        return self::transaccional(function (PDO $pdo) use ($d, $idUsuario) {
            self::verificarRtn($pdo, $d['rtn'], 0);

            $pdo->prepare(
                'INSERT INTO Proveedor (Nombre, RTN, Telefono, Correo, Direccion, user_create)
                 VALUES (:nom, :rtn, :tel, :cor, :dir, :u)'
            )->execute([
                ':nom' => $d['nombre'],
                ':rtn' => $d['rtn'],
                ':tel' => $d['telefono'],
                ':cor' => $d['correo'],
                ':dir' => $d['direccion'],
                ':u'   => $idUsuario,
            ]);
            return (int) $pdo->lastInsertId();
        });
    }

    public static function actualizar(int $id, array $d, int $idUsuario): void
    {
        self::transaccional(function (PDO $pdo) use ($id, $d, $idUsuario) {
            self::bloquear($pdo, $id, 1, 'El proveedor no existe o está dado de baja.');
            self::verificarRtn($pdo, $d['rtn'], $id);

            $pdo->prepare(
                'UPDATE Proveedor
                 SET Nombre = :nom, RTN = :rtn, Telefono = :tel, Correo = :cor,
                     Direccion = :dir, user_modify = :u
                 WHERE IdProveedor = :id'
            )->execute([
                ':nom' => $d['nombre'],
                ':rtn' => $d['rtn'],
                ':tel' => $d['telefono'],
                ':cor' => $d['correo'],
                ':dir' => $d['direccion'],
                ':u'   => $idUsuario,
                ':id'  => $id,
            ]);
            return null;
        });
    }

    /** Baja lógica. El historial de compras se conserva. */
    public static function eliminar(int $id, int $idUsuario): void
    {
        self::transaccional(function (PDO $pdo) use ($id, $idUsuario) {
            self::bloquear($pdo, $id, 1, 'El proveedor no existe o ya fue dado de baja.');

            $pdo->prepare(
                'UPDATE Proveedor
                 SET Estado = 0, user_delete = :u, date_delete = NOW()
                 WHERE IdProveedor = :id'
            )->execute([':u' => $idUsuario, ':id' => $id]);
            return null;
        });
    }

    public static function reactivar(int $id, int $idUsuario): void
    {
        self::transaccional(function (PDO $pdo) use ($id, $idUsuario) {
            self::bloquear($pdo, $id, 0, 'El proveedor no existe o ya está activo.');

            $pdo->prepare(
                'UPDATE Proveedor
                 SET Estado = 1, user_delete = NULL, date_delete = NULL, user_modify = :u
                 WHERE IdProveedor = :id'
            )->execute([':u' => $idUsuario, ':id' => $id]);
            return null;
        });
    }

    /* =====================================================================
     *  INTERNOS
     * ===================================================================== */

    private static function bloquear(PDO $pdo, int $id, int $estado, string $mensaje): void
    {
        $stmt = $pdo->prepare('SELECT 1 FROM Proveedor WHERE IdProveedor = :id AND Estado = :e FOR UPDATE');
        $stmt->execute([':id' => $id, ':e' => $estado]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException($mensaje);
        }
    }

    /** El RTN no se repite, ni siquiera con un proveedor dado de baja. */
    private static function verificarRtn(PDO $pdo, ?string $rtn, int $excluirId): void
    {
        if ($rtn === null) {
            return;
        }
        $stmt = $pdo->prepare(
            'SELECT Nombre, Estado FROM Proveedor
             WHERE RTN = :rtn AND IdProveedor <> :id
             ORDER BY Estado DESC LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([':rtn' => $rtn, ':id' => $excluirId]);
        $f = $stmt->fetch();
        if (!$f) {
            return;
        }
        throw new InvalidArgumentException(
            (int) $f['Estado'] === 1
                ? 'Ese RTN ya pertenece al proveedor "' . $f['Nombre'] . '".'
                : 'Ese RTN pertenece al proveedor "' . $f['Nombre'] . '", que está dado de baja. Reactívelo desde la lista de bajas.'
        );
    }

    /** Transacción con reintento ante deadlock (1213) o espera de bloqueo (1205). */
    private static function transaccional(callable $fn)
    {
        $intento = 0;
        while (true) {
            $intento++;
            $pdo = self::pdo();
            try {
                $pdo->beginTransaction();
                $r = $fn($pdo);
                $pdo->commit();
                return $r;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $codigo = (int) ($e->errorInfo[1] ?? 0);
                if (in_array($codigo, [1213, 1205], true) && $intento < self::REINTENTOS) {
                    usleep(random_int(50000, 150000));
                    continue;
                }
                throw $e;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    }
}
