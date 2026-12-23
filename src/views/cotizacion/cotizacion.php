<div class="row">
    <div class="col s12">

        <!-- Resumen -->
        <div class="row mb-0">
            <div class="col s6 m3">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <div class="kv-label">Vigentes</div>
                        <div class="fs-4 fw-bold" id="resVigentes">0</div>
                        <div class="text-sm text-muted" id="resMontoVigentes">L 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col s6 m3">
                <div class="card card-left-warning card-compact">
                    <div class="card-content">
                        <div class="kv-label">Vencidas</div>
                        <div class="fs-4 fw-bold" id="resVencidas">0</div>
                        <div class="text-sm text-muted">Sin facturar</div>
                    </div>
                </div>
            </div>
            <div class="col s6 m3">
                <div class="card card-left-success card-compact">
                    <div class="card-content">
                        <div class="kv-label">Convertidas en venta</div>
                        <div class="fs-4 fw-bold" id="resFacturadas">0</div>
                        <div class="text-sm text-muted" id="resMontoFacturadas">L 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col s6 m3">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <div class="kv-label">Tasa de conversión</div>
                        <div class="fs-4 fw-bold" id="resTasa">0%</div>
                        <div class="text-sm text-muted"><span id="resTotal">0</span> cotizaciones (sin anuladas)</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="fa-solid fa-file-invoice me-2"></i>Cotizaciones</h3>
                <button type="button" class="btn-small waves-effect waves-light" id="btnNueva"><i class="bi bi-plus-circle"></i> Nueva cotización</button>
            </div>
            <div class="card-content">

                <div class="row filtros-row">
                    <div class="input-field col s6 m2">
                        <input type="date" id="txtDesde">
                        <label for="txtDesde" class="active">Desde</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <input type="date" id="txtHasta">
                        <label for="txtHasta" class="active">Hasta</label>
                    </div>
                    <div class="col s12 m3">
                        <div class="select-field">
                            <label for="cmbEstado">Estado</label>
                            <select id="cmbEstado" class="browser-default">
                                <option value="">Todas</option>
                                <option value="Vigente">Vigentes</option>
                                <option value="Vencida">Vencidas</option>
                                <option value="Facturada">Convertidas en venta</option>
                                <option value="Anulada">Anuladas</option>
                            </select>
                        </div>
                    </div>
                    <div class="input-field col s12 m5">
                        <input type="text" id="txtFiltro" autocomplete="off">
                        <label for="txtFiltro">Buscar por número o cliente</label>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Número</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Válida hasta</th>
                                <th class="text-end">Total</th>
                                <th>Vendedor</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <p class="form-hint">Las cotizaciones se crean desde Ventas con el botón "Cotizar". No mueven inventario ni caja. Al convertirlas en venta se cobran con los precios de ese momento.</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal: detalle -->
