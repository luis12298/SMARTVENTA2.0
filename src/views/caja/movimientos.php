<div class="row">
    <div class="col s12">

        <!-- Sin caja abierta -->
        <div class="alert-box alert-warning d-none" id="sinCaja">
            <strong>No hay una caja abierta.</strong> Abra su caja para registrar ingresos y gastos.
        </div>

        <div id="contenido" class="d-none">

            <!-- Resumen -->
            <div class="row mb-0">
                <div class="col s12 m6 l3">
                    <div class="card card-left-primary card-compact">
                        <div class="card-content">
                            <div class="kv-label">Dinero en caja</div>
                            <div class="fs-4 fw-bold" id="resSaldo">L 0.00</div>
                            <div class="text-sm text-muted">Apertura: <span id="resApertura">L 0.00</span></div>
                        </div>
                    </div>
                </div>
                <div class="col s12 m6 l3">
                    <div class="card card-left-success card-compact">
                        <div class="card-content">
                            <div class="kv-label">Entradas</div>
                            <div class="fs-4 fw-bold" id="resEntradas">L 0.00</div>
                            <div class="text-sm text-muted">Ventas <span id="resVentas">L 0.00</span> · Abonos <span id="resAbonos">L 0.00</span></div>
                            <div class="text-sm text-muted">Ingresos manuales <span id="resIngresos">L 0.00</span></div>
                        </div>
                    </div>
                </div>
                <div class="col s12 m6 l3">
                    <div class="card card-left-danger card-compact">
                        <div class="card-content">
                            <div class="kv-label">Salidas</div>
                            <div class="fs-4 fw-bold" id="resSalidas">L 0.00</div>
                            <div class="text-sm text-muted">Compras <span id="resCompras">L 0.00</span></div>
                            <div class="text-sm text-muted">Gastos <span id="resGastos">L 0.00</span></div>
                        </div>
                    </div>
                </div>
                <div class="col s12 m6 l3">
                    <div class="card card-left-warning card-compact">
                        <div class="card-content">
                            <div class="kv-label">Caja abierta</div>
                            <div class="fs-5 fw-bold" id="resCajero"></div>
                            <div class="text-sm text-muted">Turno <span id="resTurno"></span></div>
                            <div class="text-sm text-muted">Desde <span id="resDesde"></span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-top-primary">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-header-title">
                        <i class="fa-solid fa-cash-register me-2"></i>Movimientos de caja
                    </h3>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn green darken-1 waves-effect waves-light" id="btnIngreso">
                            <i class="bi bi-plus-circle"></i> Registrar ingreso
                        </button>
                        <button type="button" class="btn red darken-1 waves-effect waves-light" id="btnGasto">
                            <i class="bi bi-dash-circle"></i> Registrar gasto
                        </button>
                    </div>
                </div>

                <div class="card-content">

                    <!-- Filtros -->
                    <div class="row filtros-row">
                        <div class="col s12 m4">
                            <div class="select-field">
                                <label for="cmbTipo">Tipo</label>
                                <select id="cmbTipo" class="browser-default">
                                    <option value="">Todos</option>
                                    <option value="Entrada">Entradas</option>
                                    <option value="Salida">Salidas</option>
                                </select>
                            </div>
                        </div>
                        <div class="col s12 m4">
                            <div class="select-field">
                                <label for="cmbOrigen">Origen</label>
                                <select id="cmbOrigen" class="browser-default">
                                    <option value="">Todos</option>
                                    <option value="Manual">Manual (ingresos y gastos)</option>
                                    <option value="Venta">Ventas</option>
                                    <option value="Abono">Abonos de crédito</option>
                                    <option value="Compra">Compras</option>
                                </select>
                            </div>
                        </div>
                        <div class="col s12 m4">
                            <div class="select-field">
                                <label for="cmbEstado">Estado</label>
                                <select id="cmbEstado" class="browser-default">
                                    <option value="">Todos</option>
                                    <option value="Activo">Activos</option>
                                    <option value="Anulado">Anulados</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla -->
                    <div class="table-wrap">
                        <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                            <thead class="thead-primary">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Origen</th>
                                    <th>Concepto</th>
                                    <th class="text-end">Monto</th>
                                    <th>Registró</th>
                                    <th>Estado</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <p class="form-hint">Las ventas, compras y abonos se anulan desde su propio módulo. Aquí solo se anulan los ingresos y gastos manuales.</p>

                </div><!-- /card-content -->
            </div><!-- /card -->
        </div>
    </div>
</div>

