<style>
    .rp-menu {
        padding: 0;
    }

    .rp-grupo {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .6px;
        color: #757575;
        padding: 12px 16px 4px;
    }

    .rp-item {
        display: block;
        padding: 7px 16px;
        color: #424242;
        font-size: 14px;
        border-left: 3px solid transparent;
        cursor: pointer;
    }

    .rp-item:hover {
        background: #f5f5f5;
    }

    .rp-item.activo {
        background: #e3f2fd;
        border-left-color: #1976d2;
        color: #0d47a1;
        font-weight: 600;
    }

    .rp-acciones .btn-small {
        margin-left: 6px;
    }

    .rp-meta {
        color: #757575;
        font-size: 13px;
    }

    .rp-scroll {
        max-height: 62vh;
        overflow: auto;
    }

    .rp-scroll thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        cursor: pointer;
        white-space: nowrap;
        user-select: none;
    }

    .rp-scroll thead th .rp-flecha {
        font-size: 10px;
        margin-left: 3px;
        opacity: .8;
    }

    .rp-kpi .kpi-valor {
        font-size: 22px;
        font-weight: 700;
        line-height: 1.2;
    }

    .rp-kpi .kpi-sub {
        font-size: 12px;
        color: #757575;
        min-height: 16px;
    }

    .rp-titulo-sec {
        font-size: 14px;
        font-weight: 700;
        margin: 6px 0 8px;
        color: #424242;
    }

    .rp-neg {
        color: #d32f2f;
    }

    .rp-filtros .input-field,
    .rp-filtros .select-field {
        margin-top: 6px;
        margin-bottom: 6px;
    }

    .rp-rapidos .btn-small {
        margin: 2px 4px 2px 0;
    }
</style>

