<?php

/**
 * Reporte de cierre de caja (tamaño carta).
 *   /reports/cierre.php?id=12            → vista previa con botón Imprimir
 *   /reports/cierre.php?id=12&auto=1     → imprime de inmediato (lo usa el módulo Cerrar caja)
 * El cajero solo ve sus propias cajas; Administrador y Jefe pueden ver las de todos.
 */
session_start();
require_once __DIR__ . '/../models/CajaModel.php';
require_once __DIR__ . '/../models/ConfiguracionModel.php';

header('Content-Type: text/html; charset=utf-8');

$idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
if ($idUsuario <= 0) {
    http_response_code(401);
    exit('Sesión no iniciada.');
}

$e     = fn($s) => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
$money = fn($x) => 'L ' . number_format((float) $x, 2, '.', ',');
$fh    = function ($s) {
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/', (string) $s, $m)
        ? "$m[3]/$m[2]/$m[1] $m[4]:$m[5]" : (string) $s;
};

$id = (int) ($_GET['id'] ?? 0);
$r  = null;
try {
    if ($id > 0) {
        $r = CajaModel::reporte($id, $idUsuario); // solo si la caja es del usuario
        if (!$r && in_array($_SESSION['rol'] ?? '', ['Administrador', 'Jefe'], true)) {
            $caja = CajaModel::resumen($id);
            if ($caja) {
                $cfg = ConfiguracionModel::obtener();
                $r = [
                    'caja'     => $caja,
                    'desglose' => CajaModel::desglose($id),
                    'negocio'  => ['Nombre' => $cfg['Nombre'] ?? '', 'RTN' => $cfg['RTN'] ?? ''],
                ];
            }
        }
    }
} catch (Throwable $ex) {
    error_log('[reports/cierre] ' . $ex->getMessage());
}
if (!$r) {
    http_response_code(404);
    exit('Reporte de caja no encontrado.');
}

$c = $r['caja'];
$n = $r['negocio'] ?? [];

// Suma del desglose por forma de pago: efectivo / otros métodos
$porMetodo = function (array $desglose, string $origen): array {
    $ef = 0.0;
    $otros = [];
    foreach ($desglose as $d) {
        if ($d['Origen'] !== $origen) {
            continue;
        }
        if ($d['Metodo'] === 'Efectivo') {
            $ef += (float) $d['Total'];
        } else {
            $otros[] = ['metodo' => $d['Metodo'], 'total' => (float) $d['Total']];
        }
    }
    return ['ef' => $ef, 'otros' => $otros];
};
$v  = $porMetodo($r['desglose'], 'Venta');
$a  = $porMetodo($r['desglose'], 'Abono');
$dv = $porMetodo($r['desglose'], 'Devolucion');
$pp = $porMetodo($r['desglose'], 'PagoProveedor');

// [texto, monto, signo]
$L = [
    ['Apertura de caja', (float) $c['Apertura'], 1],
    ['Ventas en efectivo', $v['ef'], 1],
    ['Abonos de crédito en efectivo', $a['ef'], 1],
    ['Ingresos manuales', (float) $c['Ingresos'], 1],
    ['Compras pagadas de caja', (float) $c['Compras'], -1],
    ['Gastos', (float) $c['Gastos'], -1],
    ['Devoluciones en efectivo', (float) ($c['Devoluciones'] ?? 0), -1],
    ['Pagos a proveedores en efectivo', (float) ($c['PagosProveedor'] ?? 0), -1],
];
$info = [];
foreach ([['Ventas con ', $v], ['Abonos con ', $a], ['Devoluciones con ', $dv], ['Pagos a proveedores con ', $pp]] as [$txt, $g]) {
    foreach ($g['otros'] as $o) {
        $info[] = [$txt . strtr(strtolower($o['metodo']), ['Á' => 'á', 'É' => 'é', 'Í' => 'í', 'Ó' => 'ó', 'Ú' => 'ú', 'Ñ' => 'ñ', 'Ü' => 'ü']), $o['total']];
    }
}