<!-- Modal: registrar ingreso / gasto -->
<div id="movModal" class="modal modal-sm">
    <div class="modal-content">
        <h5 class="modal-title" id="movTitulo"></h5>

        <div class="alert-box alert-danger d-none" id="movError"></div>
        <input type="hidden" id="movTipo">

        <div class="input-field">
            <input type="number" id="movMonto" min="0.01" step="0.01" autocomplete="off">
            <label for="movMonto">Monto (L) *</label>
            <span class="helper-text" id="movAyuda"></span>
        </div>

        <div class="input-field">
            <input type="text" id="movDetalle" maxlength="250" autocomplete="off">
            <label for="movDetalle">Concepto *</label>
        </div>

        <div id="movSugerencias" class="mb-2"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnRegistrar">Guardar</button>
    </div>
</div>

<!-- Modal: anular -->
<div id="anulaModal" class="modal modal-sm">
    <div class="modal-content">
        <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Anular movimiento</h5>

        <div class="alert-box alert-danger d-none" id="anError"></div>
        <input type="hidden" id="anId">

        <p><strong id="anTipo"></strong> de <strong id="anMonto"></strong>:<br><span id="anDetalle" class="text-muted"></span></p>

        <div class="input-field">
            <input type="text" id="anMotivo" maxlength="250" autocomplete="off">
            <label for="anMotivo">Motivo de la anulación *</label>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn red darken-1 waves-effect waves-light" id="btnAnular">Anular</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CajaController.php';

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

        const SUGERENCIAS = {
            Salida: ['Pago de luz', 'Pago de agua', 'Transporte / flete', 'Almuerzo del personal', 'Material de limpieza', 'Retiro de efectivo'],
            Entrada: ['Fondo adicional', 'Cambio / sencillo', 'Depósito del dueño']
        };

        let lista = [];
        let saldo = 0;
        let guardando = false;
        let anulando = false;

        // ---------- modales ----------
        const movModal = M.Modal.init(document.getElementById('movModal'), {
            onOpenEnd: () => $('#movMonto').trigger('focus')
        });
        const anulaModal = M.Modal.init(document.getElementById('anulaModal'), {
            onOpenEnd: () => $('#anMotivo').trigger('focus')
        });

        // ---------- carga ----------
        function cargar() {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'movimientos',
                    tipo: $('#cmbTipo').val(),
                    origen: $('#cmbOrigen').val(),
                    estado: $('#cmbEstado').val()
                },
                success: function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo cargar la caja');
                    $('#sinCaja').toggleClass('d-none', r.abierta);
                    $('#contenido').toggleClass('d-none', !r.abierta);
                    if (!r.abierta) return;
                    resumen(r.caja);
                    lista = r.data;
                    pintar();
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar la caja'));
                }
            });
        }

        function resumen(c) {
            saldo = parseFloat(c.Saldo);
            const entradas = parseFloat(c.Ventas) + parseFloat(c.Abonos) + parseFloat(c.Ingresos);
            const salidas = parseFloat(c.Compras) + parseFloat(c.Gastos);
            $('#resSaldo').text(money(saldo));
            $('#resApertura').text(money(c.Apertura));
            $('#resEntradas').text(money(entradas));
            $('#resVentas').text(money(c.Ventas));
            $('#resAbonos').text(money(c.Abonos));
            $('#resIngresos').text(money(c.Ingresos));
            $('#resSalidas').text(money(salidas));
            $('#resCompras').text(money(c.Compras));
            $('#resGastos').text(money(c.Gastos));
            $('#resCajero').text(c.Cajero);
            $('#resTurno').text(c.Turno);
            $('#resDesde').text(fechaHora(c.FechaApertura));
        }

        const ORIGEN = {
            Manual: 'Manual',
            Venta: 'Venta',
            Compra: 'Compra',
            Abono: 'Abono de crédito'
        };

        function pintar() {
            if (!lista.length) {
                $('#dgvDatos tbody').html('<tr><td colspan="8" class="empty-row"><i class="bi bi-inbox"></i>No hay movimientos con esos filtros.</td></tr>');
                return;
            }
            $('#dgvDatos tbody').html(lista.map((m, i) => {
                const anulado = m.Estado === 'Anulado';
                const entrada = m.TipoMovimiento === 'Entrada';
                const puede = !anulado && m.Origen === 'Manual';
                const motivo = anulado && m.reason_delete ? `<div class="text-sm text-muted">${esc(m.reason_delete)}</div>` : '';
                return `
                <tr class="${anulado ? 'text-muted' : ''}">
                    <td class="nowrap">${fechaHora(m.Fecha)}</td>
                    <td><span class="chip chip-sm ${entrada ? 'chip-success' : 'chip-danger'}">${entrada ? 'Entrada' : 'Salida'}</span></td>
                    <td>${esc(ORIGEN[m.Origen] || m.Origen)}</td>
                    <td>${esc(m.Detalle) || '—'}${motivo}</td>
                    <td class="text-end fw-bold ${anulado ? 'text-strike' : (entrada ? 'text-success' : 'text-danger')}">${entrada ? '+' : '−'} ${money(m.Monto).substring(2)}</td>
                    <td>${esc(m.Usuario)}</td>
                    <td><span class="chip chip-sm ${anulado ? 'chip-danger' : 'chip-success'}">${anulado ? 'Anulado' : 'Activo'}</span></td>
                    <td class="text-center nowrap">${puede ?
                        `<button class="btn-small red darken-1 waves-effect waves-light btn-anular" data-i="${i}" title="Anular"><i class="bi bi-x-octagon"></i></button>` : ''}</td>
                </tr>`;
            }).join(''));
        }

        $('#cmbTipo, #cmbOrigen, #cmbEstado').on('change', cargar);

        // ---------- registrar ----------
        function abrirMovimiento(tipo) {
            const gasto = tipo === 'Salida';
            $('#movTipo').val(tipo);
            $('#movTitulo').html(gasto ? '<i class="bi bi-dash-circle"></i> Registrar gasto' : '<i class="bi bi-plus-circle"></i> Registrar ingreso');
            $('#movError').addClass('d-none');
            $('#movMonto').val('');
            $('#movDetalle').val('');
            $('#movAyuda').text(gasto ? 'Disponible en caja: ' + money(saldo) : '');
            $('#movSugerencias').html(SUGERENCIAS[tipo].map(s =>
                `<a href="#!" class="chip chip-sm sugerencia">${esc(s)}</a>`).join(' '));
            $('#btnRegistrar').toggleClass('red darken-1', gasto).toggleClass('green darken-1', !gasto);
            M.updateTextFields();
            movModal.open();
        }
        $('#btnIngreso').on('click', () => abrirMovimiento('Entrada'));
        $('#btnGasto').on('click', () => abrirMovimiento('Salida'));

        $('#movSugerencias').on('click', '.sugerencia', function(e) {
            e.preventDefault();
            $('#movDetalle').val($(this).text());
            M.updateTextFields();
            $('#movDetalle').trigger('focus');
        });

        function errorMov(msg) {
            $('#movError').text(msg).removeClass('d-none');
        }
        $('#movModal input').on('keydown', e => {
            if (e.key === 'Enter') registrar();
        });
        $('#btnRegistrar').on('click', registrar);

        function registrar() {
            if (guardando) return;
            const tipo = $('#movTipo').val();
            const monto = parseFloat($('#movMonto').val());
            const detalle = $('#movDetalle').val().trim();
            if (isNaN(monto) || monto <= 0) return errorMov('El monto debe ser mayor a cero.');
            if (!detalle) return errorMov('Indique el concepto del movimiento.');
            if (tipo === 'Salida' && monto > saldo) return errorMov('No hay suficiente dinero en caja: disponible ' + money(saldo) + '.');

            guardando = true;
            $('#btnRegistrar').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'registrar',
                    tipo: tipo,
                    monto: monto.toFixed(2),
                    detalle: detalle
                },
                success: function(r) {
                    if (!r.success) return errorMov(r.error || 'No se pudo guardar');
                    movModal.close();
                    toast((tipo === 'Salida' ? 'Gasto' : 'Ingreso') + ' registrado. Dinero en caja: ' + money(r.Saldo));
                    cargar();
                },
                error: function(xhr) {
                    errorMov(errorDe(xhr, 'Error al guardar el movimiento'));
                },
                complete: function() {
                    guardando = false;
                    $('#btnRegistrar').prop('disabled', false);
                }
            });
        }

        // ---------- anular ----------
        $('#dgvDatos tbody').on('click', '.btn-anular', function() {
            const m = lista[$(this).data('i')];
            $('#anError').addClass('d-none');
            $('#anId').val(m.IdMovimiento);
            $('#anTipo').text(m.TipoMovimiento === 'Entrada' ? 'Ingreso' : 'Gasto');
            $('#anMonto').text(money(m.Monto));
            $('#anDetalle').text(m.Detalle || '');
            $('#anMotivo').val('');
            M.updateTextFields();
            anulaModal.open();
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
                    toast('Movimiento anulado. Dinero en caja: ' + money(r.Saldo));
                    cargar();
                },
                error: function(xhr) {
                    errorAnular(errorDe(xhr, 'Error al anular el movimiento'));
                },
                complete: function() {
                    anulando = false;
                    $('#btnAnular').prop('disabled', false);
                }
            });
        }

        $(function() {
            cargar();
        });
    };
</script>