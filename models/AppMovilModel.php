<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Administración de la conexión con la app móvil: interruptor, dispositivos autorizados y bitácora.
 * El token de cada celular se muestra UNA sola vez al crearlo; en la base solo queda su huella SHA-256.
 */
class AppMovilModel
{
    /** Puerto en que se publica el sistema hacia la red cuando se usa el puente de Windows (netsh portproxy). */
    private const PUERTO_PUENTE = 8081;

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Longitud en caracteres (sin mbstring). */
    public static function largo(string $s): int
    {
        return preg_match_all('/./us', $s);
    }

    public static function nuevoToken(): string
    {
        return 'smv_' . bin2hex(random_bytes(32));
    }

    public static function huella(string $token): string
    {
        return hash('sha256', $token);
    }

    /* ---------------------------- lectura ---------------------------- */

    public static function estado(): array
    {
        $pdo = self::pdo();
        $hab = (int) $pdo->query('SELECT Habilitada FROM AppMovilConfig WHERE IdConfig = 1')->fetchColumn();
        $act = (int) $pdo->query('SELECT COUNT(*) FROM DispositivoApp WHERE Estado = 1')->fetchColumn();
        $ips = self::ipsLocales();
        $ip  = $ips[0] ?? '';
        $url = self::urlApi($ip);
        $escucha = self::escuchaEnRed($url);
        $aparte  = false;
        $motivo  = null;
        // El servidor del sistema solo atiende dentro de este equipo (p. ej. arrancado en 127.0.0.1): con la app móvil
        // activada se levanta un servidor aparte, abierto a la red, que expone únicamente la API del celular.
        if ($hab === 1 && $escucha !== true) {
            $p = self::asegurarServidorApi($motivo);
            if ($p) {
                $url     = self::urlApi($ip, $p);
                $escucha = self::escuchaEnRed($url);
                $aparte  = $escucha === true;
            }
        }
        // Sin servidor aparte: si ya existe un puente de Windows (portproxy) hacia este sistema, se usa esa dirección.
        $puente = false;
        if ($hab === 1 && $escucha !== true && $ip !== '') {
            $u2 = self::urlApi($ip, self::PUERTO_PUENTE);
            if (self::escuchaEnRed($u2) === true) {
                $url     = $u2;
                $escucha = true;
                $puente  = true;
            }
        }
        // Sin servidor aparte ni puente todavía: la dirección del celular es la del puente (puerto 8081), que se
        // publica con los comandos que muestra la pantalla. La dirección con el puerto interno nunca sirve desde la red.
        if ($hab === 1 && $escucha !== true && !$puente && $ip !== '') {
            $url = self::urlApi($ip, self::PUERTO_PUENTE);
        }
        return [
            'habilitada' => $hab === 1,
            'dispositivosActivos' => $act,
            'ipLocal' => $ip,
            'ips' => $ips,
            'urlApi' => $url,
            'escuchaEnRed' => $hab === 1 ? $escucha : null,
            'servidorAparte' => $aparte,
            'motivoServidor' => ($hab === 1 && $escucha !== true)
                ? trim(($motivo ?? '') . ($escucha === null && self::$detalleRed ? ' Comprobación de red: ' . self::$detalleRed . '.' : '')) ?: null
                : null,
            'comandoFirewall' => ($hab === 1 && $aparte) ? self::comandoFirewall((int) (parse_url($url, PHP_URL_PORT) ?: 0)) : null,
            'puenteActivo' => $puente,
            'comandoPuente' => ($hab === 1 && !$aparte && !$puente && $escucha !== true) ? self::comandoPuente() : null
        ];
    }

    /* ---------------- servidor aparte para el celular ---------------- */

    private static function archivoServidorApi(): string
    {
        $dir = getenv('APP_DATA_DIR') ?: sys_get_temp_dir();
        return rtrim((string) $dir, '/\\') . DIRECTORY_SEPARATOR . 'smartventa_api_movil.json';
    }

