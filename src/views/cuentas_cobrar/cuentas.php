<div class="row">
    <div class="col s12">

        <!-- Resumen -->
        <div class="row mb-0">
            <div class="col s12 m4">
                <div class="card card-compact card-left-primary">
                    <div class="card-content">
                        <div class="text-muted text-sm">Saldo pendiente por cobrar</div>
                        <div class="fs-4 fw-bold" id="resSaldo">L 0.00</div>
                        <div class="text-sm text-muted"><span id="resCreditos">0</span> créditos pendientes</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m4">
                <div class="card card-compact card-left-danger">
                    <div class="card-content">
                        <div class="text-muted text-sm">Saldo vencido</div>
                        <div class="fs-4 fw-bold text-danger" id="resVencido">L 0.00</div>
                        <div class="text-sm text-muted"><span id="resVencidos">0</span> créditos vencidos</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-hand-holding-dollar me-2"></i>Créditos y abonos
                </h3>
            </div>

            <div class="card-content">

                <!-- Filtros -->
                <div class="row filtros-row">
                    <div class="col s12 m5">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtFiltro" autocomplete="off">
                            <label for="txtFiltro">Buscar cliente, identificación o factura...</label>
                        </div>
                    </div>
                    <div class="col s12 m3">
                        <div class="select-field mt-0">
                            <label for="cmbEstado">Estado</label>
                            <select id="cmbEstado" class="browser-default">
                                <option value="Pendiente">Pendientes</option>
                                <option value="Vencido">Vencidos</option>
                                <option value="Pagado">Pagados</option>
                                <option value="Anulado">Anulados</option>
                                <option value="">Todos</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Factura</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Vence</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Saldo</th>
                                <th>Estado</th>
                                <th class="text-end" style="width:150px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbCreditos"></tbody>
                    </table>
                </div>
                <div id="sinCreditos" class="empty-row hide">No hay créditos con ese filtro.</div>
            </div>
        </div>
    </div>
</div>

<!-- ═══ Modal: Registrar abono ═══ -->
<div id="abonoModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Registrar abono</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger hide" id="abonoError"></div>
        <input type="hidden" id="abIdCredito">

        <div class="mb-3">
            <div class="fw-semibold" id="abCliente"></div>
            <div class="text-sm text-muted">Factura <span id="abFactura"></span> · Total <span id="abTotal"></span></div>
            <div class="mt-2">Saldo pendiente: <strong class="fs-5 text-danger" id="abSaldo"></strong></div>
        </div>

        <!-- Antes: input-group con "L" a la izquierda y botón a la derecha -->
        <div class="field-row">
            <div class="input-field input-lg">
                <span class="prefix prefix-text">L</span>
                <input type="number" id="abMonto" min="0.01" step="0.01" placeholder="0.00">
                <label for="abMonto" class="active">Monto del abono</label>
            </div>
            <button class="btn-flat btn-outline waves-effect" type="button" id="btnPagarTodo">Pagar todo</button>
        </div>
        <div class="form-hint" id="abQuedara"></div>

        <div class="row mb-0">
            <div class="select-field col s12 m5">
                <label for="abMetodo">Método de pago</label>
                <select id="abMetodo" class="browser-default"></select>
            </div>
            <div class="input-field col s12 m7">
                <input type="text" id="abObs" maxlength="150" autocomplete="off">
                <label for="abObs">Observación (opcional)</label>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn green darken-1 waves-effect waves-light" id="btnAbonar">
            <i class="bi bi-cash-coin"></i> Registrar abono
        </button>
    </div>
</div>

