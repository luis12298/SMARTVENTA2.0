<?php

/**
 * Exportación del inventario a Excel (.xlsx) y PDF, SIN librerías externas
 * (no necesita Composer, ZipArchive, mbstring ni conexión a internet).
 *
 * Ambos reportes traen las columnas "Conteo físico" y "Diferencia" para usarlos
 * directamente en una auditoría (en el Excel la diferencia se calcula sola).
 */
class InventarioExport
{
    /** Convierte filas de InventarioModel::listar() a la forma que usan los reportes. */
    public static function filas(array $productos): array
    {
        $out = [];
        foreach ($productos as $p) {
            $pres = [];
            foreach ($p['Presentaciones'] as $x) {
                $pres[] = $x['Nombre'] . ': ' . $x['Cajas'] . ($x['Sueltas'] > 0 ? ' + ' . self::num($x['Sueltas']) . ' suelta(s)' : '');
            }
            $estado = $p['EstadoStock'] === 'Agotado' ? 'Agotado' : ($p['EstadoStock'] === 'Bajo' ? 'Bajo mínimo' : 'Disponible');
            if ($p['EstadoVencimiento'] === 'Vencido') {
                $estado .= ' / Vencido';
            } elseif ($p['EstadoVencimiento'] === 'PorVencer') {
                $estado .= ' / Por vencer';
            }
            $out[] = [
                'codigo'   => (string) $p['Codigo'],
                'producto' => (string) $p['Nombre'],
                'cat'      => (string) $p['Categoria'],
                'unidad'   => (string) $p['Unidad'],
                'stock'    => (float) $p['Stock'],
                'pres'     => implode(' | ', $pres),
                'min'      => (float) $p['StockMinimo'],
                'costo'    => (float) $p['PrecioCompra'],
                'vcosto'   => (float) $p['ValorCosto'],
                'precio'   => (float) $p['PrecioVenta'],
                'vventa'   => (float) $p['ValorVenta'],
                'vence'    => $p['FechaVencimiento'] ? substr((string) $p['FechaVencimiento'], 0, 10) : '',
                'estado'   => $estado,
            ];
        }
        return $out;
    }

