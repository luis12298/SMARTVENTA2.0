<?php

/**
 * Impresión de reportes (tamaño carta).
 *   /reports/reporte.php?tipo=ventas&desde=2026-12-01&hasta=2026-12-24[&filtros...]
 *   Extras opcionales: q=<texto filtrado en la tabla>, ok=<columna ordenada>, oa=0|1 (ascendente)
 *   &auto=1 imprime de inmediato; sin auto muestra vista previa con botón Imprimir.
 * Usa los mismos filtros y la misma lógica que ReporteController (action=generar).
 */
define('REPORTE_LIB', true);
require_once __DIR__ . '/../controllers/ReporteController.php'; // inicia sesión y carga el modelo

header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('America/Tegucigalpa');

if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
    http_response_code(401);
    exit('Sesión no iniciada.');
}

try {
    $r = ReporteController::datos();
} catch (InvalidArgumentException $ex) {
    http_response_code(400);
    exit(htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8'));
} catch (Throwable $ex) {
    error_log('[reports/reporte] ' . $ex->getMessage());
    http_response_code(500);
    exit('No se pudo generar el reporte.');
}

$e = fn($s) => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
$fecha     = fn($s) => $s ? implode('/', array_reverse(explode('-', substr((string) $s, 0, 10)))) : '';
$fechaHora = fn($s) => $s ? $fecha($s) . ' ' . substr((string) $s, 11, 5) : '';
$dinero    = fn($n) => number_format((float) $n, 2, '.', ',');
$money     = fn($n) => 'L ' . $dinero($n);
$num       = fn($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
$esNumero  = fn($c) => in_array($c['tipo'] ?? '', ['dinero', 'num', 'entero', 'pct'], true);
$anulada   = fn($f) => in_array($f['Estado'] ?? '', ['Anulada', 'Anulado'], true);

$celda = function ($c, $v) use ($fecha, $fechaHora, $dinero, $num) {
    if ($v === null || $v === '') {
        return '';
    }
    return match ($c['tipo'] ?? '') {
        'fecha'     => $fecha($v),
        'fechahora' => $fechaHora($v),
        'dinero'    => $dinero($v),
        'num'       => $num($v),
        'pct'       => number_format((float) $v, 1, '.', '') . '%',
        default     => (string) $v,
    };
};

$tabla = function (array $cols, array $filas, ?array $totales) use ($e, $esNumero, $anulada, $celda, $dinero, $num): string {
    $h = '<thead><tr>';
    foreach ($cols as $c) {
        $h .= '<th class="' . ($esNumero($c) ? 'r' : '') . '">' . $e($c['t']) . '</th>';
    }
    $h .= '</tr></thead><tbody>';
    if (!$filas) {
        $h .= '<tr><td colspan="' . count($cols) . '" class="vacio">No hay datos con estos filtros.</td></tr>';
    }
    foreach ($filas as $f) {
        $an = $anulada($f);
        $h .= '<tr class="' . ($an ? 'mut' : '') . '">';
        foreach ($cols as $c) {
            $v = $f[$c['k']] ?? null;
            $cls = ($esNumero($c) ? 'r' : '') . ($esNumero($c) && is_numeric($v) && $v < 0 ? ' neg' : '') . ($an ? ' tach' : '');
            $h .= '<td class="' . trim($cls) . '">' . $e($celda($c, $v)) . '</td>';
        }
        $h .= '</tr>';
    }
    $h .= '</tbody>';
    if ($filas && $totales) {
        $primera = null;
        foreach ($cols as $i => $c) {
            if (!array_key_exists($c['k'], $totales)) {
                $primera = $i;
                break;
            }
        }
        $h .= '<tfoot><tr>';
        foreach ($cols as $i => $c) {
            if (array_key_exists($c['k'], $totales)) {
                $t = (float) $totales[$c['k']];
                $txt = ($c['tipo'] ?? '') === 'entero' ? (string) round($t) : (($c['tipo'] ?? '') === 'num' ? $num($t) : $dinero($t));
                $h .= '<th class="r' . ($t < 0 ? ' neg' : '') . '">' . $e($txt) . '</th>';
            } else {
                $h .= '<th>' . ($i === $primera ? 'Totales' : '') . '</th>';
            }
        }
        $h .= '</tr></tfoot>';
    }
    return $h;
};

$kpi = fn($k) => '<div class="kp"><div class="kt">' . $e($k['t']) . '</div><div class="kv">'
    . $e(($k['tipo'] ?? '') === 'dinero' ? $money($k['v']) : $k['v']) . '</div><div class="ks">' . $e($k['sub'] ?? '') . '</div></div>';

// ---- cuerpo ----
$cat   = ReporteModel::catalogo();
$rango = in_array('rango', $cat[$r['tipo']][3] ?? [], true) ? 'Del ' . $fecha($r['desde']) . ' al ' . $fecha($r['hasta']) : '';
$nota  = '';

if ($r['tipo'] === 'resumen') {
    $cuerpo = '<h3>Resultados del período</h3><div class="kg">' . implode('', array_map($kpi, $r['kpis'])) . '</div>'
        . '<h3>Situación actual del negocio</h3><div class="kg">' . implode('', array_map($kpi, $r['estado'])) . '</div>';
    foreach ($r['secciones'] as $s) {
        $cuerpo .= '<h3>' . $e($s['titulo']) . '</h3><table>' . $tabla($s['columnas'], $s['filas'], $s['totales'] ?? null) . '</table>';
    }
} else {
    $cols  = $r['columnas'];
    $filas = $r['filas'];
    $q  = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
    $ok = (string) ($_GET['ok'] ?? '');
    $oa = ($_GET['oa'] ?? '1') !== '0';

    if ($q !== '') {
        $filas = array_values(array_filter($filas, function ($f) use ($cols, $celda, $q) {
            foreach ($cols as $c) {
                if (mb_strpos(mb_strtolower((string) $celda($c, $f[$c['k']] ?? null)), $q) !== false) {
                    return true;
                }
            }
            return false;
        }));
    }
    $col = null;
    foreach ($cols as $c) {
        if ($c['k'] === $ok) {
            $col = $c;
        }
    }
    if ($col) {
        $col_ = class_exists('Collator') ? new Collator('es') : null;
        usort($filas, function ($a, $b) use ($ok, $col, $oa, $esNumero, $col_) {
            $x = $a[$ok] ?? null;
            $y = $b[$ok] ?? null;
            if ($x === null) {
                return 1;
            }
            if ($y === null) {
                return -1;
            }
            $d = $esNumero($col) ? (float) $x <=> (float) $y
                : ($col_ ? $col_->compare((string) $x, (string) $y) : strcasecmp((string) $x, (string) $y));
            return $oa ? $d : -$d;
        });
    }
    $tot = $r['totales'] ?? null;
    if ($q !== '') { // con filtro de texto los totales se recalculan sobre lo visible
        $tot = [];
        foreach ($cols as $c) {
            if (!empty($c['sum'])) {
                $s = 0.0;
                foreach ($filas as $f) {
                    $s += $anulada($f) ? 0 : (float) ($f[$c['k']] ?? 0);
                }
                $tot[$c['k']] = $s;
            }
        }
    }
    $cuerpo = '<table>' . $tabla($cols, $filas, $tot) . '</table>';
    $nota = (!empty($r['truncado']) ? 'Se muestran los primeros ' . count($r['filas']) . ' registros; reduzca el rango de fechas para ver todo. ' : '')
        . ($r['tipo'] === 'ventas_producto' ? 'El costo y la utilidad son estimados con el costo actual del producto. ' : '');
}

$n = $r['negocio'] ?? [];
$auto = ($_GET['auto'] ?? '') === '1';
$sub = implode(' · ', array_filter([!empty($n['RTN']) ? 'RTN ' . $n['RTN'] : '', $n['Telefono'] ?? '', $n['Direccion'] ?? '']));
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title><?= $e($r['titulo']) ?></title>
    <style>
        @page {
            size: letter;
            margin: 12mm
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #222;
            margin: 18px;
            font-size: 11px
        }

        h1 {
            font-size: 18px;
            margin: 0
        }

        h2 {
            font-size: 14px;
            margin: 2px 0 0;
            font-weight: 600
        }

        .m {
            color: #666;
            margin: 2px 0 12px
        }

        h3 {
            font-size: 13px;
            margin: 16px 0 6px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px
        }

        th,
        td {
            border: 1px solid #bbb;
            padding: 3px 5px;
            text-align: left
        }

        th {
            background: #e8eef7
        }

        .r {
            text-align: right
        }

        .neg {
            color: #c00
        }

        .tach {
            text-decoration: line-through
        }

        .mut {
            color: #888
        }

        .vacio {
            text-align: center;
            color: #888
        }

        tfoot th {
            background: #f1f1f1
        }

        .kg {
            display: flex;
            flex-wrap: wrap;
            gap: 8px
        }

        .kp {
            border: 1px solid #bbb;
            border-radius: 4px;
            padding: 6px 10px;
            width: 30%;
            box-sizing: border-box
        }

        .kt,
        .ks {
            color: #666;
            font-size: 10px
        }

        .kv {
            font-size: 16px;
            font-weight: bold
        }

        tr {
            page-break-inside: avoid
        }

        thead {
            display: table-header-group
        }

        tfoot {
            display: table-footer-group
        }

        .barra {
            text-align: center;
            margin-bottom: 10px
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
    <?php if (!$auto): ?><div class="barra"><button type="button" onclick="window.print()">Imprimir</button></div><?php endif; ?>
    <h1><?= $e($n['Nombre'] ?? '') ?></h1>
    <div class="m"><?= $e($sub) ?></div>
    <h2><?= $e($r['titulo']) ?></h2>
    <div class="m"><?= $e($rango) ?><?= $rango ? ' · ' : '' ?>Generado el <?= $e($fechaHora($r['generado'])) ?><?= $r['usuario'] ? ' por ' . $e($r['usuario']) : '' ?> · Valores en lempiras</div>
    <?= $cuerpo ?>
    <?php if ($nota): ?><div class="m"><?= $e($nota) ?></div><?php endif; ?>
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