<!-- ═══ Modal: Detalle del crédito ═══ -->
<div id="detalleModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Detalle del crédito</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger hide" id="detalleError"></div>

        <div class="row mb-2">
            <div class="col s12 m6">
                <div class="fw-semibold fs-5" id="dtCliente"></div>
                <div class="text-sm text-muted" id="dtContacto"></div>
            </div>
            <div class="col s12 m6 text-m-end">
                <div>Factura <strong id="dtFactura"></strong> · <span id="dtEstado"></span></div>
                <div class="text-sm text-muted">Vence: <span id="dtVence"></span></div>
            </div>
        </div>

        <div class="kv-row mb-3">
            <div>
                <div class="kv-label">Total del crédito</div>
                <div class="fs-5" id="dtTotal"></div>
            </div>
            <div>
                <div class="kv-label">Pagado</div>
                <div class="fs-5 text-success" id="dtPagado"></div>
            </div>
            <div>
                <div class="kv-label">Saldo</div>
                <div class="fs-5 fw-bold text-danger" id="dtSaldo"></div>
            </div>
        </div>

        <h6 class="pres-title mb-1">Abonos</h6>
        <div class="table-wrap">
            <table class="table table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Método</th>
                        <th>Cajero</th>
                        <th>Observación</th>
                        <th class="text-end">Monto</th>
                        <th>Estado</th>
                        <th style="width:60px;"></th>
                    </tr>
                </thead>
                <tbody id="tbAbonos"></tbody>
            </table>
        </div>
        <div id="sinAbonos" class="text-muted text-sm hide" style="padding:8px 0;">Este crédito aún no tiene abonos.</div>

        <!-- Motivo de anulación de un abono -->
        <div class="inline-box mt-3 hide" id="boxAnular">
            <div class="text-sm mb-1">Motivo para anular el abono de <strong id="anMonto"></strong>:</div>
            <div class="field-row">
                <input type="text" class="browser-default input-sm" id="anMotivo" maxlength="250" autocomplete="off" placeholder="Obligatorio">
                <button class="btn btn-small red waves-effect waves-light" type="button" id="btnConfirmarAnular">Anular abono</button>
                <button class="btn-flat btn-sm btn-outline waves-effect" type="button" id="btnCancelarAnular">Cancelar</button>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cerrar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CreditoController.php';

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
        const fecha = s => s ? String(s).substring(0, 10) : '—';
        const errorDe = (xhr, def) => (xhr.responseJSON && xhr.responseJSON.error) || def;

        let lista = [];
        let credito = null; // crédito abierto en el detalle / abono
        let abonoAnular = null; // abono elegido para anular
        let guardando = false;
        let timerFiltro = null;

        // Antes: new bootstrap.Modal(...) dentro de $(function(){})
        // onOpenEnd reemplaza a shown.bs.modal
        const abonoModal = M.Modal.init(document.getElementById('abonoModal'), {
            onOpenEnd: () => $('#abMonto').trigger('focus').trigger('select')
        });
        const detalleModal = M.Modal.init(document.getElementById('detalleModal'));

        $('#cmbEstado').on('change', cargarLista);
        $('#txtFiltro').on('input', function() {
            clearTimeout(timerFiltro);
            timerFiltro = setTimeout(cargarLista, 300);
        });
        $('#abMonto').on('input', actualizarQuedara);
        $('#btnPagarTodo').on('click', function() {
            $('#abMonto').val(credito.Saldo);
            actualizarQuedara();
        });
        $('#btnAbonar').on('click', registrarAbono);
        $('#abonoModal input').on('keydown', function(e) {
            if (e.key === 'Enter') registrarAbono();
        });
        $('#btnCancelarAnular').on('click', () => $('#boxAnular').addClass('hide'));
        $('#btnConfirmarAnular').on('click', anularAbono);
        $('#anMotivo').on('keydown', function(e) {
            if (e.key === 'Enter') anularAbono();
        });

        /* ---------- carga ---------- */
        function cargarMetodos() {
            $.getJSON(API, {
                action: 'inicio'
            }, function(r) {
                if (!r.success) return;
                $('#abMetodo').html(r.metodosPago.map(m =>
                    `<option value="${m.IdMetodoPago}">${esc(m.Nombre)}</option>`).join(''));
            });
        }

        function cargarResumen() {
            $.getJSON(API, {
                action: 'resumen'
            }, function(r) {
                if (!r.success) return;
                $('#resSaldo').text(money(r.data.SaldoPendiente));
                $('#resCreditos').text(r.data.Creditos);
                $('#resVencido').text(money(r.data.SaldoVencido));
                $('#resVencidos').text(r.data.CreditosVencidos);
            });
        }

        function cargarLista() {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'listar',
                    estado: $('#cmbEstado').val(),
                    buscar: $('#txtFiltro').val().trim()
                },
                success: function(r) {
                    if (!r.success) {
                        alert(r.error || 'No se pudo cargar el listado');
                        return;
                    }
                    lista = r.data;
                    pintarLista();
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al cargar créditos'));
                }
            });
        }

        // Antes: badge bg-success / bg-secondary / bg-danger / bg-warning
        function badgeEstado(c) {
            if (c.Estado === 'Pagado') return '<span class="chip chip-sm chip-success">Pagado</span>';
            if (c.Estado === 'Anulado') return '<span class="chip chip-sm">Anulado</span>';
            if (parseInt(c.Vencido) === 1) return `<span class="chip chip-sm chip-danger">Vencido ${c.DiasVencido} d</span>`;
            return '<span class="chip chip-sm chip-warning">Pendiente</span>';
        }

        function pintarLista() {
            $('#sinCreditos').toggleClass('hide', lista.length > 0);
            $('#tbCreditos').html(lista.map((c, i) => `
                <tr>
                    <td class="fw-semibold">${esc(c.NoFactura)}</td>
                    <td class="nowrap">${fecha(c.Fecha)}</td>
                    <td>${esc(c.Cliente)}<div class="text-sm text-muted">${esc(c.Identificacion || '')}</div></td>
                    <td class="nowrap">${fecha(c.FechaVencimiento)}</td>
                    <td class="text-end nowrap">${money(c.MontoTotal)}</td>
                    <td class="text-end fw-bold nowrap">${money(c.Saldo)}</td>
                    <td>${badgeEstado(c)}</td>
                    <td class="text-end nowrap">
                        ${c.Estado === 'Pendiente' ? `<button class="btn-small green darken-1 waves-effect waves-light" onclick="abrirAbono(${i})" title="Abonar"><i class="bi bi-cash-coin"></i> Abonar</button>` : ''}
                        <button class="btn-flat btn-xs btn-outline-blue waves-effect" onclick="abrirDetalle(${c.IdCredito})" title="Ver detalle"><i class="bi bi-eye"></i></button>
                    </td>
                </tr>`).join(''));
        }

        /* ---------- abonar ---------- */
        function abrirAbono(i) {
            credito = lista[i];
            $('#abonoError').addClass('hide');
            $('#abIdCredito').val(credito.IdCredito);
            $('#abCliente').text(credito.Cliente);
            $('#abFactura').text(credito.NoFactura);
            $('#abTotal').text(money(credito.MontoTotal));
            $('#abSaldo').text(money(credito.Saldo));
            $('#abMonto').val('').attr('max', credito.Saldo);
            $('#abObs').val('');
            actualizarQuedara();
            M.updateTextFields();
            abonoModal.open(); // antes: abonoModal.show()
        }

        function actualizarQuedara() {
            const m = parseFloat($('#abMonto').val()) || 0;
            const resto = Math.round((parseFloat(credito.Saldo) - m) * 100) / 100;
            $('#abQuedara').text(m <= 0 ? '' : resto < 0 ? 'El monto excede el saldo.' :
                    resto === 0 ? 'Con este abono el crédito queda pagado.' : 'Saldo después del abono: ' + money(resto))
                .toggleClass('text-danger', resto < 0);
        }

        function registrarAbono() {
            if (guardando) return;
            const monto = parseFloat($('#abMonto').val());
            if (!(monto > 0)) {
                return mostrarError('#abonoError', 'Digite un monto mayor a cero.');
            }
            if (monto - parseFloat(credito.Saldo) > 0.001) {
                return mostrarError('#abonoError', 'El monto excede el saldo pendiente.');
            }
            guardando = true;
            $('#btnAbonar').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'abonar',
                    idCredito: credito.IdCredito,
                    monto: monto,
                    idMetodoPago: $('#abMetodo').val(),
                    observacion: $('#abObs').val().trim()
                },
                success: function(r) {
                    if (!r.success) {
                        mostrarError('#abonoError', r.error || 'No se pudo registrar el abono.');
                        cargarLista();
                        return;
                    }
                    abonoModal.close(); // antes: abonoModal.hide()
                    cargarLista();
                    cargarResumen();
                },
                error: function(xhr) {
                    mostrarError('#abonoError', errorDe(xhr, 'Error de red al registrar el abono.'));
                },
                complete: function() {
                    guardando = false;
                    $('#btnAbonar').prop('disabled', false);
                }
            });
        }

        function mostrarError(sel, msg) {
            $(sel).text(msg).removeClass('hide');
        }

        /* ---------- detalle ---------- */
        function abrirDetalle(id) {
            $('#detalleError').addClass('hide');
            $('#boxAnular').addClass('hide');
            $.getJSON(API, {
                action: 'obtener',
                id: id
            }, function(r) {
                if (!r.success) {
                    alert(r.error || 'No se pudo cargar el crédito');
                    return;
                }
                pintarDetalle(r.credito, r.abonos);
                detalleModal.open(); // si ya está abierto, Materialize no hace nada (igual que Bootstrap)
            }).fail(xhr => alert(errorDe(xhr, 'Error al cargar el crédito')));
        }

        function pintarDetalle(c, abonos) {
            credito = c;
            const pagado = abonos.filter(a => a.Estado === 'Aplicado').reduce((s, a) => s + parseFloat(a.Monto), 0);
            $('#dtCliente').text(c.Cliente);
            $('#dtContacto').text([c.Identificacion, c.Telefono].filter(Boolean).join(' · '));
            $('#dtFactura').text(c.NoFactura);
            $('#dtEstado').html(badgeEstado({
                Estado: c.Estado,
                Vencido: 0
            }));
            $('#dtVence').text(fecha(c.FechaVencimiento));
            $('#dtTotal').text(money(c.MontoTotal));
            $('#dtPagado').text(money(pagado));
            $('#dtSaldo').text(money(c.Saldo));
            $('#sinAbonos').toggleClass('hide', abonos.length > 0);
            $('#tbAbonos').html(abonos.map(a => `
                <tr class="${a.Estado === 'Anulado' ? 'text-strike text-muted' : ''}">
                    <td class="nowrap">${esc(String(a.Fecha).substring(0, 16))}</td>
                    <td>${esc(a.MetodoPago)}</td>
                    <td>${esc(a.Cajero)}</td>
                    <td>${esc(a.Observacion || '')}${a.Estado === 'Anulado' && a.reason_delete ? ` <small>(anulado: ${esc(a.reason_delete)})</small>` : ''}</td>
                    <td class="text-end nowrap">${money(a.Monto)}</td>
                    <td>${a.Estado === 'Aplicado' ? '<span class="chip chip-sm chip-success">Aplicado</span>' : '<span class="chip chip-sm">Anulado</span>'}</td>
                    <td class="text-end">${a.Estado === 'Aplicado' && c.Estado !== 'Anulado' ? `<button class="btn-flat btn-xs btn-outline-red" onclick="pedirAnular(${a.IdAbonoCredito}, '${a.Monto}')" title="Anular abono"><i class="bi bi-x-lg"></i></button>` : ''}</td>
                </tr>`).join(''));
        }

        function pedirAnular(idAbono, monto) {
            abonoAnular = idAbono;
            $('#anMonto').text(money(monto));
            $('#anMotivo').val('');
            $('#boxAnular').removeClass('hide');
            $('#anMotivo').trigger('focus');
        }

        function anularAbono() {
            if (guardando) return;
            const motivo = $('#anMotivo').val().trim();
            if (!motivo) {
                return mostrarError('#detalleError', 'Indique el motivo de la anulación.');
            }
            guardando = true;
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'anular_abono',
                    idAbono: abonoAnular,
                    motivo: motivo
                },
                success: function(r) {
                    if (!r.success) {
                        mostrarError('#detalleError', r.error || 'No se pudo anular el abono.');
                        return;
                    }
                    $('#detalleError').addClass('hide');
                    $('#boxAnular').addClass('hide');
                    abrirDetalle(credito.IdCredito);
                    cargarLista();
                    cargarResumen();
                },
                error: function(xhr) {
                    mostrarError('#detalleError', errorDe(xhr, 'Error de red al anular el abono.'));
                },
                complete: function() {
                    guardando = false;
                }
            });
        }

        window.abrirAbono = abrirAbono;
        window.abrirDetalle = abrirDetalle;
        window.pedirAnular = pedirAnular;

        cargarMetodos();
        cargarResumen();
        cargarLista();
    };
</script>