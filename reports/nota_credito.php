<?php

/**
 * Nota de crédito (ticket 80 mm).
 *   /reports/nota_credito.php?id=5            → vista previa con botón Imprimir
 *   /reports/nota_credito.php?id=5&auto=1     → imprime de inmediato (lo usa el módulo Devoluciones)
 */
session_start();
require_once __DIR__ . '/../models/NotaCreditoModel.php';

header('Content-Type: text/html; charset=utf-8');

if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
    http_response_code(401);
    exit('Sesión no iniciada.');
}

$e   = fn($s) => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
$n2  = fn($x) => number_format((float) $x, 2, '.', ',');
$qty = fn($x) => rtrim(rtrim(number_format((float) $x, 3, '.', ''), '0'), '.');
$fh  = function ($s) {
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/', (string) $s, $m)
        ? "$m[3]/$m[2]/$m[1] $m[4]:$m[5]" : (string) $s;
};

$id = (int) ($_GET['id'] ?? 0);
try {
    $d = $id > 0 ? NotaCreditoModel::obtener($id) : null;
} catch (Throwable $ex) {
    error_log('[reports/nota_credito] ' . $ex->getMessage());
    $d = null;
}
if (!$d) {
    http_response_code(404);
    exit('Nota de crédito no encontrada.');
}

$c    = $d['nota'];
$n    = $d['negocio'] ?? [];
$auto = ($_GET['auto'] ?? '') === '1';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Nota de crédito <?= $e($c['NoNotaCredito']) ?></title>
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

    <h1><?= $e($n['Nombre'] ?? '') ?></h1>
    <div class="c">
        <?= !empty($n['RTN']) ? 'RTN: ' . $e($n['RTN']) . '<br>' : '' ?><?= $e($n['Direccion'] ?? '') ?><?= !empty($n['Telefono']) ? '<br>Tel: ' . $e($n['Telefono']) : '' ?>
    </div>
    <hr>
    <div class="c"><b>NOTA DE CRÉDITO</b></div>
    <div>
        No.: <b><?= $e($c['NoNotaCredito']) ?></b><br>
        Fecha: <?= $e($fh($c['Fecha'])) ?><br>
        Factura: <?= $e($c['NoFactura']) ?><br>
        Cliente: <?= $e($c['ClienteNombre'] ?: 'Consumidor final') ?>
        <?= !empty($c['ClienteIdentificacion']) ? '<br>ID: ' . $e($c['ClienteIdentificacion']) : '' ?><br>
        Cajero: <?= $e($c['Cajero']) ?><br>
        Motivo: <?= $e($c['Motivo']) ?>
    </div>
    <?php if (($c['Estado'] ?? '') === 'Anulada'): ?><div class="anulada">*** ANULADA ***</div><?php endif; ?>
    <hr>
    <table>
        <?php foreach ($d['detalle'] as $x): ?>
            <tr>
                <td colspan="3"><?= $e($x['Producto']) ?><?= !empty($x['Presentacion']) ? ' (' . $e($x['Presentacion']) . ')' : '' ?></td>
            </tr>
            <tr>
                <td><?= $e($qty($x['Cantidad'])) ?> x <?= $n2($x['PrecioUnitario']) ?></td>
                <td class="r">ISV <?= $n2($x['Impuesto']) ?></td>
                <td class="r"><?= $n2($x['Subtotal']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <hr>
    <table>
        <tr>
            <td>Subtotal</td>
            <td class="r"><?= $n2($c['Subtotal']) ?></td>
        </tr>
        <tr>
            <td>ISV</td>
            <td class="r"><?= $n2($c['Impuesto']) ?></td>
        </tr>
        <tr>
            <td><b>TOTAL</b></td>
            <td class="r"><b><?= $n2($c['Total']) ?></b></td>
        </tr>
        <?php if ((float) $c['AplicadoCredito'] > 0): ?>
            <tr>
                <td>Rebaja de crédito</td>
                <td class="r"><?= $n2($c['AplicadoCredito']) ?></td>
            </tr>
        <?php endif; ?>
        <?php if ((float) $c['Reembolso'] > 0): ?>
            <tr>
                <td>Devuelto (<?= $e($c['MetodoPago'] ?? '') ?>)</td>
                <td class="r"><?= $n2($c['Reembolso']) ?></td>
            </tr>
        <?php endif; ?>
    </table>
    <hr>
    <div class="c">Firma del cliente:<br><br>______________________</div>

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