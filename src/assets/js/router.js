(function ($) {
    'use strict';

    const BASE = (window.APP_BASE ?? '').replace(/\/$/, '');
    const $content = $('#page-content');
    const $title = $('#pageTitle');

    /* ──────────────────────────────────────────────────────
       TÍTULOS POR RUTA
    ────────────────────────────────────────────────────── */
    const TITLES = {
        'dashboard': 'Dashboard',
        'ventas': 'Ventas',
        'ventas/nuevo': 'Nueva Venta',
        'clientes': 'Clientes',
        'clientes/nuevo': 'Nuevo Cliente',
        'reportes': 'Reportes',
        'usuarios': 'Usuarios',
        'usuarios/nuevo': 'Nuevo Usuario',
        'usuarios/editar': 'Editar Usuario',
    };

    function getTitle(uri) {
        if (uri === 'index.php' || uri === '') uri = 'dashboard';
        if (TITLES[uri]) return TITLES[uri];
        const base = uri.split('/')[0];
        if (TITLES[base]) return TITLES[base];
        return base.charAt(0).toUpperCase() + base.slice(1).replace(/-/g, ' ');
    }

    /* ──────────────────────────────────────────────────────
       PARSEAR RUTA → { module, action, id }
       ventas/1          → { module:'ventas', action:'1',      id: null }
       ventas/editar/5   → { module:'ventas', action:'editar', id: '5'  }
       ventas/nuevo      → { module:'ventas', action:'nuevo',  id: null }
       dashboard         → { module:'dashboard', action: null, id: null }
    ────────────────────────────────────────────────────── */
    function parseRoute(uri) {
        const parts = uri.split('/');
        return {
            module: parts[0] ?? '',
            action: parts[1] ?? null,
            id: parts[2] ?? null
        };
    }

    /* ──────────────────────────────────────────────────────
       MARCAR ACTIVO EN SIDEBAR
    ────────────────────────────────────────────────────── */
    function setActiveNav(uri) {
        const baseSegment = uri.split('/')[0];

        $('.nav-link').removeClass('active open');
        $('.nav-sublink').removeClass('active');
        $('.nav-submenu').removeClass('open');

        // Link directo (sin dropdown)
        const $direct = $(`.nav-link[data-route="${baseSegment}"]`);
        if ($direct.length) {
            $direct.addClass('active');
            return;
        }

        // Buscar el sublink que coincide con la ruta
        const $sublink = $(`.nav-sublink[data-route="${baseSegment}"]`);
        if ($sublink.length) {
            $sublink.addClass('active');

            // Subir al submenu padre y abrirlo
            const $submenu = $sublink.closest('.nav-submenu');
            $submenu.addClass('open');

            // Activar el nav-link padre del submenu
            $submenu.prev('.nav-link').addClass('active open');
        }
    }

    /* ──────────────────────────────────────────────────────
       LIMPIEZA DE FUNCIONES DE MÓDULO
    ────────────────────────────────────────────────────── */
    const MODULE_FNS = [
        // ventas / POS
        'setCategory', 'clearSearch', 'renderProducts', 'addItem',
        'changeQty', 'removeItem', 'toggleNote', 'saveNote', 'cancelNote',
        'openMesaModal', 'selectMesa', 'terminarPedido', 'cargarPedido', 'guardarPedido',
        // genéricas
        'guardarFormulario', 'eliminarRegistro', 'verDetalle',
        'cargarTabla', 'filtrarTabla', 'exportar', 'confirmarEliminar',
    ];

    function cleanModuleFns() {
        MODULE_FNS.forEach(fn => { if (window[fn]) delete window[fn]; });
    }

    /* ──────────────────────────────────────────────────────
       CONTROLLER DEL MÓDULO ACTIVO
    ────────────────────────────────────────────────────── */
    let moduleController = null;

    function cleanModule() {
        if (moduleController) {
            moduleController.abort();
            moduleController = null;
        }
        $(document).off('.module');
        $content.off('.module');
        cleanModuleFns();
        window.__moduleInit = null;
        window.__moduleSignal = null;
        window.__routeParams = null;
    }

    /* ──────────────────────────────────────────────────────
       CARGAR MÓDULO VÍA AJAX
    ────────────────────────────────────────────────────── */
    let currentUri = null;   // módulo que está en pantalla

    function loadRoute(uri, pushState = true) {
        uri = (uri || 'dashboard').replace(/^\/+/, '');
        if (uri === 'index.php') uri = 'dashboard';
        currentUri = uri;

        // 1. Limpiar módulo anterior
        cleanModule();

        // 2. Nuevo AbortController para este módulo
        moduleController = new AbortController();
        window.__moduleSignal = moduleController.signal;

        // 3. Parsear ruta y exponerla globalmente ANTES de init
        //    ventas/5       → { module:'ventas', action:'5',      id: null }
        //    ventas/editar/5→ { module:'ventas', action:'editar', id: '5'  }
        window.__routeParams = parseRoute(uri);

        // 4. Loader
        $content.html(`
            <div class="spa-loader">
                <div class="loader-ring"></div>
                <p>Cargando módulo…</p>
            </div>
        `);

        // 5. Título y sidebar activo
        $title.text(getTitle(uri));
        setActiveNav(uri);

        // 6. Historial
        if (pushState) {
            history.pushState({ uri }, '', `/${uri}`);
        }

        // 7. Cerrar sidebar mobile
        if (window.innerWidth < 992) {
            $('body').removeClass('mobile-open');
        }

        // 8. Petición AJAX — siempre al módulo base (ventas), no a ventas/5
        //    El ID viaja en __routeParams, no en la URL del servidor
        const params = window.__routeParams;
        const serverUri = params.module; // solo el módulo base

        $.ajax({
            url: `/${serverUri}?ajax=1`,
            type: 'GET',
            success(html) {
                $content.html(html);

                $content.find('script').each(function () {
                    const src = $(this).attr('src');
                    if (src) {
                        $.getScript(src);
                    } else {
                        (new Function($(this).text()))();
                    }
                });

                if (typeof window.__moduleInit === 'function') {
                    window.__moduleInit();
                }

            },
            error(xhr) {
                $content.html(`
                    <div class="not-found">
                        <h2>${xhr.status}</h2>
                        <p>${xhr.status === 404 ? 'Módulo no encontrado.' : 'Error al cargar el módulo.'}</p>
                        <p style="font-size:12px;color:#aaa;margin-top:8px;">
                            <code>GET /${serverUri}?ajax=1</code>
                        </p>
                    </div>
                `);
                console.error('[Router]', xhr.status, xhr.statusText, `→ /${serverUri}?ajax=1`);
            }
        });
    }

    /* ──────────────────────────────────────────────────────
       EVENTOS DE NAVEGACIÓN
    ────────────────────────────────────────────────────── */

    // Links directos del sidebar
    $(document).on('click', '.nav-link[data-route]', function (e) {
        e.preventDefault();
        loadRoute($(this).data('route'));
    });

    // Sublinks del sidebar
    $(document).on('click', '.nav-sublink[data-route]', function (e) {
        e.preventDefault();
        loadRoute($(this).data('route'));
    });

    // Los enlaces vacíos (<a href="#!">: la X de los modales, botones, etc.) no deben navegar:
    // cambiaban la dirección a /ventas#! y el módulo se recargaba, perdiendo lo que el usuario tenía en pantalla
    $(document).on('click', 'a[href="#!"], a[href="#"]', function (e) {
        e.preventDefault();
    });

    // Back / forward del browser
    window.addEventListener('popstate', function (e) {
        const uri = e.state?.uri
            ?? location.pathname.replace(/^\/+/, '')
            ?? 'dashboard';
        // Si solo cambió el "#" de la dirección seguimos en el mismo módulo: no se recarga
        if (uri === currentUri) return;
        loadRoute(uri, false);
    });

    /* ──────────────────────────────────────────────────────
       API GLOBAL DE NAVEGACIÓN

       irA('ventas/5')          → carga módulo ventas con __routeParams.action = '5'
       irA('ventas/editar/5')   → __routeParams = { module:'ventas', action:'editar', id:'5' }
       irAEditar('ventas', 5)   → ventas/editar/5
       irAVer('ventas', 5)      → ventas/ver/5
       irANuevo('usuarios')     → usuarios/nuevo
       navigateTo('dashboard')  → dashboard
    ────────────────────────────────────────────────────── */
    window.irA = (ruta) => loadRoute(ruta);
    window.navigateTo = (uri) => loadRoute(uri);
    window.irAEditar = (modulo, id) => loadRoute(`${modulo}/editar/${id}`);
    window.irAVer = (modulo, id) => loadRoute(`${modulo}/ver/${id}`);
    window.irANuevo = (modulo) => loadRoute(`${modulo}/nuevo`);

    /* ──────────────────────────────────────────────────────
       CARGA INICIAL
    ────────────────────────────────────────────────────── */
    const initialUri = window.APP_ROUTE
        || location.pathname.replace(/^\/+/, '')
        || 'dashboard';

    loadRoute(initialUri, false);

})(jQuery);