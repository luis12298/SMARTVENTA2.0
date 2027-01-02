<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo del Dashboard (solo lectura).
 * Solo cuentan facturas EMITIDAS y compras REGISTRADAS (lo anulado no suma).
 */
class DashboardModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Todo el tablero de un día (Y-m-d). */
    public static function resumen(string $fecha): array
    {
        $pdo = self::pdo();
        $p   = [':f1' => $fecha, ':f2' => $fecha];

        // ---- Ventas del día: total, contado, crédito, y por forma de pago
        $stmt = $pdo->prepare(
            "SELECT COUNT(*)                                                         AS Facturas,
                    COALESCE(SUM(fa.Total), 0)                                       AS Total,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Contado' THEN fa.Total END), 0) AS Contado,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Contado' THEN 1 ELSE 0 END), 0) AS NContado,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Credito' THEN fa.Total END), 0) AS Credito,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Credito' THEN 1 ELSE 0 END), 0) AS NCredito,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Contado' AND mp.Nombre = 'Efectivo'      THEN fa.Total END), 0) AS Efectivo,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Contado' AND mp.Nombre = 'Tarjeta'       THEN fa.Total END), 0) AS Tarjeta,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Contado' AND mp.Nombre = 'Transferencia' THEN fa.Total END), 0) AS Transferencia,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Contado' AND mp.Nombre = 'Transferencia' THEN 1 ELSE 0 END), 0) AS NTransferencia
             FROM Venta v
             JOIN Factura fa    ON fa.IdFactura     = v.IdFactura AND fa.Estado = 'Emitida'
             JOIN MetodoPago mp ON mp.IdMetodoPago  = v.IdMetodoPago
             WHERE fa.Fecha >= :f1 AND fa.Fecha < :f2 + INTERVAL 1 DAY"
        );
        $stmt->execute($p);
        $ventas = $stmt->fetch();

        // Ventas pagadas en varias formas: cada parte suma en Efectivo / Tarjeta / Transferencia
        $stmt = $pdo->prepare(
            "SELECT mx.Nombre AS Metodo, COALESCE(SUM(vp.Monto), 0) AS Total, COUNT(*) AS N
             FROM VentaPago vp
             JOIN Venta v        ON v.IdVenta = vp.IdVenta
             JOIN Factura fa     ON fa.IdFactura = v.IdFactura AND fa.Estado = 'Emitida'
             JOIN MetodoPago mx  ON mx.IdMetodoPago = vp.IdMetodoPago
             WHERE fa.Fecha >= :f1 AND fa.Fecha < :f2 + INTERVAL 1 DAY
             GROUP BY mx.Nombre"
        );
        $stmt->execute($p);
        foreach ($stmt->fetchAll() as $parte) {
            if (in_array($parte['Metodo'], ['Efectivo', 'Tarjeta', 'Transferencia'], true)) {
                $ventas[$parte['Metodo']] = (float) $ventas[$parte['Metodo']] + (float) $parte['Total'];
                if ($parte['Metodo'] === 'Transferencia') {
                    $ventas['NTransferencia'] = (int) $ventas['NTransferencia'] + (int) $parte['N'];
                }
            }
        }

        // ---- Devoluciones del día (notas de crédito emitidas)
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS Notas, COALESCE(SUM(Total), 0) AS Total
             FROM NotaCredito
             WHERE Estado = 'Emitida' AND Fecha >= :f1 AND Fecha < :f2 + INTERVAL 1 DAY"
        );
        $stmt->execute($p);
        $devol = $stmt->fetch();

        // ---- Ventas por turno (según el turno de la caja donde se vendió)
        $stmt = $pdo->prepare(
            "SELECT t.Nombre AS Turno, COUNT(*) AS Facturas, COALESCE(SUM(fa.Total), 0) AS Total
             FROM Venta v
             JOIN Factura fa ON fa.IdFactura = v.IdFactura AND fa.Estado = 'Emitida'
             JOIN Caja c     ON c.IdCaja     = v.IdCaja
             JOIN Turno t    ON t.IdTurno    = c.IdTurno
             WHERE fa.Fecha >= :f1 AND fa.Fecha < :f2 + INTERVAL 1 DAY
             GROUP BY t.IdTurno, t.Nombre
             ORDER BY Total DESC"
        );
        $stmt->execute($p);
        $porTurno = $stmt->fetchAll();

        // ---- Compras del día
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS Compras, COALESCE(SUM(Total), 0) AS Total
             FROM Compra
             WHERE Estado = 'Registrada' AND Fecha >= :f1 AND Fecha < :f2 + INTERVAL 1 DAY"
        );
        $stmt->execute($p);
        $compras = $stmt->fetch();

        // ---- Ventas más recientes (las últimas 8, de cualquier día)
        $recientes = $pdo->query(
            "SELECT fa.IdFactura, fa.NoFactura, fa.Fecha, COALESCE(fa.ClienteNombre, 'Consumidor final') AS Cliente,
                    fa.Total, v.TipoVenta, mp.Nombre AS MetodoPago, fa.EsMayorista
             FROM Factura fa
             JOIN Venta v       ON v.IdFactura    = fa.IdFactura
             JOIN MetodoPago mp ON mp.IdMetodoPago = v.IdMetodoPago
             WHERE fa.Estado = 'Emitida'
             ORDER BY fa.Fecha DESC, fa.IdFactura DESC
             LIMIT 8"
        )->fetchAll();

        // ---- Compras más recientes (las últimas 8)
        $comprasRecientes = $pdo->query(
            "SELECT c.IdCompra, c.NoDocumento, c.Fecha, c.Total, p.Nombre AS Proveedor
             FROM Compra c
             JOIN Proveedor p ON p.IdProveedor = c.IdProveedor
             WHERE c.Estado = 'Registrada'
             ORDER BY c.Fecha DESC, c.IdCompra DESC
             LIMIT 8"
        )->fetchAll();

        // ---- Clientes (sin contar a Consumidor Final)
        $clientes = $pdo->query(
            "SELECT COUNT(*) AS Total, COALESCE(SUM(EsMayorista = 1), 0) AS Mayoristas
             FROM Cliente
             WHERE Estado = 1 AND IdCliente <> 1"
        )->fetch();

        // ---- Créditos por cobrar (saldo pendiente total, de cualquier fecha)
        $porCobrar = $pdo->query(
            "SELECT COUNT(*) AS Creditos, COALESCE(SUM(Saldo), 0) AS Saldo
             FROM Credito
             WHERE Estado = 'Pendiente' AND Saldo > 0"
        )->fetch();

        return [
            'fecha'            => $fecha,
            'ventas'           => $ventas,
            'devoluciones'     => $devol,
            'porTurno'         => $porTurno,
            'compras'          => $compras,
            'recientes'        => $recientes,
            'comprasRecientes' => $comprasRecientes,
            'clientes'         => $clientes,
            'porCobrar'        => $porCobrar,
        ];
    }
}
