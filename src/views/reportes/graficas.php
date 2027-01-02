<style>
    .gr-chart {
        width: 100%;
        overflow: hidden;
    }

    .gr-chart svg {
        display: block;
        width: 100%;
        height: auto;
    }

    .gr-leyenda {
        display: flex;
        gap: 18px;
        flex-wrap: wrap;
        margin-bottom: 6px;
        font-size: 13px;
    }

    .gr-dot {
        display: inline-block;
        width: 11px;
        height: 11px;
        border-radius: 3px;
        margin-right: 6px;
        vertical-align: -1px;
    }

    .gr-rapidos .btn-small {
        margin: 2px 4px 2px 0;
    }

    .gr-switch {
        padding-top: 22px;
    }

    .gr-prod-lista {
        margin-top: 10px;
    }

    /* Resultado: gastado / vendido / ganado */
    .gr-res {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }

    .gr-res-item {
        flex: 1 1 220px;
        border-left: 8px solid #999;
        background: #fafafa;
        border-radius: 6px;
        padding: 12px 18px;
    }

    .gr-res-item .t {
        font-size: 15px;
        color: #616161;
        text-transform: uppercase;
        letter-spacing: .5px;
    }

    .gr-res-item .v {
        font-size: 40px;
        font-weight: 700;
        line-height: 1.15;
    }

    .gr-res-item .s {
        font-size: 13px;
        color: #757575;
    }

    .gr-res-gasto {
        border-color: #ef6c00;
    }

    .gr-res-gasto .v {
        color: #ef6c00;
    }

    .gr-res-venta {
        border-color: #1976d2;
    }

    .gr-res-venta .v {
        color: #1976d2;
    }

    .gr-res-gana {
        border-color: #2e7d32;
    }

    .gr-res-gana .v {
        color: #2e7d32;
    }

    .gr-res-gana.neg {
        border-color: #c62828;
    }

    .gr-res-gana.neg .v {
        color: #c62828;
    }

    #chResultado svg {
        max-width: 460px;
        margin: 0 auto;
    }

    .gr-pie-wrap {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 24px;
    }

    .gr-pie-wrap .gr-chart {
        flex: 1 1 320px;
        max-width: 460px;
    }

    .gr-pie-leyenda {
        flex: 1 1 260px;
    }

    .gr-pie-leyenda .it {
        border-left: 8px solid #999;
        padding: 6px 14px;
        margin-bottom: 12px;
        background: #fafafa;
        border-radius: 6px;
    }

    .gr-pie-leyenda .t {
        font-size: 14px;
        color: #616161;
        text-transform: uppercase;
    }

    .gr-pie-leyenda .v {
        font-size: 32px;
        font-weight: 700;
        line-height: 1.15;
    }

    .gr-pie-leyenda .p {
        font-size: 13px;
        color: #757575;
    }

    .gr-ganancia {
        text-align: center;
        margin-top: 14px;
        padding: 14px;
        border-radius: 8px;
        background: #e8f5e9;
        border: 2px solid #2e7d32;
    }

    .gr-ganancia .t {
        font-size: 15px;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #2e7d32;
    }

    .gr-ganancia .v {
        font-size: 52px;
        font-weight: 800;
        line-height: 1.1;
        color: #2e7d32;
    }

    .gr-ganancia .s {
        font-size: 14px;
        color: #616161;
    }

    .gr-ganancia.neg {
        background: #ffebee;
        border-color: #c62828;
    }

    .gr-ganancia.neg .t,
    .gr-ganancia.neg .v {
        color: #c62828;
    }
</style>

