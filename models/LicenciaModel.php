<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Licencia del sistema: 7 días de prueba y activación con clave.
 *
 * Estados que devuelve estado():
 *   Activa      -> licencia válida
 *   Prueba      -> dentro de los días de prueba
 *   Vencida     -> terminó la prueba sin activar (servicio suspendido)
 *   Alterada    -> el reloj del sistema se movió hacia atrás (servicio suspendido)
 *   NoInstalada -> no existe la fila de licencia (servicio suspendido)
 */
class LicenciaModel
{
    /** SHA-256 de la clave de licencia (la clave en sí no está en el código ni en la base). */
    private const CLAVE_SHA256 = 'e70a4a5b1426f2d6124e99fbe054b8181d260988931c03da8df7dc6824125bae';
    private const MAX_INTENTOS = 5;
    private const BLOQUEO_MIN  = 5;
    /** Tolerancia ante pequeñas diferencias de reloj (minutos). */
    private const TOLERANCIA_MIN = 15;

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Estado actual. Actualiza UltimaVerificacion (solo hacia adelante). */
    public static function estado(): array
    {
        $pdo = self::pdo();
        $f = $pdo->query(
            "SELECT Estado, InicioPrueba, DiasPrueba, FechaActivacion, UltimaVerificacion, BloqueadoHasta, NOW() AS Ahora,
                    TIMESTAMPDIFF(MINUTE, UltimaVerificacion, NOW()) AS MinDesdeUltima,
                    TIMESTAMPDIFF(SECOND, NOW(), InicioPrueba + INTERVAL DiasPrueba DAY) AS SegRestantes,
                    InicioPrueba + INTERVAL DiasPrueba DAY AS FinPrueba
               FROM Licencia WHERE IdLicencia = 1"
        )->fetch();

        if (!$f) {
            return self::resp('NoInstalada', false, 0, null, 'No se encontró la licencia del sistema. Contacte a su proveedor.');
        }
        // con licencia activa no se revisa el reloj (una corrección de hora del servidor no debe suspender al cliente)
        if ($f['Estado'] === 'Activa') {
            $pdo->exec("UPDATE Licencia SET UltimaVerificacion = NOW() WHERE IdLicencia = 1 AND UltimaVerificacion < NOW()");
            return self::resp('Activa', true, null, null, 'Licencia activa.');
        }
        // en prueba: si el reloj se movió hacia atrás para alargarla, se suspende
        if ((int) $f['MinDesdeUltima'] < -self::TOLERANCIA_MIN) {
            return self::resp('Alterada', false, 0, $f['FinPrueba'], 'La fecha del sistema fue modificada. Corrija la fecha del servidor o contacte a su proveedor.');
        }
        // la marca solo avanza
        $pdo->exec("UPDATE Licencia SET UltimaVerificacion = NOW() WHERE IdLicencia = 1 AND UltimaVerificacion < NOW()");

        $seg = (int) $f['SegRestantes'];
        if ($seg <= 0) {
            return self::resp('Vencida', false, 0, $f['FinPrueba'], 'El período de prueba terminó. Ingrese la clave de licencia para continuar.');
        }
        $dias = (int) ceil($seg / 86400);
        return self::resp(
            'Prueba',
            true,
            $dias,
            $f['FinPrueba'],
            $dias === 1 ? 'Versión de prueba: hoy es el último día.' : "Versión de prueba: quedan $dias días."
        );
    }

    /** true si el sistema puede usarse (prueba vigente o licencia activa). Falla cerrado ante errores. */
    public static function vigente(): bool
    {
        try {
            return self::estado()['permitido'];
        } catch (Throwable $e) {
            error_log('[LicenciaModel] ' . $e->getMessage());
            return false;
        }
    }

    /** Activa con la clave. Devuelve el estado nuevo; lanza InvalidArgumentException si falla. */
    public static function activar(string $clave): array
    {
        $clave = trim($clave);
        if ($clave === '') {
            throw new InvalidArgumentException('Escriba la clave de licencia.');
        }
        if (strlen($clave) > 100) {
            throw new InvalidArgumentException('Clave de licencia no válida.');
        }

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $f = $pdo->query(
                "SELECT Estado, IntentosFallidos, BloqueadoHasta, NOW() AS Ahora,
                        (BloqueadoHasta IS NOT NULL AND BloqueadoHasta > NOW()) AS Bloqueado,
                        TIMESTAMPDIFF(SECOND, NOW(), BloqueadoHasta) AS SegBloqueo
                   FROM Licencia WHERE IdLicencia = 1 FOR UPDATE"
            )->fetch();
            if (!$f) {
                throw new InvalidArgumentException('No se encontró la licencia del sistema. Contacte a su proveedor.');
            }
            if ((int) $f['Bloqueado'] === 1) {
                $min = max(1, (int) ceil(((int) $f['SegBloqueo']) / 60));
                throw new InvalidArgumentException("Demasiados intentos. Espere $min minuto(s) e intente de nuevo.");
            }
            if ($f['Estado'] === 'Activa') {
                $pdo->commit();
                return self::estado();
            }

            if (!hash_equals(self::CLAVE_SHA256, hash('sha256', $clave))) {
                $int = (int) $f['IntentosFallidos'] + 1;
                if ($int >= self::MAX_INTENTOS) {
                    $pdo->exec("UPDATE Licencia SET IntentosFallidos = 0, BloqueadoHasta = NOW() + INTERVAL " . self::BLOQUEO_MIN . " MINUTE WHERE IdLicencia = 1");
                    $pdo->commit();
                    throw new InvalidArgumentException('Clave incorrecta. Se bloquearon los intentos por ' . self::BLOQUEO_MIN . ' minutos.');
                }
                $pdo->exec("UPDATE Licencia SET IntentosFallidos = $int WHERE IdLicencia = 1");
                $pdo->commit();
                throw new InvalidArgumentException('Clave de licencia incorrecta. Intentos restantes: ' . (self::MAX_INTENTOS - $int) . '.');
            }

            $stmt = $pdo->prepare(
                "UPDATE Licencia SET Estado = 'Activa', FechaActivacion = NOW(), ClaveHash = ?,
                        IntentosFallidos = 0, BloqueadoHasta = NULL, UltimaVerificacion = GREATEST(UltimaVerificacion, NOW())
                  WHERE IdLicencia = 1"
            );
            $stmt->execute([hash('sha256', $clave)]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return self::estado();
    }

    private static function resp(string $estado, bool $permitido, ?int $dias, ?string $fin, string $mensaje): array
    {
        return ['estado' => $estado, 'permitido' => $permitido, 'diasRestantes' => $dias, 'finPrueba' => $fin, 'mensaje' => $mensaje];
    }
}
