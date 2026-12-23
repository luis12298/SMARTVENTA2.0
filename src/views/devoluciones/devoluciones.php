<div class="row">
    <div class="col s12">

        <!-- Resumen del rango -->
        <div class="row mb-0">
            <div class="col s12 m6 l3">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <div class="kv-label">Notas emitidas</div>
                        <div class="fs-4 fw-bold" id="resNotas">0</div>
                        <div class="text-sm text-muted">ISV devuelto: <span id="resIsv">L 0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-danger card-compact">
                    <div class="card-content">
                        <div class="kv-label">Total devuelto</div>
                        <div class="fs-4 fw-bold" id="resTotal">L 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-success card-compact">
                    <div class="card-content">
                        <div class="kv-label">Dinero reembolsado</div>
                        <div class="fs-4 fw-bold" id="resReembolso">L 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-warning card-compact">
                    <div class="card-content">
                        <div class="kv-label">Rebajado de créditos</div>
                        <div class="fs-4 fw-bold" id="resCredito">L 0.00</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-rotate-left me-2"></i>Notas de crédito y devoluciones
                </h3>
                <button type="button" class="btn waves-effect waves-light" id="btnNueva">
                    <i class="bi bi-plus-lg"></i> Nueva devolución
                </button>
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
                    <div class="col s12 m5">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtFiltro" autocomplete="off" maxlength="60">
                            <label for="txtFiltro">No. nota, factura, cliente o identificación...</label>
                        </div>
                    </div>
                    <div class="col s12 m3">
                        <div class="select-field">
                            <label for="cmbEstado">Estado</label>
                            <select id="cmbEstado" class="browser-default">
                                <option value="">Todas</option>
                                <option value="Emitida">Emitidas</option>
                                <option value="Anulada">Anuladas</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="alert-box alert-warning d-none" id="avisoLimite"></div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>No. nota</th>
                                <th>Fecha</th>
                                <th>Factura</th>
                                <th>Cliente</th>
                                <th>Motivo</th>
                                <th>Devolución</th>
                                <th class="text-end">Total</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot class="tfoot-light">
                            <tr>
                                <td colspan="6" class="text-end">Total devuelto en el listado</td>
                                <td class="text-end" id="totalListado">L 0.00</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Modal: nueva devolución -->
<div id="nuevaModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-arrow-return-left"></i> Nueva devolución</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger d-none" id="nError"></div>

        <!-- Paso 1: buscar factura -->
        <div class="row mb-0">
            <div class="col s12 m9">
                <div class="input-field input-search">
                    <i class="bi bi-search prefix"></i>
                    <input type="text" id="nBuscar" autocomplete="off" maxlength="60">
                    <label for="nBuscar">No. de factura, cliente o identificación</label>
                </div>
            </div>
            <div class="col s12 m3">
                <button type="button" class="btn waves-effect waves-light w-100" id="btnBuscarFac" style="margin-top:1rem">Buscar</button>
            </div>
        </div>

        <div id="nResultados" class="mb-2 d-none"></div>

        <!-- Paso 2: líneas -->
        <div id="nFactura" class="d-none">
            <div class="kv-row mb-2">
                <div>
                    <div class="kv-label">Factura</div>
                    <div class="fw-bold" id="nfNo"></div>
                </div>
                <div>
                    <div class="kv-label">Fecha</div>
                    <div class="fw-bold" id="nfFecha"></div>
                </div>
                <div>
                    <div class="kv-label">Cliente</div>
                    <div class="fw-bold" id="nfCliente"></div>
                </div>
                <div>
                    <div class="kv-label">Pago</div>
                    <div class="fw-bold" id="nfPago"></div>
                </div>
            </div>

            <div class="alert-box alert-info" id="nfAviso"></div>

            <div class="table-wrap">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Producto</th>
                            <th class="text-end">Vendido</th>
                            <th class="text-end">Ya devuelto</th>
                            <th class="text-end">Precio</th>
                            <th style="width:120px">Devolver</th>
                            <th class="text-end">Importe</th>
                        </tr>
                    </thead>
                    <tbody id="nBody"></tbody>
                    <tfoot class="tfoot-light">
                        <tr>
                            <td colspan="5" class="text-end">Subtotal</td>
                            <td class="text-end" id="nSub">L 0.00</td>
                        </tr>
                        <tr>
                            <td colspan="5" class="text-end">ISV</td>
                            <td class="text-end" id="nIsv">L 0.00</td>
                        </tr>
                        <tr>
                            <td colspan="5" class="text-end fw-bold">Total a devolver</td>
                            <td class="text-end fw-bold" id="nTotal">L 0.00</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="row mb-0">
                <div class="input-field col s12 m8">
                    <input type="text" id="nMotivo" maxlength="250" autocomplete="off">
                    <label for="nMotivo">Motivo de la devolución *</label>
                </div>
                <div class="col s12 m4" style="padding-top:1.4rem">
                    <label>
                        <input type="checkbox" class="filled-in" id="nReingresa" checked>
                        <span>Los productos vuelven al inventario</span>
                    </label>
                </div>
            </div>
            <div class="form-hint">Desmarque la casilla si los productos vienen dañados: la devolución se registra pero el stock no cambia.</div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnGuardar" disabled>
            <i class="bi bi-check2-circle"></i> Registrar devolución
        </button>
    </div>