    private static function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    }

    private static function dinero(float $n): string
    {
        return number_format($n, 2, '.', ',');
    }

    /* =====================================================================
     *  EXCEL (.xlsx)
     *  $meta: negocio, rtn, fecha, usuario, filtros
     * ===================================================================== */
    public static function xlsx(array $meta, array $rows): string
    {
        $esc = fn(string $s) => htmlspecialchars(
            preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
        $str = fn(string $ref, string $s, int $style) =>
        '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $esc($s) . '</t></is></c>';
        $numc = fn(string $ref, float $n, int $style) => '<c r="' . $ref . '" s="' . $style . '"><v>' . self::num2($n) . '</v></c>';

        $cab = [
            'Código',
            'Producto',
            'Categoría',
            'Unidad',
            'Stock actual (unid. base)',
            'Cajas / presentaciones',
            'Stock mínimo',
            'Costo unitario',
            'Valor a costo',
            'Precio de venta',
            'Valor a precio de venta',
            'Vencimiento',
            'Estado',
            'Conteo físico',
            'Diferencia (conteo - stock)'
        ];
        $anchos = [14, 34, 18, 11, 14, 30, 11, 12, 14, 12, 16, 13, 22, 13, 16];
        $filaCab = 6;
        $ini = $filaCab + 1;
        $n = count($rows);
        $fin = $ini + max($n, 1) - 1;

        $x = '';
        $x .= '<row r="1">' . $str('A1', (string) $meta['negocio'], 1) . '</row>';
        $x .= '<row r="2">' . $str('A2', 'REPORTE DE INVENTARIO', 2) . '</row>';
        $x .= '<row r="3">' . $str('A3', 'RTN: ' . ($meta['rtn'] ?: '—') . '   |   Generado: ' . $meta['fecha'] . '   |   Por: ' . $meta['usuario'], 0) . '</row>';
        $x .= '<row r="4">' . $str('A4', 'Filtros: ' . $meta['filtros'] . '   |   Cantidades en unidad base', 0) . '</row>';

        $x .= '<row r="' . $filaCab . '" ht="32" customHeight="1">';
        foreach ($cab as $i => $t) {
            $x .= $str(self::col($i) . $filaCab, $t, 3);
        }
        $x .= '</row>';

        $totC = 0.0;
        $totV = 0.0;
        foreach ($rows as $k => $r) {
            $f = $ini + $k;
            $totC += $r['vcosto'];
            $totV += $r['vventa'];
            $x .= '<row r="' . $f . '">'
                . $str("A$f", $r['codigo'], 4) . $str("B$f", $r['producto'], 4) . $str("C$f", $r['cat'], 4)
                . $str("D$f", $r['unidad'], 4) . $numc("E$f", $r['stock'], 5) . $str("F$f", $r['pres'], 4)
                . $numc("G$f", $r['min'], 5) . $numc("H$f", $r['costo'], 6) . $numc("I$f", $r['vcosto'], 6)
                . $numc("J$f", $r['precio'], 6) . $numc("K$f", $r['vventa'], 6)
                . $str("L$f", $r['vence'], 4) . $str("M$f", $r['estado'], 4)
                . '<c r="N' . $f . '" s="9"/>'
                . '<c r="O' . $f . '" s="5" t="str"><f>IF(N' . $f . '="","",N' . $f . '-E' . $f . ')</f><v></v></c>'
                . '</row>';
        }
        if ($n === 0) {
            $x .= '<row r="' . $ini . '">' . $str("A$ini", 'Sin productos con los filtros aplicados.', 0) . '</row>';
        }

        $ft = $fin + 1;
        $x .= '<row r="' . $ft . '">';
        for ($i = 0; $i < 15; $i++) {
            $ref = self::col($i) . $ft;
            if ($i === 1) {
                $x .= $str($ref, 'TOTALES (' . $n . ' productos)', 7);
            } elseif ($i === 8) {
                $x .= '<c r="' . $ref . '" s="8"><f>SUM(I' . $ini . ':I' . $fin . ')</f><v>' . self::num2($totC) . '</v></c>';
            } elseif ($i === 10) {
                $x .= '<c r="' . $ref . '" s="8"><f>SUM(K' . $ini . ':K' . $fin . ')</f><v>' . self::num2($totV) . '</v></c>';
            } else {
                $x .= '<c r="' . $ref . '" s="7"/>';
            }
        }
        $x .= '</row>';

        // Firmas para la auditoría
        $fa = $ft + 3;
        $x .= '<row r="' . $fa . '">' . $str("B$fa", 'Elaborado por: ______________________', 0)
            . $str("F$fa", 'Revisado por: ______________________', 0) . '</row>';

        $cols = '';
        foreach ($anchos as $i => $w) {
            $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $ns = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet ' . $ns . '><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="' . $filaCab . '" topLeftCell="A' . $ini . '" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft" activeCell="A' . $ini . '" sqref="A' . $ini . '"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/><cols>' . $cols . '</cols><sheetData>' . $x . '</sheetData>'
            . '<autoFilter ref="A' . $filaCab . ':O' . $fin . '"/>'
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '<headerFooter><oddFooter>&amp;LInventario&amp;RPágina &amp;P de &amp;N</oddFooter></headerFooter>'
            . '</worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet ' . $ns . '>'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            . '<fonts count="4">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1976D2"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF5F5F5"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFBDBDBD"/></left><right style="thin"><color rgb="FFBDBDBD"/></right>'
            . '<top style="thin"><color rgb="FFBDBDBD"/></top><bottom style="thin"><color rgb="FFBDBDBD"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="10">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                                         // 0 normal
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                                          // 1 título
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                                          // 2 negrita
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 3 encabezado
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'                                        // 4 texto
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' // 5 cantidad
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'                // 6 dinero
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'            // 7 total texto
            . '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 8 total dinero
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' // 9 conteo (vacío)
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook ' . $ns . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Inventario" sheetId="1" r:id="rId1"/></sheets>'
            . '<definedNames>'
            . '<definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">Inventario!$A$' . $filaCab . ':$O$' . $fin . '</definedName>'
            . '<definedName name="_xlnm.Print_Titles" localSheetId="0">Inventario!$' . $filaCab . ':$' . $filaCab . '</definedName>'
            . '</definedNames><calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>';

        $rel = 'http://schemas.openxmlformats.org/package/2006/relationships';
        return self::zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="' . $rel . '"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="' . $rel . '">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => $styles,
            'xl/worksheets/sheet1.xml' => $sheet,
        ]);
    }

    private static function num2(float $n): string
    {
        return rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.') ?: '0';
    }

    /** Letra de columna: 0 => A, 14 => O */
    private static function col(int $i): string
    {
        return chr(65 + $i);
    }

    /** ZIP sin compresión ("stored"): suficiente para un .xlsx y sin depender de ZipArchive. */
    private static function zip(array $files): string
    {
        $data = '';
        $cd = '';
        $count = 0;
        foreach ($files as $name => $content) {
            $crc = crc32($content);
            $len = strlen($content);
            $nl  = strlen($name);
            $off = strlen($data);
            $data .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, 0, 0x0021, $crc, $len, $len, $nl, 0) . $name . $content;
            $cd   .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, 0, 0x0021, $crc, $len, $len, $nl, 0, 0, 0, 0, 0, $off) . $name;
            $count++;
        }
        return $data . $cd . pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($cd), strlen($data), 0);
    }

    /* =====================================================================
     *  PDF (Carta horizontal, paginado, fuentes estándar Helvetica)
     * ===================================================================== */
    private const HELV = [
        278,
        278,
        355,
        556,
        556,
        889,
        667,
        191,
        333,
        333,
        389,
        584,
        278,
        333,
        278,
        278,
        556,
        556,
        556,
        556,
        556,
        556,
        556,
        556,
        556,
        556,
        278,
        278,
        584,
        584,
        584,
        556,
        1015,
        667,
        667,
        722,
        722,
        667,
        611,
        778,
        722,
        278,
        500,
        667,
        556,
        833,
        722,
        778,
        667,
        778,
        722,
        667,
        611,
        722,
        667,
        944,
        667,
        667,
        611,
        278,
        278,
        278,
        469,
        556,
        333,
        556,
        556,
        500,
        556,
        556,
        278,
        556,
        556,
        222,
        222,
        500,
        222,
        833,
        556,
        556,
        556,
        556,
        333,
        500,
        278,
        556,
        500,
        722,
        500,
        500,
        500,
        334,
        260,
        334,
        584,
    ];

    /** UTF-8 -> WinAnsi (CP1252) sin mbstring ni iconv. Lo que no existe sale como "?". */
    private static function cp1252(string $s): string
    {
        $out = '';
        foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            $l = strlen($ch);
            if ($l === 1) {
                $out .= (ord($ch) < 32 ? ' ' : $ch);
            } elseif ($l === 2) {
                $c = ((ord($ch[0]) & 0x1F) << 6) | (ord($ch[1]) & 0x3F);
                $out .= $c <= 0xFF ? chr($c) : '?';
            } elseif ($l === 3) {
                $c = ((ord($ch[0]) & 0x0F) << 12) | ((ord($ch[1]) & 0x3F) << 6) | (ord($ch[2]) & 0x3F);
                $out .= [0x20AC => "\x80", 0x2013 => "\x96", 0x2014 => "\x97", 0x2026 => "\x85", 0x2022 => "\x95"][$c] ?? '?';
            } else {
                $out .= '?';
            }
        }
        return $out;
    }

    private static function ancho(string $s, float $size, bool $bold = false): float
    {
        $w = 0;
        for ($i = 0, $n = strlen($s); $i < $n; $i++) {
            $o = ord($s[$i]);
            if ($o >= 32 && $o <= 126) {
                $w += self::HELV[$o - 32];
            } elseif ($o >= 0xC0 && $o <= 0xDF) {
                $w += 700;
            } else {
                $w += 540;
            }
        }
        return $w * $size / 1000 * ($bold ? 1.07 : 1);
    }

    private static function recorta(string $s, float $max, float $size, bool $bold = false): string
    {
        if (self::ancho($s, $size, $bold) <= $max) {
            return $s;
        }
        while ($s !== '' && self::ancho($s . '..', $size, $bold) > $max) {
            $s = substr($s, 0, -1);
        }
        return $s . '..';
    }

    private static function pdfEsc(string $s): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    }

    public static function pdf(array $meta, array $rows): string
    {
        $W = 792.0;
        $H = 612.0;
        $M = 28.0;
        $RH = 13.0;      // alto de fila
        $FS = 7.2;       // tamaño de letra de filas
        $cols = [        // título, ancho, alineación, clave
            ['Código', 56, 'L', 'codigo'],
            ['Producto', 106, 'L', 'producto'],
            ['Categoría', 56, 'L', 'cat'],
            ['Stock', 46, 'R', 'stock'],
            ['Cajas / present.', 96, 'L', 'pres'],
            ['Mín.', 32, 'R', 'min'],
            ['Costo', 44, 'R', 'costo'],
            ['Valor a costo', 58, 'R', 'vcosto'],
            ['Vence', 48, 'L', 'vence'],
            ['Estado', 96, 'L', 'estado'],
            ['Conteo físico', 62, 'R', ''],
            ['Diferencia', 54, 'R', ''],
        ];
        $tw = array_sum(array_column($cols, 1));      // 754 = ancho útil (792 - 2*19)... se ajusta abajo
        $scale = ($W - 2 * $M) / $tw;
        foreach ($cols as &$c) {
            $c[1] = $c[1] * $scale;
        }
        unset($c);

        $pages = [];
        $cur = '';
        $y = 0.0;

        // helpers de dibujo (y medida desde arriba)
        $text = function (float $x, float $yy, string $s, float $size, bool $bold = false, string $al = 'L', float $w = 0, string $rgb = '0.1 0.1 0.1') use (&$cur, $H) {
            // $s llega ya en CP1252 (se convierte una sola vez, en cada llamada)
            if ($al === 'R') {
                $x = $x + $w - self::ancho($s, $size, $bold);
            } elseif ($al === 'C') {
                $x = $x + ($w - self::ancho($s, $size, $bold)) / 2;
            }
            // El color se fija en cada texto: si no, hereda el relleno del último rectángulo dibujado
            $cur .= sprintf("%s rg BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $rgb, $bold ? 'F2' : 'F1', $size, $x, $H - $yy, self::pdfEsc($s));
        };
        $rect = function (float $x, float $yy, float $w, float $h, string $rgb, bool $fill = true) use (&$cur, $H) {
            $cur .= sprintf($fill ? "%s rg %.2F %.2F %.2F %.2F re f\n" : "%s RG 0.4 w %.2F %.2F %.2F %.2F re S\n", $rgb, $x, $H - $yy - $h, $w, $h);
        };
        $linea = function (float $x1, float $yy, float $x2, string $rgb, float $grosor = 0.4) use (&$cur, $H) {
            $cur .= sprintf("%s RG %.2F w %.2F %.2F m %.2F %.2F l S\n", $rgb, $grosor, $x1, $H - $yy, $x2, $H - $yy);
        };

        $encabezadoTabla = function () use (&$y, $cols, $M, $text, $rect, $RH, $W) {
            $rect($M, $y, $W - 2 * $M, $RH + 4, '0.098 0.463 0.824');
            $x = $M;
            foreach ($cols as $c) {
                $text($x + 2, $y + 9.6, self::recorta(self::cp1252($c[0]), $c[1] - 4, 7.2, true), 7.2, true, $c[2] === 'R' ? 'R' : 'L', $c[1] - 4, '1 1 1');
                $x += $c[1];
            }
            $y += $RH + 4;
        };

        $nuevaPagina = function () use (&$pages, &$cur, &$y, $meta, $M, $W, $text, $linea, $encabezadoTabla) {
            if ($cur !== '') {
                $pages[] = $cur;
            }
            $cur = '';
            $y = 28.0;
            $text($M, $y, self::cp1252((string) $meta['negocio']), 12, true);
            $text($M, $y + 15, 'REPORTE DE INVENTARIO', 10, true);
            $text($M, $y + 27, self::cp1252('RTN: ' . ($meta['rtn'] ?: '-') . '   |   Generado: ' . $meta['fecha'] . '   |   Por: ' . $meta['usuario']), 7.5);
            $text($M, $y + 37, self::cp1252('Filtros: ' . $meta['filtros'] . '   |   Cantidades en unidad base'), 7.5);
            $y += 46;
            $encabezadoTabla();
        };

        $nuevaPagina();
        $limite = $H - 40;
        $totC = 0.0;
        $totV = 0.0;

        if (!$rows) {
            $text($M, $y + 14, 'Sin productos con los filtros aplicados.', 9);
            $y += 20;
        }
        foreach ($rows as $k => $r) {
            if ($y + $RH > $limite) {
                $nuevaPagina();
            }
            $totC += $r['vcosto'];
            $totV += $r['vventa'];
            if ($k % 2 === 1) {
                $rect($M, $y, $W - 2 * $M, $RH, '0.965 0.965 0.965');
            }
            $x = $M;
            foreach ($cols as $c) {
                $v = '';
                switch ($c[3]) {
                    case 'stock':
                    case 'min':
                        $v = self::num($r[$c[3]]);
                        break;
                    case 'costo':
                    case 'vcosto':
                        $v = self::dinero($r[$c[3]]);
                        break;
                    case '':
                        $v = '';
                        break;
                    default:
                        $v = (string) $r[$c[3]];
                }
                if ($v !== '') {
                    $t = self::recorta(self::cp1252($v), $c[1] - 4, $FS);
                    $text($x + 2, $y + 9.2, $t, $FS, false, $c[2] === 'R' ? 'R' : 'L', $c[1] - 4);
                }
                $x += $c[1];
            }
            // casillas de conteo / diferencia para llenar a mano
            $cx = $M + array_sum(array_map(fn($c) => $c[1], array_slice($cols, 0, 10)));
            $rect($cx + 1, $y + 1, $cols[10][1] - 2, $RH - 2, '0.6 0.6 0.6', false);
            $rect($cx + $cols[10][1] + 1, $y + 1, $cols[11][1] - 2, $RH - 2, '0.6 0.6 0.6', false);
            $linea($M, $y + $RH, $W - $M, '0.88 0.88 0.88');
            $y += $RH;
        }

        // Totales y firmas
        if ($y + 80 > $limite) {
            $nuevaPagina();
        }
        $y += 4;
        $rect($M, $y, $W - 2 * $M, $RH + 3, '0.93 0.93 0.93');
        $text($M + 2, $y + 10, 'TOTALES: ' . count($rows) . ' producto(s)', 8, true);
        $text($M, $y + 10, 'Valor a costo: L ' . self::dinero($totC) . '     Valor a precio de venta: L ' . self::dinero($totV), 8, true, 'R', $W - 2 * $M - 4);
        $y += $RH + 3 + 40;
        $linea($M + 20, $y, $M + 220, '0.2 0.2 0.2', 0.6);
        $linea($W / 2, $y, $W / 2 + 200, '0.2 0.2 0.2', 0.6);
        $text($M + 20, $y + 10, 'Elaborado por', 7.5);
        $text($W / 2, $y + 10, 'Revisado por', 7.5);
        $pages[] = $cur;

        // Pie de página con "Página X de Y" (ya se conoce el total)
        $total = count($pages);
        foreach ($pages as $i => &$p) {
            $s = self::cp1252('Página ' . ($i + 1) . ' de ' . $total);
            $p .= sprintf("0.35 0.35 0.35 rg BT /F1 7.5 Tf %.2F %.2F Td (%s) Tj ET\n", $W - $M - self::ancho($s, 7.5), 18.0, self::pdfEsc($s));
            $p .= sprintf("0.35 0.35 0.35 rg BT /F1 7.5 Tf %.2F %.2F Td (%s) Tj ET\n", $M, 18.0, self::pdfEsc(self::cp1252('Reporte de inventario - uso interno / auditoría')));
        }
        unset($p);

        // Armado del archivo PDF
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $total; $i++) {
            $kids[] = (5 + 2 * $i) . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($pages as $i => $content) {
            $po = 5 + 2 * $i;
            $objs[$po] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $W . ' ' . $H . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . ($po + 1) . ' 0 R >>';
            if (function_exists('gzcompress')) {
                $z = gzcompress($content, 6);
                $objs[$po + 1] = "<< /Length " . strlen($z) . " /Filter /FlateDecode >>\nstream\n" . $z . "\nendstream";
            } else {
                $objs[$po + 1] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
            }
        }
        ksort($objs);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offs = [];
        foreach ($objs as $n => $o) {
            $offs[$n] = strlen($out);
            $out .= $n . " 0 obj\n" . $o . "\nendobj\n";
        }
        $xref = strlen($out);
        $max = max(array_keys($objs));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($n = 1; $n <= $max; $n++) {
            $out .= sprintf("%010d 00000 n \n", $offs[$n]);
        }
        $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $out;
    }
}
