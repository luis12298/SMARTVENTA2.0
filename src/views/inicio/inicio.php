<style>
    .inicio-grid .tile {
        display: block;
        min-height: 205px;
        text-align: center;
        color: inherit;
        text-decoration: none;
        padding: 18px 14px 16px;
        transition: transform .12s ease, box-shadow .12s ease;
        cursor: pointer;
    }

    .inicio-grid .tile:hover,
    .inicio-grid .tile:focus-visible {
        transform: translateY(-3px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, .18);
        outline: none;
    }

    .inicio-grid .tile .tile-img {
        height: 92px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
    }

    .inicio-grid .tile .tile-img img {
        max-height: 92px;
        max-width: 100%;
        object-fit: contain;
    }

    .inicio-grid .tile .tile-img i {
        font-size: 3.6rem;
        color: #1565c0;
    }

    .inicio-grid .tile .tile-tit {
        font-size: 1.15rem;
        font-weight: 500;
        line-height: 1.25;
    }

    .inicio-grid .tile .tile-desc {
        font-size: .8rem;
        color: #777;
        margin-top: 4px;
        line-height: 1.3;
    }

    .inicio-grid .col {
        margin-bottom: 16px;
    }
</style>

<div class="row">
    <div class="col s12">
        <div class="row inicio-grid" id="inicioGrid"></div>
    </div>
</div>

<script>
    window.__moduleInit = function() {

        /* =====================================================================
         *  CONFIGURACIÓN DE LOS BOTONES  (edite solo esta lista)
         *   titulo : texto grande del botón
         *   desc   : texto pequeño debajo
         *   img    : ruta de la imagen (si no existe, se muestra el ícono de respaldo)
         *   icono  : ícono Bootstrap Icons de respaldo
         *   ruta   : a dónde lleva. Debe ser la MISMA ruta/href que usa su menú lateral
         *            para ese módulo (ej. 'venta', '#/venta', 'views/venta/', etc.)
         * ===================================================================== */
        const IMG = 'src/assets/images/'; // carpeta donde pondrá las imágenes

        const MODULOS = [{
                titulo: 'Realizar una venta',
                desc: 'Hacer una venta al contado o a crédito',
                img: IMG + 'venta.png',
                icono: 'bi-bag-check',
                ruta: 'ventas'
            },
            {
                titulo: 'Facturas',
                desc: 'Ver, imprimir o anular facturas',
                img: IMG + 'facturas.png',
                icono: 'bi-receipt',
                ruta: 'facturas'
            },
            {
                titulo: 'Devoluciones',
                desc: 'Notas de crédito por devolución de mercadería',
                img: IMG + 'devoluciones.png',
                icono: 'bi-arrow-return-left',
                ruta: 'devoluciones'
            },
            {
                titulo: 'Compras',
                desc: 'Registrar compras a proveedores',
                img: IMG + 'compras.png',
                icono: 'bi-cart-plus',
                ruta: 'compras'
            },
            {
                titulo: 'Proveedores',
                desc: 'Registrar o editar proveedores',
                img: IMG + 'proveedores.png',
                icono: 'bi-truck',
                ruta: 'proveedores'
            },
            {
                titulo: 'Cuentas por pagar',
                desc: 'Registrar o ver cuentas por pagar a proveedores',
                img: IMG + 'cuentaspagar.png',
                icono: 'bi-upc-scan',
                ruta: 'cuentas_pagar'
            },
            {
                titulo: 'Productos',
                desc: 'Registrar, editar o dar de baja productos',
                img: IMG + 'productos.png',
                icono: 'bi-box-seam',
                ruta: 'productos'
            },
            {
                titulo: 'Servicios',
                desc: 'Registrar, editar los servicios',
                img: IMG + 'servicios.png',
                icono: 'bi-box-seam',
                ruta: 'servicios'
            },
            {
                titulo: 'Inventario',
                desc: 'Ver existencias, entradas y salidas de productos',
                img: IMG + 'inventario.png',
                icono: 'bi-box-fill',
                ruta: 'inventario'
            },
            {
                titulo: 'Mis clientes',
                desc: 'Registrar, editar o dar de baja clientes',
                img: IMG + 'clientes.png',
                icono: 'bi-people',
                ruta: 'clientes'
            },
            {
                titulo: 'Abonos',
                desc: 'Registrar o ver abonos de créditos',
                img: IMG + 'abonos.png',
                icono: 'bi-cash-coin',
                ruta: 'cuentas_cobrar'
            },
            {
                titulo: 'Caja',
                desc: 'Ingresos, gastos y cierre de caja',
                img: IMG + 'caja.png',
                icono: 'bi-cash-stack',
                ruta: 'caja_movimientos'
            },
            {
                titulo: 'Escritorio',
                desc: 'Resumen de todos los movimientos de su tienda',
                img: IMG + 'dashboard.png',
                icono: 'bi-speedometer2',
                ruta: 'dashboard'
            },




            {
                titulo: 'Gráficas',
                desc: 'Compare ventas y vea los productos más vendidos',
                img: IMG + 'graficas.png',
                icono: 'bi-bar-chart-line',
                ruta: 'graficas'
            },
            {
                titulo: 'Reportes',
                desc: 'Reporte de caja, ventas al contado o a crédito',
                img: IMG + 'reportes.png',
                icono: 'bi-file-earmark-text',
                ruta: 'reportes'
            },
            {
                titulo: 'Usuarios',
                desc: 'Administrar usuarios, roles y permisos',
                img: IMG + 'usuarios.png',
                icono: 'bi-shield-check',
                ruta: 'usuarios'
            },

            {
                titulo: 'Ajustes',
                desc: 'Datos de su tienda, ISV, impresora y más',
                img: IMG + 'ajustes.png',
                icono: 'bi-gear',
                ruta: 'configuracion'
            }
        ];

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));

        // ---------- pintar ----------
        const $g = $('#inicioGrid').empty();
        MODULOS.forEach((m, i) => {
            $g.append(`
                <div class="col s6 m4 l3">
                    <a href="#!" class="card tile" data-i="${i}" title="${esc(m.titulo)}">
                        <div class="tile-img">
                            <img src="${esc(m.img)}" alt="" loading="lazy">
                        </div>
                        <div class="tile-tit">${esc(m.titulo)}</div>
                        <div class="tile-desc">${esc(m.desc)}</div>
                    </a>
                </div>`);
        });

        // Si la imagen aún no existe, se muestra el ícono de respaldo (así nunca queda un cuadro roto)
        $g.find('.tile-img img').each(function() {
            const $img = $(this);
            const poner = () => $img.replaceWith(`<i class="bi ${MODULOS[$img.closest('.tile').data('i')].icono}"></i>`);
            this.addEventListener('error', poner);
            if (this.complete && this.naturalWidth === 0) poner();
        });

        // ---------- navegación ----------
        // Primero intenta "pulsar" el mismo enlace del menú lateral (así el router de su sistema hace todo
        // como siempre: marca el menú activo, carga la vista y llama a __moduleInit). Si no lo encuentra, navega directo.
        function ir(ruta) {
            const enlace = Array.from(document.querySelectorAll('a[href]')).find(a =>
                !a.closest('#inicioGrid') && (a.getAttribute('href') === ruta || a.getAttribute('href') === '#' + ruta ||
                    a.getAttribute('href') === '#/' + ruta || a.dataset.module === ruta || a.dataset.modulo === ruta));
            if (enlace) return enlace.click();
            window.location.href = ruta;
        }

        $g.on('click', '.tile', function(e) {
            e.preventDefault();
            ir(MODULOS[$(this).data('i')].ruta);
        });
    };
</script>