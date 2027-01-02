<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Reportes (solo lectura).
 * Cada reporte devuelve:  ['columnas' => [...], 'filas' => [...], 'totales' => [clave => suma]]
 *   columna = ['k' => clave, 't' => título, 'tipo' => texto|fecha|fechahora|dinero|num|entero|pct|estado, 'sum' => bool]
 * El reporte "resumen" devuelve además 'kpis', 'estado' y 'secciones'.
 * Solo cuentan facturas EMITIDAS, compras REGISTRADAS y notas de crédito EMITIDAS (salvo que el reporte
 * muestre explícitamente anuladas). La utilidad es ESTIMADA: usa el costo actual del producto.
 */
class ReporteModel
{
    public const LIMITE = 5000;

    /** Catálogo: id => [nombre, grupo, descripción, filtros que usa] */
    public static function catalogo(): array
    {
        return [
            'resumen'          => ['Resumen ejecutivo',         'General',    'Vista general del negocio: ventas, utilidad, compras, cobros, pagos e inventario.', ['rango']],
            'ventas'           => ['Ventas (facturas)',         'Ventas',     'Detalle de cada factura emitida o anulada.', ['rango', 'estadoFactura', 'tipoVenta', 'usuario']],
            'ventas_dia'       => ['Ventas por día',            'Ventas',     'Total vendido, devuelto y neto de cada día.', ['rango']],
            'ventas_producto'  => ['Ventas por producto',       'Ventas',     'Unidades, venta, costo y utilidad estimada por producto.', ['rango', 'categoria', 'buscar']],
            'ventas_cliente'   => ['Ventas por cliente',        'Ventas',     'Cuánto compró cada cliente en el período.', ['rango', 'buscar']],
            'ventas_cajero'    => ['Ventas por cajero y turno', 'Ventas',     'Rendimiento de cada cajero por turno.', ['rango']],
            'devoluciones'     => ['Devoluciones (notas de crédito)', 'Ventas', 'Notas de crédito emitidas y su reembolso.', ['rango']],
            'compras'          => ['Compras',                   'Compras',    'Detalle de compras a proveedores.', ['rango', 'estadoCompra', 'tipoCompra', 'proveedor']],
            'compras_proveedor' => ['Compras por proveedor',     'Compras',    'Total comprado y saldo por pagar de cada proveedor.', ['rango']],
            'cxc'              => ['Cuentas por cobrar',        'Créditos',   'Créditos de clientes con su saldo y días de atraso.', ['estadoCuenta', 'buscar']],
            'cobros'           => ['Cobros (abonos de clientes)', 'Créditos', 'Abonos recibidos de clientes.', ['rango', 'usuario']],
            'cxp'              => ['Cuentas por pagar',         'Créditos',   'Compras a crédito con su saldo y días de atraso.', ['estadoCuenta', 'proveedor']],
            'pagos_proveedor'  => ['Pagos a proveedores',       'Créditos',   'Pagos realizados a proveedores.', ['rango', 'proveedor']],
            'inventario'       => ['Inventario valorizado',     'Inventario', 'Existencias al costo y al precio de venta, con alertas.', ['situacion', 'categoria', 'buscar']],
            'kardex'           => ['Kardex de un producto',     'Inventario', 'Todos los movimientos de un producto.', ['rango', 'producto']],
            'caja'             => ['Cierres de caja',           'Caja',       'Arqueo de cada caja: esperado, contado y diferencia.', ['rango', 'estadoCaja', 'usuario']],
            'caja_movimientos' => ['Ingresos y gastos de caja', 'Caja',       'Entradas y salidas manuales registradas en caja.', ['rango', 'usuario']],
        ];
    }

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Listas para los filtros. */
    public static function opciones(): array
    {
        $pdo = self::pdo();
        return [
            'usuarios'    => $pdo->query("SELECT IdUsuario, COALESCE(NULLIF(NombreCompleto, ''), Usuario) AS Nombre FROM Usuario ORDER BY Nombre")->fetchAll(),
            'proveedores' => $pdo->query('SELECT IdProveedor, Nombre FROM Proveedor ORDER BY Nombre')->fetchAll(),
            'categorias'  => $pdo->query('SELECT IdCategoria, Descripcion AS Nombre FROM Categoria ORDER BY Descripcion')->fetchAll(),
            'productos'   => $pdo->query('SELECT IdProducto, Nombre, COALESCE(Codigo, \'\') AS Codigo FROM Producto ORDER BY Nombre')->fetchAll(),
        ];
    }

    public static function negocio(): array
    {
        $r = self::pdo()->query('SELECT Nombre, Telefono, Direccion, RTN FROM Configuracion ORDER BY IdConfiguracion LIMIT 1')->fetch();
        return $r ?: ['Nombre' => 'Mi negocio', 'Telefono' => '', 'Direccion' => '', 'RTN' => ''];
    }

    /** Genera un reporte. $f: desde, hasta (Y-m-d) y los filtros opcionales. */
    public static function generar(string $tipo, array $f): array
    {
        $pdo = self::pdo();
        $r = match ($tipo) {
            'resumen'           => self::resumen($pdo, $f),
            'ventas'            => self::ventas($pdo, $f),
            'ventas_dia'        => self::ventasDia($pdo, $f),
            'ventas_producto'   => self::ventasProducto($pdo, $f),
            'ventas_cliente'    => self::ventasCliente($pdo, $f),
            'ventas_cajero'     => self::ventasCajero($pdo, $f),
            'devoluciones'      => self::devoluciones($pdo, $f),
            'compras'           => self::compras($pdo, $f),
            'compras_proveedor' => self::comprasProveedor($pdo, $f),
            'cxc'               => self::cxc($pdo, $f),
            'cobros'            => self::cobros($pdo, $f),
            'cxp'               => self::cxp($pdo, $f),
            'pagos_proveedor'   => self::pagosProveedor($pdo, $f),
            'inventario'        => self::inventario($pdo, $f),
            'kardex'            => self::kardex($pdo, $f),
            'caja'              => self::caja($pdo, $f),
            'caja_movimientos'  => self::cajaMovimientos($pdo, $f),
        };
        return $r;
    }

    // ------------------------------------------------------------------
    //  Utilidades
    // ------------------------------------------------------------------
    private static function col(string $k, string $t, string $tipo = 'texto', bool $sum = false): array
    {
        return ['k' => $k, 't' => $t, 'tipo' => $tipo, 'sum' => $sum];
    }