    private static function puertoVivo(int $puerto): bool
    {
        $s = @stream_socket_client('tcp://127.0.0.1:' . $puerto, $errno, $errstr, 1);
        if ($s) {
            fclose($s);
            return true;
        }
        return false;
    }

    /** Primer puerto libre de la lista (si no hay, uno libre cualquiera). */
    private static function puertoLibre(array $preferidos): int
    {
        foreach ($preferidos as $p) {
            $p = (int) $p;
            if ($p > 1023 && $p < 65536 && ($s = @stream_socket_server('tcp://0.0.0.0:' . $p, $errno, $errstr))) {
                fclose($s);
                return $p;
            }
        }
        $s = @stream_socket_server('tcp://0.0.0.0:0', $errno, $errstr);
        if (!$s) {
            return 0;
        }
        $n = (string) stream_socket_get_name($s, false);
        fclose($s);
        return (int) substr(strrchr($n, ':') ?: ':0', 1);
    }

    /** Comando (CMD como administrador) que abre en el Firewall de Windows el puerto TCP del servidor. Solo Windows. */
    public static function comandoFirewall(int $puerto): ?string
    {
        if (DIRECTORY_SEPARATOR !== '\\' || $puerto < 1 || $puerto > 65535) {
            return null;
        }
        return 'netsh advfirewall firewall add rule name="SmartVenta ' . $puerto . '" dir=in action=allow protocol=TCP localport=' . $puerto . ' profile=any';
    }

