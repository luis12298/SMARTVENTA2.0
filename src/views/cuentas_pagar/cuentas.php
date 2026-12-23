<div class="row">
    <div class="col s12">

        <!-- Resumen -->
        <div class="row mb-0">
            <div class="col s12 m6 l4">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <div class="kv-label">Saldo pendiente por pagar</div>
                        <div class="fs-4 fw-bold" id="resSaldo">L 0.00</div>
                        <div class="text-sm text-muted"><span id="resCuentas">0</span> cuentas pendientes</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l4">
                <div class="card card-left-danger card-compact">
                    <div class="card-content">
                        <div class="kv-label">Saldo vencido</div>
                        <div class="fs-4 fw-bold text-danger" id="resVencido">L 0.00</div>
                        <div class="text-sm text-muted"><span id="resVencidas">0</span> cuentas vencidas</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i>Cuentas por pagar
                </h3>
            </div>

            <div class="card-content">

                <!-- Filtros -->
                <div class="row filtros-row">
                    <div class="col s12 m4">
                        <div class="input-field">
                            <input type="text" id="txtFiltro" autocomplete="off">
                            <label for="txtFiltro">Buscar proveedor o documento</label>
                        </div>
                    </div>
                    <div class="col s12 m4">
                        <div class="select-field">
                            <label for="cmbProveedor">Proveedor</label>
                            <select id="cmbProveedor" class="browser-default">
                                <option value="">Todos</option>
                            </select>
                        </div>
                    </div>
                    <div class="col s12 m4">
                        <div class="select-field">
                            <label for="cmbEstado">Estado</label>
                            <select id="cmbEstado" class="browser-default">
                                <option value="Pendiente">Pendientes</option>
                                <option value="Vencida">Vencidas</option>
                                <option value="Pagada">Pagadas</option>
                                <option value="Anulada">Anuladas</option>
                                <option value="">Todas</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Compra</th>
                                <th>Documento</th>
                                <th>Fecha</th>
                                <th>Proveedor</th>
                                <th>Vence</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Saldo</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <p class="form-hint">Los pagos salen de su caja abierta. Las compras a crédito se registran desde el módulo de Compras.</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal: pagar -->
<div id="pagoModal" class="modal modal-sm">
    <div class="modal-content">
        <h5 class="modal-title"><i class="bi bi-cash-coin"></i> Pagar a proveedor</h5>

        <div class="alert-box alert-danger d-none" id="pagoError"></div>
        <input type="hidden" id="pgIdCuenta">

        <p class="mb-2">
            <strong id="pgProveedor"></strong><br>
            <span class="text-sm text-muted">Compra #<span id="pgCompra"></span> · Doc. <span id="pgDoc"></span> · Total <span id="pgTotal"></span></span>
        </p>
        <p>Saldo pendiente: <strong class="fs-5 text-danger" id="pgSaldo"></strong></p>

        <div class="input-field">
            <input type="number" id="pgMonto" min="0.01" step="0.01" autocomplete="off">
            <label for="pgMonto">Monto a pagar (L) *</label>
            <span class="helper-text" id="pgQuedara"></span>
        </div>
        <p class="mt-0"><a href="#!" id="btnPagarTodo">Pagar todo el saldo</a></p>

        <div class="select-field">
            <label for="pgMetodo">Método de pago</label>
            <select id="pgMetodo" class="browser-default"></select>
        </div>

        <div class="input-field">
            <input type="text" id="pgRef" maxlength="100" autocomplete="off">
            <label for="pgRef">Referencia (cheque, transferencia...)</label>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn green darken-1 waves-effect waves-light" id="btnPagar">Registrar pago</button>
    </div>
</div>

