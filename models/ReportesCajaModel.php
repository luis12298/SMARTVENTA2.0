<?php
require_once __DIR__ . '/../config/conexion.php';

class ReportesCajaModel
{
    public static function montoApertura(int $idCaja): float
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT MontoInicial 
         FROM Caja 
         WHERE IdCaja = :IdCaja"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (float)$stmt->fetchColumn();
    }
    // contar ventas por caja
    public static function contarVentasPorCaja(int $idCaja): int
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT COUNT(*) AS total 
         FROM Factura 
         JOIN Orden ON Orden.IdOrden = Factura.IdOrden
         WHERE Orden.IdCaja = :IdCaja"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (int)$stmt->fetchColumn();
    }
    // total vendido por caja
    public static function totalVendidoPorCaja(int $idCaja): float
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT SUM(Factura.Total) AS totalVendido 
         FROM Factura 
         JOIN Orden ON Orden.IdOrden = Factura.IdOrden
         WHERE Orden.IdCaja = :IdCaja"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (float)$stmt->fetchColumn();
    }
    //total vendido en efectivo por caja
    public static function totalEfectivoPorCaja(int $idCaja): float
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT SUM(Factura.Total) AS totalEfectivo 
         FROM Factura 
         JOIN Orden ON Orden.IdOrden = Factura.IdOrden
         WHERE Orden.IdCaja = :IdCaja AND Factura.MetodoPago = 'Efectivo'"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (float)$stmt->fetchColumn();
    }
    // total vendido con tarjeta por caja
    public static function totalTarjetaPorCaja(int $idCaja): float
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT SUM(Factura.Total) AS totalTarjeta 
         FROM Factura 
         JOIN Orden ON Orden.IdOrden = Factura.IdOrden
         WHERE Orden.IdCaja = :IdCaja AND Factura.MetodoPago = 'Tarjeta'"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (float)$stmt->fetchColumn();
    }
    // total vendido por transferencia por caja
    public static function totalTransferenciaPorCaja(int $idCaja): float
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT SUM(Factura.Total) AS totalTransferencia 
         FROM Factura 
         JOIN Orden ON Orden.IdOrden = Factura.IdOrden
         WHERE Orden.IdCaja = :IdCaja AND Factura.MetodoPago = 'Transferencia'"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (float)$stmt->fetchColumn();
    }
    // productos más vendidos por caja
    public static function productosMasVendidosPorCaja(int $idCaja, int $limit = 5): array
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT p.Producto, SUM(od.Cantidad) AS totalVendido 
         FROM DetalleOrden od
         JOIN Producto p ON p.IdProducto = od.IdProducto
         JOIN Orden o ON o.IdOrden = od.IdOrden
         WHERE o.IdCaja = :IdCaja
         GROUP BY p.IdProducto
         ORDER BY totalVendido DESC
         LIMIT :Limit"
        );
        $stmt->bindValue(':IdCaja', $idCaja, PDO::PARAM_INT);
        $stmt->bindValue(':Limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    // métodos de pago por caja
    public static function metodosPagoPorCaja(int $idCaja): array
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT Factura.MetodoPago, SUM(Factura.Total) AS totalPorMetodo 
         FROM Factura 
         JOIN Orden ON Orden.IdOrden = Factura.IdOrden
         WHERE Orden.IdCaja = :IdCaja
         GROUP BY Factura.MetodoPago"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return $stmt->fetchAll();
    }
    // total compras por caja
    public static function totalComprasPorCaja(int $idCaja): int
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT SUM(detallecompra.Cantidad * detallecompra.PrecioCompra) AS totalCompras
FROM compra
JOIN detallecompra ON detallecompra.IdCompra = compra.IdCompra
WHERE compra.IdCaja = :IdCaja"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (int)$stmt->fetchColumn();
    }

    public static function totalGastosPorCaja(int $idCaja): int
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT SUM(m.Monto) AS totalGastos
FROM movimientocaja m
WHERE m.IdCaja = :IdCaja AND m.Tipo = 'Salida'"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (int)$stmt->fetchColumn();
    }
    public static function totalIngresosPorCaja(int $idCaja): int
    {
        $conexion = Conexion::conectar();
        $stmt     = $conexion->prepare(
            "SELECT SUM(m.Monto) AS totalIngresos
FROM movimientocaja m
WHERE m.IdCaja = :IdCaja AND m.Tipo = 'Entrada'"
        );
        $stmt->execute([':IdCaja' => $idCaja]);
        return (int)$stmt->fetchColumn();
    }
}