    /**
     * Comandos (CMD como administrador) que publican este sistema, que solo escucha dentro de la PC, en el puerto 8081
     * de la red (puente de puertos de Windows) y abren ese puerto en el firewall. Solo Windows.
     */
    public static function comandoPuente(): ?string
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return null;
        }
        $puerto = 0;
        if (preg_match('/:(\d{1,5})$/', (string) ($_SERVER['HTTP_HOST'] ?? ''), $m)) {
            $puerto = (int) $m[1];
        }
        $puerto = $puerto ?: (int) ($_SERVER['SERVER_PORT'] ?? 0);
        if ($puerto < 1 || $puerto > 65535) {
            return null;
        }
        $v6 = false;   // ¿el sistema escucha en IPv6 (::1) y no en IPv4 (127.0.0.1)?
        if (!self::puertoVivo($puerto)) {
            $s = @stream_socket_client('tcp://[::1]:' . $puerto, $errno, $errstr, 1);
            if ($s) {
                fclose($s);
                $v6 = true;
            }
        }
        $pp = self::PUERTO_PUENTE;
        return 'netsh interface portproxy add ' . ($v6 ? 'v4tov6' : 'v4tov4') . ' listenaddress=0.0.0.0 listenport=' . $pp
            . ' connectaddress=' . ($v6 ? '::1' : '127.0.0.1') . ' connectport=' . $puerto . "\n"
            . 'netsh advfirewall firewall add rule name="SmartVenta ' . $pp . '" dir=in action=allow protocol=TCP localport=' . $pp . ' profile=any';
    }

    /** Ejecutable php (no httpd/apache si el sistema corre como módulo). */
    private static function binarioPhp(): ?string
    {
        $win = DIRECTORY_SEPARATOR === '\\';
        if (preg_match('#[\\\\/]php(\.exe)?$#i', PHP_BINARY) && is_file(PHP_BINARY)) {
            return PHP_BINARY;
        }
        $cand = rtrim(PHP_BINDIR, '/\\') . DIRECTORY_SEPARATOR . ($win ? 'php.exe' : 'php');
        return is_file($cand) ? $cand : null;
    }

    /**
     * Garantiza que haya un servidor PHP escuchando en 0.0.0.0 que sirva solo la API del celular
     * (api_publica.php). Reutiliza el anterior si sigue vivo y conserva su puerto para que el QR no cambie.
     * Devuelve el puerto, o null si no se pudo levantar.
     */
    public static function asegurarServidorApi(?string &$motivo = null): ?int
    {
        $f = self::archivoServidorApi();
        $est = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        $previo = (int) ($est['puerto'] ?? 0);
        if ($previo > 0 && self::puertoVivo($previo)) {
            return $previo;
        }

        $raiz   = dirname(__DIR__);
        $router = $raiz . DIRECTORY_SEPARATOR . 'api_publica.php';
        $php    = self::binarioPhp();
        if (!is_file($router)) {
            $motivo = 'Falta el archivo api_publica.php en la carpeta raíz del sistema (' . $raiz . ').';
            return null;
        }
        if (!$php) {
            $motivo = 'No se encontró el ejecutable de PHP para arrancar el acceso del celular.';
            return null;
        }
        $deshab = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (in_array('popen', $deshab, true) && in_array('exec', $deshab, true)) {
            $motivo = 'PHP tiene desactivadas las funciones popen/exec (disable_functions en php.ini).';
            return null;
        }
        $puerto = self::puertoLibre([$previo, 8765]);
        if ($puerto < 1) {
            $motivo = 'No se encontró un puerto libre.';
            return null;
        }

        $ini  = php_ini_loaded_file();
        $win  = DIRECTORY_SEPARATOR === '\\';
        $dir  = rtrim((string) (getenv('APP_DATA_DIR') ?: sys_get_temp_dir()), '/\\');
        $log  = $dir . DIRECTORY_SEPARATOR . 'smartventa_api_movil.log';
        $args = ($ini ? ' -c "' . $ini . '"' : '') . ' -S 0.0.0.0:' . $puerto . ' -t "' . $raiz . '" "' . $router . '"';

        $esperar = function () use ($puerto): bool {
            for ($i = 0; $i < 15; $i++) {   // hasta ~3 s
                usleep(200000);
                if (self::puertoVivo($puerto)) {
                    return true;
                }
            }
            return false;
        };

        if ($win) {
            // Intento 1: start /B
            @pclose(@popen('start "" /B "' . $php . '"' . $args . ' >> "' . $log . '" 2>&1', 'r'));
            $ok = $esperar();
            if (!$ok) {
                // Intento 2: lanzador VBScript oculto (no depende de la consola ni de start)
                $vbs = $dir . DIRECTORY_SEPARATOR . 'smartventa_api_movil.vbs';
                $linea = '"' . $php . '"' . $args;
                @file_put_contents($vbs, 'CreateObject("WScript.Shell").Run "' . str_replace('"', '""', $linea) . '", 0, False' . "\r\n");
                @pclose(@popen('wscript //B //Nologo "' . $vbs . '"', 'r'));
                $ok = $esperar();
            }
        } else {
            @exec('nohup ' . escapeshellarg($php) . str_replace('"', "'", $args) . ' >> ' . escapeshellarg($log) . ' 2>&1 &');
            $ok = $esperar();
        }

        if ($ok) {
            @file_put_contents($f, json_encode(['puerto' => $puerto, 'iniciado' => date('c')]));
            return $puerto;
        }
        $cola = is_file($log) ? trim(implode(' | ', array_slice(file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -3))) : '';
        $motivo = 'El servidor para el celular no arrancó. PHP: ' . $php . ' · puerto ' . $puerto
            . ($cola !== '' ? ' · Salida: ' . $cola : '') . ' · Registro: ' . $log;
        return null;
    }

    /**
     * Comprueba si este servidor atiende por la IP de la red (no solo por localhost). Abre una conexión TCP a
     * IP:puerto desde el propio equipo: si el servidor se arrancó con 127.0.0.1 / localhost, se rechaza.
     * true = escucha en la red · false = solo local · null = no se pudo determinar.
     * (No detecta el firewall de Windows: el tráfico del propio equipo no pasa por él.)
     */
    private static function escuchaEnRed(string $url): ?bool
    {
        $p = parse_url($url);
        $host = (string) ($p['host'] ?? '');
        if ($host === '' || !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return null;
        }
        $puerto = (int) ($p['port'] ?? (($p['scheme'] ?? 'http') === 'https' ? 443 : 80));
        $s = @stream_socket_client('tcp://' . $host . ':' . $puerto, $errno, $errstr, 1);
        if ($s) {
            fclose($s);
            return true;
        }
        self::$detalleRed = 'errno ' . $errno . ': ' . trim((string) $errstr);
        // 111 Linux · 10061 Windows = conexión rechazada (nadie atiende por esa IP); también se reconoce por el texto
        if ($errno === 111 || $errno === 10061 || preg_match('/refused|rechaz|denegad/i', (string) $errstr)) {
            return false;
        }
        return null;   // tiempo agotado u otro error: no se pudo comprobar
    }

    /** Detalle del último fallo al comprobar la conexión por la red (para mostrarlo en pantalla). */
    private static ?string $detalleRed = null;

    /**
     * Dirección completa que usará el celular: http://IP-DEL-EQUIPO:PUERTO/ruta/controllers/ApiController.php
     * La IP es la de la red real del equipo; el puerto, el protocolo y la ruta son los de esta misma petición.
     */
    private static function urlApi(string $ip, ?int $puertoApi = null): string
    {
        if ($puertoApi !== null && $ip !== '') {   // servidor aparte para el celular: ruta y puerto propios
            return 'http://' . $ip . ':' . $puertoApi . '/controllers/ApiController.php';
        }
        $https  = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $puerto = (int) ($_SERVER['SERVER_PORT'] ?? ($https ? 443 : 80));
        // Si el sistema se abrió por un puerto distinto al del servidor (puente/portproxy, Docker, proxy inverso),
        // el celular debe usar el puerto de la barra de direcciones, no el interno.
        if (preg_match('/:(\d{1,5})$/', (string) ($_SERVER['HTTP_HOST'] ?? ''), $m) && (int) $m[1] > 0) {
            $puerto = (int) $m[1];
        }
        if ($ip === '') {   // sin IP detectada: se usa el host con que se abrió el sistema
            $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
            $ip   = preg_replace('/:\d+$/', '', $host) ?: 'localhost';
        }
        $defecto = $https ? 443 : 80;
        $dir     = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/controllers/x.php'))), '/');
        return ($https ? 'https://' : 'http://') . $ip . ($puerto !== $defecto ? ':' . $puerto : '') . $dir . '/ApiController.php';
    }

    /** IP de la tarjeta de red por la que este equipo sale a su red/internet (ignora adaptadores virtuales). */
    private static function ipRutaPrincipal(): string
    {
        // Un "connect" UDP no envía nada: solo le pregunta al sistema qué IP usaría para llegar a esa dirección.
        foreach (['8.8.8.8', '192.0.2.1'] as $destino) {
            $s = @stream_socket_client('udp://' . $destino . ':53', $errno, $errstr, 1);
            if ($s) {
                $nombre = (string) stream_socket_get_name($s, false);
                fclose($s);
                $ip = preg_replace('/:\d+$/', '', $nombre);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $ip !== '0.0.0.0' && !str_starts_with($ip, '127.')) {
                    return $ip;
                }
            }
        }
        return '';
    }

    /**
     * IPv4 de este equipo, la más probable primero. Un equipo puede tener varias (Wi-Fi, cable, y adaptadores
     * virtuales de WSL / Hyper-V / Docker / VPN, que el celular NO puede alcanzar). Se prefieren 192.168.x.x y 10.x.x.x.
     */
    private static function ipsLocales(): array
    {
        $principal = self::ipRutaPrincipal();
        $cand = [$principal, $_SERVER['SERVER_ADDR'] ?? ''];
        $todas = @gethostbynamel((string) gethostname());
        if (is_array($todas)) {
            $cand = array_merge($cand, $todas);
        }
        $ips = [];
        foreach ($cand as $ip) {
            if (
                filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                && !str_starts_with($ip, '127.') && !str_starts_with($ip, '169.254.')
            ) {
                $ips[$ip] = true;
            }
        }
        $ips = array_keys($ips);
        $peso = function (string $ip): int {
            if (str_starts_with($ip, '192.168.')) return 0;   // casas y negocios
            if (str_starts_with($ip, '10.'))      return 1;
            return 2;                                          // 172.x (casi siempre virtual) y otras
        };
        usort($ips, fn($a, $b) => $peso($a) <=> $peso($b));
        // La IP por la que realmente sale el equipo a la red va primero, aunque sea 172.x o 10.x
        if ($principal !== '' && ($pos = array_search($principal, $ips, true)) !== false) {
            array_splice($ips, $pos, 1);
            array_unshift($ips, $principal);
        }
        return $ips;
    }

    public static function usuarios(): array
    {
        return self::pdo()->query(
            'SELECT u.IdUsuario, u.Usuario, u.NombreCompleto, r.Nombre AS Rol
               FROM Usuario u JOIN NivelUsuario r ON r.IdNivelUsuario = u.IdNivelUsuario
              WHERE u.Estado = 1 ORDER BY u.Usuario'
        )->fetchAll();
    }

    public static function dispositivos(): array
    {
        $sql = "SELECT d.IdDispositivo, d.Nombre, d.IdUsuario, u.Usuario, d.PuedeComprar, d.PuedeAjustar, %s
                    d.Estado, d.UltimoAcceso, d.UltimaIP, d.date_create, d.date_delete, d.reason_delete,
                    (SELECT COUNT(*) FROM AppBitacora b WHERE b.IdDispositivo = d.IdDispositivo) AS Operaciones
               FROM DispositivoApp d JOIN Usuario u ON u.IdUsuario = d.IdUsuario
              ORDER BY d.Estado DESC, d.Nombre";
        try {
            return self::pdo()->query(sprintf($sql, 'd.PuedeReportes,'))->fetchAll();
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S22') {   // falta la columna: no se ejecutó la versión nueva de app_movil.sql
                throw $e;
            }
            return self::pdo()->query(sprintf($sql, '0 AS PuedeReportes,'))->fetchAll();
        }
    }

    public static function bitacora(int $idDispositivo, int $limite = 200): array
    {
        $sql = "SELECT b.IdBitacora, b.Fecha, b.Accion, b.Detalle, b.IdReferencia, b.IP,
                       d.IdDispositivo, d.Nombre AS Dispositivo
                  FROM AppBitacora b JOIN DispositivoApp d ON d.IdDispositivo = b.IdDispositivo"
            . ($idDispositivo > 0 ? ' WHERE b.IdDispositivo = :id' : '')
            . ' ORDER BY b.IdBitacora DESC LIMIT ' . max(1, min(500, $limite));
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($idDispositivo > 0 ? [':id' => $idDispositivo] : []);
        return $stmt->fetchAll();
    }

    /* ---------------------------- escritura ---------------------------- */

    public static function habilitar(bool $si, int $idUsuario): void
    {
        $stmt = self::pdo()->prepare('UPDATE AppMovilConfig SET Habilitada = :h, user_modify = :u, date_modify = NOW() WHERE IdConfig = 1');
        $stmt->execute([':h' => $si ? 1 : 0, ':u' => $idUsuario]);
    }

    private static function validarDatos(string $nombre, int $idOperador): string
    {
        $nombre = trim($nombre);
        if ($nombre === '' || self::largo($nombre) > 80) {
            throw new InvalidArgumentException('Escriba el nombre del dispositivo (máx. 80 caracteres).');
        }
        $stmt = self::pdo()->prepare('SELECT 1 FROM Usuario WHERE IdUsuario = :id AND Estado = 1');
        $stmt->execute([':id' => $idOperador]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('El usuario seleccionado no existe o está inactivo.');
        }
        return $nombre;
    }

    private static function faltaColumna(PDOException $e): never
    {
        if ($e->getCode() === '42S22') {
            throw new InvalidArgumentException('Falta actualizar la base de datos: ejecute la versión nueva de app_movil.sql (agrega la columna PuedeReportes).');
        }
        throw $e;
    }

    /** Crea el dispositivo y devuelve el token (única vez que se ve). */
    public static function crear(string $nombre, int $idOperador, bool $comprar, bool $ajustar, bool $reportes, int $idAdmin): array
    {
        $nombre = self::validarDatos($nombre, $idOperador);
        $token  = self::nuevoToken();
        $pdo    = self::pdo();
        $stmt   = $pdo->prepare(
            'INSERT INTO DispositivoApp (Nombre, TokenHash, IdUsuario, PuedeComprar, PuedeAjustar, PuedeReportes, user_create)
             VALUES (:n, :h, :u, :c, :a, :r, :adm)'
        );
        try {
            $stmt->execute([
                ':n' => $nombre,
                ':h' => self::huella($token),
                ':u' => $idOperador,
                ':c' => $comprar ? 1 : 0,
                ':a' => $ajustar ? 1 : 0,
                ':r' => $reportes ? 1 : 0,
                ':adm' => $idAdmin
            ]);
        } catch (PDOException $e) {
            self::faltaColumna($e);
        }
        return ['IdDispositivo' => (int) $pdo->lastInsertId(), 'Nombre' => $nombre, 'Token' => $token];
    }

    public static function actualizar(int $id, string $nombre, int $idOperador, bool $comprar, bool $ajustar, bool $reportes, int $idAdmin): void
    {
        $nombre = self::validarDatos($nombre, $idOperador);
        $stmt = self::pdo()->prepare(
            'UPDATE DispositivoApp SET Nombre = :n, IdUsuario = :u, PuedeComprar = :c, PuedeAjustar = :a, PuedeReportes = :r, user_modify = :adm
              WHERE IdDispositivo = :id AND Estado = 1'
        );
        try {
            $stmt->execute([
                ':n' => $nombre,
                ':u' => $idOperador,
                ':c' => $comprar ? 1 : 0,
                ':a' => $ajustar ? 1 : 0,
                ':r' => $reportes ? 1 : 0,
                ':adm' => $idAdmin,
                ':id' => $id
            ]);
        } catch (PDOException $e) {
            self::faltaColumna($e);
        }
        if ($stmt->rowCount() === 0 && !self::existeActivo($id)) {
            throw new InvalidArgumentException('El dispositivo no existe o ya fue revocado.');
        }
    }

    /** Token nuevo (celular reinstalado o token expuesto): el anterior deja de servir al instante. */
    public static function regenerar(int $id, int $idAdmin): array
    {
        if (!self::existeActivo($id)) {
            throw new InvalidArgumentException('El dispositivo no existe o ya fue revocado.');
        }
        $token = self::nuevoToken();
        $stmt  = self::pdo()->prepare('UPDATE DispositivoApp SET TokenHash = :h, user_modify = :adm WHERE IdDispositivo = :id AND Estado = 1');
        $stmt->execute([':h' => self::huella($token), ':adm' => $idAdmin, ':id' => $id]);
        $n = self::pdo()->prepare('SELECT Nombre FROM DispositivoApp WHERE IdDispositivo = :id');
        $n->execute([':id' => $id]);
        return ['IdDispositivo' => $id, 'Nombre' => (string) $n->fetchColumn(), 'Token' => $token];
    }

    public static function revocar(int $id, string $motivo, int $idAdmin): void
    {
        $motivo = trim($motivo);
        if ($motivo === '' || self::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo (máx. 250 caracteres).');
        }
        $stmt = self::pdo()->prepare(
            'UPDATE DispositivoApp SET Estado = 0, reason_delete = :m, user_delete = :u, date_delete = NOW()
              WHERE IdDispositivo = :id AND Estado = 1'
        );
        $stmt->execute([':m' => $motivo, ':u' => $idAdmin, ':id' => $id]);
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('El dispositivo no existe o ya fue revocado.');
        }
    }

    private static function existeActivo(int $id): bool
    {
        $stmt = self::pdo()->prepare('SELECT 1 FROM DispositivoApp WHERE IdDispositivo = :id AND Estado = 1');
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }
}
