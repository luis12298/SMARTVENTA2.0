<?php

/**
 * ¿Está activada la "Pantalla 2 de ventas" en Configuración? Ante cualquier fallo usa la clásica.
 */
function pantallaVentas2(): bool
{
    $f = BASE_PATH . '/models/ConfiguracionModel.php';
    if (!is_file($f)) {
        return false;
    }
    require_once $f;
    return ConfiguracionModel::pantallaVentas2();
}

/**
 * Resuelve una URI a un archivo de vista.
 *
 * @param  string $uri         URI limpia (sin base path ni query string)
 * @param  array  &$params     Parámetros dinámicos extraídos (ej: id)
 * @return string              Ruta absoluta al archivo de vista
 */
function resolveRoute(string $uri, array &$params): string
{
    $base = BASE_PATH . '/src/views';

    // Rutas estáticas
    $static = [
        ''              => $base . '/dashboard/dashboard.php',
        'dashboard'     => $base . '/dashboard/dashboard.php',
        'inicio' => $base . '/inicio/inicio.php',
        // Pantalla 2 de ventas (mosaicos) si está activada en Configuración
        'ventas'        => $base . '/ventas/' . (pantallaVentas2() ? 'ventasv2.php' : 'ventas.php'),
        'cotizacion'   => $base . '/cotizacion/cotizacion.php',


        'editar_perfil' => $base . '/editar_perfil/editar.php',
        'productos'      => $base . '/productos/productos.php',
        'inventario'     => $base . '/inventario/inventario.php',
        'importar' => $base . '/productos/importar.php',
        'proveedores'    => $base . '/proveedores/proveedor.php',
        'clientes'      => $base . '/clientes/clientes.php',
        'compras'       => $base . '/compras/compras.php',
        'historial_compras' => $base . '/compras/historial.php',
        'cuentas_pagar' => $base . '/cuentas_pagar/cuentas.php',
        'cuentas_cobrar' => $base . '/cuentas_cobrar/cuentas.php',
        'devoluciones'   => $base . '/devoluciones/devoluciones.php',
        'usuarios'      => $base . '/usuarios/usuarios.php',
        'facturas'       => $base . '/facturas/facturas.php',
        'caja_movimientos' => $base . '/caja/movimientos.php',
        'cerrar'      => $base . '/caja/cerrar.php',
        'reportes'      => $base . '/reportes/reporte.php',
        'reportesCajas' => $base . '/reportescaja/reporte.php',
        'graficas'      => $base . '/reportes/graficas.php',
        'reporte_ventas' => $base . '/reportes/reporte_ventas.php',
        'configuracion' => $base . '/configuracion/configuracion.php',
        'app_movil'     => $base . '/app_movil/app_movil.php',
        'multicaja'     => $base . '/multicaja/multicaja.php',
        'promocion'    => $base . '/promocion/promocion.php',
        'servicios'    => $base . '/servicios/servicios.php',
        'faq'    => $base . '/faq/faq.php',
        'bitacora'    => $base . '/bitacora/bitacora.php',

    ];

    if (isset($static[$uri])) {
        return $static[$uri];
    }
    if (preg_match('#^([a-z_]+)/(editar|ver|eliminar)/(\d+)$#', $uri, $m)) {
        $params['modulo'] = $m[1];
        $params['accion'] = $m[2];
        $params['id']     = (int) $m[3];

        $file = "$base/{$m[1]}/{$m[2]}.php";
        return file_exists($file) ? $file : "$base/404.php";
    }

    /* ── 3. Rutas con slug string  (ej: productos/categoria/bebidas) ─────── */
    if (preg_match('#^([a-z_]+)/([a-z_]+)/([a-z0-9_-]+)$#', $uri, $m)) {
        $params['modulo'] = $m[1];
        $params['accion'] = $m[2];
        $params['slug']   = $m[3];

        $file = "$base/{$m[1]}/{$m[2]}.php";
        return file_exists($file) ? $file : "$base/404.php";
    }

    /* ── 4. 404 ─────────────────────────────────────────────────────────── */
    return "$base/404.php";
}
