<?php
// Conecta ESTA PC a la base de datos de otra PC (caja secundaria / multicaja).
// Solo se puede abrir desde esta misma PC. Guarda los datos en servidor.json (ver Conexion::archivoServidor()).
require_once __DIR__ . '/config/conexion.php';

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Esta pantalla solo se puede abrir desde esta misma PC.');
}

$h   = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$msg = '';
$ok  = false;
$actual = Conexion::servidorRemoto();
$v = [
    'host' => $actual['host'] ?? '',
    'port' => $actual['port'] ?? 3306,
    'db'   => $actual['db'] ?? 'pos_smartventa',
    'user' => $actual['user'] ?? 'smartventa_red',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // el formulario debe venir de esta misma página
    $origen = parse_url((string) ($_SERVER['HTTP_ORIGIN'] ?? ''), PHP_URL_HOST);
    $propio = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($origen && $origen !== $propio) {
        http_response_code(403);
        exit('Solicitud no permitida.');
    }
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'quitar') {
        @unlink(Conexion::archivoServidor());
        $actual = null;
        $ok  = true;
        $msg = 'Listo: esta PC vuelve a usar su propia base de datos (localhost).';
    } else {
        $v = [
            'host' => trim((string) ($_POST['host'] ?? '')),
            'port' => (int) ($_POST['port'] ?? 3306),
            'db'   => trim((string) ($_POST['db'] ?? '')),
            'user' => trim((string) ($_POST['user'] ?? '')),
        ];
        $pass = (string) ($_POST['pass'] ?? '');
        if (!preg_match('/^[A-Za-z0-9.\-]{1,100}$/', $v['host'])) {
            $msg = 'Escriba la IP o el nombre del servidor (por ejemplo 192.168.1.7).';
        } elseif ($v['port'] < 1 || $v['port'] > 65535) {
            $msg = 'El puerto no es válido (normalmente 3306).';
        } elseif (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $v['db'])) {
            $msg = 'El nombre de la base de datos no es válido.';
        } elseif ($v['user'] === '' || strlen($v['user']) > 64) {
            $msg = 'Escriba el usuario.';
        } else {
            try {
                $pdo = new PDO(
                    'mysql:host=' . $v['host'] . ';port=' . $v['port'] . ';dbname=' . $v['db'],
                    $v['user'],
                    $pass,
                    [PDO::ATTR_TIMEOUT => 5, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $pdo->query('SELECT COUNT(*) FROM Usuario')->fetchColumn();
                $datos = ['host' => $v['host'], 'port' => $v['port'], 'db' => $v['db'], 'user' => $v['user'], 'pass' => $pass];
                $f = Conexion::archivoServidor();
                if (@file_put_contents($f, json_encode($datos, JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
                    $msg = 'La conexión funciona, pero no se pudo guardar en: ' . $f;
                } else {
                    $ok = true;
                    $actual = $datos;
                    $msg = 'Conexión correcta. Esta PC ya usa la base de datos de ' . $v['host'] . '. Reinicie el sistema si ya estaba abierto.';
                }
            } catch (PDOException $e) {
                $c = (int) $e->getCode();
                $msg = match (true) {
                    $c === 1045 => 'El servidor rechazó el usuario o la contraseña (o ese usuario no tiene permiso desde esta PC).',
                    $c === 1049 => 'El servidor no tiene una base de datos con ese nombre.',
                    $c === 2002 => 'No se pudo llegar al servidor. Revise la IP, que el servidor esté encendido, el firewall (puerto ' . $v['port'] . ') y que MySQL acepte conexiones de la red.',
                    default     => 'No se pudo conectar: ' . $e->getMessage(),
                };
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Conectar con el servidor</title>
    <style>
        body {
            font-family: system-ui, Segoe UI, Roboto, sans-serif;
            background: #f1f3f5;
            margin: 0;
            color: #212529;
        }

        .box {
            max-width: 460px;
            margin: 40px auto;
            background: #fff;
            border-radius: 10px;
            padding: 24px 28px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }

        h1 {
            font-size: 20px;
            margin: 0 0 6px;
        }

        p.s {
            color: #6c757d;
            margin: 0 0 16px;
            font-size: 14px;
        }

        label {
            display: block;
            font-size: 13px;
            color: #495057;
            margin: 12px 0 4px;
        }

        input[type=text],
        input[type=password],
        input[type=number] {
            width: 100%;
            box-sizing: border-box;
            padding: 9px 10px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 15px;
        }

        .fila {
            display: flex;
            gap: 10px;
        }

        .fila>div {
            flex: 1;
        }

        button {
            margin-top: 18px;
            padding: 10px 16px;
            border: 0;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
        }

        .p {
            background: #1b6ec2;
            color: #fff;
        }

        .s2 {
            background: #e9ecef;
            color: #212529;
        }

        .m {
            padding: 10px 12px;
            border-radius: 6px;
            margin: 0 0 14px;
            font-size: 14px;
        }

        .ok {
            background: #d1e7dd;
            color: #0f5132;
        }

        .er {
            background: #f8d7da;
            color: #842029;
        }

        .in {
            background: #e7f1ff;
            color: #084298;
        }

        a {
            color: #1b6ec2;
        }
    </style>
</head>

<body>
    <div class="box">
        <h1>Conectar con el servidor</h1>
        <p class="s">Use esta pantalla en una PC que será una <strong>caja secundaria</strong>: usará la base de datos de la PC principal.</p>

        <?php if ($msg !== ''): ?><div class="m <?= $ok ? 'ok' : 'er' ?>"><?= $h($msg) ?></div><?php endif; ?>
        <div class="m in">
            <?= $actual ? 'Esta PC usa la base de datos de <strong>' . $h($actual['host']) . ':' . $h($actual['port'] ?? 3306) . '</strong>.'
                : 'Esta PC usa su <strong>propia</strong> base de datos (localhost).' ?>
        </div>

        <form method="post" autocomplete="off">
            <input type="hidden" name="accion" value="guardar">
            <label>IP del servidor (la PC principal)</label>
            <input type="text" name="host" value="<?= $h($v['host']) ?>" placeholder="192.168.1.7" required>
            <div class="fila">
                <div><label>Puerto</label><input type="number" name="port" value="<?= $h($v['port']) ?>" min="1" max="65535"></div>
                <div><label>Base de datos</label><input type="text" name="db" value="<?= $h($v['db']) ?>"></div>
            </div>
            <label>Usuario</label>
            <input type="text" name="user" value="<?= $h($v['user']) ?>" required>
            <label>Contraseña</label>
            <input type="password" name="pass" value="" placeholder="La que muestra el módulo Multicaja en la PC principal">
            <button class="p" type="submit">Probar y guardar</button>
        </form>

        <?php if ($actual): ?>
            <form method="post" style="margin-top:6px">
                <input type="hidden" name="accion" value="quitar">
                <button class="s2" type="submit">Volver a usar la base de esta PC</button>
            </form>
        <?php endif; ?>
        <p class="s" style="margin-top:18px"><a href="/">Ir al sistema</a></p>
    </div>
</body>

</html>