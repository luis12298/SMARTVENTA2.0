<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Multicaja: permite que otras PC usen la base de datos de ESTA PC (el servidor).
 * Crea/quita un usuario de MySQL para la red local y muestra los datos para conectar las otras cajas.
 */
class MultiCajaModel
{
    private const USUARIO_RED = 'smartventa_red';

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** IP de la tarjeta de red real de este equipo (la que sale a la red), sin adaptadores virtuales. */
    private static function ipPrincipal(): string
    {
        foreach (['8.8.8.8', '192.0.2.1'] as $destino) {
            $s = @stream_socket_client('udp://' . $destino . ':53', $errno, $errstr, 1);
            if ($s) {
                $n = (string) stream_socket_get_name($s, false);
                fclose($s);
                $ip = preg_replace('/:\d+$/', '', $n);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $ip !== '0.0.0.0' && !str_starts_with($ip, '127.')) {
                    return $ip;
                }
            }
        }
        return '';
    }

    /** ¿MySQL responde por la IP de la red? true / false (rechazada) / null (no se pudo comprobar) */
    private static function mysqlVisible(string $ip, int $puerto): ?bool
    {
        if ($ip === '') {
            return null;
        }
        $s = @stream_socket_client('tcp://' . $ip . ':' . $puerto, $errno, $errstr, 1);
        if ($s) {
            fclose($s);
            return true;
        }
        return ($errno === 111 || $errno === 10061 || preg_match('/refused|rechaz|denegad/i', (string) $errstr)) ? false : null;
    }

    /** Hosts con que existe el usuario de red (null si no hay permiso para consultarlo). */
    private static function hostsUsuarioRed(PDO $pdo): ?array
    {
        try {
            $st = $pdo->prepare('SELECT Host FROM mysql.user WHERE User = ?');
            $st->execute([self::USUARIO_RED]);
            return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) {
            return null;
        }
    }

    private static function patronHost(string $ip): string
    {
        return preg_match('/^(\d{1,3}\.\d{1,3}\.\d{1,3})\.\d{1,3}$/', $ip, $m) ? $m[1] . '.%' : '%';
    }

    public static function estado(): array
    {
        $pdo    = self::pdo();
        $remoto = Conexion::servidorRemoto();
        $info   = ['puerto' => 3306, 'bind' => null, 'sinred' => 0, 'version' => '', 'base' => ''];
        try {
            $info = $pdo->query('SELECT @@port AS puerto, @@bind_address AS bind, @@skip_networking AS sinred, VERSION() AS version, DATABASE() AS base')->fetch();
        } catch (PDOException $e) {
            $info['base'] = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        }
        $ip     = self::ipPrincipal();
        $puerto = (int) $info['puerto'];
        $hosts  = $remoto ? [] : self::hostsUsuarioRed($pdo);

        $win = DIRECTORY_SEPARATOR === '\\';
        $fw  = null;
        if ($win && $puerto > 0) {
            $red = preg_match('/^(\d{1,3}\.\d{1,3}\.\d{1,3})\.\d{1,3}$/', $ip, $m) ? ' remoteip=' . $m[1] . '.0/24' : '';
            $fw  = 'netsh advfirewall firewall add rule name="SmartVenta MySQL" dir=in action=allow protocol=TCP localport=' . $puerto . $red . ' profile=any';
        }

        return [
            'modo'            => $remoto ? 'cliente' : 'servidor',
            'servidorRemoto'  => $remoto ? ['host' => $remoto['host'], 'port' => (int) ($remoto['port'] ?? 3306)] : null,
            'ip'              => $ip,
            'puerto'          => $puerto,
            'base'            => (string) $info['base'],
            'version'         => (string) $info['version'],
            'bind'            => $info['bind'],
            'sinRed'          => (int) $info['sinred'] === 1,
            'usuarioRed'      => self::USUARIO_RED,
            'habilitado'      => $remoto ? false : ($hosts === null ? null : count($hosts) > 0),
            'hostsPermitidos' => $hosts ?? [],
            'mysqlVisible'    => $remoto ? null : self::mysqlVisible($ip, $puerto),
            'comandoFirewall' => $remoto ? null : $fw,
            'cajas'           => self::cajasAbiertas($pdo),
            'conexiones'      => $remoto ? [] : self::conexiones($pdo),
        ];
    }

    private static function cajasAbiertas(PDO $pdo): array
    {
        try {
            return $pdo->query(
                "SELECT c.IdCaja, u.NombreCompleto AS Cajero, u.Usuario, t.Nombre AS Turno, c.FechaApertura, c.Apertura
                   FROM Caja c
                   JOIN Usuario u ON u.IdUsuario = c.IdUsuario
                   JOIN Turno   t ON t.IdTurno   = c.IdTurno
                  WHERE c.Estado = 'Abierta' AND c.date_delete IS NULL
                  ORDER BY c.FechaApertura"
            )->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /** Conexiones activas del usuario de red (necesita permiso PROCESS; si no, queda vacío). */
    private static function conexiones(PDO $pdo): array
    {
        try {
            $filas = $pdo->query('SHOW FULL PROCESSLIST')->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
        $por = [];
        foreach ($filas as $f) {
            if (($f['User'] ?? '') !== self::USUARIO_RED) {
                continue;
            }
            $ip = preg_replace('/:\d+$/', '', (string) ($f['Host'] ?? ''));
            $por[$ip] = ($por[$ip] ?? 0) + 1;
        }
        $out = [];
        foreach ($por as $ip => $n) {
            $out[] = ['ip' => $ip, 'conexiones' => $n];
        }
        return $out;
    }

    /**
     * Activa la multicaja (o regenera la contraseña). Devuelve los datos de conexión; la contraseña solo se ve esta vez.
     * Crea el usuario de red limitado a la subred de este equipo (192.168.1.% por ejemplo) y solo sobre esta base.
     */
    public static function habilitar(): array
    {
        if (Conexion::servidorRemoto()) {
            throw new InvalidArgumentException('Esta PC es una caja secundaria: la multicaja se activa en la PC servidor.');
        }
        $pdo    = self::pdo();
        $base   = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $ip     = self::ipPrincipal();
        $nuevo  = self::patronHost($ip);
        $hosts  = array_values(array_unique(array_merge(self::hostsUsuarioRed($pdo) ?? [], [$nuevo])));
        $clave  = bin2hex(random_bytes(12));
        $u      = self::USUARIO_RED;
        $id     = '`' . str_replace('`', '``', $base) . '`';
        $sql    = [];
        foreach ($hosts as $h) {
            if (!preg_match('/^[0-9.%A-Za-z_\-]{1,60}$/', $h)) {
                continue;
            }
            $sql[] = "CREATE USER IF NOT EXISTS '$u'@'$h' IDENTIFIED BY " . $pdo->quote($clave);
            $sql[] = "ALTER USER '$u'@'$h' IDENTIFIED BY " . $pdo->quote($clave);
            $sql[] = "GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, CREATE TEMPORARY TABLES, LOCK TABLES ON $id.* TO '$u'@'$h'";
        }
        try {
            foreach ($sql as $q) {
                $pdo->exec($q);
            }
        } catch (PDOException $e) {
            throw new InvalidArgumentException(
                'El usuario de base de datos con que corre el sistema no tiene permiso para crear usuarios (' . $e->getMessage()
                    . '). Ejecute esto en phpMyAdmin, pestaña SQL, con el usuario root:' . "\n" . implode(";\n", $sql) . ';'
            );
        }
        return [
            'host' => $ip,
            'puerto' => (int) $pdo->query('SELECT @@port')->fetchColumn(),
            'base' => $base,
            'usuario' => $u,
            'clave' => $clave,
            'permitidos' => $hosts
        ];
    }

    /** Desactiva la multicaja: borra el usuario de red. Las otras cajas dejan de conectar. */
    public static function deshabilitar(): void
    {
        $pdo   = self::pdo();
        $hosts = self::hostsUsuarioRed($pdo);
        if ($hosts === null) {
            throw new InvalidArgumentException('No hay permiso para administrar usuarios de MySQL. En phpMyAdmin ejecute: DROP USER IF EXISTS \'' . self::USUARIO_RED . '\'@\'%\';');
        }
        foreach ($hosts as $h) {
            if (preg_match('/^[0-9.%A-Za-z_\-]{1,60}$/', $h)) {
                $pdo->exec("DROP USER IF EXISTS '" . self::USUARIO_RED . "'@'$h'");
            }
        }
    }
}