<!-- Modal: detalle -->
<div id="detModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-file-earmark-text"></i> Detalle de la cuenta</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger d-none" id="detError"></div>

        <div class="row mb-0">
            <div class="col s12 m6">
                <div class="fw-bold fs-5" id="dtProveedor"></div>
                <div class="text-sm text-muted" id="dtContacto"></div>
            </div>
            <div class="col s12 m6 text-end">
                <div>Compra #<strong id="dtCompra"></strong> · Doc. <strong id="dtDoc"></strong> · <span id="dtEstado"></span></div>
                <div class="text-sm text-muted">Vence: <span id="dtVence"></span></div>
            </div>
        </div>

        <div class="row mb-0 mt-2">
            <div class="col s4">
                <div class="kv-label">Total</div>
                <div class="fs-5" id="dtTotal"></div>
            </div>
            <div class="col s4">
                <div class="kv-label">Pagado</div>
                <div class="fs-5 text-success" id="dtPagado"></div>
            </div>
            <div class="col s4">
                <div class="kv-label">Saldo</div>
                <div class="fs-5 fw-bold text-danger" id="dtSaldo"></div>
            </div>
        </div>

        <h6 class="mt-2">Pagos</h6>
        <div class="table-wrap">
            <table class="table table-bordered table-sm">
                <thead class="thead-primary">
                    <tr>
                        <th>Fecha</th>
                        <th>Método</th>
                        <th>Referencia</th>
                        <th>Registró</th>
                        <th class="text-end">Monto</th>
                        <th>Estado</th>
                        <th class="text-center"></th>
                    </tr>
                </thead>
                <tbody id="tbPagos"></tbody>
            </table>
        </div>

        <!-- Motivo de anulación de un pago -->
        <div class="d-none mt-2" id="boxAnular">
            <div class="alert-box alert-warning">Anular el pago de <strong id="anMonto"></strong>. El saldo vuelve a la cuenta y la salida de caja se anula (solo si su caja sigue abierta).</div>
            <div class="input-field">
                <input type="text" id="anMotivo" maxlength="250" autocomplete="off">
                <label for="anMotivo">Motivo de la anulación *</label>
            </div>
            <button type="button" class="btn red darken-1 waves-effect waves-light" id="btnConfirmarAnular">Anular pago</button>
            <button type="button" class="btn-flat waves-effect" id="btnCancelarAnular">Cancelar</button>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CuentaPagarController.php';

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
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3500
        });
        const fecha = s => {
            if (!s) return '—';
            const [y, m, d] = String(s).substring(0, 10).split('-');
            return `${d}/${m}/${y}`;
        };
        const fechaHora = s => s ? fecha(s) + ' ' + String(s).substring(11, 16) : '—';

        let lista = [];
        let cajaAbierta = false;
        let detalleId = 0;
        let pagoAnular = null;
        let guardando = false;
        let anulando = false;
        let timer = null;

        const pagoModal = M.Modal.init(document.getElementById('pagoModal'), {
            onOpenEnd: () => $('#pgMonto').trigger('focus')
        });
        const detModal = M.Modal.init(document.getElementById('detModal'));

        function chipEstado(c) {
            if (c.Estado === 'Pagada') return '<span class="chip chip-sm chip-success">Pagada</span>';
            if (c.Estado === 'Anulada') return '<span class="chip chip-sm chip-danger">Anulada</span>';
            if (Number(c.Vencida)) return `<span class="chip chip-sm chip-danger">Vencida ${c.DiasVencida} d</span>`;
            return '<span class="chip chip-sm chip-warning">Pendiente</span>';
        }

        // ---------- carga ----------
        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo cargar el módulo');
            cajaAbierta = !!r.cajaAbierta;
            $('#pgMetodo').html(r.metodosPago.map(m => `<option value="${m.IdMetodoPago}">${esc(m.Nombre)}</option>`).join(''));
            $('#cmbProveedor').append(r.proveedores.map(p => `<option value="${p.IdProveedor}">${esc(p.Nombre)}</option>`).join(''));
        }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el módulo')));

        function cargarResumen() {
            $.getJSON(API, {
                action: 'resumen'
            }, function(r) {
                if (!r.success) return;
                $('#resSaldo').text(money(r.data.SaldoPendiente));
                $('#resCuentas').text(r.data.Cuentas);
                $('#resVencido').text(money(r.data.SaldoVencido));
                $('#resVencidas').text(r.data.CuentasVencidas);
            });
        }

        function cargar() {
            $.getJSON(API, {
                action: 'listar',
                estado: $('#cmbEstado').val(),
                idProveedor: $('#cmbProveedor').val(),
                buscar: $('#txtFiltro').val().trim()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                lista = r.data;
                pintar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar las cuentas')));
            cargarResumen();
        }

        function pintar() {
            if (!lista.length) {
                $('#dgvDatos tbody').html('<tr><td colspan="9" class="empty-row"><i class="bi bi-inbox"></i>No hay cuentas con ese filtro.</td></tr>');
                return;
            }
            $('#dgvDatos tbody').html(lista.map((c, i) => `
                <tr class="${c.Estado === 'Anulada' ? 'text-muted' : ''}">
                    <td>#${c.IdCompra}</td>
                    <td>${esc(c.NoDocumento) || '—'}</td>
                    <td class="nowrap">${fecha(c.Fecha)}</td>
                    <td>${esc(c.Proveedor)}</td>
                    <td class="nowrap">${fecha(c.FechaVencimiento)}</td>
                    <td class="text-end">${money(c.MontoTotal)}</td>
                    <td class="text-end fw-bold ${Number(c.Saldo) > 0 && c.Estado === 'Pendiente' ? 'text-danger' : ''}">${money(c.Saldo)}</td>
                    <td>${chipEstado(c)}</td>
                    <td class="text-center nowrap">
                        <button class="btn-small waves-effect waves-light btn-ver" data-i="${i}" title="Ver detalle"><i class="bi bi-eye"></i></button>
                        ${c.Estado === 'Pendiente' ? `<button class="btn-small green darken-1 waves-effect waves-light btn-pagar" data-i="${i}" title="Pagar"><i class="bi bi-cash-coin"></i></button>` : ''}
                    </td>
                </tr>`).join(''));
        }

        $('#cmbEstado, #cmbProveedor').on('change', cargar);
        $('#txtFiltro').on('input', () => {
            clearTimeout(timer);
            timer = setTimeout(cargar, 300);
        });

        // ---------- pagar ----------
        let saldoActual = 0;

        function abrirPago(c) {
            if (!cajaAbierta) return toast('No hay una caja abierta. Ábrala para registrar pagos a proveedores.');
            saldoActual = parseFloat(c.Saldo);
            $('#pagoError').addClass('d-none');
            $('#pgIdCuenta').val(c.IdCuentaPagar);
            $('#pgProveedor').text(c.Proveedor);
            $('#pgCompra').text(c.IdCompra);
            $('#pgDoc').text(c.NoDocumento || '—');
            $('#pgTotal').text(money(c.MontoTotal));
            $('#pgSaldo').text(money(saldoActual));
            $('#pgMonto').val('');
            $('#pgRef').val('');
            $('#pgQuedara').text('');
            M.updateTextFields();
            pagoModal.open();
        }

        $('#dgvDatos').on('click', '.btn-pagar', function() {
            abrirPago(lista[$(this).data('i')]);
        });
        $('#dgvDatos').on('click', '.btn-ver', function() {
            abrirDetalle(lista[$(this).data('i')].IdCuentaPagar);
        });

        $('#btnPagarTodo').on('click', e => {
            e.preventDefault();
            $('#pgMonto').val(saldoActual.toFixed(2)).trigger('input');
            M.updateTextFields();
        });
        $('#pgMonto').on('input', function() {
            const m = parseFloat($(this).val());
            $('#pgQuedara').text(isNaN(m) ? '' : (m > saldoActual ? 'Excede el saldo' : 'Quedará un saldo de ' + money(saldoActual - m)));
        });

        function errorPago(msg) {
            $('#pagoError').text(msg).removeClass('d-none');
        }
        $('#pagoModal input').on('keydown', e => {
            if (e.key === 'Enter') pagar();
        });
        $('#btnPagar').on('click', pagar);

        function pagar() {
            if (guardando) return;
            const monto = parseFloat($('#pgMonto').val());
            if (isNaN(monto) || monto <= 0) return errorPago('Digite un monto mayor a cero.');
            if (monto > saldoActual) return errorPago('El pago excede el saldo pendiente (' + money(saldoActual) + ').');

            guardando = true;
            $('#btnPagar').prop('disabled', true);
            $.ajax({
                    url: API,
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'pagar',
                        idCuentaPagar: $('#pgIdCuenta').val(),
                        idMetodoPago: $('#pgMetodo').val(),
                        monto: monto.toFixed(2),
                        referencia: $('#pgRef').val().trim()
                    }
                }).done(r => {
                    if (!r.success) return errorPago(r.error || 'No se pudo registrar el pago');
                    pagoModal.close();
                    toast('Pago registrado. ' + (r.pago.Estado === 'Pagada' ? 'Cuenta pagada por completo.' : 'Saldo: ' + money(r.pago.SaldoNuevo)));
                    cargar();
                }).fail(xhr => errorPago(errorDe(xhr, 'Error al registrar el pago')))
                .always(() => {
                    guardando = false;
                    $('#btnPagar').prop('disabled', false);
                });
        }

        // ---------- detalle ----------
        function abrirDetalle(id) {
            detalleId = id;
            $('#detError').addClass('d-none');
            $('#boxAnular').addClass('d-none');
            pagoAnular = null;
            $.getJSON(API, {
                action: 'obtener',
                id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el detalle');
                const c = r.cuenta;
                $('#dtProveedor').text(c.Proveedor);
                $('#dtContacto').text([c.RTN ? 'RTN ' + c.RTN : '', c.Telefono].filter(Boolean).join(' · '));
                $('#dtCompra').text(c.IdCompra);
                $('#dtDoc').text(c.NoDocumento || '—');
                $('#dtEstado').html(chipEstado(c));
                $('#dtVence').text(fecha(c.FechaVencimiento));
                const pagado = r.pagos.filter(p => p.Estado === 'Aplicado').reduce((a, p) => a + parseFloat(p.Monto), 0);
                $('#dtTotal').text(money(c.MontoTotal));
                $('#dtPagado').text(money(pagado));
                $('#dtSaldo').text(money(c.Saldo));
                $('#tbPagos').html(r.pagos.length ? r.pagos.map((p, i) => {
                    const anulado = p.Estado === 'Anulado';
                    return `<tr class="${anulado ? 'text-muted' : ''}">
                        <td class="nowrap">${fechaHora(p.Fecha)}</td>
                        <td>${esc(p.MetodoPago)}</td>
                        <td>${esc(p.Referencia) || '—'}${anulado && p.reason_delete ? `<div class="text-sm text-muted">Anulado: ${esc(p.reason_delete)}</div>` : ''}</td>
                        <td>${esc(p.Cajero)}</td>
                        <td class="text-end ${anulado ? 'text-strike' : ''}">${money(p.Monto)}</td>
                        <td><span class="chip chip-sm ${anulado ? 'chip-danger' : 'chip-success'}">${anulado ? 'Anulado' : 'Aplicado'}</span></td>
                        <td class="text-center">${!anulado && c.Estado !== 'Anulada' ? `<button class="btn-small red darken-1 waves-effect waves-light btn-anpago" data-id="${p.IdPago}" data-monto="${p.Monto}" title="Anular pago"><i class="bi bi-x-octagon"></i></button>` : ''}</td>
                    </tr>`;
                }).join('') : '<tr><td colspan="7" class="empty-row">Esta cuenta aún no tiene pagos.</td></tr>');
                if (!detModal.isOpen) detModal.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el detalle')));
        }

        $('#tbPagos').on('click', '.btn-anpago', function() {
            pagoAnular = $(this).data('id');
            $('#anMonto').text(money($(this).data('monto')));
            $('#anMotivo').val('');
            M.updateTextFields();
            $('#boxAnular').removeClass('d-none');
            $('#anMotivo').trigger('focus');
        });
        $('#btnCancelarAnular').on('click', () => {
            pagoAnular = null;
            $('#boxAnular').addClass('d-none');
        });
        $('#anMotivo').on('keydown', e => {
            if (e.key === 'Enter') anularPago();
        });
        $('#btnConfirmarAnular').on('click', anularPago);

        function anularPago() {
            if (anulando || !pagoAnular) return;
            const motivo = $('#anMotivo').val().trim();
            if (!motivo) return $('#detError').text('Indique el motivo de la anulación.').removeClass('d-none');
            anulando = true;
            $('#btnConfirmarAnular').prop('disabled', true);
            $.ajax({
                    url: API,
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'anular_pago',
                        idPago: pagoAnular,
                        motivo
                    }
                }).done(r => {
                    if (!r.success) return $('#detError').text(r.error || 'No se pudo anular').removeClass('d-none');
                    toast('Pago anulado. Saldo: ' + money(r.SaldoNuevo));
                    abrirDetalle(detalleId);
                    cargar();
                }).fail(xhr => $('#detError').text(errorDe(xhr, 'Error al anular el pago')).removeClass('d-none'))
                .always(() => {
                    anulando = false;
                    $('#btnConfirmarAnular').prop('disabled', false);
                });
        }

        cargar();
    };
</script>