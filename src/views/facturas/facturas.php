<div class="row">
    <div class="col s12">

        <!-- Resumen del rango -->
        <div class="row mb-0">
            <div class="col s12 m6 l3">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <div class="kv-label">Facturas emitidas</div>
                        <div class="fs-4 fw-bold" id="resEmitidas">0</div>
                        <div class="text-sm text-muted">Total: <span id="resTotal">L 0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-success card-compact">
                    <div class="card-content">
                        <div class="kv-label">Contado</div>
                        <div class="fs-4 fw-bold" id="resContado">L 0.00</div>
                        <div class="text-sm text-muted">ISV: <span id="resIsv">L 0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-warning card-compact">
                    <div class="card-content">
                        <div class="kv-label">Crédito</div>
                        <div class="fs-4 fw-bold" id="resCredito">L 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-danger card-compact">
                    <div class="card-content">
                        <div class="kv-label">Anuladas</div>
                        <div class="fs-4 fw-bold" id="resAnuladas">0</div>
                        <div class="text-sm text-muted">Monto: <span id="resMontoAnul">L 0.00</span></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i>Facturas
                </h3>
            </div>

            <div class="card-content">

                <!-- Filtros -->
                <div class="row filtros-row">
                    <div class="input-field col s6 m2">
                        <input type="date" id="fDesde">
                        <label for="fDesde" class="active">Desde</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <input type="date" id="fHasta">
                        <label for="fHasta" class="active">Hasta</label>
                    </div>
                    <div class="col s12 m3">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtFiltro" autocomplete="off" maxlength="60">
                            <label for="txtFiltro">No. factura, cliente o identificación...</label>
                        </div>
                    </div>
                    <div class="col s6 m2">
                        <div class="select-field">
                            <label for="cmbTipo">Tipo</label>
                            <select id="cmbTipo" class="browser-default">
                                <option value="">Todos</option>
                                <option value="Contado">Contado</option>
                                <option value="Credito">Crédito</option>
                            </select>
                        </div>
                    </div>
                    <div class="col s6 m3">
                        <div class="select-field">
                            <label for="cmbEstado">Estado</label>
                            <select id="cmbEstado" class="browser-default">
                                <option value="">Todos</option>
                                <option value="Emitida">Emitidas</option>
                                <option value="Anulada">Anuladas</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="alert-box alert-warning d-none" id="avisoLimite"></div>

                <!-- Tabla -->
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>No. factura</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Tipo</th>
                                <th>Pago</th>
                                <th>Cajero</th>
                                <th class="text-end">Total</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot class="tfoot-light">
                            <tr>
                                <td colspan="6" class="text-end">Total de facturas emitidas en el listado</td>
                                <td class="text-end" id="totalListado">L 0.00</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div><!-- /card-content -->
        </div><!-- /card -->
    </div>
</div>

<!-- Modal: detalle de la factura -->
<div id="detModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-receipt"></i> Factura <span id="dNo"></span> <span id="dEstado"></span></h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger d-none" id="dAnulada"></div>

        <div class="kv-row mb-2">
            <div>
                <div class="kv-label">Fecha</div>
                <div class="fw-bold" id="dFecha"></div>
            </div>
            <div>
                <div class="kv-label">Cliente</div>
                <div class="fw-bold" id="dCliente"></div>
            </div>
            <div>
                <div class="kv-label">Pago</div>
                <div class="fw-bold" id="dPago"></div>
            </div>
            <div>
                <div class="kv-label">Cajero</div>
                <div class="fw-bold" id="dCajero"></div>
            </div>
        </div>

        <div class="alert-box alert-info d-none" id="dCredito"></div>

        <div class="table-wrap">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th class="text-end">Cant.</th>
                        <th class="text-end">Precio</th>
                        <th class="text-end">ISV</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody id="dBody"></tbody>
                <tfoot class="tfoot-light">
                    <tr>
                        <td colspan="5" class="text-end">Subtotal</td>
                        <td class="text-end" id="dSub"></td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-end">ISV</td>
                        <td class="text-end" id="dIsv"></td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Total</td>
                        <td class="text-end fw-bold" id="dTotal"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
        <button type="button" class="btn-outline btn waves-effect" id="btnImprimir"><i class="bi bi-printer"></i> Imprimir</button>
        <button type="button" class="btn red darken-1 waves-effect waves-light" id="btnAnularDet"><i class="bi bi-x-octagon"></i> Anular factura</button>
    </div>