$esperado = (float) $c['Efectivo'];
$contado  = (float) $c['Cierre'];
$dif      = round($contado - $esperado, 2);
$cerrada  = $c['Estado'] === 'Cerrada';
$auto     = ($_GET['auto'] ?? '') === '1';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Cierre de caja #<?= (int) $c['IdCaja'] ?></title>
    <style>
        @page {
            size: letter;
            margin: 15mm
        }

        body {
            font: 13px/1.45 Arial, sans-serif;
            color: #000;
            max-width: 520px;
            margin: 0 auto
        }

        .rep-enc {
            text-align: center;
            font-size: 15px;
            margin-bottom: 8px
        }

        h2 {
            text-align: center;
            font-size: 16px;
            margin: 0 0 10px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0
        }

        td {
            padding: 4px 6px;
            border-bottom: 1px solid #ccc
        }

        .r {
            text-align: right
        }

        .tot td {
            font-weight: bold;
            border-top: 1px solid #000
        }

        .rep-sub {
            margin-top: 12px;
            font-weight: bold
        }

        .rep-firmas {
            margin-top: 60px
        }

        .rep-firmas td {
            border: 0;
            border-top: 1px solid #000;
            text-align: center;
            width: 50%
        }

        .rep-firmas td+td {
            border-left: 30px solid #fff
        }

        .barra {
            text-align: center;
            margin: 10px 0
        }

        .barra button {
            padding: 8px 18px;
            font-size: 14px;
            cursor: pointer
        }

        @media print {
            .barra {
                display: none
            }
        }
    </style>
</head>

<body>
    <?php if (!$auto): ?>
        <div class="barra"><button type="button" onclick="window.print()">Imprimir</button></div>
    <?php endif; ?>

    <h2>CIERRE DE CAJA</h2>
    <div class="rep-enc"><strong><?= $e($n['Nombre'] ?? '') ?></strong><?= !empty($n['RTN']) ? ' · RTN ' . $e($n['RTN']) : '' ?></div>

    <table>
        <tr>
            <td>Caja</td>
            <td>#<?= (int) $c['IdCaja'] ?> · <?= $e($c['Estado']) ?></td>
        </tr>
        <tr>
            <td>Cajero</td>
            <td><?= $e($c['Cajero']) ?> · Turno <?= $e($c['Turno']) ?></td>
        </tr>
        <tr>
            <td>Apertura</td>
            <td><?= $e($fh($c['FechaApertura'])) ?></td>
        </tr>
        <tr>
            <td>Cierre</td>
            <td><?= $cerrada ? $e($fh($c['FechaCierre'])) : '—' ?></td>
        </tr>
    </table>

    <table>
        <?php foreach ($L as $x): ?>
            <tr>
                <td><?= $x[2] < 0 ? '−' : '+' ?> <?= $e($x[0]) ?></td>
                <td class="r"><?= $money($x[1]) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr class="tot">
            <td>= Efectivo esperado</td>
            <td class="r"><?= $money($esperado) ?></td>
        </tr>
        <tr class="tot">
            <td>Efectivo contado</td>
            <td class="r"><?= $cerrada ? $money($contado) : '—' ?></td>
        </tr>
        <tr class="tot">
            <td>Diferencia</td>
            <td class="r"><?= $cerrada ? ($dif == 0 ? 'Cuadra' : ($dif < 0 ? 'Faltan ' : 'Sobran ') . $money(abs($dif))) : '—' ?></td>
        </tr>
    </table>

    <?php if ($info): ?>
        <div class="rep-sub">Cobrado que no es efectivo (no se cuenta en la gaveta)</div>
        <table>
            <?php foreach ($info as $x): ?>
                <tr>
                    <td><?= $e($x[0]) ?></td>
                    <td class="r"><?= $money($x[1]) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <table class="rep-firmas">
        <tr>
            <td>Cajero</td>
            <td>Supervisor</td>
        </tr>
    </table>

    <?php if ($auto): ?>
        <script>
            window.onload = function() {
                window.focus();
                window.print();
            };
        </script>
    <?php endif; ?>
</body>

</html>