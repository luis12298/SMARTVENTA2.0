<?php

/**
 * Ticket de factura (80 mm).
 *   /reports/factura.php?id=123            → vista previa con botón Imprimir
 *   /reports/factura.php?id=123&auto=1     → imprime de inmediato (lo usa el módulo de ventas)
 *   /reports/factura.php?id=123&auto=1&copia=1 → igual, con la leyenda "Copia de la factura" (módulo Facturas)
 */
session_start();
require_once __DIR__ . '/../models/VentaModel.php';

header('Content-Type: text/html; charset=utf-8');

if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
    http_response_code(401);
    exit('Sesión no iniciada.');
}

$e  = fn($s) => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
$n2 = fn($x) => number_format((float) $x, 2, '.', ',');
$qty = fn($x) => rtrim(rtrim(number_format((float) $x, 3, '.', ''), '0'), '.');
$fh = function ($s) {
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/', (string) $s, $m)
        ? "$m[3]/$m[2]/$m[1] $m[4]:$m[5]" : (string) $s;
};

$id = (int) ($_GET['id'] ?? 0);
try {
    $d = $id > 0 ? VentaModel::obtener($id) : null;
} catch (Throwable $ex) {
    error_log('[reports/factura] ' . $ex->getMessage());
    $d = null;
}
if (!$d) {
    http_response_code(404);
    exit('Factura no encontrada.');
}

$f        = $d['factura'];
$neg      = $d['negocio'] ?? [];
$auto     = ($_GET['auto'] ?? '') === '1';
$copia    = ($_GET['copia'] ?? '') === '1';
$anulada  = ($f['Estado'] ?? '') === 'Anulada';
$credito  = $f['TipoVenta'] === 'Credito';
$efectivo = !$credito && $f['MetodoPago'] === 'Efectivo';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Factura <?= $e($f['NoFactura']) ?></title>
    <style>
        @page {
            size: 80mm auto;
            margin: 4mm
        }

        body {
            font: 12px/1.35 monospace;
            width: 72mm;
            margin: 0 auto;
            color: #000
        }

        h1 {
            font-size: 14px;
            text-align: center;
            margin: 0
        }

        .c {
            text-align: center
        }

        .r {
            text-align: right
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        hr {
            border: 0;
            border-top: 1px dashed #000;
            margin: 5px 0
        }

        .anulada {
            border: 2px solid #000;
            text-align: center;
            font-weight: bold;
            font-size: 16px;
            margin: 6px 0;
            padding: 2px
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

    <h1><?= $e($neg['Nombre'] ?? '') ?></h1>
    <div class="c">
        <?= !empty($neg['RTN']) ? 'RTN: ' . $e($neg['RTN']) . '<br>' : '' ?><?= $e($neg['Direccion'] ?? '') ?><?= !empty($neg['Telefono']) ? '<br>Tel: ' . $e($neg['Telefono']) : '' ?>
    </div>
    <?php if (!empty($neg['CAI'])): ?><div class="c">CAI: <?= $e($neg['CAI']) ?></div><?php endif; ?>
    <hr>
    <div>
        Factura: <b><?= $e($f['NoFactura']) ?></b><br>
        Fecha: <?= $e($fh($f['Fecha'])) ?><br>
        Cliente: <?= $e($f['ClienteNombre'] ?: 'Consumidor final') ?>
        <?= !empty($f['ClienteIdentificacion']) ? '<br>ID: ' . $e($f['ClienteIdentificacion']) : '' ?><br>
        Cajero: <?= $e($f['Cajero']) ?>
    </div>
    <?php if ($anulada): ?><div class="anulada">*** ANULADA ***</div><?php endif; ?>
    <hr>
    <table>
        <?php foreach ($d['detalle'] as $x): ?>
            <tr>
                <td colspan="3"><?= $e($x['Producto']) ?><?= !empty($x['Presentacion']) ? ' (' . $e($x['Presentacion']) . ')' : '' ?></td>
            </tr>
            <tr>
                <td><?= $e($qty($x['Cantidad'])) ?> x <?= $n2($x['PrecioUnitario']) ?></td>
                <td class="r"><?= (float) $x['Impuesto'] > 0 ? 'ISV ' . $n2($x['Impuesto']) : '' ?></td>
                <td class="r"><?= $n2((float) $x['Subtotal'] + (float) ($x['Descuento'] ?? 0)) ?></td>
            </tr>
            <?php if ((float) $x['Descuento'] > 0): ?>
                <tr>
                    <td colspan="2">&nbsp;&nbsp;Descuento</td>
                    <td class="r">-<?= $n2($x['Descuento']) ?></td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </table>
    <hr>
    <table>
        <tr>
            <td>Subtotal</td>
            <td class="r"><?= $n2($f['Subtotal']) ?></td>
        </tr>
        <?php if ((float) $f['Descuento'] > 0): ?>
            <tr>
                <td>Descuento</td>
                <td class="r">-<?= $n2($f['Descuento']) ?></td>
            </tr>
        <?php endif; ?>
        <tr>
            <td>ISV</td>
            <td class="r"><?= $n2($f['Impuesto']) ?></td>
        </tr>
        <tr>
            <td><b>TOTAL</b></td>
            <td class="r"><b><?= $n2($f['Total']) ?></b></td>
        </tr>
        <tr>
            <td>Pago</td>
            <td class="r"><?= $credito ? 'Crédito' : $e($f['MetodoPago']) ?></td>
        </tr>
        <?php foreach (($d['pagos'] ?? []) as $pg): ?>
            <tr>
                <td>&nbsp;&nbsp;<?= $e($pg['Metodo']) ?></td>
                <td class="r"><?= $n2($pg['Monto']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$credito && $f['MetodoPago'] === 'Mixto' && (float) $f['Cambio'] > 0): ?>
            <tr>
                <td>Recibido</td>
                <td class="r"><?= $n2($f['MontoRecibido']) ?></td>
            </tr>
            <tr>
                <td>Cambio</td>
                <td class="r"><?= $n2($f['Cambio']) ?></td>
            </tr>
        <?php endif; ?>
        <?php if ($efectivo): ?>
            <tr>
                <td>Recibido</td>
                <td class="r"><?= $n2($f['MontoRecibido']) ?></td>
            </tr>
            <tr>
                <td>Cambio</td>
                <td class="r"><?= $n2($f['Cambio']) ?></td>
            </tr>
        <?php endif; ?>
    </table>
    <hr>
    <div class="c"><?= $copia ? 'Copia de la factura<br>' : '' ?>¡Gracias por su compra!</div>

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