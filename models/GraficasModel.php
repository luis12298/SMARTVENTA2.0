<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Gráficas (solo lectura): comparar ventas entre períodos y productos más vendidos.
 * Solo cuentan facturas EMITIDAS. Las devoluciones (notas de crédito emitidas) se informan aparte.
 */
class GraficasModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /**
     * Ventas de un rango, agrupadas por día o por mes.
     * Devuelve ['total','facturas','contado','credito','serie'=>[clave=>total]]
     */
    private static function ventasRango(PDO $pdo, string $desde, string $hasta, string $agrupar): array
    {
        $fmt  = $agrupar === 'mes' ? '%Y-%m' : '%Y-%m-%d';
        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(fa.Fecha, '$fmt') AS Clave,
                    COUNT(*) AS Facturas,
                    COALESCE(SUM(fa.Total), 0) AS Total,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Contado' THEN fa.Total END), 0) AS Contado,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Credito' THEN fa.Total END), 0) AS Credito
               FROM Factura fa
               JOIN Venta v ON v.IdFactura = fa.IdFactura
              WHERE fa.Estado = 'Emitida' AND fa.Fecha >= :d AND fa.Fecha < :h + INTERVAL 1 DAY
              GROUP BY Clave"
        );
        $stmt->execute([':d' => $desde, ':h' => $hasta]);

        $r = ['total' => 0.0, 'facturas' => 0, 'contado' => 0.0, 'credito' => 0.0, 'serie' => []];
        foreach ($stmt->fetchAll() as $f) {
            $r['serie'][$f['Clave']] = (float) $f['Total'];
            $r['total']    += (float) $f['Total'];
            $r['facturas'] += (int) $f['Facturas'];
            $r['contado']  += (float) $f['Contado'];
            $r['credito']  += (float) $f['Credito'];
        }
        return $r;
    }

    private static function devoluciones(PDO $pdo, string $desde, string $hasta): float
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(Total), 0) FROM NotaCredito
              WHERE Estado = 'Emitida' AND Fecha >= :d AND Fecha < :h + INTERVAL 1 DAY"
        );
        $stmt->execute([':d' => $desde, ':h' => $hasta]);
        return (float) $stmt->fetchColumn();
    }

    /**
     * Resultado del período: lo VENDIDO (sin ISV, neto de devoluciones), lo GASTADO (costo de lo vendido
     * según el costo actual del producto, neto de devoluciones) y lo GANADO (vendido - gastado).
     * Misma lógica que "Ventas por producto" de Reportes.
     */
    private static function resultado(PDO $pdo, string $desde, string $hasta): array
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(x.Venta), 0) AS Venta, COALESCE(SUM(x.Costo), 0) AS Costo
               FROM (
                    SELECT SUM(d.Subtotal) - COALESCE(MAX(dv.Monto), 0) AS Venta,
                           (SUM(d.CantidadBase) - COALESCE(MAX(dv.Cant), 0)) * p.PrecioCompra AS Costo
                      FROM DetalleFactura d
                      JOIN Factura fa ON fa.IdFactura = d.IdFactura AND fa.Estado = 'Emitida'
                      JOIN Producto p ON p.IdProducto = d.IdProducto
                      LEFT JOIN (
                           SELECT dn.IdProducto, SUM(dn.CantidadBase) AS Cant, SUM(dn.Subtotal) AS Monto
                             FROM DetalleNotaCredito dn
                             JOIN NotaCredito nc ON nc.IdNotaCredito = dn.IdNotaCredito AND nc.Estado = 'Emitida'
                             JOIN Factura f2     ON f2.IdFactura = nc.IdFactura
                            WHERE f2.Estado = 'Emitida' AND f2.Fecha >= :d1 AND f2.Fecha < :h1 + INTERVAL 1 DAY
                            GROUP BY dn.IdProducto
                      ) dv ON dv.IdProducto = d.IdProducto
                     WHERE fa.Fecha >= :d2 AND fa.Fecha < :h2 + INTERVAL 1 DAY
                     GROUP BY p.IdProducto, p.PrecioCompra
               ) x"
        );
        $stmt->execute([':d1' => $desde, ':h1' => $hasta, ':d2' => $desde, ':h2' => $hasta]);
        $f = $stmt->fetch();
        $venta = round((float) $f['Venta'], 2);
        $costo = round((float) $f['Costo'], 2);
        return [
            'vendido'  => $venta,
            'gastado'  => $costo,
            'ganado'   => round($venta - $costo, 2),
            'margen'   => $venta > 0 ? round(($venta - $costo) / $venta * 100, 1) : 0.0,
        ];
    }

    /** Claves de cada barra del rango ('Y-m-d' o 'Y-m'). */
    private static function claves(string $desde, string $hasta, string $agrupar): array
    {
        $out = [];
        $d   = new DateTimeImmutable($desde);
        $fin = new DateTimeImmutable($hasta);
        if ($agrupar === 'mes') {
            $d = $d->modify('first day of this month');
            while ($d <= $fin) {
                $out[] = $d->format('Y-m');
                $d = $d->modify('+1 month');
            }
        } else {
            while ($d <= $fin) {
                $out[] = $d->format('Y-m-d');
                $d = $d->modify('+1 day');
            }
        }
        return $out;
    }

    /**
     * $metrica: 'monto' | 'cantidad'. Productos más vendidos del rango (facturas emitidas,
     * descontando lo devuelto por notas de crédito emitidas del mismo rango de la venta).
     */
    private static function topProductos(PDO $pdo, string $desde, string $hasta, string $metrica, int $limite): array
    {
        $orden = $metrica === 'cantidad' ? 'Cantidad' : 'Monto';
        $stmt  = $pdo->prepare(
            "SELECT p.IdProducto, p.Nombre, COALESCE(p.Codigo, '') AS Codigo,
                    SUM(d.CantidadBase) - COALESCE(MAX(dv.Cant), 0) AS Cantidad,
                    SUM(d.Subtotal)     - COALESCE(MAX(dv.Monto), 0) AS Monto
               FROM DetalleFactura d
               JOIN Factura fa  ON fa.IdFactura = d.IdFactura AND fa.Estado = 'Emitida'
               JOIN Producto p  ON p.IdProducto = d.IdProducto
               LEFT JOIN (
                    SELECT dn.IdProducto, SUM(dn.CantidadBase) AS Cant, SUM(dn.Subtotal) AS Monto
                      FROM DetalleNotaCredito dn
                      JOIN NotaCredito nc ON nc.IdNotaCredito = dn.IdNotaCredito AND nc.Estado = 'Emitida'
                      JOIN Factura f2     ON f2.IdFactura = nc.IdFactura
                     WHERE f2.Estado = 'Emitida' AND f2.Fecha >= :d1 AND f2.Fecha < :h1 + INTERVAL 1 DAY
                     GROUP BY dn.IdProducto
               ) dv ON dv.IdProducto = d.IdProducto
              WHERE fa.Fecha >= :d2 AND fa.Fecha < :h2 + INTERVAL 1 DAY
              GROUP BY p.IdProducto, p.Nombre, p.Codigo
             HAVING Cantidad > 0
              ORDER BY $orden DESC, p.Nombre
              LIMIT " . (int) $limite
        );
        $stmt->execute([':d1' => $desde, ':h1' => $hasta, ':d2' => $desde, ':h2' => $hasta]);
        return array_map(fn($f) => [
            'IdProducto' => (int) $f['IdProducto'],
            'Nombre'     => $f['Nombre'],
            'Codigo'     => $f['Codigo'],
            'Cantidad'   => round((float) $f['Cantidad'], 3),
            'Monto'      => round((float) $f['Monto'], 2),
        ], $stmt->fetchAll());
    }

    /**
     * Todo el tablero de gráficas.
     * $comparar: true = contra el período anterior de la misma duración.
     */
    public static function datos(string $desde, string $hasta, bool $comparar, string $metrica, int $limite): array
    {
        $pdo   = self::pdo();
        $dias  = (int) (new DateTimeImmutable($desde))->diff(new DateTimeImmutable($hasta))->days + 1;
        $agrupar = $dias > 62 ? 'mes' : 'dia';

        $actual  = self::ventasRango($pdo, $desde, $hasta, $agrupar);
        $claves  = self::claves($desde, $hasta, $agrupar);
        $serieA  = array_map(fn($k) => round($actual['serie'][$k] ?? 0, 2), $claves);

        $res = [
            'desde' => $desde,
            'hasta' => $hasta,
            'dias' => $dias,
            'agrupar' => $agrupar,
            'etiquetas' => $claves,
            'actual' => [
                'total' => round($actual['total'], 2),
                'facturas' => $actual['facturas'],
                'contado' => round($actual['contado'], 2),
                'credito' => round($actual['credito'], 2),
                'devoluciones' => round(self::devoluciones($pdo, $desde, $hasta), 2),
                'serie' => $serieA,
            ],
            'resultado' => self::resultado($pdo, $desde, $hasta),
            'anterior' => null,
            'productos' => self::topProductos($pdo, $desde, $hasta, $metrica, $limite),
        ];

        if ($comparar) {
            $d0 = new DateTimeImmutable($desde);
            $pHasta = $d0->modify('-1 day')->format('Y-m-d');
            $pDesde = $d0->modify('-' . $dias . ' day')->format('Y-m-d');
            $ant    = self::ventasRango($pdo, $pDesde, $pHasta, $agrupar);
            $clavesP = self::claves($pDesde, $pHasta, $agrupar);
            $serieP  = array_map(fn($k) => round($ant['serie'][$k] ?? 0, 2), $clavesP);
            // misma cantidad de barras que el período actual (por posición)
            $serieP  = array_slice(array_pad($serieP, count($claves), 0), 0, count($claves));
            $res['anterior'] = [
                'desde' => $pDesde,
                'hasta' => $pHasta,
                'total' => round($ant['total'], 2),
                'facturas' => $ant['facturas'],
                'contado' => round($ant['contado'], 2),
                'credito' => round($ant['credito'], 2),
                'devoluciones' => round(self::devoluciones($pdo, $pDesde, $pHasta), 2),
                'serie' => $serieP,
                'resultado' => self::resultado($pdo, $pDesde, $pHasta),
            ];
        }
        return $res;
    }
}
