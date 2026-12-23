<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Cliente (POS_SMARTVENTA).
 *
 *  - El cliente 1 es "Consumidor Final" (dato inicial del script): no se edita ni se da de baja.
 *  - Nunca se borra: la baja es Estado = 0 + user_delete + date_delete.
 *  - No se da de baja a un cliente con saldo pendiente en Credito.
 *  - Toda escritura registra user_create / user_modify / user_delete.
 *    (date_create y date_modify los llena MySQL.)
 */
class ClienteModel
{
    public const CONSUMIDOR_FINAL = 1;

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

    /** Saldo pendiente por cliente = suma de créditos en estado Pendiente. */
    private const SQL_SALDO = "LEFT JOIN (
                SELECT IdCliente, SUM(Saldo) AS Saldo
                FROM Credito
                WHERE Estado = 'Pendiente'
                GROUP BY IdCliente
             ) cr ON cr.IdCliente = c.IdCliente";

    public static function listar(): array
    {
        return self::pdo()->query(
            'SELECT c.IdCliente, c.Identificacion, c.Nombre, c.Apellido, c.Telefono,
                    c.Correo, c.Direccion, c.LimiteCredito, c.EsMayorista,
                    COALESCE(cr.Saldo, 0) AS SaldoPendiente
             FROM Cliente c ' . self::SQL_SALDO . '
             WHERE c.Estado = 1
             ORDER BY c.Nombre, c.Apellido'
        )->fetchAll();
    }

    public static function obtener(int $id): ?array
    {
        $stmt = self::pdo()->prepare(
            'SELECT c.IdCliente, c.Identificacion, c.Nombre, c.Apellido, c.Telefono,
                    c.Correo, c.Direccion, c.LimiteCredito, c.EsMayorista,
                    COALESCE(cr.Saldo, 0) AS SaldoPendiente
             FROM Cliente c ' . self::SQL_SALDO . '
             WHERE c.IdCliente = :id AND c.Estado = 1'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Para el buscador del punto de venta (por nombre, apellido o identificación). */
    public static function buscar(string $termino): array
    {
        $like = '%' . addcslashes($termino, '%_\\') . '%';
        $stmt = self::pdo()->prepare(
            'SELECT c.IdCliente, c.Identificacion, c.Nombre, c.Apellido, c.LimiteCredito, c.EsMayorista,
                    COALESCE(cr.Saldo, 0) AS SaldoPendiente
             FROM Cliente c ' . self::SQL_SALDO . '
             WHERE c.Estado = 1
               AND (c.Nombre LIKE :t1 OR c.Apellido LIKE :t2 OR c.Identificacion LIKE :t3)
             ORDER BY c.Nombre, c.Apellido
             LIMIT 20'
        );
        $stmt->execute([':t1' => $like, ':t2' => $like, ':t3' => $like]);
        return $stmt->fetchAll();
    }

    /* =====================================================================
     *  ESCRITURA (dentro de una transacción)
     * ===================================================================== */

    /** @return int IdCliente creado */
    public static function guardar(array $d, int $idUsuario): int
    {
        return self::transaccion(function (PDO $pdo) use ($d, $idUsuario) {
            self::verificarIdentificacion($pdo, $d['identificacion'], 0);

            $pdo->prepare(
                'INSERT INTO Cliente
                    (Identificacion, Nombre, Apellido, Telefono, Correo, Direccion, LimiteCredito, EsMayorista, user_create)
                 VALUES
                    (:ide, :nom, :ape, :tel, :cor, :dir, :lim, :may, :u)'
            )->execute([
                ':ide' => $d['identificacion'],
                ':nom' => $d['nombre'],
                ':ape' => $d['apellido'],
                ':tel' => $d['telefono'],
                ':cor' => $d['correo'],
                ':dir' => $d['direccion'],
                ':lim' => $d['limiteCredito'],
                ':may' => $d['esMayorista'],
                ':u'   => $idUsuario,
            ]);
            return (int) $pdo->lastInsertId();
        });
    }

    public static function actualizar(int $id, array $d, int $idUsuario): void
    {
        self::transaccion(function (PDO $pdo) use ($id, $d, $idUsuario) {
            self::exigirEditable($pdo, $id);
            self::verificarIdentificacion($pdo, $d['identificacion'], $id);

            $pdo->prepare(
                'UPDATE Cliente
                 SET Identificacion = :ide,
                     Nombre         = :nom,
                     Apellido       = :ape,
                     Telefono       = :tel,
                     Correo         = :cor,
                     Direccion      = :dir,
                     LimiteCredito  = :lim,
                     EsMayorista    = :may,
                     user_modify    = :u
                 WHERE IdCliente = :id'
            )->execute([
                ':ide' => $d['identificacion'],
                ':nom' => $d['nombre'],
                ':ape' => $d['apellido'],
                ':tel' => $d['telefono'],
                ':cor' => $d['correo'],
                ':dir' => $d['direccion'],
                ':lim' => $d['limiteCredito'],
                ':may' => $d['esMayorista'],
                ':u'   => $idUsuario,
                ':id'  => $id,
            ]);
            return null;
        });
    }

    /** Baja lógica. No se permite si el cliente debe dinero. */
    public static function eliminar(int $id, int $idUsuario): void
    {
        self::transaccion(function (PDO $pdo) use ($id, $idUsuario) {
            self::exigirEditable($pdo, $id);

            $stmt = $pdo->prepare(
                "SELECT COALESCE(SUM(Saldo), 0) FROM Credito
                 WHERE IdCliente = :id AND Estado = 'Pendiente'"
            );
            $stmt->execute([':id' => $id]);
            $saldo = (float) $stmt->fetchColumn();
            if ($saldo > 0) {
                throw new InvalidArgumentException(
                    'No se puede dar de baja: el cliente tiene un saldo pendiente de ' . number_format($saldo, 2) . '.'
                );
            }

            $pdo->prepare(
                'UPDATE Cliente
                 SET Estado = 0, user_delete = :u, date_delete = NOW()
                 WHERE IdCliente = :id'
            )->execute([':u' => $idUsuario, ':id' => $id]);
            return null;
        });
    }

    /* =====================================================================
     *  INTERNOS
     * ===================================================================== */

    private static function exigirEditable(PDO $pdo, int $id): void
    {
        if ($id === self::CONSUMIDOR_FINAL) {
            throw new InvalidArgumentException('El cliente "Consumidor Final" no se puede modificar ni dar de baja.');
        }
        $stmt = $pdo->prepare('SELECT 1 FROM Cliente WHERE IdCliente = :id AND Estado = 1 FOR UPDATE');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('El cliente no existe o ya fue dado de baja.');
        }
    }

    /** La identificación es única aunque el cliente esté dado de baja: se avisa con claridad. */
    private static function verificarIdentificacion(PDO $pdo, ?string $identificacion, int $excluirId): void
    {
        if ($identificacion === null) {
            return;
        }
        $stmt = $pdo->prepare(
            'SELECT Estado FROM Cliente WHERE Identificacion = :ide AND IdCliente <> :id LIMIT 1'
        );
        $stmt->execute([':ide' => $identificacion, ':id' => $excluirId]);
        $estado = $stmt->fetchColumn();
        if ($estado === false) {
            return;
        }
        throw new InvalidArgumentException(
            (int) $estado === 1
                ? 'Ya existe un cliente con esa identificación.'
                : 'Ya existe un cliente con esa identificación, pero está dado de baja.'
        );
    }

    private static function transaccion(callable $fn)
    {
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
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new InvalidArgumentException('Ya existe un cliente con esa identificación.');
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
