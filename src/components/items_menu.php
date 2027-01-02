<?php
$currentRoute = $currentRoute ?? 'dashboard';

// ─── Menú completo ─────────────────────────────────────────────────────────
$menu = [
    ['route' => 'inicio', 'icon' => 'fas fa-home', 'label' => 'Inicio'],
    ['route' => 'dashboard', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
    ['route' => 'ventas',    'icon' => 'fas fa-money-bill-wave', 'label' => 'Ventas'],
    ['route' => 'facturas',  'icon' => 'fas fa-file-invoice',      'label' => 'Facturas'],
    ['route' => 'devoluciones',  'icon' => 'fas fa-undo-alt',      'label' => 'Devoluciones'],
    ['route' => 'cotizacion',  'icon' => 'fas fa-file-contract',   'label' => 'Cotizaciones'],

    [
        'route'    => 'producto',   // ruta ficticia, nunca se navega
        'icon'     => 'fas fa-box',
        'label'    => 'Productos',
        'dropdown' => true,
        'children' => [
            ['route' => 'productos',  'label' => 'Lista de productos'],
            ['route' => 'inventario', 'label' => 'Inventario'],
            ['route' => 'servicios', 'label' => 'Servicios'],

            ['route' => 'importar',   'label' => 'Importar productos'],
            ['route' => 'promocion',  'label' => 'Promociones de paquete'],
        ],
    ],
    [
        'route' => 'compras',
        'icon' => 'fas fa-shopping-cart',
        'label' => 'Compras',
        'dropdown' => true,
        'children' => [
            ['route' => 'compras', 'label' => 'Órdenes de compra'],
            ['route' => 'historial_compras', 'label' => 'Historial de compras'],
            ['route' => 'proveedores', 'label' => 'Proveedores'],
            ['route' => 'cuentas_pagar', 'label' => 'Cuentas por pagar'],
        ],
    ],

    [
        'route' => 'cliente',
        'icon' => 'fas fa-users',
        'label' => 'Clientes',
        'dropdown' => true,
        'children' => [
            ['route' => 'clientes', 'label' => 'Lista de clientes'],
            ['route' => 'cuentas_cobrar', 'label' => 'Cuentas por cobrar'],
        ],

    ],
    [
        'route' => 'caja',
        'icon' => 'fas fa-cash-register',
        'label' => 'Cajas',
        'dropdown' => true,
        'children' => [
            ['route' => 'caja_movimientos', 'label' => 'Movimientos de caja'],
        ],
    ],
    ['route' => 'reportesCajas',    'icon' => 'fas fa-chart-line',               'label' => 'Reportes de Caja'],
    [
        'route'    => 'usuario',    // ruta ficticia, nunca se navega
        'icon'     => 'fas fa-user-shield',
        'label'    => 'Usuarios',
        'dropdown' => true,
        'children' => [
            ['route' => 'usuarios', 'label' => 'Lista de usuarios'],
        ],
    ],
    [
        'route'    => 'reportes',    // ruta ficticia, nunca se navega
        'icon'     => 'fas fa-chart-pie',
        'label'    => 'Reportes',
        'dropdown' => true,
        'children' => [
            ['route' => 'reportes', 'label' => 'Reportes'],
            ['route' => 'graficas', 'label' => 'Gráficas'],
        ],
    ],
    [
        'route'    => 'administracion',    // ruta ficticia, nunca se navega
        'icon'     => 'fas fa-cogs',
        'label'    => 'Administración',
        'dropdown' => true,
        'children' => [
            ['route' => 'usuarios', 'label' => 'Usuarios'],
            ['route' => 'app_movil', 'label' => 'App móvil'],
            ['route' => 'multicaja', 'label' => 'Multicaja'],
            ['route' => 'configuracion', 'label' => 'Configuración'],
            ['route' => 'bitacora', 'label' => 'Bitácora'],
        ],
    ],
    ['route' => 'faq', 'icon' => 'fas fa-circle-question', 'label' => 'FAQ '],

];

// ─── Accesos por rol ────────────────────────────────────────────────────────
// Una línea por opción del menú: quién la ve.  A = Administrador, J = Jefe, C = Cajero.
// Para dar o quitar una opción a un rol, solo se cambian las letras de su línea.
// (Las opciones dentro de un desplegable —ej. Servicios, Inventario— siguen a su menú padre.)
$permisos = [
    // INICIO / PRINCIPAL
    'inicio'         => 'AJC',
    'dashboard'      => 'AJ',

    // FACTURACIÓN
    'ventas'         => 'AJC',   // el Administrador la ve bloqueada: no abre caja
    'facturas'       => 'AJC',
    'devoluciones'   => 'AJ',
    'cotizacion'     => 'AJC',

    // INVENTARIOS (Productos, Categorías, Servicios, Inventario, Importar, Promociones)
    'producto'       => 'AJ',

    // COMPRAS (Órdenes, Historial, Proveedores, Cuentas por pagar)
    'compras'        => 'AJ',

    // CLIENTES (Lista, Cuentas por cobrar)
    'cliente'        => 'AJC',

    // CAJA
    'caja'           => 'AJC',
    'reportesCajas'  => 'AJ',

    // REPORTES (Reportes, Gráficas)
    'reportes'       => 'AJC',

    // ADMINISTRACIÓN
    'usuario'        => 'J',     // el Administrador entra a Usuarios desde "Administración"
    'administracion' => 'A',     // Usuarios, App móvil, Multicaja, Configuración

    // AYUDA
    'faq'            => 'AJC',
];

$letraRol = ['Administrador' => 'A', 'Jefe' => 'J', 'Cajero' => 'C'];
$accesos  = [];
foreach ($letraRol as $nombreRol => $letra) {
    $accesos[$nombreRol] = array_keys(array_filter($permisos, fn($roles) => str_contains($roles, $letra)));
}

$rol        = $_SESSION['rol'] ?? 'Cajero';
$rolAccesos = $accesos[$rol] ?? [];

$menuFiltrado = array_filter($menu, fn($item) => in_array($item['route'], $rolAccesos));

// ─── Secciones del sidebar ──────────────────────────────────────────────────
$secciones = [
    'INICIO'         => ['inicio'],
    'PRINCIPAL'      => ['dashboard'],
    'FACTURACION'    => ['ventas', 'facturas', 'devoluciones', 'cotizacion'],
    'COMPRAS'   => ['compras', 'historial_compras', 'proveedores', 'cuentas_pagar'],
    'INVENTARIOS' => ['producto'],
    'CLIENTES'        => ['cliente', 'cuentas_cobrar'],
    'PROVEEDORES'      => ['proveedores'],
    'CAJA'            => ['caja', 'caja_movimientos'],
    'REPORTES'        => ['reportes', 'graficas'],
    'ADMINISTRACION'  => ['administracion', 'usuario'],
    'FAQ'  => ['faq'],
];

$menuOrganizado = [];
foreach ($secciones as $nombre => $routes) {
    $items = array_filter($menuFiltrado, fn($i) => in_array($i['route'], $routes));
    if (!empty($items)) {
        $menuOrganizado[$nombre] = array_values($items);
    }
}

$sectionKeys    = array_keys($menuOrganizado);
$lastSectionKey = end($sectionKeys);

// ─── Helpers de estado activo ───────────────────────────────────────────────

/**
 * Devuelve 'active' si algún hijo coincide con la ruta actual.
 * Ignora la ruta ficticia del padre.
 */
function isDropdownActive(array $item, string $currentRoute): string
{
    if (empty($item['dropdown'])) return '';

    foreach ($item['children'] as $child) {
        if ($child['route'] === $currentRoute) return 'active';
    }

    return '';
}

/**
 * Devuelve 'open' si el submenu debe estar abierto al cargar la página.
 */
function isSubmenuOpen(array $item, string $currentRoute): string
{
    return isDropdownActive($item, $currentRoute) ? 'open' : '';
}

/**
 * Devuelve 'active' si el sublink coincide exactamente con la ruta actual.
 */
function isChildActive(string $childRoute, string $currentRoute): string
{
    return $childRoute === $currentRoute ? 'active' : '';
}
