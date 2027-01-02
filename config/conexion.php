<?php
// Zona horaria de Honduras (UTC-6, sin horario de verano) para PHP
date_default_timezone_set('America/Tegucigalpa');

class Conexion
{

    private static $host = "localhost";
    private static $db   = "pos_smartventa";
    private static $user = "root";
    private static $pass = "";
    private static $port = 3306;

    private static $conexion = null;

    /**
     * Archivo con los datos del servidor cuando ESTA PC es una caja secundaria (multicaja).
     * Lo crea conectar_servidor.php. Si no existe, el sistema usa su propia base en localhost.
     */
    public static function archivoServidor(): string
    {
        return rtrim((string) (getenv('APP_DATA_DIR') ?: __DIR__), '/\\') . DIRECTORY_SEPARATOR . 'servidor.json';
    }

    /** Datos del servidor de la red, o null si esta PC es el servidor (usa localhost). */
    public static function servidorRemoto(): ?array
    {
        $f = self::archivoServidor();
        if (!is_file($f)) {
            return null;
        }
        $c = json_decode((string) @file_get_contents($f), true);
        return (is_array($c) && !empty($c['host']) && !empty($c['user'])) ? $c : null;
    }

    public static function conectar()
    {
        if (self::$conexion == null) {
            try {
                $r = self::servidorRemoto();
                $host = $r['host'] ?? self::$host;
                $port = (int) ($r['port'] ?? self::$port);
                $db   = $r['db'] ?? self::$db;
                $user = $r['user'] ?? self::$user;
                $pass = $r['pass'] ?? self::$pass;
                $opc  = $r ? [PDO::ATTR_TIMEOUT => 5] : []; // en red, no esperar indefinidamente
                self::$conexion = new PDO("mysql:host=" . $host . ";port=" . $port . ";dbname=" . $db, $user, $pass, $opc);
                self::$conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                // Zona horaria de Honduras para MySQL: NOW() y CURDATE() de los procedimientos
                self::$conexion->exec("SET time_zone = '-06:00'");
                // Bitácora: los triggers leen quién hace el cambio y desde qué equipo
                $uid = (int) ($_SESSION['IdUsuario'] ?? 0);
                self::$conexion->exec('SET @app_usuario = ' . ($uid > 0 ? $uid : 'NULL') . ', @app_ip = ' . self::$conexion->quote(substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)));
            } catch (PDOException $e) {
                // Caja secundaria (multicaja): permite indicar el servidor al que se debe conectar
                $enlace = '<br><br><a href="/conectar_servidor.php">Configurar la conexión con el servidor (multicaja)</a>';
                die("Error de conexión: " . $e->getMessage() . $enlace);
            }
        }
        return self::$conexion;
    }
}