<div class="row">

    <!-- Catálogo de reportes -->
    <div class="col s12 m4 l3">
        <div class="card card-top-primary">
            <div class="card-header">
                <h3 class="card-header-title"><i class="fa-solid fa-chart-pie me-2"></i>Reportes</h3>
            </div>
            <div class="card-content rp-menu" id="rpMenu"></div>
        </div>
    </div>

    <!-- Reporte -->
    <div class="col s12 m8 l9">

        <div class="card card-top-primary">
            <div class="card-content">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-5 fw-bold" id="rpNombre">Reporte</div>
                        <div class="rp-meta" id="rpDescripcion" style="margin-bottom:10px;"></div>
                    </div>
                </div>
                <div class="row rp-filtros mb-0" id="rpFiltros"></div>
                <div class="rp-rapidos" id="rpRapidos">
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="hoy">Hoy</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="ayer">Ayer</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="7">Últimos 7 días</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="mes">Este mes</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="mesant">Mes anterior</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="anio">Este año</button>
                </div>
            </div>
        </div>

        <div class="alert-box alert-danger d-none" id="rpError"></div>

        <div id="rpResultado" class="d-none">
            <div class="card">
                <div class="card-content">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold" id="rpResTitulo"></div>
                            <div class="rp-meta" id="rpResSub"></div>
                        </div>
                        <div class="rp-acciones nowrap">
                            <button type="button" class="btn-small waves-effect waves-light" id="btnImprimir"><i class="bi bi-printer"></i> Imprimir</button>
                            <button type="button" class="btn-small green darken-1 waves-effect waves-light" id="btnCsv"><i class="bi bi-file-earmark-spreadsheet"></i> Excel (CSV)</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resumen ejecutivo -->
            <div id="rpResumen" class="d-none"></div>

            <!-- Tabla de datos -->
            <div class="card d-none" id="rpTablaCard">
                <div class="card-content">
                    <div class="row mb-0">
                        <div class="input-field col s12 m5">
                            <input type="text" id="txtFiltrarTabla" autocomplete="off">
                            <label for="txtFiltrarTabla">Filtrar en los resultados</label>
                        </div>
                        <div class="col s12 m7 text-end rp-meta" style="padding-top:22px;" id="rpConteo"></div>
                    </div>
                    <div class="table-wrap rp-scroll">
                        <table class="table table-bordered table-hover table-sm" id="dgvReporte"></table>
                    </div>
                    <p class="form-hint" id="rpNota"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ReporteController.php';

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const dinero = n => (Number(n) || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const money = n => 'L ' + dinero(n);
        const num = n => String(parseFloat(Number(n).toFixed(3)));
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const fecha = s => s ? String(s).substring(0, 10).split('-').reverse().join('/') : '';
        const fechaHora = s => s ? fecha(s) + ' ' + String(s).substring(11, 16) : '';
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;

        const CHIP = {
            success: ['Emitida', 'Registrada', 'Pagada', 'Pagado', 'Aplicado', 'Cerrada', 'Normal'],
            danger: ['Anulada', 'Anulado', 'Vencido', 'Vencida', 'Agotado'],
            warning: ['Pendiente', 'Abierta', 'Bajo mínimo', 'Por vencer']
        };
        const chip = v => {
            const c = Object.keys(CHIP).find(k => CHIP[k].includes(v)) || '';
            return `<span class="chip chip-sm ${c ? 'chip-' + c : ''}">${esc(v)}</span>`;
        };

        // ---------- definición de los filtros ----------
        const SEL = {
            estadoFactura: ['Estado', [
                ['', 'Todas'],
                ['Emitida', 'Emitidas'],
                ['Anulada', 'Anuladas']
            ]],
            tipoVenta: ['Tipo de venta', [
                ['', 'Todas'],
                ['Contado', 'Contado'],
                ['Credito', 'Crédito']
            ]],
            estadoCompra: ['Estado', [
                ['', 'Todas'],
                ['Registrada', 'Registradas'],
                ['Anulada', 'Anuladas']
            ]],
            tipoCompra: ['Tipo de compra', [
                ['', 'Todas'],
                ['Contado', 'Contado'],
                ['Credito', 'Crédito']
            ]],
            estadoCuenta: ['Estado', [
                ['Pendiente', 'Pendientes'],
                ['Vencida', 'Vencidas'],
                ['Pagado', 'Pagadas'],
                ['Todas', 'Todas']
            ]],
            situacion: ['Situación', [
                ['', 'Todo el inventario'],
                ['bajo', 'Agotados o bajo mínimo'],
                ['agotado', 'Solo agotados'],
                ['por_vencer', 'Por vencer (30 días) o vencidos']
            ]],
            estadoCaja: ['Estado', [
                ['', 'Todas'],
                ['Cerrada', 'Cerradas'],
                ['Abierta', 'Abiertas']
            ]]
        };
        let OPC = {
            usuarios: [],
            proveedores: [],
            categorias: [],
            productos: []
        };
        const LISTA = {
            usuario: ['Cajero / usuario', () => OPC.usuarios.map(x => [x.IdUsuario, x.Nombre])],
            proveedor: ['Proveedor', () => OPC.proveedores.map(x => [x.IdProveedor, x.Nombre])],
            categoria: ['Categoría', () => OPC.categorias.map(x => [x.IdCategoria, x.Nombre])],
            producto: ['Producto *', () => OPC.productos.map(x => [x.IdProducto, (x.Codigo ? x.Codigo + ' · ' : '') + x.Nombre])]
        };

        let CATALOGO = [];
        let actual = null; // reporte seleccionado
        let valores = {}; // valores de filtros por reporte
        let resultado = null; // último reporte recibido
        let vista = []; // filas visibles (filtradas y ordenadas)
        let orden = {
            k: null,
            asc: true
        };
        let cargando = false;
        let timer = null;

        // ---------- inicio ----------
        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return $('#rpError').text(r.error || 'No se pudo cargar').removeClass('d-none');
            CATALOGO = r.catalogo;
            OPC = r.opciones;
            pintarMenu();
            elegir('resumen');
        }).fail(xhr => $('#rpError').text(errorDe(xhr, 'Error al cargar los reportes')).removeClass('d-none'));

        function pintarMenu() {
            let html = '';
            let g = '';
            CATALOGO.forEach(c => {
                if (c.grupo !== g) {
                    g = c.grupo;
                    html += `<div class="rp-grupo">${esc(g)}</div>`;
                }
                html += `<a class="rp-item" data-id="${c.id}">${esc(c.nombre)}</a>`;
            });
            $('#rpMenu').html(html);
        }
        $('#rpMenu').on('click', '.rp-item', function() {
            elegir($(this).data('id'));
        });

        function valoresPorDefecto() {
            const h = new Date();
            return {
                desde: iso(new Date(h.getFullYear(), h.getMonth(), 1)),
                hasta: iso(h)
            };
        }

        function elegir(id) {
            actual = CATALOGO.find(c => c.id === id);
            if (!valores[id]) valores[id] = valoresPorDefecto();
            $('.rp-item').removeClass('activo').filter(`[data-id="${id}"]`).addClass('activo');
            $('#rpNombre').text(actual.nombre);
            $('#rpDescripcion').text(actual.descripcion);
            pintarFiltros();
            generar();
        }

        function pintarFiltros() {
            const v = valores[actual.id];
            let html = '';
            actual.filtros.forEach(f => {
                if (f === 'rango') {
                    html += `<div class="input-field col s6 m3"><input type="date" id="f_desde" value="${esc(v.desde)}"><label for="f_desde" class="active">Desde</label></div>
                             <div class="input-field col s6 m3"><input type="date" id="f_hasta" value="${esc(v.hasta)}"><label for="f_hasta" class="active">Hasta</label></div>`;
                } else if (f === 'buscar') {
                    html += `<div class="input-field col s12 m4"><input type="text" id="f_buscar" autocomplete="off" value="${esc(v.buscar || '')}"><label for="f_buscar" class="${v.buscar ? 'active' : ''}">Buscar</label></div>`;
                } else if (SEL[f]) {
                    const [t, ops] = SEL[f];
                    const cur = v[f] !== undefined ? v[f] : ops[0][0];
                    html += `<div class="col s12 m3"><div class="select-field"><label>${t}</label><select class="browser-default" id="f_${f}">` +
                        ops.map(o => `<option value="${esc(o[0])}" ${String(o[0]) === String(cur) ? 'selected' : ''}>${esc(o[1])}</option>`).join('') + '</select></div></div>';
                } else if (LISTA[f]) {
                    const [t, fn] = LISTA[f];
                    const cur = v[f] || '';
                    html += `<div class="col s12 m3"><div class="select-field"><label>${t}</label><select class="browser-default" id="f_${f}">` +
                        `<option value="">${f === 'producto' ? 'Seleccione...' : 'Todos'}</option>` +
                        fn().map(o => `<option value="${esc(o[0])}" ${String(o[0]) === String(cur) ? 'selected' : ''}>${esc(o[1])}</option>`).join('') + '</select></div></div>';
                }
            });
            $('#rpFiltros').html(html);
            $('#rpRapidos').toggleClass('d-none', !actual.filtros.includes('rango'));
        }

        function leerFiltros() {
            const v = valores[actual.id];
            actual.filtros.forEach(f => {
                if (f === 'rango') {
                    v.desde = $('#f_desde').val();
                    v.hasta = $('#f_hasta').val();
                } else {
                    v[f] = $('#f_' + f).val();
                }
            });
            return v;
        }

        $('#rpFiltros').on('change', 'input[type=date], select', () => generar());
        $('#rpFiltros').on('input', '#f_buscar', () => {
            clearTimeout(timer);
            timer = setTimeout(generar, 350);
        });

        $('#rpRapidos').on('click', '[data-rango]', function() {
            const h = new Date();
            let d = new Date(h);
            let f = new Date(h);
            switch ($(this).data('rango')) {
                case 'ayer':
                    d.setDate(h.getDate() - 1);
                    f = new Date(d);
                    break;
                case 7:
                    d.setDate(h.getDate() - 6);
                    break;
                case 'mes':
                    d = new Date(h.getFullYear(), h.getMonth(), 1);
                    break;
                case 'mesant':
                    d = new Date(h.getFullYear(), h.getMonth() - 1, 1);
                    f = new Date(h.getFullYear(), h.getMonth(), 0);
                    break;
                case 'anio':
                    d = new Date(h.getFullYear(), 0, 1);
                    break;
            }
            $('#f_desde').val(iso(d));
            $('#f_hasta').val(iso(f));
            generar();
        });

        // ---------- generar ----------
        function generar() {
            if (!actual) return;
            const v = leerFiltros();
            if (actual.filtros.includes('producto') && !v.producto) {
                $('#rpResultado').addClass('d-none');
                return $('#rpError').text('Seleccione el producto para ver su kardex.').removeClass('d-none');
            }
            if (cargando) return;
            cargando = true;
            $('#rpError').addClass('d-none');
            $.getJSON(API, Object.assign({
                action: 'generar',
                tipo: actual.id
            }, v), function(r) {
                if (!r.success) {
                    $('#rpResultado').addClass('d-none');
                    return $('#rpError').text(r.error || 'No se pudo generar el reporte').removeClass('d-none');
                }
                resultado = r.reporte;
                orden = {
                    k: null,
                    asc: true
                };
                $('#txtFiltrarTabla').val('');
                mostrar();
            }).fail(xhr => {
                $('#rpResultado').addClass('d-none');
                $('#rpError').text(errorDe(xhr, 'Error al generar el reporte')).removeClass('d-none');
            }).always(() => {
                cargando = false;
            });
        }

        // ---------- formato de celdas ----------
        function celda(c, valor, fila) {
            if (valor === null || valor === undefined || valor === '') return '';
            switch (c.tipo) {
                case 'fecha':
                    return fecha(valor);
                case 'fechahora':
                    return fechaHora(valor);
                case 'dinero':
                    return dinero(valor);
                case 'num':
                    return num(valor);
                case 'entero':
                    return String(valor);
                case 'pct':
                    return Number(valor).toFixed(1) + '%';
                default:
                    return String(valor);
            }
        }
        const esNumero = c => ['dinero', 'num', 'entero', 'pct'].includes(c.tipo);
        // columnas de texto largo que sí pueden partirse en varias líneas
        const AJUSTA = ['Cliente', 'Motivo', 'Detalle', 'Observacion', 'Proveedor', 'Producto', 'Nombre', 'Categoria'];
        const noParte = c => !AJUSTA.includes(c.k) ? 'white-space:nowrap;' : '';

        function tablaHtml(cols, filas, totales, interactiva) {
            let h = '<thead class="thead-primary"><tr>' + cols.map(c => {
                const fl = interactiva && orden.k === c.k ? `<span class="rp-flecha">${orden.asc ? '▲' : '▼'}</span>` : '';
                return `<th data-k="${esc(c.k)}" class="${esNumero(c) ? 'text-end' : ''}">${esc(c.t)}${fl}</th>`;
            }).join('') + '</tr></thead><tbody>';
            if (!filas.length) {
                h += `<tr><td colspan="${cols.length}" class="empty-row"><i class="bi bi-inbox"></i>No hay datos con estos filtros.</td></tr>`;
            }
            h += filas.map(f => {
                const anul = ['Anulada', 'Anulado'].includes(f.Estado);
                return `<tr class="${anul ? 'text-muted' : ''}">` + cols.map(c => {
                    const v = f[c.k];
                    if (c.tipo === 'estado') return `<td style="white-space:nowrap;">${v ? chip(v) : ''}</td>`;
                    const neg = esNumero(c) && Number(v) < 0 ? ' rp-neg' : '';
                    return `<td style="${noParte(c)}" class="${esNumero(c) ? 'text-end' : ''}${neg}${anul ? ' text-strike' : ''}">${esc(celda(c, v, f))}</td>`;
                }).join('') + '</tr>';
            }).join('') + '</tbody>';
            if (filas.length && totales && Object.keys(totales).length) {
                const primera = cols.findIndex(c => !(c.k in totales));
                h += '<tfoot class="tfoot-light"><tr>' + cols.map((c, i) => {
                    if (c.k in totales) {
                        const t = totales[c.k];
                        return `<th class="text-end${t < 0 ? ' rp-neg' : ''}">${esc(c.tipo === 'entero' ? String(Math.round(t)) : (c.tipo === 'num' ? num(t) : dinero(t)))}</th>`;
                    }
                    return `<th>${i === primera ? 'Totales' : ''}</th>`;
                }).join('') + '</tr></tfoot>';
            }
            return h;
        }

        // ---------- mostrar ----------
        function mostrar() {
            const r = resultado;
            $('#rpResultado').removeClass('d-none');
            $('#rpResTitulo').text(r.titulo);
            const rango = actual.filtros.includes('rango') ? `Del ${fecha(r.desde)} al ${fecha(r.hasta)} · ` : '';
            $('#rpResSub').text(rango + 'Generado el ' + fechaHora(r.generado));
            if (r.tipo === 'resumen') {
                $('#rpTablaCard').addClass('d-none');
                $('#rpResumen').removeClass('d-none').html(resumenHtml(r));
            } else {
                $('#rpResumen').addClass('d-none').empty();
                $('#rpTablaCard').removeClass('d-none');
                pintarTabla();
            }
        }

        function kpiHtml(k) {
            const v = k.tipo === 'dinero' ? money(k.v) : String(k.v);
            return `<div class="col s12 m6 l4"><div class="card card-left-${k.color || 'primary'} card-compact rp-kpi"><div class="card-content">
                <div class="kv-label">${esc(k.t)}</div><div class="kpi-valor ${Number(k.v) < 0 ? 'rp-neg' : ''}">${esc(v)}</div><div class="kpi-sub">${esc(k.sub || '')}</div></div></div></div>`;
        }

        function resumenHtml(r) {
            let h = '<div class="rp-titulo-sec">Resultados del período</div><div class="row mb-0">' + r.kpis.map(kpiHtml).join('') + '</div>';
            h += '<div class="rp-titulo-sec">Situación actual del negocio</div><div class="row mb-0">' + r.estado.map(kpiHtml).join('') + '</div>';
            h += '<div class="row">' + r.secciones.map(s => `<div class="col s12 l6"><div class="card"><div class="card-content">
                <div class="rp-titulo-sec">${esc(s.titulo)}</div><div class="table-wrap"><table class="table table-bordered table-sm">${tablaHtml(s.columnas, s.filas, s.totales, false)}</table></div></div></div></div>`).join('') + '</div>';
            return h;
        }

        function pintarTabla() {
            const r = resultado;
            const q = $('#txtFiltrarTabla').val().trim().toLowerCase();
            vista = r.filas.filter(f => !q || r.columnas.some(c => String(celda(c, f[c.k], f)).toLowerCase().includes(q)));
            if (orden.k) {
                const c = r.columnas.find(x => x.k === orden.k);
                vista = vista.slice().sort((a, b) => {
                    const x = a[orden.k],
                        y = b[orden.k];
                    let d;
                    if (x === null || x === undefined) d = 1;
                    else if (y === null || y === undefined) d = -1;
                    else d = esNumero(c) ? Number(x) - Number(y) : String(x).localeCompare(String(y), 'es');
                    return orden.asc ? d : -d;
                });
            }
            // con filtro de texto los totales se recalculan sobre lo visible
            let tot = r.totales;
            if (q) {
                tot = {};
                r.columnas.filter(c => c.sum).forEach(c => {
                    tot[c.k] = vista.reduce((s, f) => s + (['Anulada', 'Anulado'].includes(f.Estado) ? 0 : Number(f[c.k] || 0)), 0);
                });
            }
            $('#dgvReporte').html(tablaHtml(r.columnas, vista, tot, true));
            $('#rpConteo').text(vista.length + (q ? ' de ' + r.filas.length : '') + ' registros');
            $('#rpNota').text((r.truncado ? 'Se muestran los primeros ' + r.filas.length + ' registros; reduzca el rango de fechas para ver todo. ' : '') +
                'Valores en lempiras. ' + (['ventas_producto'].includes(r.tipo) ? 'El costo y la utilidad son estimados con el costo actual del producto.' : ''));
        }
        $('#txtFiltrarTabla').on('input', pintarTabla);
        $('#dgvReporte').on('click', 'thead th', function() {
            const k = $(this).data('k');
            orden = {
                k,
                asc: orden.k === k ? !orden.asc : true
            };
            pintarTabla();
        });

        // ---------- exportar CSV ----------
        $('#btnCsv').on('click', function() {
            if (!resultado) return;
            const r = resultado;
            const q = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
            const lineas = [];
            const tabla = (cols, filas, tot) => {
                lineas.push(cols.map(c => q(c.t)).join(','));
                filas.forEach(f => lineas.push(cols.map(c => {
                    const v = f[c.k];
                    if (v === null || v === undefined) return '';
                    if (esNumero(c)) return String(v);
                    if (c.tipo === 'fecha') return q(fecha(v));
                    if (c.tipo === 'fechahora') return q(fechaHora(v));
                    return q(v);
                }).join(',')));
                if (tot && Object.keys(tot).length) {
                    const p = cols.findIndex(c => !(c.k in tot));
                    lineas.push(cols.map((c, i) => c.k in tot ? String(tot[c.k]) : (i === p ? q('TOTALES') : '')).join(','));
                }
            };
            lineas.push(q(r.negocio.Nombre));
            lineas.push(q(r.titulo) + (actual.filtros.includes('rango') ? ',' + q('Del ' + fecha(r.desde) + ' al ' + fecha(r.hasta)) : ''));
            lineas.push('');
            if (r.tipo === 'resumen') {
                lineas.push(q('Indicador') + ',' + q('Valor') + ',' + q('Detalle'));
                r.kpis.concat(r.estado).forEach(k => lineas.push([q(k.t), k.v, q(k.sub || '')].join(',')));
                r.secciones.forEach(s => {
                    lineas.push('');
                    lineas.push(q(s.titulo));
                    tabla(s.columnas, s.filas, s.totales);
                });
            } else {
                tabla(r.columnas, vista, r.totales);
            }
            const blob = new Blob(['﻿' + lineas.join('\r\n')], {
                type: 'text/csv;charset=utf-8'
            });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'reporte_' + r.tipo + '_' + r.desde + '_' + r.hasta + '.csv';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 2000);
        });

        // ---------- imprimir ----------
        $('#btnImprimir').on('click', function() {
            if (!resultado) return;
            const r = resultado;
            const rango = actual.filtros.includes('rango') ? `Del ${fecha(r.desde)} al ${fecha(r.hasta)}` : '';
            let cuerpo;
            if (r.tipo === 'resumen') {
                const kp = k => `<div class="kp"><div class="kt">${esc(k.t)}</div><div class="kv">${esc(k.tipo === 'dinero' ? money(k.v) : k.v)}</div><div class="ks">${esc(k.sub || '')}</div></div>`;
                cuerpo = '<h3>Resultados del período</h3><div class="kg">' + r.kpis.map(kp).join('') + '</div>' +
                    '<h3>Situación actual del negocio</h3><div class="kg">' + r.estado.map(kp).join('') + '</div>' +
                    r.secciones.map(s => `<h3>${esc(s.titulo)}</h3><table>${tablaHtml(s.columnas, s.filas, s.totales, false)}</table>`).join('');
            } else {
                cuerpo = `<table>${tablaHtml(r.columnas, vista, r.totales, false)}</table>`;
            }
            const css = `body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:18px;font-size:11px}
                h1{font-size:18px;margin:0}h2{font-size:14px;margin:2px 0 0;font-weight:600}.m{color:#666;margin:2px 0 12px}
                h3{font-size:13px;margin:16px 0 6px}table{width:100%;border-collapse:collapse;margin-bottom:8px}
                th,td{border:1px solid #bbb;padding:3px 5px;text-align:left}th{background:#e8eef7}
                .text-end{text-align:right}.rp-neg{color:#c00}.text-strike{text-decoration:line-through}.text-muted{color:#888}
                tfoot th{background:#f1f1f1}.chip{font-size:10px}
                .kg{display:flex;flex-wrap:wrap;gap:8px}.kp{border:1px solid #bbb;border-radius:4px;padding:6px 10px;width:30%;box-sizing:border-box}
                .kt{color:#666;font-size:10px}.kv{font-size:16px;font-weight:bold}.ks{color:#666;font-size:10px}
                tr{page-break-inside:avoid}thead{display:table-header-group}tfoot{display:table-footer-group}`;
            const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(r.titulo)}</title><style>${css}</style></head><body>
                <h1>${esc(r.negocio.Nombre)}</h1>
                <div class="m">${esc([r.negocio.RTN ? 'RTN ' + r.negocio.RTN : '', r.negocio.Telefono, r.negocio.Direccion].filter(Boolean).join(' · '))}</div>
                <h2>${esc(r.titulo)}</h2>
                <div class="m">${esc(rango)}${rango ? ' · ' : ''}Generado el ${esc(fechaHora(r.generado))}${r.usuario ? ' por ' + esc(r.usuario) : ''} · Valores en lempiras</div>
                ${cuerpo}</body></html>`;
            let fr = document.getElementById('rpPrintFrame');
            if (fr) fr.remove();
            fr = document.createElement('iframe');
            fr.id = 'rpPrintFrame';
            fr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
            document.body.appendChild(fr);
            fr.contentDocument.open();
            fr.contentDocument.write(html);
            fr.contentDocument.close();
            setTimeout(() => {
                fr.contentWindow.focus();
                fr.contentWindow.print();
            }, 250);
        });
    };
</script>