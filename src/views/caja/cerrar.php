<style>
    .rep-tabla {
        width: 100%;
        margin-bottom: 8px;
    }

    .rep-tabla td {
        padding: 4px 8px;
    }

    .rep-tabla .r {
        text-align: right;
    }

    .rep-montos .tot td {
        font-weight: bold;
        border-top: 1px solid #999;
    }

    .rep-enc {
        text-align: center;
        margin-bottom: 8px;
    }

    .rep-sub {
        margin-top: 10px;
        font-weight: bold;
    }

    .rep-firmas {
        margin-top: 40px;
        width: 100%;
    }

    .rep-firmas td {
        border-top: 1px solid #999;
        text-align: center;
        width: 50%;
    }
</style>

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
                            <div class="kv-label">Efectivo en caja</div>
                            <div class="fs-4 fw-bold" id="resSaldo">L 0.00</div>
                            <div class="text-sm text-muted">Apertura: <span id="resApertura">L 0.00</span></div>
                            <div class="text-sm text-muted">Tarjeta y transf.: <span id="resNoEfectivo">L 0.00</span></div>
                        </div>
                    </div>
                </div>
                <div class="col s12 m6 l3">
                    <div class="card card-left-success card-compact">
                        <div class="card-content">
                            <div class="kv-label">Entradas (todas las formas de pago)</div>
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
                            <div class="text-sm text-muted">Pagos a proveedores <span id="resPagosProv">L 0.00</span></div>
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
                        <button type="button" class="btn orange darken-3 waves-effect waves-light" id="btnCerrar">
                            <i class="bi bi-lock"></i> Cerrar caja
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
                                    <option value="Devolucion">Devoluciones</option>
                                    <option value="PagoProveedor">Pagos a proveedores</option>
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
        </div><!-- /contenido -->

        <!-- Cierres anteriores -->
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-clock-rotate-left me-2"></i>Cierres anteriores
                </h3>
            </div>
            <div class="card-content">
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvCierres">
                        <thead class="thead-primary">
                            <tr>
                                <th>Caja</th>
                                <th>Turno</th>
                                <th>Apertura</th>
                                <th>Cierre</th>
                                <th class="text-end">Efectivo esperado</th>
                                <th class="text-end">Efectivo contado</th>
                                <th class="text-end">Diferencia</th>
                                <th class="text-center">Reporte</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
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

<!-- Modal: cerrar caja (arqueo) -->
<div id="cierreModal" class="modal modal-md">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-lock"></i> Cerrar caja</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger d-none" id="ciError"></div>

        <div class="table-wrap">
            <table class="table table-bordered table-sm">
                <tbody id="ciBody"></tbody>
            </table>
        </div>

        <div class="row mb-0">
            <div class="input-field col s12 m6">
                <input type="number" id="ciContado" min="0" step="0.01" autocomplete="off">
                <label for="ciContado">Efectivo contado (L) *</label>
                <span class="helper-text">Cuente el dinero que hay en la gaveta.</span>
            </div>
            <div class="col s12 m6">
                <div class="kv-label mt-2">Diferencia</div>
                <div class="fs-4 fw-bold" id="ciDif">—</div>
            </div>
        </div>

        <div class="alert-box alert-info">
            Al cerrar ya no se podrán registrar ventas, compras, abonos, ingresos ni gastos en esta caja, ni anular sus movimientos. Esta acción no se puede deshacer.
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn orange darken-3 waves-effect waves-light" id="btnConfirmarCierre">Cerrar caja</button>
    </div>
</div>

