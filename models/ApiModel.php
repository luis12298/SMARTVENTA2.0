<?php
require_once __DIR__ . '/../config/conexion.php';

/** Soporte de la API móvil: autenticación por token, interruptor y bitácora con claves de operación. */
class ApiModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    public static function largo(string $s): int
    {
        return preg_match_all('/./us', $s);
    }

    public static function habilitada(): bool
    {
        return (int) self::pdo()->query('SELECT Habilitada FROM AppMovilConfig WHERE IdConfig = 1')->fetchColumn() === 1;
    }

    /** Dispositivo activo con ese token (y cuyo usuario sigue activo), o null. Anota el último acceso. */
    public static function dispositivo(string $token, string $ip): ?array
    {
        $pdo  = self::pdo();
        $sql = 'SELECT d.IdDispositivo, d.Nombre, d.IdUsuario, d.PuedeComprar, d.PuedeAjustar, %s u.Usuario, u.NombreCompleto
                  FROM DispositivoApp d JOIN Usuario u ON u.IdUsuario = d.IdUsuario
                 WHERE d.TokenHash = :h AND d.Estado = 1 AND u.Estado = 1';
        try {
            $stmt = $pdo->prepare(sprintf($sql, 'd.PuedeReportes,'));
            $stmt->execute([':h' => hash('sha256', $token)]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S22') {   // columna PuedeReportes inexistente: falta ejecutar app_movil.sql
                throw $e;
            }
            $stmt = $pdo->prepare(sprintf($sql, '0 AS PuedeReportes,'));
            $stmt->execute([':h' => hash('sha256', $token)]);
        }
        $d = $stmt->fetch();
        if (!$d) {
            return null;
        }
        $pdo->prepare('UPDATE DispositivoApp SET UltimoAcceso = NOW(), UltimaIP = :ip, date_modify = date_modify WHERE IdDispositivo = :id')
            ->execute([':ip' => substr($ip, 0, 45), ':id' => $d['IdDispositivo']]);
        return $d;
    }

    public static function negocio(): array
    {
        return self::pdo()->query('SELECT Nombre, Telefono, Direccion, RTN, PorcentajeISV FROM Configuracion ORDER BY IdConfiguracion LIMIT 1')->fetch() ?: [];
    }

    /**
     * Abre una operación de escritura. Si el celular mandó una clave y ya existe, es un REINTENTO:
     * devuelve ['repetida'=>true,'ref'=>IdReferencia] y NO debe ejecutarse otra vez.
     * Sin clave no hay protección contra duplicados (se anota igual al cerrar).
     * @return array{repetida:bool, ref:?int, idBit:?int}
     */
    public static function abrirOperacion(int $idDisp, ?string $clave, string $accion, string $ip): array
    {
        if ($clave === null) {
            return ['repetida' => false, 'ref' => null, 'idBit' => null];
        }
        $pdo = self::pdo();
        try {
            $pdo->prepare('INSERT INTO AppBitacora (IdDispositivo, Accion, ClaveOperacion, IP) VALUES (:d, :a, :c, :ip)')
                ->execute([':d' => $idDisp, ':a' => $accion, ':c' => $clave, ':ip' => substr($ip, 0, 45)]);
            return ['repetida' => false, 'ref' => null, 'idBit' => (int) $pdo->lastInsertId()];
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
        }
        $stmt = $pdo->prepare('SELECT Accion, IdReferencia FROM AppBitacora WHERE IdDispositivo = :d AND ClaveOperacion = :c');
        $stmt->execute([':d' => $idDisp, ':c' => $clave]);
        $f = $stmt->fetch();
        if (!$f || $f['Accion'] !== $accion) {
            throw new InvalidArgumentException('Esa clave de operación ya se usó en otra acción.');
        }
        if ($f['IdReferencia'] === null) {
            throw new ApiError(409, 'La operación anterior sigue en proceso. Reintente en unos segundos.');
        }
        return ['repetida' => true, 'ref' => (int) $f['IdReferencia'], 'idBit' => null];
    }

    public static function cerrarOperacion(?int $idBit, int $idDisp, string $accion, int $ref, string $detalle, string $ip): void
    {
        $pdo     = self::pdo();
        $detalle = mb_substr_safe($detalle, 250);
        if ($idBit !== null) {
            $pdo->prepare('UPDATE AppBitacora SET IdReferencia = :r, Detalle = :d WHERE IdBitacora = :id')
                ->execute([':r' => $ref, ':d' => $detalle, ':id' => $idBit]);
            return;
        }
        $pdo->prepare('INSERT INTO AppBitacora (IdDispositivo, Accion, Detalle, IdReferencia, IP) VALUES (:d, :a, :t, :r, :ip)')
            ->execute([':d' => $idDisp, ':a' => $accion, ':t' => $detalle, ':r' => $ref, ':ip' => substr($ip, 0, 45)]);
    }

    /** Si la operación falló se libera la clave para que el celular pueda reintentar. */
    public static function liberarOperacion(?int $idBit): void
    {
        if ($idBit !== null) {
            self::pdo()->prepare('DELETE FROM AppBitacora WHERE IdBitacora = :id AND IdReferencia IS NULL')->execute([':id' => $idBit]);
        }
    }
}

/** Error con código HTTP para la API. */
class ApiError extends RuntimeException
{
    public int $http;

    public function __construct(int $http, string $mensaje)
    {
        parent::__construct($mensaje);
        $this->http = $http;
    }
}

/** Recorta a N caracteres (sin mbstring). */
function mb_substr_safe(string $s, int $n): string
{
    return preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : substr($s, 0, $n);
}
