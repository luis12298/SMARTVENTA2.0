<style>
    .dash-kpi .kpi-valor {
        font-size: 1.7rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .dash-kpi .kpi-ico {
        float: right;
        font-size: 1.8rem;
        opacity: .25;
    }

    .dash-donut {
        display: flex;
        align-items: center;
        gap: 24px;
        flex-wrap: wrap;
        justify-content: center;
        min-height: 190px;
    }

    .dash-donut svg {
        width: 170px;
        height: 170px;
        flex: 0 0 auto;
    }

    .dash-donut .centro-valor {
        font-size: 5px;
        font-weight: 700;
        fill: #222;
    }

    .dash-donut .centro-txt {
        font-size: 2.6px;
        fill: #777;
    }

    .dash-leyenda {
        list-style: none;
        margin: 0;
        padding: 0;
        min-width: 190px;
    }

    .dash-leyenda li {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 3px 0;
    }

    .dash-leyenda .sw {
        width: 12px;
        height: 12px;
        border-radius: 3px;
        flex: 0 0 auto;
    }

    .dash-leyenda .nom {
        flex: 1;
    }

    .dash-leyenda .val {
        font-weight: 600;
    }

    .dash-leyenda .pct {
        color: #777;
        width: 44px;
        text-align: right;
    }
</style>

<div class="row">
    <div class="col s12">

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-chart-line me-2"></i>Dashboard
                </h3>
                <div class="d-flex gap-2 align-items-center">
                    <span class="text-sm text-muted" id="dActualizado"></span>
                    <button type="button" class="btn-small btn-outline btn waves-effect" id="btnHoy">Hoy</button>
                    <button type="button" class="btn-small btn waves-effect waves-light" id="btnRefrescar" title="Actualizar"><i class="bi bi-arrow-clockwise"></i></button>
                </div>
            </div>
            <div class="card-content" style="padding-bottom:0">
                <div class="row filtros-row mb-0">
                    <div class="input-field col s12 m3">
                        <input type="date" id="dFecha">
                        <label for="dFecha" class="active">Día a consultar</label>
                    </div>
                    <div class="col s12 m9">
                        <div class="text-muted" style="padding-top:1.2rem" id="dTitulo"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjetas -->
        <div class="row dash-kpi mb-0">
            <div class="col s12 m6 l4">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <i class="bi bi-cash-coin kpi-ico"></i>
                        <div class="kv-label" id="kVentasTit">Ventas de hoy</div>
                        <div class="kpi-valor" id="kVentas">L 0.00</div>
                        <div class="text-sm text-muted"><span id="kFacturas">0</span> facturas</div>
                        <div class="text-sm text-muted">Devoluciones: <span id="kDevol">L 0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l4">
                <div class="card card-left-success card-compact">
                    <div class="card-content">
                        <i class="bi bi-wallet2 kpi-ico"></i>
                        <div class="kv-label">Ventas de contado</div>
                        <div class="kpi-valor" id="kContado">L 0.00</div>
                        <div class="text-sm text-muted"><span id="kNContado">0</span> facturas</div>
                        <div class="text-sm text-muted">Efectivo <span id="kEfectivo">L 0.00</span> · Tarjeta <span id="kTarjeta">L 0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l4">
                <div class="card card-left-warning card-compact">
                    <div class="card-content">
                        <i class="bi bi-credit-card-2-front kpi-ico"></i>
                        <div class="kv-label">Ventas a crédito</div>
                        <div class="kpi-valor" id="kCredito">L 0.00</div>
                        <div class="text-sm text-muted"><span id="kNCredito">0</span> facturas</div>
                        <div class="text-sm text-muted">Por cobrar en total: <span id="kPorCobrar">L 0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l4">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <i class="bi bi-bank kpi-ico"></i>
                        <div class="kv-label">Ventas por transferencia</div>
                        <div class="kpi-valor" id="kTransf">L 0.00</div>
                        <div class="text-sm text-muted"><span id="kNTransf">0</span> facturas</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l4">
                <div class="card card-left-danger card-compact">
                    <div class="card-content">
                        <i class="bi bi-bag kpi-ico"></i>
                        <div class="kv-label" id="kComprasTit">Compras de hoy</div>
                        <div class="kpi-valor" id="kCompras">L 0.00</div>
                        <div class="text-sm text-muted"><span id="kNCompras">0</span> compras</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l4">
                <div class="card card-left-success card-compact">
                    <div class="card-content">
                        <i class="bi bi-people kpi-ico"></i>
                        <div class="kv-label">Clientes</div>
                        <div class="kpi-valor" id="kClientes">0</div>
                        <div class="text-sm text-muted"><span id="kMayoristas">0</span> mayoristas</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos circulares -->
        <div class="row mb-0">
            <div class="col s12 m6">
                <div class="card card-top-primary">
                    <div class="card-header">
                        <h3 class="card-header-title"><i class="bi bi-clock-history me-2"></i>Ventas por turno</h3>
                    </div>
                    <div class="card-content">
                        <div class="dash-donut" id="gTurno"></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6">
                <div class="card card-top-primary">
                    <div class="card-header">
                        <h3 class="card-header-title"><i class="bi bi-pie-chart me-2"></i>Ventas por forma de pago</h3>
                    </div>
                    <div class="card-content">
                        <div class="dash-donut" id="gPago"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Listas -->
        <div class="row mb-0">
            <div class="col s12 l7">
                <div class="card card-top-primary">
                    <div class="card-header">
                        <h3 class="card-header-title"><i class="bi bi-receipt me-2"></i>Ventas más recientes</h3>
                    </div>
                    <div class="card-content">
                        <div class="table-wrap">
                            <table class="table table-bordered table-hover table-sm" id="tVentas">
                                <thead class="thead-primary">
                                    <tr>
                                        <th>Factura</th>
                                        <th>Fecha</th>
                                        <th>Cliente</th>
                                        <th>Pago</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col s12 l5">
                <div class="card card-top-primary">
                    <div class="card-header">
                        <h3 class="card-header-title"><i class="bi bi-bag-check me-2"></i>Compras más recientes</h3>
                    </div>
                    <div class="card-content">
                        <div class="table-wrap">
                            <table class="table table-bordered table-hover table-sm" id="tCompras">
                                <thead class="thead-primary">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Proveedor</th>
                                        <th>Documento</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/DashboardController.php';

        // ---------- utilidades ----------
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
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3500
        });
        const fechaHora = s => {
            const t = String(s || '');
            return t.substring(0, 10).split('-').reverse().join('/') + ' ' + t.substring(11, 16);
        };
        const fechaLarga = iso => {
            const [y, m, d] = iso.split('-').map(Number);
            return new Date(y, m - 1, d).toLocaleDateString('es-HN', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        };

        let hoy = '';
        let temporizador = null;

        // Paleta con colores bien distintos entre sí (y que no dependen solo del tono: la leyenda lleva nombre, valor y %)
        const COLORES = ['#1565c0', '#2e7d32', '#ef6c00', '#6a1b9a', '#c62828', '#00838f'];

        /** Gráfico circular en SVG (sin librerías). datos = [{nombre, valor}] */
        function donut(contenedor, datos, tituloCentro) {
            const $c = $(contenedor).empty();
            const items = datos.filter(d => d.valor > 0);
            const total = items.reduce((a, d) => a + d.valor, 0);
            if (!total) {
                return $c.html('<div class="text-muted"><i class="bi bi-inbox"></i> Sin ventas en este día.</div>');
            }
            let acum = 0;
            const arcos = items.map((d, i) => {
                const pct = d.valor * 100 / total;
                const a = `<circle cx="21" cy="21" r="15.9155" fill="none" stroke="${COLORES[i % COLORES.length]}" stroke-width="6"
                    stroke-dasharray="${pct.toFixed(3)} ${(100 - pct).toFixed(3)}" stroke-dashoffset="${(25 - acum).toFixed(3)}"><title>${esc(d.nombre)}: ${money(d.valor)}</title></circle>`;
                acum += pct;
                return a;
            }).join('');
            const svg = `<svg viewBox="0 0 42 42" role="img" aria-label="${esc(tituloCentro)}">
                <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#eceff1" stroke-width="6"></circle>
                ${arcos}
                <text x="21" y="21.2" text-anchor="middle" class="centro-valor">${money(total).replace('L ', '')}</text>
                <text x="21" y="26" text-anchor="middle" class="centro-txt">${esc(tituloCentro)}</text></svg>`;
            const leyenda = items.map((d, i) => `<li>
                <span class="sw" style="background:${COLORES[i % COLORES.length]}"></span>
                <span class="nom">${esc(d.nombre)}</span>
                <span class="val">${money(d.valor)}</span>
                <span class="pct">${(d.valor * 100 / total).toFixed(0)}%</span></li>`).join('');
            $c.html(svg + `<ul class="dash-leyenda">${leyenda}</ul>`);
        }

        // ---------- carga ----------
        function cargar() {
            const fecha = $('#dFecha').val() || '';
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'resumen',
                    fecha: fecha
                },
                success: function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo cargar el dashboard');
                    hoy = r.hoy;
                    if (!$('#dFecha').val()) $('#dFecha').val(r.fecha);
                    pintar(r);
                },
                error: function(xhr) {
                    if (xhr.status === 401) return; // el layout manda al login
                    toast((xhr.responseJSON && xhr.responseJSON.error) || 'Error al cargar el dashboard');
                }
            });
        }

        function pintar(r) {
            const esHoy = r.fecha === r.hoy;
            const v = r.ventas;
            $('#dTitulo').text(fechaLarga(r.fecha) + (esHoy ? ' (hoy)' : ''));
            $('#kVentasTit').text(esHoy ? 'Ventas de hoy' : 'Ventas del día');
            $('#kComprasTit').text(esHoy ? 'Compras de hoy' : 'Compras del día');

            $('#kVentas').text(money(v.Total));
            $('#kFacturas').text(v.Facturas);
            $('#kDevol').text(money(r.devoluciones.Total));
            $('#kContado').text(money(v.Contado));
            $('#kNContado').text(v.NContado);
            $('#kEfectivo').text(money(v.Efectivo));
            $('#kTarjeta').text(money(v.Tarjeta));
            $('#kCredito').text(money(v.Credito));
            $('#kNCredito').text(v.NCredito);
            $('#kPorCobrar').text(money(r.porCobrar.Saldo));
            $('#kTransf').text(money(v.Transferencia));
            $('#kNTransf').text(v.NTransferencia);
            $('#kCompras').text(money(r.compras.Total));
            $('#kNCompras').text(r.compras.Compras);
            $('#kClientes').text(r.clientes.Total);
            $('#kMayoristas').text(r.clientes.Mayoristas);

            donut('#gTurno', r.porTurno.map(t => ({
                nombre: t.Turno + ' (' + t.Facturas + ')',
                valor: parseFloat(t.Total)
            })), 'Total L');
            donut('#gPago', [{
                    nombre: 'Efectivo',
                    valor: parseFloat(v.Efectivo)
                },
                {
                    nombre: 'Tarjeta',
                    valor: parseFloat(v.Tarjeta)
                },
                {
                    nombre: 'Transferencia',
                    valor: parseFloat(v.Transferencia)
                },
                {
                    nombre: 'Crédito',
                    valor: parseFloat(v.Credito)
                }
            ], 'Total L');

            $('#tVentas tbody').html(r.recientes.length ? r.recientes.map(x => `<tr>
                <td><b>${esc(x.NoFactura)}</b>${parseInt(x.EsMayorista) ? ' <span class="chip chip-sm chip-warning">May.</span>' : ''}</td>
                <td class="nowrap">${fechaHora(x.Fecha)}</td>
                <td>${esc(x.Cliente)}</td>
                <td>${x.TipoVenta === 'Credito' ? '<span class="chip chip-sm chip-warning">Crédito</span>' : esc(x.MetodoPago)}</td>
                <td class="text-end fw-bold">${money(x.Total)}</td></tr>`).join('') :
                '<tr><td colspan="5" class="empty-row"><i class="bi bi-inbox"></i>Aún no hay ventas.</td></tr>');

            $('#tCompras tbody').html(r.comprasRecientes.length ? r.comprasRecientes.map(x => `<tr>
                <td class="nowrap">${fechaHora(x.Fecha)}</td>
                <td>${esc(x.Proveedor)}</td>
                <td>${esc(x.NoDocumento) || '—'}</td>
                <td class="text-end fw-bold">${money(x.Total)}</td></tr>`).join('') :
                '<tr><td colspan="4" class="empty-row"><i class="bi bi-inbox"></i>Aún no hay compras.</td></tr>');

            const ahora = new Date();
            $('#dActualizado').text('Actualizado ' + String(ahora.getHours()).padStart(2, '0') + ':' + String(ahora.getMinutes()).padStart(2, '0'));
        }

        // ---------- eventos ----------
        $('#dFecha').on('change', cargar);
        $('#btnRefrescar').on('click', cargar);
        $('#btnHoy').on('click', function() {
            $('#dFecha').val(hoy || '');
            cargar();
        });

        // Se actualiza solo cada minuto mientras el dashboard esté en pantalla
        clearInterval(window.__dashTimer);
        window.__dashTimer = setInterval(function() {
            if (!document.getElementById('dFecha')) return clearInterval(window.__dashTimer); // el router cambió de módulo
            if (!document.hidden) cargar();
        }, 60000);

        cargar();
    };
</script>