<!-- Modal: reporte de cierre -->
<div id="repModal" class="modal modal-md">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-file-earmark-text"></i> Reporte de cierre de caja</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div id="repCuerpo"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnImprimir"><i class="bi bi-printer"></i> Imprimir</button>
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
        const cierreModal = M.Modal.init(document.getElementById('cierreModal'), {
            onOpenEnd: () => $('#ciContado').trigger('focus')
        });
        // Al cerrar el reporte del cierre de caja se cierra la sesión y se vuelve al login
        let salirAlCerrar = false;
        const repModal = M.Modal.init(document.getElementById('repModal'), {
            onCloseEnd: () => {
                if (salirAlCerrar) {
                    salirAlCerrar = false;
                    window.location.href = '../../logout.php';
                }
            }
        });
        let repActual = null;
        let cerrando = false;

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
            saldo = parseFloat(c.Efectivo);
            const entradas = parseFloat(c.Ventas) + parseFloat(c.Abonos) + parseFloat(c.Ingresos);
            const salidas = parseFloat(c.Compras) + parseFloat(c.Gastos) + parseFloat(c.PagosProveedor || 0);
            $('#resSaldo').text(money(saldo));
            $('#resNoEfectivo').text(money(parseFloat(c.Saldo) - saldo));
            $('#resApertura').text(money(c.Apertura));
            $('#resEntradas').text(money(entradas));
            $('#resVentas').text(money(c.Ventas));
            $('#resAbonos').text(money(c.Abonos));
            $('#resIngresos').text(money(c.Ingresos));
            $('#resSalidas').text(money(salidas));
            $('#resCompras').text(money(c.Compras));
            $('#resGastos').text(money(c.Gastos));
            $('#resPagosProv').text(money(c.PagosProveedor || 0));
            $('#btnCerrar').data('id', c.IdCaja);
            $('#resCajero').text(c.Cajero);
            $('#resTurno').text(c.Turno);
            $('#resDesde').text(fechaHora(c.FechaApertura));
        }

        const ORIGEN = {
            Manual: 'Manual',
            Venta: 'Venta',
            Compra: 'Compra',
            Abono: 'Abono de crédito',
            Devolucion: 'Devolución',
            PagoProveedor: 'Pago a proveedor'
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
            $('#movAyuda').text(gasto ? 'Efectivo disponible: ' + money(saldo) : '');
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
            if (tipo === 'Salida' && monto > saldo) return errorMov('No hay suficiente efectivo en caja: disponible ' + money(saldo) + '.');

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
                    toast((tipo === 'Salida' ? 'Gasto' : 'Ingreso') + ' registrado. Efectivo en caja: ' + money(r.Saldo));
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
                    toast('Movimiento anulado. Efectivo en caja: ' + money(r.Saldo));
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

        // ---------- cierres anteriores ----------
        let cierres = [];

        function chipDif(d) {
            d = Math.round(parseFloat(d) * 100) / 100;
            if (d === 0) return '<span class="chip chip-sm chip-success">Cuadra</span>';
            return `<span class="chip chip-sm ${d < 0 ? 'chip-danger' : 'chip-warning'}">${d < 0 ? 'Faltan ' : 'Sobran '}${money(Math.abs(d))}</span>`;
        }

        function cargarCierres() {
            $.getJSON(API, {
                action: 'historial'
            }, function(r) {
                if (!r.success) return;
                cierres = r.data;
                $('#dgvCierres tbody').html(cierres.length ? cierres.map(c => `
                    <tr>
                        <td class="fw-bold">#${c.IdCaja}</td>
                        <td>${esc(c.Turno)}</td>
                        <td class="nowrap">${fechaHora(c.FechaApertura)}</td>
                        <td class="nowrap">${fechaHora(c.FechaCierre)}</td>
                        <td class="text-end">${money(c.Esperado)}</td>
                        <td class="text-end fw-bold">${money(c.Contado)}</td>
                        <td class="text-end">${chipDif(c.Diferencia)}</td>
                        <td class="text-center"><button class="btn-small btn-outline waves-effect btn-reporte" data-id="${c.IdCaja}" title="Ver reporte"><i class="bi bi-file-earmark-text"></i></button></td>
                    </tr>`).join('') :
                    '<tr><td colspan="8" class="empty-row"><i class="bi bi-inbox"></i>Aún no hay cierres de caja.</td></tr>');
            });
        }

        // ---------- cerrar caja ----------
        let cierreDatos = null;

        // Suma del desglose por forma de pago (efectivo / no efectivo)
        function porMetodo(desglose, origen) {
            let ef = 0,
                otros = [];
            desglose.filter(d => d.Origen === origen).forEach(d => {
                if (d.Metodo === 'Efectivo') ef += parseFloat(d.Total);
                else otros.push({
                    metodo: d.Metodo,
                    total: parseFloat(d.Total)
                });
            });
            return {
                ef,
                otros
            };
        }

        // Líneas del arqueo (se usa en el cierre, en el reporte y al imprimir)
        function lineasArqueo(caja, desglose) {
            const v = porMetodo(desglose, 'Venta'),
                a = porMetodo(desglose, 'Abono'),
                d = porMetodo(desglose, 'Devolucion'),
                pp = porMetodo(desglose, 'PagoProveedor');
            const L = [
                ['Apertura de caja', parseFloat(caja.Apertura), 1],
                ['Ventas en efectivo', v.ef, 1],
                ['Abonos de crédito en efectivo', a.ef, 1],
                ['Ingresos manuales', parseFloat(caja.Ingresos), 1],
                ['Compras pagadas de caja', parseFloat(caja.Compras), -1],
                ['Gastos', parseFloat(caja.Gastos), -1],
                ['Devoluciones en efectivo', parseFloat(caja.Devoluciones || 0), -1],
                ['Pagos a proveedores en efectivo', parseFloat(caja.PagosProveedor || 0), -1]
            ];
            const info = v.otros.map(o => ['Ventas con ' + o.metodo.toLowerCase(), o.total])
                .concat(a.otros.map(o => ['Abonos con ' + o.metodo.toLowerCase(), o.total]))
                .concat(d.otros.map(o => ['Devoluciones con ' + o.metodo.toLowerCase(), o.total]))
                .concat(pp.otros.map(o => ['Pagos a proveedores con ' + o.metodo.toLowerCase(), o.total]));
            return {
                L,
                info
            };
        }

        $('#btnCerrar').on('click', function() {
            $.getJSON(API, {
                action: 'reporte',
                id: $('#btnCerrar').data('id')
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo preparar el cierre');
                cierreDatos = r;
                const {
                    L,
                    info
                } = lineasArqueo(r.caja, r.desglose);
                $('#ciBody').html(
                    L.map(x => `<tr><td>${x[2] < 0 ? '−' : '+'} ${x[0]}</td><td class="text-end">${money(x[1])}</td></tr>`).join('') +
                    `<tr class="tfoot-light"><td class="fw-bold">= Efectivo que debe haber</td><td class="text-end fw-bold">${money(r.caja.Efectivo)}</td></tr>` +
                    info.map(x => `<tr class="text-muted"><td>${x[0]} (no es efectivo)</td><td class="text-end">${money(x[1])}</td></tr>`).join(''));
                $('#ciError').addClass('d-none');
                $('#ciContado').val('');
                $('#ciDif').text('—').removeClass('text-danger text-success');
                M.updateTextFields();
                cierreModal.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al preparar el cierre')));
        });

        $('#ciContado').on('input', function() {
            const v = parseFloat(this.value);
            const $d = $('#ciDif').removeClass('text-danger text-success');
            if (isNaN(v) || v < 0 || !cierreDatos) return $d.text('—');
            const dif = Math.round((v - parseFloat(cierreDatos.caja.Efectivo)) * 100) / 100;
            $d.text(dif === 0 ? 'Cuadra' : (dif < 0 ? 'Faltan ' : 'Sobran ') + money(Math.abs(dif)))
                .addClass(dif < 0 ? 'text-danger' : 'text-success');
        });
        $('#ciContado').on('keydown', e => {
            if (e.key === 'Enter') cerrarCaja();
        });
        $('#btnConfirmarCierre').on('click', cerrarCaja);

        function cerrarCaja() {
            if (cerrando) return;
            const v = parseFloat($('#ciContado').val());
            if (isNaN(v) || v < 0) return $('#ciError').text('Digite el efectivo contado (0 o mayor).').removeClass('d-none');
            cerrando = true;
            $('#btnConfirmarCierre').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'cerrar',
                    contado: v.toFixed(2)
                },
                success: function(r) {
                    if (!r.success) return $('#ciError').text(r.error || 'No se pudo cerrar la caja').removeClass('d-none');
                    cierreModal.close();
                    salirAlCerrar = true;
                    toast('Caja cerrada.');
                    cargar();
                    cargarCierres();
                    setTimeout(() => verReporte(r.IdCaja), 400);
                },
                error: function(xhr) {
                    $('#ciError').text(errorDe(xhr, 'Error al cerrar la caja')).removeClass('d-none');
                },
                complete: function() {
                    cerrando = false;
                    $('#btnConfirmarCierre').prop('disabled', false);
                }
            });
        }

        // ---------- reporte de cierre ----------
        function cuerpoReporte(r) {
            const c = r.caja,
                n = r.negocio || {};
            const {
                L,
                info
            } = lineasArqueo(c, r.desglose);
            const esperado = parseFloat(c.Efectivo),
                contado = parseFloat(c.Cierre);
            const dif = Math.round((contado - esperado) * 100) / 100;
            const cerrada = c.Estado === 'Cerrada';
            return `
            <div class="rep-enc"><strong>${esc(n.Nombre || '')}</strong>${n.RTN ? ' · RTN ' + esc(n.RTN) : ''}</div>
            <table class="rep-tabla">
                <tr><td>Caja</td><td>#${c.IdCaja} · ${esc(c.Estado)}</td></tr>
                <tr><td>Cajero</td><td>${esc(c.Cajero)} · Turno ${esc(c.Turno)}</td></tr>
                <tr><td>Apertura</td><td>${fechaHora(c.FechaApertura)}</td></tr>
                <tr><td>Cierre</td><td>${cerrada ? fechaHora(c.FechaCierre) : '—'}</td></tr>
            </table>
            <table class="rep-tabla rep-montos">
                ${L.map(x => `<tr><td>${x[2] < 0 ? '−' : '+'} ${x[0]}</td><td class="r">${money(x[1])}</td></tr>`).join('')}
                <tr class="tot"><td>= Efectivo esperado</td><td class="r">${money(esperado)}</td></tr>
                <tr class="tot"><td>Efectivo contado</td><td class="r">${cerrada ? money(contado) : '—'}</td></tr>
                <tr class="tot"><td>Diferencia</td><td class="r">${cerrada ? (dif === 0 ? 'Cuadra' : (dif < 0 ? 'Faltan ' : 'Sobran ') + money(Math.abs(dif))) : '—'}</td></tr>
            </table>
            ${info.length ? `<div class="rep-sub">Cobrado que no es efectivo (no se cuenta en la gaveta)</div>
            <table class="rep-tabla">${info.map(x => `<tr><td>${x[0]}</td><td class="r">${money(x[1])}</td></tr>`).join('')}</table>` : ''}
            <table class="rep-firmas"><tr><td>Cajero</td><td>Supervisor</td></tr></table>`;
        }

        function verReporte(id) {
            $.getJSON(API, {
                action: 'reporte',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el reporte');
                repActual = r;
                $('#repCuerpo').html(cuerpoReporte(r));
                repModal.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el reporte')));
        }
        $('#dgvCierres tbody').on('click', '.btn-reporte', function() {
            verReporte($(this).data('id'));
        });

        $('#btnImprimir').on('click', function() {
            if (!repActual) return;
            const html = `<!doctype html><html><head><meta charset="utf-8"><title>Cierre de caja #${repActual.caja.IdCaja}</title>
<style>
 @page{size:letter;margin:15mm}
 body{font:13px/1.45 Arial,sans-serif;color:#000;max-width:520px;margin:0 auto}
 .rep-enc{text-align:center;font-size:15px;margin-bottom:8px}
 h2{text-align:center;font-size:16px;margin:0 0 10px}
 table{width:100%;border-collapse:collapse;margin:8px 0}
 td{padding:4px 6px;border-bottom:1px solid #ccc}
 .r{text-align:right}.tot td{font-weight:bold;border-top:1px solid #000}
 .rep-sub{margin-top:12px;font-weight:bold}
 .rep-firmas{margin-top:60px}.rep-firmas td{border:0;border-top:1px solid #000;text-align:center;width:50%}
 .rep-firmas td+td{border-left:30px solid #fff}
</style></head><body><h2>CIERRE DE CAJA</h2>${cuerpoReporte(repActual)}</body></html>`;
            const w = window.open('', '_blank', 'width=700,height=800');
            if (!w) return toast('El navegador bloqueó la ventana de impresión. Permita las ventanas emergentes.');
            w.document.open();
            w.document.write(html);
            w.document.close();
            w.focus();
            setTimeout(() => w.print(), 300);
        });

        $(function() {
            cargar();
            cargarCierres();
        });
    };
</script>