<div id="detModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-file-earmark-text"></i> Cotización <span id="dtNo"></span></h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger d-none" id="detError"></div>

        <div class="row mb-0">
            <div class="col s12 m6">
                <div class="fw-bold fs-5" id="dtCliente"></div>
                <div class="text-sm text-muted" id="dtClienteInfo"></div>
            </div>
            <div class="col s12 m6 text-end">
                <div id="dtEstado"></div>
                <div class="text-sm text-muted">Fecha: <span id="dtFecha"></span> · Válida hasta: <strong id="dtVence"></strong></div>
                <div class="text-sm text-muted">Vendedor: <span id="dtVendedor"></span></div>
            </div>
        </div>
        <p class="text-sm mt-1 mb-1" id="dtObs"></p>
        <div class="alert-box alert-warning d-none" id="dtAviso"></div>

        <div class="table-wrap">
            <table class="table table-bordered table-sm">
                <thead class="thead-primary">
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Unidad</th>
                        <th class="text-end">Cantidad</th>
                        <th class="text-end">Precio</th>
                        <th class="text-end">Importe</th>
                    </tr>
                </thead>
                <tbody id="dtLineas"></tbody>
                <tfoot class="tfoot-light">
                    <tr>
                        <th colspan="5" class="text-end">Subtotal</th>
                        <th class="text-end" id="dtSub"></th>
                    </tr>
                    <tr>
                        <th colspan="5" class="text-end">ISV</th>
                        <th class="text-end" id="dtIsv"></th>
                    </tr>
                    <tr>
                        <th colspan="5" class="text-end">Total</th>
                        <th class="text-end" id="dtTotal"></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Motivo de anulación -->
        <div class="d-none mt-2" id="boxAnular">
            <div class="alert-box alert-warning">Anular esta cotización. No se puede deshacer.</div>
            <div class="input-field">
                <input type="text" id="anMotivo" maxlength="250" autocomplete="off">
                <label for="anMotivo">Motivo de la anulación *</label>
            </div>
            <button type="button" class="btn red darken-1 waves-effect waves-light" id="btnConfirmarAnular">Anular cotización</button>
            <button type="button" class="btn-flat waves-effect" id="btnCancelarAnular">Cancelar</button>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
        <button type="button" class="btn-flat red-text waves-effect d-none" id="btnAnular"><i class="bi bi-x-octagon"></i> Anular</button>
        <button type="button" class="btn-flat waves-effect" id="btnImprimir"><i class="bi bi-printer"></i> Imprimir</button>
        <button type="button" class="btn green darken-1 waves-effect waves-light d-none" id="btnFacturar"><i class="bi bi-cash-coin"></i> Convertir en venta</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CotizacionController.php';
        // Ruta del módulo de ventas: la MISMA que usa su menú lateral
        const RUTA_VENTA = 'ventas';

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
        const dinero = n => (Number(n) || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const qty = n => String(parseFloat(Number(n).toFixed(3)));
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const fecha = s => s ? String(s).substring(0, 10).split('-').reverse().join('/') : '—';
        const fechaHora = s => s ? fecha(s) + ' ' + String(s).substring(11, 16) : '—';
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3500
        });

        let lista = [];
        let actual = null; // {cotizacion, detalle, negocio}
        let anulando = false;
        let timer = null;

        const detModal = M.Modal.init(document.getElementById('detModal'));

        function chipEstado(e) {
            const c = {
                Vigente: 'chip-success',
                Vencida: 'chip-warning',
                Facturada: 'chip-success',
                Anulada: 'chip-danger'
            } [e] || '';
            const t = e === 'Facturada' ? 'Convertida' : e;
            return `<span class="chip chip-sm ${c}">${esc(t)}</span>`;
        }

        // ---------- carga ----------
        const h = new Date();
        $('#txtDesde').val(iso(new Date(h.getFullYear(), h.getMonth(), 1)));
        $('#txtHasta').val(iso(h));

        function cargar() {
            $.getJSON(API, {
                action: 'listar',
                desde: $('#txtDesde').val(),
                hasta: $('#txtHasta').val(),
                estado: $('#cmbEstado').val(),
                buscar: $('#txtFiltro').val().trim()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                lista = r.data;
                const s = r.resumen;
                $('#resVigentes').text(s.Vigentes);
                $('#resMontoVigentes').text(money(s.MontoVigentes));
                $('#resVencidas').text(s.Vencidas);
                $('#resFacturadas').text(s.Facturadas);
                $('#resMontoFacturadas').text(money(s.MontoFacturadas));
                $('#resTotal').text(s.Total);
                $('#resTasa').text((Number(s.Total) ? Math.round(Number(s.Facturadas) / Number(s.Total) * 100) : 0) + '%');
                pintar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar las cotizaciones')));
        }

        function pintar() {
            if (!lista.length) {
                $('#dgvDatos tbody').html('<tr><td colspan="8" class="empty-row"><i class="bi bi-inbox"></i>No hay cotizaciones con ese filtro.</td></tr>');
                return;
            }
            $('#dgvDatos tbody').html(lista.map((c, i) => `
                <tr class="${c.Estado === 'Anulada' ? 'text-muted' : ''}">
                    <td class="nowrap fw-bold">${esc(c.NoCotizacion)}</td>
                    <td class="nowrap">${fecha(c.Fecha)}</td>
                    <td>${esc(c.ClienteNombre)}${Number(c.EsMayorista) ? ' <span class="chip chip-sm">Mayorista</span>' : ''}</td>
                    <td class="nowrap">${fecha(c.ValidaHasta)}</td>
                    <td class="text-end fw-bold ${c.Estado === 'Anulada' ? 'text-strike' : ''}">${money(c.Total)}</td>
                    <td>${esc(c.Vendedor)}</td>
                    <td class="nowrap">${chipEstado(c.Estado)}${c.NoFactura ? `<div class="text-sm text-muted">${esc(c.NoFactura)}</div>` : ''}</td>
                    <td class="text-center nowrap">
                        <button class="btn-small waves-effect waves-light btn-ver" data-id="${c.IdCotizacion}" title="Ver"><i class="bi bi-eye"></i></button>
                        <button class="btn-small btn-flat btn-outline waves-effect btn-imp" data-id="${c.IdCotizacion}" title="Imprimir"><i class="bi bi-printer"></i></button>
                    </td>
                </tr>`).join(''));
        }

        $('#cmbEstado, #txtDesde, #txtHasta').on('change', cargar);
        $('#txtFiltro').on('input', () => {
            clearTimeout(timer);
            timer = setTimeout(cargar, 300);
        });

        // ---------- ir al módulo de ventas ----------
        function irAVentas() {
            const enlace = Array.from(document.querySelectorAll('a[href]')).find(a =>
                a.getAttribute('href') === RUTA_VENTA || a.getAttribute('href') === '#' + RUTA_VENTA ||
                a.getAttribute('href') === '#/' + RUTA_VENTA || a.dataset.module === RUTA_VENTA || a.dataset.modulo === RUTA_VENTA);
            if (enlace) enlace.click();
            else window.location.href = RUTA_VENTA;
        }
        $('#btnNueva').on('click', function() {
            try {
                sessionStorage.removeItem('pos_cotizacion_cargar');
            } catch (e) {}
            irAVentas();
        });

        // ---------- detalle ----------
        function abrir(id, despues) {
            $('#detError').addClass('d-none');
            $('#boxAnular').addClass('d-none');
            $.getJSON(API, {
                action: 'obtener',
                id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar la cotización');
                actual = r;
                if (despues) return despues(r);
                const c = r.cotizacion;
                $('#dtNo').text(c.NoCotizacion);
                $('#dtCliente').text(c.ClienteNombre);
                $('#dtClienteInfo').text([c.ClienteIdentificacion && c.IdCliente != 1 ? 'ID ' + c.ClienteIdentificacion : '', c.ClienteTelefono, Number(c.EsMayorista) ? 'Precios de mayorista' : ''].filter(Boolean).join(' · '));
                $('#dtEstado').html(chipEstado(c.Estado) + (c.NoFactura ? ` <span class="text-sm">Factura ${esc(c.NoFactura)}</span>` : ''));
                $('#dtFecha').text(fechaHora(c.Fecha));
                $('#dtVence').text(fecha(c.ValidaHasta));
                $('#dtVendedor').text(c.Vendedor);
                $('#dtObs').text(c.Observacion ? 'Observación: ' + c.Observacion : '');
                $('#dtAviso').toggleClass('d-none', !(c.Estado === 'Vencida' || c.Estado === 'Anulada'))
                    .text(c.Estado === 'Anulada' ? 'Anulada: ' + (c.reason_delete || '') : 'Esta cotización venció. Puede convertirla en venta: se cobrará con los precios de hoy.');
                $('#dtLineas').html(r.detalle.map(l => `<tr>
                    <td class="nowrap">${esc(l.Codigo)}</td><td>${esc(l.Nombre)}</td><td>${esc(l.Unidad)}</td>
                    <td class="text-end">${qty(l.Cantidad)}</td><td class="text-end">${dinero(l.PrecioUnitario)}</td><td class="text-end">${dinero(l.Subtotal)}</td></tr>`).join(''));
                $('#dtSub').text(dinero(c.Subtotal));
                $('#dtIsv').text(dinero(c.Impuesto));
                $('#dtTotal').text(money(c.Total));
                const abierta = c.Estado === 'Vigente' || c.Estado === 'Vencida';
                $('#btnFacturar, #btnAnular').toggleClass('d-none', !abierta);
                detModal.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar la cotización')));
        }

        $('#dgvDatos').on('click', '.btn-ver', function() {
            abrir($(this).data('id'));
        });
        $('#dgvDatos').on('click', '.btn-imp', function() {
            abrir($(this).data('id'), r => imprimir(r));
        });
        $('#btnImprimir').on('click', () => actual && imprimir(actual));

        $('#btnFacturar').on('click', function() {
            if (!actual) return;
            try {
                sessionStorage.setItem('pos_cotizacion_cargar', String(actual.cotizacion.IdCotizacion));
            } catch (e) {
                return toast('No se pudo preparar la venta en este navegador');
            }
            detModal.close();
            irAVentas();
        });

        // ---------- anular ----------
        $('#btnAnular').on('click', () => {
            $('#anMotivo').val('');
            M.updateTextFields();
            $('#boxAnular').removeClass('d-none');
            $('#anMotivo').trigger('focus');
        });
        $('#btnCancelarAnular').on('click', () => $('#boxAnular').addClass('d-none'));
        $('#anMotivo').on('keydown', e => {
            if (e.key === 'Enter') anular();
        });
        $('#btnConfirmarAnular').on('click', anular);

        function anular() {
            if (anulando || !actual) return;
            const motivo = $('#anMotivo').val().trim();
            if (!motivo) return $('#detError').text('Indique el motivo de la anulación.').removeClass('d-none');
            anulando = true;
            $('#btnConfirmarAnular').prop('disabled', true);
            $.ajax({
                    url: API,
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'anular',
                        id: actual.cotizacion.IdCotizacion,
                        motivo
                    }
                }).done(r => {
                    if (!r.success) return $('#detError').text(r.error || 'No se pudo anular').removeClass('d-none');
                    detModal.close();
                    toast('Cotización anulada');
                    cargar();
                }).fail(xhr => $('#detError').text(errorDe(xhr, 'Error al anular')).removeClass('d-none'))
                .always(() => {
                    anulando = false;
                    $('#btnConfirmarAnular').prop('disabled', false);
                });
        }

        // ---------- imprimir (carta) ----------
        function imprimir(r) {
            const c = r.cotizacion;
            const n = r.negocio || {};
            const css = `body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:28px;font-size:12px}
                .top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #333;padding-bottom:10px;margin-bottom:12px}
                h1{font-size:20px;margin:0}.sub{color:#555;margin-top:3px}h2{font-size:18px;margin:0;text-align:right}
                .meta{color:#444;text-align:right;margin-top:3px}.box{border:1px solid #bbb;border-radius:4px;padding:8px 10px;margin-bottom:12px}
                table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #ccc;padding:5px 6px;text-align:left}
                th{background:#eee;border-top:1px solid #999;border-bottom:1px solid #999}.r{text-align:right}
                .tot{width:260px;margin-left:auto;margin-top:10px}.tot td{border:0;padding:3px 6px}.tot .g td{font-size:15px;font-weight:bold;border-top:2px solid #333}
                .pie{margin-top:26px;color:#555;font-size:11px;border-top:1px solid #ccc;padding-top:8px}
                .anul{color:#c00;font-weight:bold;font-size:16px;text-align:center;margin:6px 0}
                tr{page-break-inside:avoid}thead{display:table-header-group}`;
            const filas = r.detalle.map(l => `<tr><td>${esc(l.Codigo)}</td><td>${esc(l.Nombre)}</td><td>${esc(l.Unidad)}</td>
                <td class="r">${qty(l.Cantidad)}</td><td class="r">${dinero(l.PrecioUnitario)}</td><td class="r">${dinero(l.Subtotal)}</td></tr>`).join('');
            const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(c.NoCotizacion)}</title><style>${css}</style></head><body>
                <div class="top"><div><h1>${esc(n.Nombre || '')}</h1>
                    <div class="sub">${esc([n.RTN ? 'RTN ' + n.RTN : '', n.Telefono, n.Correo].filter(Boolean).join(' · '))}</div>
                    <div class="sub">${esc(n.Direccion || '')}</div></div>
                    <div><h2>COTIZACIÓN</h2><div class="meta"><strong>${esc(c.NoCotizacion)}</strong></div>
                    <div class="meta">Fecha: ${esc(fecha(c.Fecha))}</div><div class="meta">Válida hasta: <strong>${esc(fecha(c.ValidaHasta))}</strong></div></div></div>
                ${c.Estado === 'Anulada' ? '<div class="anul">COTIZACIÓN ANULADA</div>' : ''}
                <div class="box"><strong>Cliente:</strong> ${esc(c.ClienteNombre)}
                    ${c.ClienteIdentificacion && c.IdCliente != 1 ? ' · ID ' + esc(c.ClienteIdentificacion) : ''}${c.ClienteTelefono ? ' · Tel. ' + esc(c.ClienteTelefono) : ''}
                    <br><span style="color:#555">Atendió: ${esc(c.Vendedor)}${Number(c.EsMayorista) ? ' · Precios de mayorista' : ''}</span></div>
                <table><thead><tr><th>Código</th><th>Descripción</th><th>Unidad</th><th class="r">Cantidad</th><th class="r">Precio</th><th class="r">Importe</th></tr></thead><tbody>${filas}</tbody></table>
                <table class="tot"><tr><td>Subtotal</td><td class="r">${money(c.Subtotal)}</td></tr><tr><td>ISV</td><td class="r">${money(c.Impuesto)}</td></tr>
                    <tr class="g"><td>TOTAL</td><td class="r">${money(c.Total)}</td></tr></table>
                ${c.Observacion ? `<div class="box" style="margin-top:14px"><strong>Observaciones:</strong> ${esc(c.Observacion)}</div>` : ''}
                <div class="pie">Cotización válida hasta el ${esc(fecha(c.ValidaHasta))}. Precios y existencias sujetos a cambio sin previo aviso. Este documento no es una factura.</div>
                </body></html>`;
            let fr = document.getElementById('cotPrintFrame');
            if (fr) fr.remove();
            fr = document.createElement('iframe');
            fr.id = 'cotPrintFrame';
            fr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
            document.body.appendChild(fr);
            fr.contentDocument.open();
            fr.contentDocument.write(html);
            fr.contentDocument.close();
            setTimeout(() => {
                fr.contentWindow.focus();
                fr.contentWindow.print();
            }, 250);
        }

        cargar();
    };
</script>