<div class="row">
    <div class="col s12">

        <!-- Filtros -->
        <div class="card card-top-primary">
            <div class="card-header">
                <h3 class="card-header-title"><i class="fa-solid fa-chart-column me-2"></i>Gráficas</h3>
            </div>
            <div class="card-content">
                <div class="row row-flex mb-0">
                    <div class="input-field col s6 m3">
                        <input type="date" id="txtDesde">
                        <label for="txtDesde" class="active">Desde</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <input type="date" id="txtHasta">
                        <label for="txtHasta" class="active">Hasta</label>
                    </div>
                    <div class="col s12 m3 gr-switch">
                        <div class="switch">
                            <label>
                                Sin comparar
                                <input type="checkbox" id="chkComparar" checked>
                                <span class="lever"></span>
                                Comparar
                            </label>
                        </div>
                        <div class="form-hint">Contra el período anterior de igual duración</div>
                    </div>
                    <div class="col s12 m3">
                        <button type="button" class="btn waves-effect waves-light" id="btnActualizar">
                            <i class="bi bi-arrow-repeat"></i> Actualizar
                        </button>
                    </div>
                </div>
                <div class="gr-rapidos">
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="hoy">Hoy</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="7">Últimos 7 días</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="30">Últimos 30 días</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="mes">Este mes</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="mesant">Mes anterior</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="anio">Este año</button>
                </div>
            </div>
        </div>

        <div class="alert-box alert-danger d-none" id="grError"></div>

        <!-- Resultado: lo que gasté, lo que vendí y lo que gané -->
        <div class="card card-top-success">
            <div class="card-header">
                <h3 class="card-header-title"><i class="bi bi-cash-coin me-2"></i>Lo que gasté, lo que vendí y lo que gané <small class="text-muted" id="resRango"></small></h3>
            </div>
            <div class="card-content">
                <div class="gr-pie-wrap">
                    <div class="gr-chart" id="chResultado"></div>
                    <div class="gr-pie-leyenda" id="leyendaResultado"></div>
                </div>
                <div class="gr-ganancia" id="resGanaBox">
                    <div class="t">Ganancia</div>
                    <div class="v" id="resGanado">L 0.00</div>
                    <div class="s" id="resMargen">Margen 0%</div>
                    <div class="s" id="resAnterior">&nbsp;</div>
                </div>
                <p class="form-hint">La ganancia es el total de TODO el período elegido (no por día): Vendí − Gasté. El costo se calcula con el precio de compra actual de cada producto; el ISV no se cuenta como venta.</p>
            </div>
        </div>

        <!-- Resumen -->
        <div class="row mb-0">
            <div class="col s6 m3">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <div class="kv-label">Ventas del período</div>
                        <div class="fs-4 fw-bold" id="kTotal">L 0.00</div>
                        <div class="text-sm text-muted"><span id="kFacturas">0</span> facturas · <span id="kPromedio">L 0.00</span> c/u</div>
                    </div>
                </div>
            </div>
            <div class="col s6 m3">
                <div class="card card-left-warning card-compact">
                    <div class="card-content">
                        <div class="kv-label">Período anterior</div>
                        <div class="fs-4 fw-bold" id="kAnterior">—</div>
                        <div class="text-sm text-muted" id="kAnteriorRango">&nbsp;</div>
                    </div>
                </div>
            </div>
            <div class="col s6 m3">
                <div class="card card-left-success card-compact">
                    <div class="card-content">
                        <div class="kv-label">Variación</div>
                        <div class="fs-4 fw-bold" id="kVariacion">—</div>
                        <div class="text-sm text-muted" id="kDiferencia">&nbsp;</div>
                    </div>
                </div>
            </div>
            <div class="col s6 m3">
                <div class="card card-left-danger card-compact">
                    <div class="card-content">
                        <div class="kv-label">Devoluciones</div>
                        <div class="fs-4 fw-bold" id="kDevol">L 0.00</div>
                        <div class="text-sm text-muted">Contado <span id="kContado">L 0.00</span> · Crédito <span id="kCredito">L 0.00</span></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Comparación de ventas -->
        <div class="card card-top-primary">
            <div class="card-header">
                <h3 class="card-header-title"><i class="bi bi-bar-chart-line me-2"></i>Comparación de ventas <small class="text-muted" id="grAgrupa"></small></h3>
            </div>
            <div class="card-content">
                <div class="gr-leyenda" id="leyendaVentas"></div>
                <div class="gr-chart" id="chVentas"></div>
            </div>
        </div>

        <!-- Productos más vendidos -->
        <div class="card card-top-primary">
            <div class="card-header">
                <h3 class="card-header-title"><i class="bi bi-trophy me-2"></i>Productos más vendidos</h3>
            </div>
            <div class="card-content">
                <div class="row row-flex mb-0">
                    <div class="col s6 m3">
                        <div class="select-field">
                            <label for="cmbMetrica">Ordenar por</label>
                            <select id="cmbMetrica" class="browser-default">
                                <option value="monto">Monto vendido</option>
                                <option value="cantidad">Unidades vendidas</option>
                            </select>
                        </div>
                    </div>
                    <div class="col s6 m3">
                        <div class="select-field">
                            <label for="cmbLimite">Mostrar</label>
                            <select id="cmbLimite" class="browser-default">
                                <option value="5">Top 5</option>
                                <option value="10" selected>Top 10</option>
                                <option value="15">Top 15</option>
                                <option value="20">Top 20</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="gr-chart" id="chProductos"></div>
                <p class="form-hint">Descuenta lo devuelto con notas de crédito. Las unidades se cuentan en la unidad base del producto (las cajas se convierten).</p>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/GraficasController.php';
        const C_ACTUAL = '#1976d2';
        const C_ANTERIOR = '#b0bec5';
        const C_PROD = '#26a69a';

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const money = n => 'L ' + (Number(n) || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const corto = n => {
            n = Number(n) || 0;
            if (n >= 1e6) return (n / 1e6).toFixed(1).replace(/\.0$/, '') + ' M';
            if (n >= 1e3) return (n / 1e3).toFixed(1).replace(/\.0$/, '') + ' k';
            return String(Math.round(n * 100) / 100);
        };
        const qty = n => Number.isInteger(n) ? String(n) : String(parseFloat(Number(n).toFixed(3)));
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const fechaTxt = s => s ? s.split('-').reverse().join('/') : '';
        const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        const etiqueta = (k, agrupar) => {
            const p = k.split('-');
            return agrupar === 'mes' ? MESES[+p[1] - 1] + ' ' + p[0].slice(2) : p[2] + '/' + p[1];
        };
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;

        let ultimo = null;
        let cargando = false;

        // ---------- rangos rápidos ----------
        function rango(tipo) {
            const h = new Date();
            let d = new Date(h);
            let f = new Date(h);
            if (tipo === '7') d.setDate(h.getDate() - 6);
            else if (tipo === '30') d.setDate(h.getDate() - 29);
            else if (tipo === 'mes') d = new Date(h.getFullYear(), h.getMonth(), 1);
            else if (tipo === 'mesant') {
                d = new Date(h.getFullYear(), h.getMonth() - 1, 1);
                f = new Date(h.getFullYear(), h.getMonth(), 0);
            } else if (tipo === 'anio') d = new Date(h.getFullYear(), 0, 1);
            $('#txtDesde').val(iso(d));
            $('#txtHasta').val(iso(f));
            cargar();
        }
        $('.gr-rapidos').on('click', '[data-rango]', function() {
            rango($(this).data('rango'));
        });

        // ---------- carga ----------
        function cargar() {
            if (cargando) return;
            cargando = true;
            $('#grError').addClass('d-none');
            $('#btnActualizar').prop('disabled', true);
            $.getJSON(API, {
                    action: 'datos',
                    desde: $('#txtDesde').val(),
                    hasta: $('#txtHasta').val(),
                    comparar: $('#chkComparar').is(':checked') ? '1' : '0',
                    metrica: $('#cmbMetrica').val(),
                    limite: $('#cmbLimite').val()
                }, function(r) {
                    if (!r.success) return $('#grError').text(r.error || 'No se pudo cargar').removeClass('d-none');
                    ultimo = r.data;
                    pintar();
                }).fail(xhr => $('#grError').text(errorDe(xhr, 'Error al cargar las gráficas')).removeClass('d-none'))
                .always(() => {
                    cargando = false;
                    $('#btnActualizar').prop('disabled', false);
                });
        }
        $('#btnActualizar').on('click', cargar);
        $('#txtDesde, #txtHasta, #chkComparar, #cmbMetrica, #cmbLimite').on('change', cargar);

        function pintar() {
            const d = ultimo;
            const a = d.actual;
            const p = d.anterior;
            $('#kTotal').text(money(a.total));
            $('#kFacturas').text(a.facturas);
            $('#kPromedio').text(money(a.facturas ? a.total / a.facturas : 0));
            $('#kDevol').text(money(a.devoluciones));
            $('#kContado').text(money(a.contado));
            $('#kCredito').text(money(a.credito));
            if (p) {
                $('#kAnterior').text(money(p.total));
                $('#kAnteriorRango').text(fechaTxt(p.desde) + ' – ' + fechaTxt(p.hasta));
                const dif = a.total - p.total;
                let txt = '—';
                let cls = '';
                if (p.total > 0) {
                    const pct = dif / p.total * 100;
                    txt = (pct > 0 ? '▲ ' : pct < 0 ? '▼ ' : '') + Math.abs(pct).toFixed(1) + '%';
                    cls = pct > 0 ? 'text-success' : pct < 0 ? 'text-danger' : '';
                } else if (a.total > 0) {
                    txt = 'Nuevo';
                    cls = 'text-success';
                }
                $('#kVariacion').text(txt).removeClass('text-success text-danger').addClass(cls);
                $('#kDiferencia').text((dif >= 0 ? '+ ' : '− ') + money(Math.abs(dif)));
            } else {
                $('#kAnterior').text('—');
                $('#kAnteriorRango').html('&nbsp;');
                $('#kVariacion').text('—').removeClass('text-success text-danger');
                $('#kDiferencia').html('&nbsp;');
            }
            $('#grAgrupa').text('· por ' + (d.agrupar === 'mes' ? 'mes' : 'día'));
            $('#leyendaVentas').html(
                `<span><span class="gr-dot" style="background:${C_ACTUAL}"></span>${fechaTxt(d.desde)} – ${fechaTxt(d.hasta)}</span>` +
                (p ? `<span><span class="gr-dot" style="background:${C_ANTERIOR}"></span>${fechaTxt(p.desde)} – ${fechaTxt(p.hasta)} (anterior)</span>` : ''));
            pintarResultado();
            dibujarVentas();
            dibujarProductos();
        }

        // ---------- resultado: gasté / vendí / gané ----------
        const C_GASTO = '#ef6c00';
        const C_VENTA = '#1976d2';
        const C_GANA = '#2e7d32';
        const C_PERDIDA = '#c62828';

        function pintarResultado() {
            const d = ultimo;
            const r = d.resultado;
            const p = d.anterior ? d.anterior.resultado : null;
            $('#resRango').text('· ' + fechaTxt(d.desde) + ' – ' + fechaTxt(d.hasta));
            $('#resGanado').text(money(r.ganado));
            $('#resGanaBox').toggleClass('neg', r.ganado < 0);
            $('#resMargen').text(r.ganado < 0 ? 'Pérdida en el período (' + fechaTxt(d.desde) + ' – ' + fechaTxt(d.hasta) + ')' :
                'Margen ' + r.margen.toFixed(1) + '% sobre lo vendido · total del período ' + fechaTxt(d.desde) + ' – ' + fechaTxt(d.hasta));
            if (p) {
                const dif = r.ganado - p.ganado;
                $('#resAnterior').text('Período anterior: ' + money(p.ganado) + ' · ' + (dif >= 0 ? '▲ +' : '▼ −') + money(Math.abs(dif)));
            } else {
                $('#resAnterior').html('&nbsp;');
            }
            const tot = r.gastado + r.vendido;
            const pc = v => tot > 0 ? (v / tot * 100).toFixed(1) + '%' : '0%';
            $('#leyendaResultado').html(
                `<div class="it" style="border-color:${C_GASTO}"><div class="t">Gasté</div><div class="v" style="color:${C_GASTO}">${money(r.gastado)}</div><div class="p">Costo de lo vendido</div></div>` +
                `<div class="it" style="border-color:${C_VENTA}"><div class="t">Vendí</div><div class="v" style="color:${C_VENTA}">${money(r.vendido)}</div><div class="p">Sin ISV, menos devoluciones</div></div>`);
            dibujarResultado();
        }

        function dibujarResultado() {
            const d = ultimo;
            const box = document.getElementById('chResultado');
            const r = d.resultado;
            const g = Math.max(0, r.gastado);
            const v = Math.max(0, r.vendido);
            const tot = g + v;
            if (tot <= 0) {
                box.innerHTML = '<div class="empty-row"><i class="bi bi-inbox"></i>No hay ventas en este período.</div>';
                return;
            }
            const S = 420,
                c = S / 2,
                R = 190;
            const pt = a => [c + R * Math.cos(a), c + R * Math.sin(a)];
            const trozo = (a0, a1, color, txt) => {
                if (a1 - a0 >= 2 * Math.PI - 1e-6) return `<circle cx="${c}" cy="${c}" r="${R}" fill="${color}"><title>${esc(txt)}</title></circle>`;
                const [x0, y0] = pt(a0), [x1, y1] = pt(a1);
                return `<path d="M${c},${c} L${x0},${y0} A${R},${R} 0 ${a1 - a0 > Math.PI ? 1 : 0} 1 ${x1},${y1} Z" fill="${color}" stroke="#fff" stroke-width="3"><title>${esc(txt)}</title></path>`;
            };
            const aG = g / tot * 2 * Math.PI;
            const ini = -Math.PI / 2;
            let s = `<svg viewBox="0 0 ${S} ${S}" role="img" aria-label="Gasté contra vendí">`;
            if (g > 0) s += trozo(ini, ini + aG, C_GASTO, 'Gasté: ' + money(r.gastado));
            if (v > 0) s += trozo(ini + aG, ini + 2 * Math.PI, C_VENTA, 'Vendí: ' + money(r.vendido));
            const etq = (a0, a1, txt) => {
                const m = (a0 + a1) / 2,
                    [x, y] = [c + R * 0.62 * Math.cos(m), c + R * 0.62 * Math.sin(m)];
                return `<text x="${x}" y="${y + 8}" font-size="26" font-weight="700" text-anchor="middle" fill="#fff">${txt}</text>`;
            };
            const pct = x => (x / tot * 100).toFixed(x / tot >= 0.1 ? 0 : 1) + '%';
            if (g > 0 && g / tot >= 0.04) s += etq(ini, ini + aG, pct(g));
            if (v > 0 && v / tot >= 0.04) s += etq(ini + aG, ini + 2 * Math.PI, pct(v));
            s += '</svg>';
            box.innerHTML = s;
        }

        // ---------- gráfica de barras agrupadas ----------
        function dibujarVentas() {
            const d = ultimo;
            const box = document.getElementById('chVentas');
            const W = Math.max(320, box.clientWidth || 800);
            const H = 330;
            const m = {
                l: 56,
                r: 12,
                t: 12,
                b: 38
            };
            const n = d.etiquetas.length;
            const A = d.actual.serie;
            const P = d.anterior ? d.anterior.serie : null;
            const max = Math.max(1, ...A, ...(P || [0]));
            // escala "bonita"
            const paso = (() => {
                const x = max / 4;
                const e = Math.pow(10, Math.floor(Math.log10(x)));
                const f = x / e;
                return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10) * e;
            })();
            const tope = paso * Math.ceil(max / paso);
            const iw = W - m.l - m.r;
            const ih = H - m.t - m.b;
            const y = v => m.t + ih - (v / tope) * ih;
            const gw = iw / n;
            const bw = Math.max(2, Math.min(34, (gw * 0.8) / (P ? 2 : 1)));
            let s = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Comparación de ventas">`;
            for (let v = 0; v <= tope + 0.0001; v += paso) {
                s += `<line x1="${m.l}" x2="${W - m.r}" y1="${y(v)}" y2="${y(v)}" stroke="#e0e0e0"/>`;
                s += `<text x="${m.l - 6}" y="${y(v) + 4}" font-size="11" text-anchor="end" fill="#757575">${corto(v)}</text>`;
            }
            const cada = Math.ceil(n / Math.max(1, Math.floor(iw / 46)));
            d.etiquetas.forEach((k, i) => {
                const cx = m.l + gw * i + gw / 2;
                const x0 = P ? cx - bw : cx - bw / 2;
                const tip = (v, quien) => `<title>${esc(quien)} · ${esc(etiqueta(k, d.agrupar))}: ${money(v)}</title>`;
                s += `<rect x="${x0}" y="${y(A[i])}" width="${bw}" height="${Math.max(0, m.t + ih - y(A[i]))}" rx="2" fill="${C_ACTUAL}">${tip(A[i], 'Actual')}</rect>`;
                if (P) s += `<rect x="${cx}" y="${y(P[i])}" width="${bw}" height="${Math.max(0, m.t + ih - y(P[i]))}" rx="2" fill="${C_ANTERIOR}">${tip(P[i], 'Anterior')}</rect>`;
                if (i % cada === 0) s += `<text x="${cx}" y="${H - 16}" font-size="11" text-anchor="middle" fill="#757575">${esc(etiqueta(k, d.agrupar))}</text>`;
            });
            s += '</svg>';
            box.innerHTML = d.actual.total === 0 && (!P || d.anterior.total === 0) ?
                '<div class="empty-row"><i class="bi bi-inbox"></i>No hay ventas en este período.</div>' : s;
        }

        // ---------- barras horizontales: productos ----------
        function dibujarProductos() {
            const d = ultimo;
            const box = document.getElementById('chProductos');
            const porCant = $('#cmbMetrica').val() === 'cantidad';
            const lista = d.productos;
            if (!lista.length) {
                box.innerHTML = '<div class="empty-row"><i class="bi bi-inbox"></i>No hay productos vendidos en este período.</div>';
                return;
            }
            const val = p => porCant ? p.Cantidad : p.Monto;
            const max = Math.max(...lista.map(val), 1);
            const W = Math.max(320, box.clientWidth || 800);
            const fila = 34;
            const H = lista.length * fila + 8;
            const lw = Math.min(220, W * 0.34);
            const vw = 112;
            const bw = W - lw - vw - 10;
            let s = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Productos más vendidos">`;
            lista.forEach((p, i) => {
                const yy = 4 + i * fila;
                const w = Math.max(2, (val(p) / max) * bw);
                let nombre = p.Nombre.length > 28 ? p.Nombre.slice(0, 27) + '…' : p.Nombre;
                s += `<text x="${lw - 8}" y="${yy + 19}" font-size="12.5" text-anchor="end" fill="#424242">${i + 1}. ${esc(nombre)}<title>${esc(p.Nombre)} (${esc(p.Codigo)})</title></text>`;
                s += `<rect x="${lw}" y="${yy + 5}" width="${w}" height="20" rx="3" fill="${C_PROD}"><title>${esc(p.Nombre)}: ${money(p.Monto)} · ${qty(p.Cantidad)} unid.</title></rect>`;
                s += `<text x="${lw + w + 6}" y="${yy + 20}" font-size="12" fill="#424242" font-weight="600">${porCant ? qty(p.Cantidad) + ' u.' : money(p.Monto)}</text>`;
            });
            s += '</svg>';
            box.innerHTML = s;
        }

        // al cambiar el tamaño de la ventana se vuelve a dibujar (se quita el listener anterior)
        if (window.__grResize) window.removeEventListener('resize', window.__grResize);
        let tmr = null;
        window.__grResize = () => {
            if (!document.getElementById('chVentas')) return;
            clearTimeout(tmr);
            tmr = setTimeout(() => {
                if (ultimo) {
                    dibujarResultado();
                    dibujarVentas();
                    dibujarProductos();
                }
            }, 150);
        };
        window.addEventListener('resize', window.__grResize);

        rango('mes');
    };
</script>