<?php

/**
 * Cotización en tamaño carta.
 *   /reports/cotizacion.php?id=15            → vista previa con botón Imprimir
 *   /reports/cotizacion.php?id=15&auto=1     → imprime de inmediato (lo usan Ventas y el módulo Cotizaciones)
 */
session_start();
require_once __DIR__ . '/../models/CotizacionModel.php';

header('Content-Type: text/html; charset=utf-8');

if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
    http_response_code(401);
    exit('Sesión no iniciada.');
}

$e     = fn($s) => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
$n2    = fn($x) => number_format((float) $x, 2, '.', ',');
$money = fn($x) => 'L ' . ((float) $x < 0 ? '-' : '') . $n2(abs((float) $x));
$qty   = fn($x) => rtrim(rtrim(number_format((float) $x, 3, '.', ''), '0'), '.');
$fecha = fn($s) => $s ? implode('/', array_reverse(explode('-', substr((string) $s, 0, 10)))) : '—';

$id = (int) ($_GET['id'] ?? 0);
try {
    $r = $id > 0 ? CotizacionModel::obtener($id) : null;
} catch (Throwable $ex) {
    error_log('[reports/cotizacion] ' . $ex->getMessage());
    $r = null;
}
if (!$r) {
    http_response_code(404);
    exit('Cotización no encontrada.');
}

$c    = $r['cotizacion'];
$n    = $r['negocio'] ?? [];
$auto = ($_GET['auto'] ?? '') === '1';
$sub1 = implode(' · ', array_filter([!empty($n['RTN']) ? 'RTN ' . $n['RTN'] : '', $n['Telefono'] ?? '', $n['Correo'] ?? '']));
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title><?= $e($c['NoCotizacion']) ?></title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #222;
            margin: 28px;
            font-size: 12px
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 12px
        }

        h1 {
            font-size: 20px;
            margin: 0
        }

        .sub {
            color: #555;
            margin-top: 3px
        }

        h2 {
            font-size: 18px;
            margin: 0;
            text-align: right
        }

        .meta {
            color: #444;
            text-align: right;
            margin-top: 3px
        }

        .box {
            border: 1px solid #bbb;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 12px
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th,
        td {
            border-bottom: 1px solid #ccc;
            padding: 5px 6px;
            text-align: left
        }

        th {
            background: #eee;
            border-top: 1px solid #999;
            border-bottom: 1px solid #999
        }

        .r {
            text-align: right
        }

        .tot {
            width: 260px;
            margin-left: auto;
            margin-top: 10px
        }

        .tot td {
            border: 0;
            padding: 3px 6px
        }

        .tot .g td {
            font-size: 15px;
            font-weight: bold;
            border-top: 2px solid #333
        }

        .pie {
            margin-top: 26px;
            color: #555;
            font-size: 11px;
            border-top: 1px solid #ccc;
            padding-top: 8px
        }

        .anul {
            color: #c00;
            font-weight: bold;
            font-size: 16px;
            text-align: center;
            margin: 6px 0
        }

        tr {
            page-break-inside: avoid
        }

        thead {
            display: table-header-group
        }

        .barra {
            text-align: center;
            margin-bottom: 14px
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

    <div class="top">
        <div>
            <h1><?= $e($n['Nombre'] ?? '') ?></h1>
            <div class="sub"><?= $e($sub1) ?></div>
            <div class="sub"><?= $e($n['Direccion'] ?? '') ?></div>
        </div>
        <div>
            <h2>COTIZACIÓN</h2>
            <div class="meta"><strong><?= $e($c['NoCotizacion']) ?></strong></div>
            <div class="meta">Fecha: <?= $e($fecha($c['Fecha'])) ?></div>
            <div class="meta">Válida hasta: <strong><?= $e($fecha($c['ValidaHasta'])) ?></strong></div>
        </div>
    </div>

    <?php if ($c['Estado'] === 'Anulada'): ?><div class="anul">COTIZACIÓN ANULADA</div><?php endif; ?>

    <div class="box">
        <strong>Cliente:</strong> <?= $e($c['ClienteNombre']) ?>
        <?= (!empty($c['ClienteIdentificacion']) && (int) $c['IdCliente'] !== 1) ? ' · ID ' . $e($c['ClienteIdentificacion']) : '' ?>
        <?= !empty($c['ClienteTelefono']) ? ' · Tel. ' . $e($c['ClienteTelefono']) : '' ?>
        <br><span style="color:#555">Atendió: <?= $e($c['Vendedor']) ?><?= (int) ($c['EsMayorista'] ?? 0) ? ' · Precios de mayorista' : '' ?></span>
    </div>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Descripción</th>
                <th>Unidad</th>
                <th class="r">Cantidad</th>
                <th class="r">Precio</th>
                <th class="r">Importe</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($r['detalle'] as $l): ?>
                <tr>
                    <td><?= $e($l['Codigo']) ?></td>
                    <td><?= $e($l['Nombre']) ?></td>
                    <td><?= $e($l['Unidad']) ?></td>
                    <td class="r"><?= $e($qty($l['Cantidad'])) ?></td>
                    <td class="r"><?= $n2($l['PrecioUnitario']) ?></td>
                    <td class="r"><?= $n2($l['Subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="tot">
        <tr>
            <td>Subtotal</td>
            <td class="r"><?= $money($c['Subtotal']) ?></td>
        </tr>
        <tr>
            <td>ISV</td>
            <td class="r"><?= $money($c['Impuesto']) ?></td>
        </tr>
        <tr class="g">
            <td>TOTAL</td>
            <td class="r"><?= $money($c['Total']) ?></td>
        </tr>
    </table>

    <?php if (!empty($c['Observacion'])): ?>
        <div class="box" style="margin-top:14px"><strong>Observaciones:</strong> <?= $e($c['Observacion']) ?></div>
    <?php endif; ?>

    <div class="pie">Cotización válida hasta el <?= $e($fecha($c['ValidaHasta'])) ?>. Precios y existencias sujetos a cambio sin previo aviso. Este documento no es una factura.</div>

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