</div>

<!-- Modal: detalle de la nota -->
<div id="detModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-receipt"></i> Nota de crédito <span id="dNo"></span> <span id="dEstado"></span></h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="kv-row mb-2">
            <div>
                <div class="kv-label">Fecha</div>
                <div class="fw-bold" id="dFecha"></div>
            </div>
            <div>
                <div class="kv-label">Factura</div>
                <div class="fw-bold" id="dFactura"></div>
            </div>
            <div>
                <div class="kv-label">Cliente</div>
                <div class="fw-bold" id="dCliente"></div>
            </div>
            <div>
                <div class="kv-label">Cajero</div>
                <div class="fw-bold" id="dCajero"></div>
            </div>
        </div>

        <div class="alert-box alert-info" id="dInfo"></div>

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
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/NotaCreditoController.php';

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
        const redondea = n => Math.round((Number(n) + Number.EPSILON) * 100) / 100;

        let lista = [];
        let actual = null; // nota abierta
        let fac = null; // factura cargada en la devolución: {factura, lineas}
        let guardando = false;
        let timer = null;

        const nuevaModal = M.Modal.init(document.getElementById('nuevaModal'), {
            dismissible: false,
            onOpenEnd: () => $('#nBuscar').trigger('focus')
        });
        const detModal = M.Modal.init(document.getElementById('detModal'));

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
                    estado: $('#cmbEstado').val()
                },
                success: function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo cargar el listado');
                    lista = r.data;
                    const s = r.resumen;
                    $('#resNotas').text(s.Notas);
                    $('#resIsv').text(money(s.Impuesto));
                    $('#resTotal').text(money(s.Total));
                    $('#resReembolso').text(money(s.Reembolso));
                    $('#resCredito').text(money(s.AplicadoCredito));
                    $('#avisoLimite').toggleClass('d-none', lista.length < r.limite)
                        .text('Se muestran las ' + r.limite + ' notas más recientes. Acote las fechas o use la búsqueda para ver las demás.');
                    pintar();
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar las notas de crédito'));
                }
            });
        }

        function chipEstado(e) {
            return e === 'Anulada' ? '<span class="chip chip-sm chip-danger">Anulada</span>' :
                '<span class="chip chip-sm chip-success">Emitida</span>';
        }

        function textoDevolucion(n) {
            const p = [];
            if (Number(n.AplicadoCredito) > 0) p.push('Rebaja crédito ' + money(n.AplicadoCredito));
            if (Number(n.Reembolso) > 0) p.push(esc(n.MetodoPago || '') + ' ' + money(n.Reembolso));
            return p.join('<br>') || '—';
        }

        function pintar() {
            const $b = $('#dgvDatos tbody').empty();
            if (!lista.length) {
                $b.append('<tr class="empty-row"><td colspan="9" class="text-center text-muted">No hay notas de crédito en este rango.</td></tr>');
                $('#totalListado').text(money(0));
                return;
            }
            let total = 0;
            lista.forEach(n => {
                if (n.Estado === 'Emitida') total += Number(n.Total);
                $b.append(`<tr data-id="${n.IdNotaCredito}">
                    <td><b>${esc(n.NoNotaCredito)}</b></td>
                    <td>${fechaHora(n.Fecha)}</td>
                    <td>${esc(n.NoFactura)}</td>
                    <td>${esc(n.ClienteNombre || 'Consumidor final')}</td>
                    <td>${esc(n.Motivo)}${Number(n.ReingresaStock) ? '' : ' <span class="chip chip-sm chip-warning">Sin reingreso</span>'}</td>
                    <td class="text-sm">${textoDevolucion(n)}</td>
                    <td class="text-end">${money(n.Total)}</td>
                    <td>${chipEstado(n.Estado)}</td>
                    <td class="text-center"><button type="button" class="btn-small btn-outline btn waves-effect btnVer" title="Ver"><i class="bi bi-eye"></i></button></td>
                </tr>`);
            });
            $('#totalListado').text(money(total));
        }

        // ---------- detalle ----------
        function abrirDetalle(id) {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'detalle',
                    id: id
                },
                success: function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo cargar la nota');
                    actual = r.data;
                    const n = actual.nota;
                    $('#dNo').text(n.NoNotaCredito);
                    $('#dEstado').html(chipEstado(n.Estado));
                    $('#dFecha').text(fechaHora(n.Fecha));
                    $('#dFactura').text(n.NoFactura);
                    $('#dCliente').text(n.ClienteNombre || 'Consumidor final');
                    $('#dCajero').text(n.Cajero);
                    const info = [esc('Motivo: ' + n.Motivo)];
                    if (Number(n.AplicadoCredito) > 0) info.push('Se rebajó ' + money(n.AplicadoCredito) + ' del crédito del cliente.');
                    if (Number(n.Reembolso) > 0) info.push('Se devolvió ' + money(n.Reembolso) + ' por ' + esc(n.MetodoPago || '') + '.');
                    info.push(Number(n.ReingresaStock) ? 'Los productos regresaron al inventario.' : 'Sin reingreso al inventario (producto dañado).');
                    $('#dInfo').html(info.join('<br>'));
                    $('#dBody').html(actual.detalle.map(d => `<tr>
                        <td>${esc(d.Codigo)}</td>
                        <td>${esc(d.Producto)}${d.Presentacion ? ' <span class="text-muted">(' + esc(d.Presentacion) + ')</span>' : ''}</td>
                        <td class="text-end">${qtyTxt(d.Cantidad)}</td>
                        <td class="text-end">${money(d.PrecioUnitario)}</td>
                        <td class="text-end">${money(d.Impuesto)}</td>
                        <td class="text-end">${money(d.Subtotal)}</td></tr>`).join(''));
                    $('#dSub').text(money(n.Subtotal));
                    $('#dIsv').text(money(n.Impuesto));
                    $('#dTotal').text(money(n.Total));
                    detModal.open();
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar la nota'));
                }
            });
        }

        // ---------- nueva devolución ----------
        function errorNueva(msg) {
            $('#nError').toggleClass('d-none', !msg).text(msg || '');
        }

        function limpiarNueva() {
            fac = null;
            errorNueva('');
            $('#nBuscar').val('');
            $('#nMotivo').val('');
            $('#nReingresa').prop('checked', true);
            $('#nResultados').addClass('d-none').empty();
            $('#nFactura').addClass('d-none');
            $('#btnGuardar').prop('disabled', true);
            M.updateTextFields();
        }

        function buscarFacturas() {
            const t = $('#nBuscar').val().trim();
            if (!t) return errorNueva('Escriba el número de factura o el nombre del cliente.');
            errorNueva('');
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'facturas',
                    buscar: t
                },
                success: function(r) {
                    if (!r.success) return errorNueva(r.error);
                    $('#nFactura').addClass('d-none');
                    $('#btnGuardar').prop('disabled', true);
                    fac = null;
                    const $r = $('#nResultados').removeClass('d-none').empty();
                    if (!r.data.length) {
                        return $r.html('<div class="alert-box alert-warning">No se encontraron facturas emitidas con ese dato.</div>');
                    }
                    if (r.data.length === 1) return cargarFactura(r.data[0].IdFactura);
                    $r.append('<div class="kv-label mb-1">Seleccione la factura</div>');
                    r.data.forEach(f => $r.append(`<a href="#!" class="chip chip-sm btnFac" data-id="${f.IdFactura}" style="margin:2px">
                        ${esc(f.NoFactura)} · ${esc(f.ClienteNombre || 'Consumidor final')} · ${money(f.Total)}</a>`));
                },
                error: function(xhr) {
                    errorNueva(errorDe(xhr, 'Error al buscar la factura'));
                }
            });
        }

        function cargarFactura(id) {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'factura',
                    id: id
                },
                success: function(r) {
                    if (!r.success) return errorNueva(r.error);
                    fac = r;
                    $('#nResultados').addClass('d-none').empty();
                    const f = r.factura;
                    $('#nfNo').text(f.NoFactura);
                    $('#nfFecha').text(fechaHora(f.Fecha));
                    $('#nfCliente').text(f.ClienteNombre || 'Consumidor final');
                    $('#nfPago').text(f.TipoVenta === 'Credito' ? 'Crédito' : f.MetodoPago);
                    $('#nfAviso').text(f.TipoVenta === 'Credito' ?
                        'Factura a crédito. Saldo actual: ' + money(f.SaldoCredito) + '. La devolución rebaja el saldo; si el cliente ya pagó más de lo que le queda, la diferencia se devuelve en efectivo desde su caja.' :
                        'Factura de contado. El dinero se devuelve por ' + f.MetodoPago + (f.MetodoPago === 'Efectivo' ? ' y sale de su caja abierta.' : ' (no sale efectivo de la caja).'));
                    const $b = $('#nBody').empty();
                    r.lineas.forEach(l => {
                        const disp = Number(l.Disponible);
                        $b.append(`<tr data-id="${l.IdDetalleFactura}">
                            <td>${esc(l.Producto)}${l.Presentacion ? ' <span class="text-muted">(' + esc(l.Presentacion) + ')</span>' : ''}</td>
                            <td class="text-end">${qtyTxt(l.Cantidad)}</td>
                            <td class="text-end">${qtyTxt(l.Devuelto)}</td>
                            <td class="text-end">${money(l.PrecioUnitario)}</td>
                            <td>${disp > 0 ? `<input type="text" inputmode="decimal" class="qty text-end" data-id="${l.IdDetalleFactura}" placeholder="0" autocomplete="off" style="margin:0">
                                <div class="form-hint" style="margin:0">máx. ${qtyTxt(disp)}</div>` : '<span class="text-muted">Completo</span>'}</td>
                            <td class="text-end imp">${money(0)}</td></tr>`);
                    });
                    $('#nFactura').removeClass('d-none');
                    recalcular();
                    $('#nBody .qty:first').trigger('focus');
                },
                error: function(xhr) {
                    errorNueva(errorDe(xhr, 'Error al cargar la factura'));
                }
            });
        }

        /** Cantidad escrita en la línea (null si es inválida; 0 si está vacía). */
        function leerQty(l, txt) {
            txt = String(txt || '').trim();
            if (txt === '') return 0;
            if (!/^\d{1,9}([.]\d{1,3})?$/.test(txt)) return null;
            const q = parseFloat(txt);
            if (l.Entera && q !== Math.floor(q)) return null;
            if (q > Number(l.Disponible) + 1e-9) return null;
            return q;
        }

        /** Importe de la línea calculado igual que la base (si se devuelve todo lo que falta, el resto exacto). */
        function importeLinea(l, q) {
            if (q === Number(l.Disponible)) {
                return {
                    sub: redondea(Number(l.Subtotal) - Number(l.DevueltoSub)),
                    imp: redondea(Number(l.Impuesto) - Number(l.DevueltoImp))
                };
            }
            const cant = Number(l.Cantidad);
            return {
                sub: redondea(Number(l.Subtotal) * q / cant),
                imp: redondea(Number(l.Impuesto) * q / cant)
            };
        }

        function recalcular() {
            if (!fac) return;
            let sub = 0,
                imp = 0,
                items = 0,
                malo = false;
            $('#nBody tr').each(function() {
                const $tr = $(this);
                const l = fac.lineas.find(x => String(x.IdDetalleFactura) === String($tr.data('id')));
                const $q = $tr.find('.qty');
                if (!$q.length) return;
                const q = leerQty(l, $q.val());
                $q.toggleClass('invalid', q === null);
                if (q === null) {
                    malo = true;
                    $tr.find('.imp').text('—');
                    return;
                }
                const v = importeLinea(l, q);
                $tr.find('.imp').text(money(v.sub));
                if (q > 0) {
                    items++;
                    sub += v.sub;
                    imp += v.imp;
                }
            });
            $('#nSub').text(money(sub));
            $('#nIsv').text(money(imp));
            $('#nTotal').text(money(sub + imp));
            $('#btnGuardar').prop('disabled', guardando || malo || items === 0);
        }

        function guardar() {
            if (!fac || guardando) return;
            errorNueva('');
            const motivo = $('#nMotivo').val().trim();
            if (!motivo) return errorNueva('Indique el motivo de la devolución.');
            const items = [];
            $('#nBody .qty').each(function() {
                const t = $(this).val().trim();
                if (t !== '') items.push({
                    id: Number($(this).data('id')),
                    cantidad: t
                });
            });
            if (!items.length) return errorNueva('Escriba la cantidad a devolver de al menos un producto.');

            guardando = true;
            $('#btnGuardar').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'crear',
                    idFactura: fac.factura.IdFactura,
                    motivo: motivo,
                    reingresa: $('#nReingresa').is(':checked') ? 1 : 0,
                    items: JSON.stringify(items)
                },
                success: function(r) {
                    if (!r.success) return errorNueva(r.error);
                    nuevaModal.close();
                    toast('Nota ' + r.NoNotaCredito + ' registrada por ' + money(r.Total));
                    cargar();
                    $(document).trigger('caja:cambio'); // el efectivo en caja cambió
                    abrirDetalle(r.IdNotaCredito);
                },
                error: function(xhr) {
                    errorNueva(errorDe(xhr, 'Error al registrar la devolución'));
                },
                complete: function() {
                    guardando = false;
                    recalcular();
                }
            });
        }

        // ---------- impresión (ticket 80 mm) ----------
        function imprimir() {
            if (!actual) return;
            const n = actual.negocio || {},
                c = actual.nota;
            const lineas = actual.detalle.map(d => `
                <tr><td colspan="3">${esc(d.Producto)}${d.Presentacion ? ' (' + esc(d.Presentacion) + ')' : ''}</td></tr>
                <tr><td>${qtyTxt(d.Cantidad)} x ${num2(d.PrecioUnitario)}</td><td class="r">ISV ${num2(d.Impuesto)}</td><td class="r">${num2(d.Subtotal)}</td></tr>`).join('');
            const html = `<!doctype html><html><head><meta charset="utf-8"><title>Nota de crédito ${esc(c.NoNotaCredito)}</title>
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
 <hr>
 <div class="c"><b>NOTA DE CRÉDITO</b></div>
 <div>No.: <b>${esc(c.NoNotaCredito)}</b><br>Fecha: ${fechaHora(c.Fecha)}<br>Factura: ${esc(c.NoFactura)}<br>Cliente: ${esc(c.ClienteNombre || 'Consumidor final')}${c.ClienteIdentificacion ? '<br>ID: ' + esc(c.ClienteIdentificacion) : ''}<br>Cajero: ${esc(c.Cajero)}<br>Motivo: ${esc(c.Motivo)}</div>
 ${c.Estado === 'Anulada' ? '<div class="anulada">*** ANULADA ***</div>' : ''}
 <hr><table>${lineas}</table><hr>
 <table>
  <tr><td>Subtotal</td><td class="r">${num2(c.Subtotal)}</td></tr>
  <tr><td>ISV</td><td class="r">${num2(c.Impuesto)}</td></tr>
  <tr><td><b>TOTAL</b></td><td class="r"><b>${num2(c.Total)}</b></td></tr>
  ${Number(c.AplicadoCredito) > 0 ? `<tr><td>Rebaja de crédito</td><td class="r">${num2(c.AplicadoCredito)}</td></tr>` : ''}
  ${Number(c.Reembolso) > 0 ? `<tr><td>Devuelto (${esc(c.MetodoPago || '')})</td><td class="r">${num2(c.Reembolso)}</td></tr>` : ''}
 </table><hr>
 <div class="c">Firma del cliente:<br><br>______________________</div>
</body></html>`;
            const w = window.open('', '_blank', 'width=380,height=640');
            if (!w) return toast('El navegador bloqueó la ventana de impresión. Permita las ventanas emergentes.');
            w.document.open();
            w.document.write(html);
            w.document.close();
            w.focus();
            setTimeout(() => w.print(), 300);
        }

        // ---------- eventos ----------
        $('#btnNueva').on('click', function() {
            limpiarNueva();
            nuevaModal.open();
        });
        $('#btnBuscarFac').on('click', buscarFacturas);
        $('#nBuscar').on('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                buscarFacturas();
            }
        });
        $('#nResultados').on('click', '.btnFac', function(e) {
            e.preventDefault();
            cargarFactura($(this).data('id'));
        });
        $('#nBody').on('input', '.qty', recalcular);
        $('#btnGuardar').on('click', guardar);
        $('#nMotivo').on('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                guardar();
            }
        });
        $('#dgvDatos').on('click', '.btnVer', function() {
            abrirDetalle($(this).closest('tr').data('id'));
        });
        $('#btnImprimir').on('click', imprimir);
        $('#fDesde, #fHasta, #cmbEstado').on('change', cargar);
        $('#txtFiltro').on('input', function() {
            clearTimeout(timer);
            timer = setTimeout(cargar, 300);
        });

        $(function() {
            const hoy = new Date();
            $('#fDesde').val(iso(new Date(hoy.getFullYear(), hoy.getMonth(), 1)));
            $('#fHasta').val(iso(hoy));
            M.updateTextFields();
            cargar();
        });
    };
</script>