</div>

<!-- Modal: anular -->
<div id="anulaModal" class="modal modal-sm">
    <div class="modal-content">
        <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Anular factura</h5>

        <div class="alert-box alert-danger d-none" id="anError"></div>
        <input type="hidden" id="anId">

        <p>¿Anular la factura <strong id="anNo"></strong> por <strong id="anTotal"></strong>?</p>

        <div class="input-field">
            <input type="text" id="anMotivo" maxlength="250" autocomplete="off">
            <label for="anMotivo">Motivo de la anulación *</label>
        </div>

        <div class="alert-box alert-info">
            Los productos regresan al inventario y, si fue de contado, se descuenta de la caja. Si fue a crédito, el crédito se anula. Esta acción no se puede deshacer.
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn red darken-1 waves-effect waves-light" id="btnAnular">Anular</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/FacturaController.php';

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
        const num2 = n => (Number(n) || 0).toFixed(2);
        const qtyTxt = n => String(parseFloat(Number(n).toFixed(3)));
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3500
        });
        const fechaHora = s => {
            const t = String(s || '');
            return t.substring(0, 10).split('-').reverse().join('/') + ' ' + t.substring(11, 16);
        };
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

        let lista = [];
        let actual = null; // detalle abierto
        let anulando = false;
        let timer = null;

        // ---------- modales ----------
        const detModal = M.Modal.init(document.getElementById('detModal'));
        const anulaModal = M.Modal.init(document.getElementById('anulaModal'), {
            onOpenEnd: () => $('#anMotivo').trigger('focus')
        });

        // ---------- listado ----------
        function cargar() {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'listar',
                    desde: $('#fDesde').val(),
                    hasta: $('#fHasta').val(),
                    buscar: $('#txtFiltro').val().trim(),
                    tipo: $('#cmbTipo').val(),
                    estado: $('#cmbEstado').val()
                },
                success: function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo cargar el listado');
                    lista = r.data;
                    const s = r.resumen;
                    $('#resEmitidas').text(s.Emitidas);
                    $('#resTotal').text(money(s.TotalEmitidas));
                    $('#resContado').text(money(s.TotalContado));
                    $('#resIsv').text(money(s.Impuesto));
                    $('#resCredito').text(money(s.TotalCredito));
                    $('#resAnuladas').text(s.Anuladas);
                    $('#resMontoAnul').text(money(s.TotalAnuladas));
                    $('#avisoLimite').toggleClass('d-none', lista.length < r.limite)
                        .text('Se muestran las ' + r.limite + ' facturas más recientes. Acote las fechas o use la búsqueda para ver las demás. Los totales de arriba sí incluyen todas.');
                    pintar();
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar las facturas'));
                }
            });
        }

        function chipEstado(e) {
            return e === 'Anulada' ? '<span class="chip chip-sm chip-danger">Anulada</span>' :
                '<span class="chip chip-sm chip-success">Emitida</span>';
        }

        function chipTipo(t) {
            return t === 'Credito' ? '<span class="chip chip-sm chip-warning">Crédito</span>' :
                '<span class="chip chip-sm">Contado</span>';
        }

        function pintar() {
            let total = 0;
            if (!lista.length) {
                $('#dgvDatos tbody').html('<tr><td colspan="9" class="empty-row"><i class="bi bi-inbox"></i>No hay facturas con esos filtros.</td></tr>');
                $('#totalListado').text(money(0));
                return;
            }
            $('#dgvDatos tbody').html(lista.map((f, i) => {
                const anulada = f.Estado === 'Anulada';
                if (!anulada) total += parseFloat(f.Total);
                return `
                <tr class="${anulada ? 'text-muted' : ''}">
                    <td class="fw-bold nowrap">${esc(f.NoFactura)}</td>
                    <td class="nowrap">${fechaHora(f.Fecha)}</td>
                    <td>${esc(f.ClienteNombre) || 'Consumidor final'}</td>
                    <td>${chipTipo(f.TipoVenta)}</td>
                    <td>${esc(f.MetodoPago)}</td>
                    <td>${esc(f.Cajero)}</td>
                    <td class="text-end ${anulada ? 'text-strike' : 'fw-bold'}">${money(f.Total)}</td>
                    <td>${chipEstado(f.Estado)}</td>
                    <td class="text-center nowrap">
                        <button class="btn-small btn-outline waves-effect btn-ver" data-i="${i}" title="Ver detalle"><i class="bi bi-eye"></i></button>
                        <button class="btn-small red darken-1 waves-effect waves-light btn-anular" data-i="${i}"
                            ${f.PuedeAnular ? '' : 'disabled'} title="${esc(f.PuedeAnular ? 'Anular factura' : f.MotivoNoAnular)}"><i class="bi bi-x-octagon"></i></button>
                    </td>
                </tr>`;
            }).join(''));
            $('#totalListado').text(money(total));
        }

        // filtros
        const hoy = new Date();
        $('#fDesde').val(iso(new Date(hoy.getFullYear(), hoy.getMonth(), 1)));
        $('#fHasta').val(iso(hoy));
        $('#fDesde, #fHasta, #cmbTipo, #cmbEstado').on('change', cargar);
        $('#txtFiltro').on('input', function() {
            clearTimeout(timer);
            timer = setTimeout(cargar, 300);
        });

        // ---------- detalle ----------
        function verDetalle(id) {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'detalle',
                    id: id
                },
                success: function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo cargar la factura');
                    actual = r.data;
                    const f = actual.factura;
                    const anulada = f.Estado === 'Anulada';
                    $('#dNo').text(f.NoFactura);
                    $('#dEstado').html(chipEstado(f.Estado));
                    $('#dFecha').text(fechaHora(f.Fecha));
                    $('#dCliente').text(f.ClienteNombre || 'Consumidor final');
                    $('#dPago').text(f.TipoVenta === 'Credito' ? 'Crédito' : f.MetodoPago);
                    $('#dCajero').text(f.Cajero);

                    const a = actual.anulacion;
                    $('#dAnulada').toggleClass('d-none', !anulada).html(anulada && a ?
                        '<strong>Factura anulada</strong> el ' + fechaHora(a.FechaAnulacion) + ' por ' + esc(a.UsuarioAnulo || '') +
                        '.<br>Motivo: ' + esc(a.Motivo || '—') : '');

                    const c = actual.credito;
                    $('#dCredito').toggleClass('d-none', !c).html(c ?
                        'Venta a crédito: saldo <strong>' + money(c.Saldo) + '</strong> de ' + money(c.MontoTotal) +
                        ' · vence el ' + String(c.FechaVencimiento).substring(0, 10).split('-').reverse().join('/') +
                        ' · estado: ' + esc(c.Estado) : '');

                    $('#dBody').html(actual.detalle.map(d => {
                        const pres = d.Presentacion ? ' <span class="text-muted">(' + esc(d.Presentacion) + ')</span>' : '';
                        return `
                        <tr>
                            <td>${esc(d.Codigo)}</td>
                            <td>${esc(d.Producto)}${pres}</td>
                            <td class="text-end">${qtyTxt(d.Cantidad)}</td>
                            <td class="text-end">${num2(d.PrecioUnitario)}</td>
                            <td class="text-end">${num2(d.Impuesto)}</td>
                            <td class="text-end">${num2(d.Subtotal)}</td>
                        </tr>`;
                    }).join(''));
                    $('#dSub').text(money(f.Subtotal));
                    $('#dIsv').text(money(f.Impuesto));
                    $('#dTotal').text(money(f.Total));

                    const $b = $('#btnAnularDet');
                    $b.toggleClass('d-none', anulada).prop('disabled', !actual.puedeAnular)
                        .attr('title', actual.puedeAnular ? '' : (actual.motivoNoAnular || ''));
                    detModal.open();
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar la factura'));
                }
            });
        }

        $('#dgvDatos tbody').on('click', '.btn-ver', function() {
            verDetalle(lista[$(this).data('i')].IdFactura);
        });

        // ---------- anular ----------
        function abrirAnular(id, no, total) {
            $('#anError').addClass('d-none');
            $('#anId').val(id);
            $('#anNo').text(no);
            $('#anTotal').text(money(total));
            $('#anMotivo').val('');
            M.updateTextFields();
            anulaModal.open();
        }

        $('#dgvDatos tbody').on('click', '.btn-anular', function() {
            const f = lista[$(this).data('i')];
            if (!f.PuedeAnular) return toast(f.MotivoNoAnular);
            abrirAnular(f.IdFactura, f.NoFactura, f.Total);
        });
        $('#btnAnularDet').on('click', function() {
            if (!actual || !actual.puedeAnular) return;
            const f = actual.factura;
            detModal.close();
            setTimeout(() => abrirAnular(f.IdFactura, f.NoFactura, f.Total), 350);
        });

        function errorAnular(msg) {
            $('#anError').text(msg).removeClass('d-none');
        }
        $('#anMotivo').on('keydown', e => {
            if (e.key === 'Enter') anular();
        });
        $('#btnAnular').on('click', anular);

        function anular() {
            if (anulando) return;
            const motivo = $('#anMotivo').val().trim();
            if (!motivo) return errorAnular('Indique el motivo de la anulación.');
            anulando = true;
            $('#btnAnular').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'anular',
                    id: $('#anId').val(),
                    motivo: motivo
                },
                success: function(r) {
                    if (!r.success) return errorAnular(r.error || 'No se pudo anular');
                    anulaModal.close();
                    toast('Factura ' + r.NoFactura + ' anulada.');
                    cargar();
                },
                error: function(xhr) {
                    errorAnular(errorDe(xhr, 'Error al anular la factura'));
                },
                complete: function() {
                    anulando = false;
                    $('#btnAnular').prop('disabled', false);
                }
            });
        }

        // ---------- imprimir ----------
        $('#btnImprimir').on('click', function() {
            if (!actual) return;
            const n = actual.negocio || {},
                f = actual.factura;
            const lineas = actual.detalle.map(d => `
                <tr><td colspan="3">${esc(d.Producto)}${d.Presentacion ? ' (' + esc(d.Presentacion) + ')' : ''}</td></tr>
                <tr><td>${qtyTxt(d.Cantidad)} x ${num2(d.PrecioUnitario)}</td><td class="r">ISV ${num2(d.Impuesto)}</td><td class="r">${num2(d.Subtotal)}</td></tr>`).join('');
            const html = `<!doctype html><html><head><meta charset="utf-8"><title>Factura ${esc(f.NoFactura)}</title>
<style>
 @page{size:80mm auto;margin:4mm}
 body{font:12px/1.35 monospace;width:72mm;margin:0 auto;color:#000}
 h1{font-size:14px;text-align:center;margin:0}
 .c{text-align:center}.r{text-align:right}
 table{width:100%;border-collapse:collapse}
 hr{border:0;border-top:1px dashed #000;margin:5px 0}
 .anulada{border:2px solid #000;text-align:center;font-weight:bold;font-size:16px;margin:6px 0;padding:2px}
</style></head><body>
 <h1>${esc(n.Nombre || '')}</h1>
 <div class="c">${n.RTN ? 'RTN: ' + esc(n.RTN) + '<br>' : ''}${esc(n.Direccion || '')}${n.Telefono ? '<br>Tel: ' + esc(n.Telefono) : ''}</div>
 ${n.CAI ? '<div class="c">CAI: ' + esc(n.CAI) + '</div>' : ''}
 <hr>
 <div>Factura: <b>${esc(f.NoFactura)}</b><br>Fecha: ${fechaHora(f.Fecha)}<br>Cliente: ${esc(f.ClienteNombre || 'Consumidor final')}${f.ClienteIdentificacion ? '<br>ID: ' + esc(f.ClienteIdentificacion) : ''}<br>Cajero: ${esc(f.Cajero)}</div>
 ${f.Estado === 'Anulada' ? '<div class="anulada">*** ANULADA ***</div>' : ''}
 <hr><table>${lineas}</table><hr>
 <table>
  <tr><td>Subtotal</td><td class="r">${num2(f.Subtotal)}</td></tr>
  <tr><td>ISV</td><td class="r">${num2(f.Impuesto)}</td></tr>
  <tr><td><b>TOTAL</b></td><td class="r"><b>${num2(f.Total)}</b></td></tr>
  <tr><td>Pago</td><td class="r">${f.TipoVenta === 'Credito' ? 'Crédito' : esc(f.MetodoPago)}</td></tr>
 </table><hr>
 <div class="c">Copia de la factura<br>¡Gracias por su compra!</div>
</body></html>`;
            const w = window.open('', '_blank', 'width=380,height=640');
            if (!w) return toast('El navegador bloqueó la ventana de impresión. Permita las ventanas emergentes.');
            w.document.open();
            w.document.write(html);
            w.document.close();
            w.focus();
            setTimeout(() => w.print(), 300);
        });

        $(function() {
            cargar();
        });
    };
</script>