    private static function consulta(PDO $pdo, string $sql, array $p = []): array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    private static function escalar(PDO $pdo, string $sql, array $p = []): float
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($p);
        return (float) ($stmt->fetchColumn() ?: 0);
    }

    /** Convierte tipos numéricos y calcula totales. $excluir(fila) => true no suma al total. */
    private static function armar(array $columnas, array $filas, ?callable $excluir = null): array
    {
        $totales = [];
        foreach ($columnas as $c) {
            if ($c['sum']) {
                $totales[$c['k']] = 0.0;
            }
        }
        foreach ($filas as &$fila) {
            foreach ($columnas as $c) {
                if (in_array($c['tipo'], ['dinero', 'num', 'entero', 'pct'], true) && isset($fila[$c['k']])) {
                    $fila[$c['k']] = $c['tipo'] === 'entero' ? (int) $fila[$c['k']] : (float) $fila[$c['k']];
                }
            }
            if (!$excluir || !$excluir($fila)) {
                foreach ($totales as $k => $_) {
                    $totales[$k] += (float) ($fila[$k] ?? 0);
                }
            }
        }
        unset($fila);
        foreach ($totales as $k => $v) {
            $totales[$k] = round($v, 3);
        }
        return ['columnas' => $columnas, 'filas' => $filas, 'totales' => $totales, 'truncado' => count($filas) >= self::LIMITE];
    }

    /** Cláusula de rango [desde, hasta] sobre una columna datetime. */
    private static function rango(string $col, array $f, array &$p): string
    {
        $p[] = $f['desde'];
        $p[] = $f['hasta'];
        return "$col >= ? AND $col < ? + INTERVAL 1 DAY";
    }

    private static function like(string $v): string
    {
        return '%' . addcslashes($v, '%_\\') . '%';
    }

    private static function lim(): string
    {
        return ' LIMIT ' . self::LIMITE;
    }

    // ------------------------------------------------------------------
    //  Núcleo de ventas por producto (neto de devoluciones), reutilizado por el resumen
    // ------------------------------------------------------------------
    private static function filasVentaProducto(PDO $pdo, array $f, bool $limitar = true): array
    {
        $p = [$f['desde'], $f['hasta']];                       // subconsulta de devoluciones
        $w = [self::rango('fa.Fecha', $f, $p)];
        if (!empty($f['categoria'])) {
            $w[] = 'p.IdCategoria = ?';
            $p[] = (int) $f['categoria'];
        }
        if (($f['buscar'] ?? '') !== '') {
            $w[] = '(p.Nombre LIKE ? OR p.Codigo LIKE ?)';
            $p[] = self::like($f['buscar']);
            $p[] = self::like($f['buscar']);
        }
        $sql = "SELECT x.*, x.Venta - x.Costo AS Utilidad,
                       IF(x.Venta > 0, (x.Venta - x.Costo) / x.Venta * 100, 0) AS Margen
                  FROM (
                    SELECT p.IdProducto, COALESCE(p.Codigo, '') AS Codigo, p.Nombre, COALESCE(c.Descripcion, '') AS Categoria,
                           SUM(d.CantidadBase) - COALESCE(MAX(dv.Cant), 0) AS Unidades,
                           SUM(d.Subtotal)     - COALESCE(MAX(dv.Monto), 0) AS Venta,
                           (SUM(d.CantidadBase) - COALESCE(MAX(dv.Cant), 0)) * p.PrecioCompra AS Costo
                      FROM DetalleFactura d
                      JOIN Factura fa ON fa.IdFactura = d.IdFactura AND fa.Estado = 'Emitida'
                      JOIN Producto p ON p.IdProducto = d.IdProducto
                      LEFT JOIN Categoria c ON c.IdCategoria = p.IdCategoria
                      LEFT JOIN (
                            SELECT dn.IdProducto, SUM(dn.CantidadBase) AS Cant, SUM(dn.Subtotal) AS Monto
                              FROM DetalleNotaCredito dn
                              JOIN NotaCredito nc ON nc.IdNotaCredito = dn.IdNotaCredito AND nc.Estado = 'Emitida'
                              JOIN Factura f2     ON f2.IdFactura = nc.IdFactura
                             WHERE f2.Estado = 'Emitida' AND f2.Fecha >= ? AND f2.Fecha < ? + INTERVAL 1 DAY
                             GROUP BY dn.IdProducto
                      ) dv ON dv.IdProducto = d.IdProducto
                     WHERE " . implode(' AND ', $w) . "
                     GROUP BY p.IdProducto, p.Codigo, p.Nombre, c.Descripcion, p.PrecioCompra
                  ) x
                 WHERE x.Unidades > 0
                 ORDER BY x.Venta DESC, x.Nombre" . ($limitar ? self::lim() : '');
        return self::consulta($pdo, $sql, $p);
    }

    // ------------------------------------------------------------------
    //  Reportes
    // ------------------------------------------------------------------
    private static function ventas(PDO $pdo, array $f): array
    {
        $p = [];
        $w = [self::rango('fa.Fecha', $f, $p)];
        if (in_array($f['estadoFactura'] ?? '', ['Emitida', 'Anulada'], true)) {
            $w[] = 'fa.Estado = ?';
            $p[] = $f['estadoFactura'];
        }
        if (in_array($f['tipoVenta'] ?? '', ['Contado', 'Credito'], true)) {
            $w[] = 'v.TipoVenta = ?';
            $p[] = $f['tipoVenta'];
        }
        if (!empty($f['usuario'])) {
            $w[] = 'fa.user_create = ?';
            $p[] = (int) $f['usuario'];
        }
        $filas = self::consulta(
            $pdo,
            "SELECT fa.Fecha, fa.NoFactura, COALESCE(fa.ClienteNombre, 'Consumidor final') AS Cliente,
                    u.Usuario AS Cajero, v.TipoVenta AS Tipo, mp.Nombre AS Metodo,
                    IF(fa.EsMayorista = 1, 'Mayorista', 'Normal') AS Precio,
                    fa.Subtotal, fa.Descuento, fa.Impuesto, fa.Total, fa.Estado
               FROM Factura fa
               JOIN Venta v        ON v.IdFactura = fa.IdFactura
               JOIN MetodoPago mp  ON mp.IdMetodoPago = v.IdMetodoPago
               JOIN Usuario u      ON u.IdUsuario = fa.user_create
              WHERE " . implode(' AND ', $w) . ' ORDER BY fa.Fecha DESC, fa.IdFactura DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Fecha', 'Fecha', 'fechahora'),
            self::col('NoFactura', 'Factura'),
            self::col('Cliente', 'Cliente'),
            self::col('Cajero', 'Cajero'),
            self::col('Tipo', 'Tipo'),
            self::col('Metodo', 'Pago'),
            self::col('Precio', 'Precio'),
            self::col('Subtotal', 'Subtotal', 'dinero', true),
            self::col('Descuento', 'Desc.', 'dinero', true),
            self::col('Impuesto', 'ISV', 'dinero', true),
            self::col('Total', 'Total', 'dinero', true),
            self::col('Estado', 'Estado', 'estado'),
        ], $filas, fn($r) => $r['Estado'] === 'Anulada');
    }

    private static function ventasDia(PDO $pdo, array $f): array
    {
        $p = [];
        $v = self::consulta(
            $pdo,
            "SELECT DATE(fa.Fecha) AS Dia, COUNT(*) AS Facturas,
                    SUM(CASE WHEN v.TipoVenta = 'Contado' THEN fa.Total ELSE 0 END) AS Contado,
                    SUM(CASE WHEN v.TipoVenta = 'Credito' THEN fa.Total ELSE 0 END) AS Credito,
                    SUM(fa.Total) AS Total
               FROM Factura fa JOIN Venta v ON v.IdFactura = fa.IdFactura
              WHERE fa.Estado = 'Emitida' AND " . self::rango('fa.Fecha', $f, $p) . ' GROUP BY Dia',
            $p
        );
        $p = [];
        $d = self::consulta(
            $pdo,
            "SELECT DATE(Fecha) AS Dia, SUM(Total) AS Total FROM NotaCredito
              WHERE Estado = 'Emitida' AND " . self::rango('Fecha', $f, $p) . ' GROUP BY Dia',
            $p
        );
        $dev = array_column($d, 'Total', 'Dia');
        $filas = [];
        foreach ($v as $r) {
            $x = (float) ($dev[$r['Dia']] ?? 0);
            unset($dev[$r['Dia']]);
            $filas[$r['Dia']] = $r + ['Devoluciones' => $x, 'Neto' => (float) $r['Total'] - $x];
        }
        foreach ($dev as $dia => $x) {
            $filas[$dia] = ['Dia' => $dia, 'Facturas' => 0, 'Contado' => 0, 'Credito' => 0, 'Total' => 0, 'Devoluciones' => (float) $x, 'Neto' => -(float) $x];
        }
        krsort($filas);
        return self::armar([
            self::col('Dia', 'Día', 'fecha'),
            self::col('Facturas', 'Facturas', 'entero', true),
            self::col('Contado', 'Contado', 'dinero', true),
            self::col('Credito', 'Crédito', 'dinero', true),
            self::col('Total', 'Ventas', 'dinero', true),
            self::col('Devoluciones', 'Devoluciones', 'dinero', true),
            self::col('Neto', 'Neto', 'dinero', true),
        ], array_values($filas));
    }

    private static function ventasProducto(PDO $pdo, array $f): array
    {
        return self::armar([
            self::col('Codigo', 'Código'),
            self::col('Nombre', 'Producto'),
            self::col('Categoria', 'Categoría'),
            self::col('Unidades', 'Unidades', 'num', true),
            self::col('Venta', 'Venta', 'dinero', true),
            self::col('Costo', 'Costo (est.)', 'dinero', true),
            self::col('Utilidad', 'Utilidad (est.)', 'dinero', true),
            self::col('Margen', 'Margen %', 'pct'),
        ], self::filasVentaProducto($pdo, $f));
    }

    private static function ventasCliente(PDO $pdo, array $f): array
    {
        $p = [];
        $w = ["fa.Estado = 'Emitida'", self::rango('fa.Fecha', $f, $p)];
        if (($f['buscar'] ?? '') !== '') {
            $w[] = "COALESCE(fa.ClienteNombre, 'Consumidor final') LIKE ?";
            $p[] = self::like($f['buscar']);
        }
        $filas = self::consulta(
            $pdo,
            "SELECT COALESCE(fa.ClienteNombre, 'Consumidor final') AS Cliente, COALESCE(fa.IdCliente, 0) AS IdCliente,
                    COUNT(*) AS Facturas,
                    SUM(CASE WHEN v.TipoVenta = 'Contado' THEN fa.Total ELSE 0 END) AS Contado,
                    SUM(CASE WHEN v.TipoVenta = 'Credito' THEN fa.Total ELSE 0 END) AS Credito,
                    SUM(fa.Total) AS Total, SUM(fa.Total) / COUNT(*) AS Promedio, MAX(fa.Fecha) AS Ultima
               FROM Factura fa JOIN Venta v ON v.IdFactura = fa.IdFactura
              WHERE " . implode(' AND ', $w) . ' GROUP BY Cliente, IdCliente ORDER BY Total DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Cliente', 'Cliente'),
            self::col('Facturas', 'Facturas', 'entero', true),
            self::col('Contado', 'Contado', 'dinero', true),
            self::col('Credito', 'Crédito', 'dinero', true),
            self::col('Total', 'Total', 'dinero', true),
            self::col('Promedio', 'Promedio', 'dinero'),
            self::col('Ultima', 'Última compra', 'fechahora'),
        ], $filas);
    }

    private static function ventasCajero(PDO $pdo, array $f): array
    {
        $p = [];
        $filas = self::consulta(
            $pdo,
            "SELECT u.Usuario AS Cajero, t.Nombre AS Turno, COUNT(*) AS Facturas,
                    SUM(CASE WHEN v.TipoVenta = 'Contado' THEN fa.Total ELSE 0 END) AS Contado,
                    SUM(CASE WHEN v.TipoVenta = 'Credito' THEN fa.Total ELSE 0 END) AS Credito,
                    SUM(fa.Total) AS Total, SUM(fa.Total) / COUNT(*) AS Promedio
               FROM Factura fa
               JOIN Venta v   ON v.IdFactura = fa.IdFactura
               JOIN Caja c    ON c.IdCaja = v.IdCaja
               JOIN Turno t   ON t.IdTurno = c.IdTurno
               JOIN Usuario u ON u.IdUsuario = fa.user_create
              WHERE fa.Estado = 'Emitida' AND " . self::rango('fa.Fecha', $f, $p) . '
              GROUP BY u.IdUsuario, u.Usuario, t.IdTurno, t.Nombre ORDER BY Total DESC',
            $p
        );
        return self::armar([
            self::col('Cajero', 'Cajero'),
            self::col('Turno', 'Turno'),
            self::col('Facturas', 'Facturas', 'entero', true),
            self::col('Contado', 'Contado', 'dinero', true),
            self::col('Credito', 'Crédito', 'dinero', true),
            self::col('Total', 'Total', 'dinero', true),
            self::col('Promedio', 'Promedio', 'dinero'),
        ], $filas);
    }

    private static function devoluciones(PDO $pdo, array $f): array
    {
        $p = [];
        $filas = self::consulta(
            $pdo,
            "SELECT nc.Fecha, nc.NoNotaCredito AS Nota, fa.NoFactura AS Factura,
                    COALESCE(nc.ClienteNombre, 'Consumidor final') AS Cliente, nc.Motivo,
                    IF(nc.ReingresaStock = 1, 'Sí', 'No') AS Reingreso,
                    nc.Total, nc.AplicadoCredito AS Credito, nc.Reembolso, u.Usuario AS Usuario
               FROM NotaCredito nc
               JOIN Factura fa ON fa.IdFactura = nc.IdFactura
               JOIN Usuario u  ON u.IdUsuario = nc.user_create
              WHERE nc.Estado = 'Emitida' AND " . self::rango('nc.Fecha', $f, $p) . ' ORDER BY nc.Fecha DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Fecha', 'Fecha', 'fechahora'),
            self::col('Nota', 'Nota'),
            self::col('Factura', 'Factura'),
            self::col('Cliente', 'Cliente'),
            self::col('Motivo', 'Motivo'),
            self::col('Reingreso', 'Reingresa stock'),
            self::col('Total', 'Total', 'dinero', true),
            self::col('Credito', 'Rebaja de crédito', 'dinero', true),
            self::col('Reembolso', 'Reembolso', 'dinero', true),
            self::col('Usuario', 'Usuario'),
        ], $filas);
    }

    private static function compras(PDO $pdo, array $f): array
    {
        $p = [];
        $w = [self::rango('c.Fecha', $f, $p)];
        if (in_array($f['estadoCompra'] ?? '', ['Registrada', 'Anulada'], true)) {
            $w[] = 'c.Estado = ?';
            $p[] = $f['estadoCompra'];
        }
        if (in_array($f['tipoCompra'] ?? '', ['Contado', 'Credito'], true)) {
            $w[] = 'c.TipoCompra = ?';
            $p[] = $f['tipoCompra'];
        }
        if (!empty($f['proveedor'])) {
            $w[] = 'c.IdProveedor = ?';
            $p[] = (int) $f['proveedor'];
        }
        $filas = self::consulta(
            $pdo,
            "SELECT c.Fecha, c.IdCompra, COALESCE(c.NoDocumento, '') AS Documento, pr.Nombre AS Proveedor, c.TipoCompra AS Tipo,
                    u.Usuario AS Usuario, c.Total, COALESCE(cp.Saldo, 0) AS Saldo, c.Estado
               FROM Compra c
               JOIN Proveedor pr ON pr.IdProveedor = c.IdProveedor
               JOIN Usuario u    ON u.IdUsuario = c.user_create
               LEFT JOIN CuentaPagar cp ON cp.IdCompra = c.IdCompra AND cp.Estado = 'Pendiente'
              WHERE " . implode(' AND ', $w) . ' ORDER BY c.Fecha DESC, c.IdCompra DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Fecha', 'Fecha', 'fecha'),
            self::col('IdCompra', '#', 'entero'),
            self::col('Documento', 'Documento'),
            self::col('Proveedor', 'Proveedor'),
            self::col('Tipo', 'Tipo'),
            self::col('Usuario', 'Registró'),
            self::col('Total', 'Total', 'dinero', true),
            self::col('Saldo', 'Saldo por pagar', 'dinero', true),
            self::col('Estado', 'Estado', 'estado'),
        ], $filas, fn($r) => $r['Estado'] === 'Anulada');
    }

    private static function comprasProveedor(PDO $pdo, array $f): array
    {
        $p = [];
        $filas = self::consulta(
            $pdo,
            "SELECT pr.Nombre AS Proveedor, COUNT(*) AS Compras,
                    SUM(CASE WHEN c.TipoCompra = 'Contado' THEN c.Total ELSE 0 END) AS Contado,
                    SUM(CASE WHEN c.TipoCompra = 'Credito' THEN c.Total ELSE 0 END) AS Credito,
                    SUM(c.Total) AS Total, COALESCE(SUM(cp.Saldo), 0) AS Saldo, MAX(c.Fecha) AS Ultima
               FROM Compra c
               JOIN Proveedor pr ON pr.IdProveedor = c.IdProveedor
               LEFT JOIN CuentaPagar cp ON cp.IdCompra = c.IdCompra AND cp.Estado = 'Pendiente'
              WHERE c.Estado = 'Registrada' AND " . self::rango('c.Fecha', $f, $p) . '
              GROUP BY pr.IdProveedor, pr.Nombre ORDER BY Total DESC',
            $p
        );
        return self::armar([
            self::col('Proveedor', 'Proveedor'),
            self::col('Compras', 'Compras', 'entero', true),
            self::col('Contado', 'Contado', 'dinero', true),
            self::col('Credito', 'Crédito', 'dinero', true),
            self::col('Total', 'Total comprado', 'dinero', true),
            self::col('Saldo', 'Saldo por pagar', 'dinero', true),
            self::col('Ultima', 'Última compra', 'fecha'),
        ], $filas);
    }

    private static function cxc(PDO $pdo, array $f): array
    {
        $p = [];
        $w = [];
        switch ($f['estadoCuenta'] ?? 'Pendiente') {
            case 'Vencida':
                $w[] = "cr.Estado = 'Pendiente' AND cr.FechaVencimiento IS NOT NULL AND cr.FechaVencimiento < CURDATE()";
                break;
            case 'Pagado':
                $w[] = "cr.Estado = 'Pagado'";
                break;
            case 'Todas':
                $w[] = "cr.Estado <> 'Anulado'";
                break;
            default:
                $w[] = "cr.Estado = 'Pendiente'";
        }
        if (($f['buscar'] ?? '') !== '') {
            $w[] = '(CONCAT(cl.Nombre, \' \', COALESCE(cl.Apellido, \'\')) LIKE ? OR fa.NoFactura LIKE ?)';
            $p[] = self::like($f['buscar']);
            $p[] = self::like($f['buscar']);
        }
        $filas = self::consulta(
            $pdo,
            "SELECT TRIM(CONCAT(cl.Nombre, ' ', COALESCE(cl.Apellido, ''))) AS Cliente, COALESCE(cl.Telefono, '') AS Telefono,
                    fa.NoFactura AS Factura, fa.Fecha, cr.FechaVencimiento AS Vence, cr.MontoTotal AS Total,
                    cr.MontoTotal - cr.Saldo AS Abonado, cr.Saldo,
                    IF(cr.Estado = 'Pendiente' AND cr.FechaVencimiento < CURDATE(), DATEDIFF(CURDATE(), cr.FechaVencimiento), 0) AS Dias,
                    IF(cr.Estado = 'Pendiente' AND cr.FechaVencimiento < CURDATE(), 'Vencido', cr.Estado) AS Estado
               FROM Credito cr
               JOIN Cliente cl ON cl.IdCliente = cr.IdCliente
               JOIN Factura fa ON fa.IdFactura = cr.IdFactura
              WHERE " . implode(' AND ', $w) . ' ORDER BY Dias DESC, cr.FechaVencimiento IS NULL, cr.FechaVencimiento, cl.Nombre' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Cliente', 'Cliente'),
            self::col('Telefono', 'Teléfono'),
            self::col('Factura', 'Factura'),
            self::col('Fecha', 'Fecha', 'fecha'),
            self::col('Vence', 'Vence', 'fecha'),
            self::col('Total', 'Total', 'dinero', true),
            self::col('Abonado', 'Abonado', 'dinero', true),
            self::col('Saldo', 'Saldo', 'dinero', true),
            self::col('Dias', 'Días atraso', 'entero'),
            self::col('Estado', 'Estado', 'estado'),
        ], $filas);
    }

    private static function cobros(PDO $pdo, array $f): array
    {
        $p = [];
        $w = [self::rango('a.date_create', $f, $p)];
        if (!empty($f['usuario'])) {
            $w[] = 'a.user_create = ?';
            $p[] = (int) $f['usuario'];
        }
        $filas = self::consulta(
            $pdo,
            "SELECT a.date_create AS Fecha, TRIM(CONCAT(cl.Nombre, ' ', COALESCE(cl.Apellido, ''))) AS Cliente, fa.NoFactura AS Factura,
                    mp.Nombre AS Metodo, COALESCE(a.Observacion, '') AS Observacion, u.Usuario AS Cajero, a.Monto, a.Estado
               FROM AbonoCredito a
               JOIN Credito cr    ON cr.IdCredito = a.IdCredito
               JOIN Cliente cl    ON cl.IdCliente = cr.IdCliente
               JOIN Factura fa    ON fa.IdFactura = cr.IdFactura
               JOIN MetodoPago mp ON mp.IdMetodoPago = a.IdMetodoPago
               JOIN Usuario u     ON u.IdUsuario = a.user_create
              WHERE " . implode(' AND ', $w) . ' ORDER BY a.date_create DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Fecha', 'Fecha', 'fechahora'),
            self::col('Cliente', 'Cliente'),
            self::col('Factura', 'Factura'),
            self::col('Metodo', 'Método'),
            self::col('Observacion', 'Observación'),
            self::col('Cajero', 'Cajero'),
            self::col('Monto', 'Monto', 'dinero', true),
            self::col('Estado', 'Estado', 'estado'),
        ], $filas, fn($r) => $r['Estado'] === 'Anulado');
    }

    private static function cxp(PDO $pdo, array $f): array
    {
        $p = [];
        $w = [];
        switch ($f['estadoCuenta'] ?? 'Pendiente') {
            case 'Vencida':
                $w[] = "cp.Estado = 'Pendiente' AND cp.FechaVencimiento IS NOT NULL AND cp.FechaVencimiento < CURDATE()";
                break;
            case 'Pagado':
                $w[] = "cp.Estado = 'Pagada'";
                break;
            case 'Todas':
                $w[] = "cp.Estado <> 'Anulada'";
                break;
            default:
                $w[] = "cp.Estado = 'Pendiente'";
        }
        if (!empty($f['proveedor'])) {
            $w[] = 'cp.IdProveedor = ?';
            $p[] = (int) $f['proveedor'];
        }
        $filas = self::consulta(
            $pdo,
            "SELECT pr.Nombre AS Proveedor, COALESCE(c.NoDocumento, '') AS Documento, c.Fecha, cp.FechaVencimiento AS Vence,
                    cp.MontoTotal AS Total, cp.MontoTotal - cp.Saldo AS Pagado, cp.Saldo,
                    IF(cp.Estado = 'Pendiente' AND cp.FechaVencimiento < CURDATE(), DATEDIFF(CURDATE(), cp.FechaVencimiento), 0) AS Dias,
                    IF(cp.Estado = 'Pendiente' AND cp.FechaVencimiento < CURDATE(), 'Vencido', cp.Estado) AS Estado
               FROM CuentaPagar cp
               JOIN Compra c     ON c.IdCompra = cp.IdCompra
               JOIN Proveedor pr ON pr.IdProveedor = cp.IdProveedor
              WHERE " . implode(' AND ', $w) . ' ORDER BY Dias DESC, cp.FechaVencimiento IS NULL, cp.FechaVencimiento, pr.Nombre' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Proveedor', 'Proveedor'),
            self::col('Documento', 'Documento'),
            self::col('Fecha', 'Fecha', 'fecha'),
            self::col('Vence', 'Vence', 'fecha'),
            self::col('Total', 'Total', 'dinero', true),
            self::col('Pagado', 'Pagado', 'dinero', true),
            self::col('Saldo', 'Saldo', 'dinero', true),
            self::col('Dias', 'Días atraso', 'entero'),
            self::col('Estado', 'Estado', 'estado'),
        ], $filas);
    }

    private static function pagosProveedor(PDO $pdo, array $f): array
    {
        $p = [];
        $w = [self::rango('pg.Fecha', $f, $p)];
        if (!empty($f['proveedor'])) {
            $w[] = 'cp.IdProveedor = ?';
            $p[] = (int) $f['proveedor'];
        }
        $filas = self::consulta(
            $pdo,
            "SELECT pg.Fecha, pr.Nombre AS Proveedor, COALESCE(c.NoDocumento, '') AS Documento, mp.Nombre AS Metodo,
                    COALESCE(pg.Referencia, '') AS Referencia, u.Usuario AS Cajero, pg.Monto, pg.Estado
               FROM PagoProveedor pg
               JOIN CuentaPagar cp ON cp.IdCuentaPagar = pg.IdCuentaPagar
               JOIN Compra c       ON c.IdCompra = cp.IdCompra
               JOIN Proveedor pr   ON pr.IdProveedor = cp.IdProveedor
               JOIN MetodoPago mp  ON mp.IdMetodoPago = pg.IdMetodoPago
               JOIN Usuario u      ON u.IdUsuario = pg.user_create
              WHERE " . implode(' AND ', $w) . ' ORDER BY pg.Fecha DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Fecha', 'Fecha', 'fechahora'),
            self::col('Proveedor', 'Proveedor'),
            self::col('Documento', 'Documento'),
            self::col('Metodo', 'Método'),
            self::col('Referencia', 'Referencia'),
            self::col('Cajero', 'Cajero'),
            self::col('Monto', 'Monto', 'dinero', true),
            self::col('Estado', 'Estado', 'estado'),
        ], $filas, fn($r) => $r['Estado'] === 'Anulado');
    }

    private static function inventario(PDO $pdo, array $f): array
    {
        $p = [];
        $w = ['p.Estado = 1', 'p.EsServicio = 0'];
        if (!empty($f['categoria'])) {
            $w[] = 'p.IdCategoria = ?';
            $p[] = (int) $f['categoria'];
        }
        if (($f['buscar'] ?? '') !== '') {
            $w[] = '(p.Nombre LIKE ? OR p.Codigo LIKE ?)';
            $p[] = self::like($f['buscar']);
            $p[] = self::like($f['buscar']);
        }
        $sit = "CASE WHEN p.Stock <= 0 THEN 'Agotado'
                     WHEN p.FechaVencimiento IS NOT NULL AND p.FechaVencimiento < CURDATE() THEN 'Vencido'
                     WHEN p.Stock <= p.StockMinimo THEN 'Bajo mínimo'
                     WHEN p.FechaVencimiento IS NOT NULL AND p.FechaVencimiento <= CURDATE() + INTERVAL 30 DAY THEN 'Por vencer'
                     ELSE 'Normal' END";
        $filtro = match ($f['situacion'] ?? '') {
            'bajo'       => "Situacion IN ('Agotado', 'Bajo mínimo')",
            'agotado'    => "Situacion = 'Agotado'",
            'por_vencer' => "Situacion IN ('Por vencer', 'Vencido')",
            default      => '1 = 1',
        };
        $filas = self::consulta(
            $pdo,
            "SELECT * FROM (
                SELECT COALESCE(p.Codigo, '') AS Codigo, p.Nombre AS Producto, COALESCE(c.Descripcion, '') AS Categoria,
                       COALESCE(u.Prefijo, u.Nombre) AS Unidad, p.Stock, p.StockMinimo AS Minimo,
                       p.PrecioCompra AS Costo, p.Stock * p.PrecioCompra AS ValorCosto,
                       p.PrecioVenta AS Precio, p.Stock * p.PrecioVenta AS ValorVenta,
                       p.FechaVencimiento AS Vence, $sit AS Situacion
                  FROM Producto p
                  LEFT JOIN Categoria c ON c.IdCategoria = p.IdCategoria
                  LEFT JOIN Unidad u    ON u.IdUnidad = p.IdUnidad
                 WHERE " . implode(' AND ', $w) . "
             ) t WHERE $filtro ORDER BY Producto" . self::lim(),
            $p
        );
        return self::armar([
            self::col('Codigo', 'Código'),
            self::col('Producto', 'Producto'),
            self::col('Categoria', 'Categoría'),
            self::col('Unidad', 'Unidad'),
            self::col('Stock', 'Stock', 'num', false),
            self::col('Minimo', 'Mínimo', 'num'),
            self::col('Costo', 'Costo', 'dinero'),
            self::col('ValorCosto', 'Valor al costo', 'dinero', true),
            self::col('Precio', 'Precio', 'dinero'),
            self::col('ValorVenta', 'Valor de venta', 'dinero', true),
            self::col('Vence', 'Vence', 'fecha'),
            self::col('Situacion', 'Situación', 'estado'),
        ], $filas);
    }

    private static function kardex(PDO $pdo, array $f): array
    {
        if (empty($f['producto'])) {
            throw new InvalidArgumentException('Seleccione el producto para ver su kardex.');
        }
        $p = [(int) $f['producto']];
        $w = ['m.IdProducto = ?', self::rango('m.date_create', $f, $p)];
        $filas = self::consulta(
            $pdo,
            "SELECT m.date_create AS Fecha, m.TipoMovimiento AS Tipo, m.Cantidad, m.StockResultante AS Saldo,
                    COALESCE(m.IdReferencia, '') AS Referencia, COALESCE(m.Observacion, '') AS Observacion, u.Usuario AS Usuario
               FROM MovimientoInventario m
               JOIN Usuario u ON u.IdUsuario = m.user_create
              WHERE " . implode(' AND ', $w) . ' ORDER BY m.IdMovimientoInventario DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Fecha', 'Fecha', 'fechahora'),
            self::col('Tipo', 'Movimiento'),
            self::col('Cantidad', 'Cantidad', 'num'),
            self::col('Saldo', 'Stock resultante', 'num'),
            self::col('Referencia', 'Ref.'),
            self::col('Observacion', 'Observación'),
            self::col('Usuario', 'Usuario'),
        ], $filas);
    }

    private static function caja(PDO $pdo, array $f): array
    {
        $p = [];
        $w = [self::rango('c.FechaApertura', $f, $p)];
        if (in_array($f['estadoCaja'] ?? '', ['Abierta', 'Cerrada'], true)) {
            $w[] = 'c.Estado = ?';
            $p[] = $f['estadoCaja'];
        }
        if (!empty($f['usuario'])) {
            $w[] = 'c.IdUsuario = ?';
            $p[] = (int) $f['usuario'];
        }
        $filas = self::consulta(
            $pdo,
            "SELECT c.IdCaja, c.FechaApertura AS Apertura, c.FechaCierre AS Cierre, u.Usuario AS Cajero, t.Nombre AS Turno,
                    c.Apertura AS Fondo, fn_caja_efectivo(c.IdCaja) AS Esperado,
                    c.Cierre AS Contado,
                    IF(c.Estado = 'Cerrada', c.Cierre - fn_caja_efectivo(c.IdCaja), NULL) AS Diferencia, c.Estado
               FROM Caja c
               JOIN Usuario u ON u.IdUsuario = c.IdUsuario
               JOIN Turno t   ON t.IdTurno = c.IdTurno
              WHERE " . implode(' AND ', $w) . ' ORDER BY c.IdCaja DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('IdCaja', 'Caja', 'entero'),
            self::col('Apertura', 'Apertura', 'fechahora'),
            self::col('Cierre', 'Cierre', 'fechahora'),
            self::col('Cajero', 'Cajero'),
            self::col('Turno', 'Turno'),
            self::col('Fondo', 'Fondo inicial', 'dinero', true),
            self::col('Esperado', 'Efectivo esperado', 'dinero', true),
            self::col('Contado', 'Efectivo contado', 'dinero', true),
            self::col('Diferencia', 'Diferencia', 'dinero', true),
            self::col('Estado', 'Estado', 'estado'),
        ], $filas);
    }

    private static function cajaMovimientos(PDO $pdo, array $f): array
    {
        $p = [];
        $w = ["m.Origen = 'Manual'", self::rango('m.date_create', $f, $p)];
        if (!empty($f['usuario'])) {
            $w[] = 'm.user_create = ?';
            $p[] = (int) $f['usuario'];
        }
        $filas = self::consulta(
            $pdo,
            "SELECT m.date_create AS Fecha, m.IdCaja AS Caja, m.TipoMovimiento AS Tipo, m.Detalle,
                    u.Usuario AS Usuario, IF(m.TipoMovimiento = 'Entrada', m.Monto, 0) AS Ingreso,
                    IF(m.TipoMovimiento = 'Salida', m.Monto, 0) AS Gasto, m.Estado
               FROM CajaMovimientos m JOIN Usuario u ON u.IdUsuario = m.user_create
              WHERE " . implode(' AND ', $w) . ' ORDER BY m.date_create DESC' . self::lim(),
            $p
        );
        return self::armar([
            self::col('Fecha', 'Fecha', 'fechahora'),
            self::col('Caja', 'Caja', 'entero'),
            self::col('Tipo', 'Tipo'),
            self::col('Detalle', 'Concepto'),
            self::col('Usuario', 'Registró'),
            self::col('Ingreso', 'Ingreso', 'dinero', true),
            self::col('Gasto', 'Gasto', 'dinero', true),
            self::col('Estado', 'Estado', 'estado'),
        ], $filas, fn($r) => $r['Estado'] === 'Anulado');
    }

    // ------------------------------------------------------------------
    //  Resumen ejecutivo
    // ------------------------------------------------------------------
    private static function resumen(PDO $pdo, array $f): array
    {
        $p = [];
        $v = self::consulta(
            $pdo,
            "SELECT COUNT(*) AS Facturas, COALESCE(SUM(fa.Total), 0) AS Total,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Contado' THEN fa.Total END), 0) AS Contado,
                    COALESCE(SUM(CASE WHEN v.TipoVenta = 'Credito' THEN fa.Total END), 0) AS Credito
               FROM Factura fa JOIN Venta v ON v.IdFactura = fa.IdFactura
              WHERE fa.Estado = 'Emitida' AND " . self::rango('fa.Fecha', $f, $p),
            $p
        )[0];

        $p = [];
        $devol = self::escalar($pdo, "SELECT COALESCE(SUM(Total), 0) FROM NotaCredito WHERE Estado = 'Emitida' AND " . self::rango('Fecha', $f, $p), $p);
        $p = [];
        $compras = self::consulta(
            $pdo,
            "SELECT COUNT(*) AS N, COALESCE(SUM(Total), 0) AS Total,
                    COALESCE(SUM(CASE WHEN TipoCompra = 'Credito' THEN Total END), 0) AS Credito
               FROM Compra WHERE Estado = 'Registrada' AND " . self::rango('Fecha', $f, $p),
            $p
        )[0];
        $p = [];
        $cobros = self::escalar($pdo, "SELECT COALESCE(SUM(Monto), 0) FROM AbonoCredito WHERE Estado = 'Aplicado' AND " . self::rango('date_create', $f, $p), $p);
        $p = [];
        $pagos = self::escalar($pdo, "SELECT COALESCE(SUM(Monto), 0) FROM PagoProveedor WHERE Estado = 'Aplicado' AND " . self::rango('Fecha', $f, $p), $p);
        $p = [];
        $gastos = self::escalar($pdo, "SELECT COALESCE(SUM(Monto), 0) FROM CajaMovimientos WHERE Origen = 'Manual' AND TipoMovimiento = 'Salida' AND Estado = 'Activo' AND " . self::rango('date_create', $f, $p), $p);

        $prod = self::filasVentaProducto($pdo, $f, false);
        $utilidad = 0.0;
        $ventaProd = 0.0;
        foreach ($prod as $r) {
            $utilidad  += (float) $r['Utilidad'];
            $ventaProd += (float) $r['Venta'];
        }
        $netas = (float) $v['Total'] - $devol;

        // ---- estado actual (no depende del rango)
        $cxc = self::consulta(
            $pdo,
            "SELECT COALESCE(SUM(Saldo), 0) AS Saldo, COUNT(*) AS N,
                    COALESCE(SUM(IF(FechaVencimiento < CURDATE(), Saldo, 0)), 0) AS Vencido
               FROM Credito WHERE Estado = 'Pendiente'"
        )[0];
        $cxp = self::consulta(
            $pdo,
            "SELECT COALESCE(SUM(Saldo), 0) AS Saldo, COUNT(*) AS N,
                    COALESCE(SUM(IF(FechaVencimiento < CURDATE(), Saldo, 0)), 0) AS Vencido
               FROM CuentaPagar WHERE Estado = 'Pendiente'"
        )[0];
        $inv = self::consulta(
            $pdo,
            "SELECT COALESCE(SUM(Stock * PrecioCompra), 0) AS Costo, COALESCE(SUM(Stock * PrecioVenta), 0) AS Venta,
                    COALESCE(SUM(Stock <= 0), 0) AS Agotados,
                    COALESCE(SUM(Stock > 0 AND Stock <= StockMinimo), 0) AS Bajos,
                    COALESCE(SUM(FechaVencimiento IS NOT NULL AND FechaVencimiento <= CURDATE() + INTERVAL 30 DAY), 0) AS PorVencer
               FROM Producto WHERE Estado = 1 AND EsServicio = 0"
        )[0];
        $clientes = (int) self::escalar($pdo, 'SELECT COUNT(*) FROM Cliente WHERE Estado = 1');

        $kpis = [
            ['t' => 'Ventas del período',     'v' => (float) $v['Total'],  'tipo' => 'dinero', 'sub' => $v['Facturas'] . ' facturas', 'color' => 'primary'],
            ['t' => 'Ventas netas',           'v' => $netas,               'tipo' => 'dinero', 'sub' => 'Ventas − devoluciones (' . number_format($devol, 2) . ')', 'color' => 'success'],
            ['t' => 'Utilidad estimada',      'v' => $utilidad,            'tipo' => 'dinero', 'sub' => $ventaProd > 0 ? 'Margen ' . number_format($utilidad / $ventaProd * 100, 1) . '% (según costo actual)' : 'Según costo actual', 'color' => 'success'],
            ['t' => 'Compras del período',    'v' => (float) $compras['Total'], 'tipo' => 'dinero', 'sub' => $compras['N'] . ' compras · a crédito ' . number_format((float) $compras['Credito'], 2), 'color' => 'warning'],
            ['t' => 'Ventas de contado',      'v' => (float) $v['Contado'], 'tipo' => 'dinero', 'sub' => '', 'color' => 'primary'],
            ['t' => 'Ventas a crédito',       'v' => (float) $v['Credito'], 'tipo' => 'dinero', 'sub' => '', 'color' => 'primary'],
            ['t' => 'Cobros a clientes',      'v' => $cobros,              'tipo' => 'dinero', 'sub' => 'Abonos aplicados', 'color' => 'success'],
            ['t' => 'Pagos a proveedores',    'v' => $pagos,               'tipo' => 'dinero', 'sub' => 'Pagos aplicados', 'color' => 'warning'],
            ['t' => 'Gastos de caja',         'v' => $gastos,              'tipo' => 'dinero', 'sub' => 'Salidas manuales', 'color' => 'danger'],
        ];
        $estado = [
            ['t' => 'Por cobrar a clientes',  'v' => (float) $cxc['Saldo'], 'tipo' => 'dinero', 'sub' => $cxc['N'] . ' créditos · vencido ' . number_format((float) $cxc['Vencido'], 2), 'color' => 'warning'],
            ['t' => 'Por pagar a proveedores', 'v' => (float) $cxp['Saldo'], 'tipo' => 'dinero', 'sub' => $cxp['N'] . ' cuentas · vencido ' . number_format((float) $cxp['Vencido'], 2), 'color' => 'danger'],
            ['t' => 'Inventario al costo',    'v' => (float) $inv['Costo'], 'tipo' => 'dinero', 'sub' => 'A precio de venta ' . number_format((float) $inv['Venta'], 2), 'color' => 'primary'],
            ['t' => 'Productos con alerta',   'v' => (int) $inv['Agotados'] + (int) $inv['Bajos'], 'tipo' => 'entero', 'sub' => $inv['Agotados'] . ' agotados · ' . $inv['Bajos'] . ' bajo mínimo · ' . $inv['PorVencer'] . ' por vencer', 'color' => 'danger'],
            ['t' => 'Clientes activos',       'v' => $clientes,            'tipo' => 'entero', 'sub' => '', 'color' => 'primary'],
        ];

        // ---- secciones: tablas cortas
        $top = array_slice($prod, 0, 5);
        $secciones = [];
        $secciones[] = ['titulo' => 'Los 5 productos que más vendieron'] + self::armar([
            self::col('Nombre', 'Producto'),
            self::col('Unidades', 'Unidades', 'num', true),
            self::col('Venta', 'Venta', 'dinero', true),
            self::col('Utilidad', 'Utilidad (est.)', 'dinero', true),
        ], $top);

        $p = [];
        $secciones[] = ['titulo' => 'Ventas por forma de pago'] + self::armar([
            self::col('Metodo', 'Forma de pago'),
            self::col('Facturas', 'Facturas', 'entero', true),
            self::col('Total', 'Total', 'dinero', true),
        ], self::consulta(
            $pdo,
            "SELECT Metodo, COUNT(*) AS Facturas, SUM(Total) AS Total FROM (
                SELECT CASE WHEN v.TipoVenta = 'Credito' THEN 'Crédito' ELSE mp.Nombre END AS Metodo, fa.Total AS Total
                  FROM Factura fa JOIN Venta v ON v.IdFactura = fa.IdFactura JOIN MetodoPago mp ON mp.IdMetodoPago = v.IdMetodoPago
                 WHERE fa.Estado = 'Emitida' AND mp.Nombre <> 'Mixto' AND " . self::rango('fa.Fecha', $f, $p) . "
                UNION ALL
                SELECT mx.Nombre, vp.Monto
                  FROM Factura fa JOIN Venta v ON v.IdFactura = fa.IdFactura
                  JOIN VentaPago vp ON vp.IdVenta = v.IdVenta JOIN MetodoPago mx ON mx.IdMetodoPago = vp.IdMetodoPago
                 WHERE fa.Estado = 'Emitida' AND " . self::rango('fa.Fecha', $f, $p) . "
               ) t GROUP BY Metodo ORDER BY Total DESC",

            $p
        ));

        $cajeros = self::ventasCajero($pdo, $f);
        $secciones[] = ['titulo' => 'Ventas por cajero y turno'] + [
            'columnas' => array_values(array_filter($cajeros['columnas'], fn($c) => in_array($c['k'], ['Cajero', 'Turno', 'Facturas', 'Total'], true))),
            'filas'    => $cajeros['filas'],
            'totales' => array_intersect_key($cajeros['totales'], ['Facturas' => 1, 'Total' => 1]),
        ];

        return ['kpis' => $kpis, 'estado' => $estado, 'secciones' => $secciones, 'columnas' => [], 'filas' => [], 'totales' => []];
    }
}
