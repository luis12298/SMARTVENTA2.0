<div class="row">
    <div class="col s12">

        <!-- Resumen -->
        <div class="row mb-0">
            <div class="col s12 m6 l3">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <div class="kv-label">Proveedores activos</div>
                        <div class="fs-4 fw-bold" id="resActivos">0</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-success card-compact">
                    <div class="card-content">
                        <div class="kv-label">Comprado este mes</div>
                        <div class="fs-4 fw-bold" id="resMes">L 0.00</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-warning card-compact">
                    <div class="card-content">
                        <div class="kv-label">Sin compras registradas</div>
                        <div class="fs-4 fw-bold" id="resSin">0</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-danger card-compact">
                    <div class="card-content">
                        <div class="kv-label">Dados de baja</div>
                        <div class="fs-4 fw-bold" id="resBajas">0</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-truck-field me-2"></i><span id="tituloLista">Listado de proveedores</span>
                </h3>
                <button type="button" class="btn waves-effect waves-light" id="btnNuevo">
                    <i class="bi bi-plus"></i> Agregar proveedor
                </button>
            </div>

            <div class="card-content">

                <!-- Filtros -->
                <div class="row filtros-row">
                    <div class="col s12 m6">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtFiltro" autocomplete="off">
                            <label for="txtFiltro">Buscar por nombre, RTN, teléfono o correo...</label>
                        </div>
                    </div>
                    <div class="col s12 m6">
                        <label class="mt-2 d-inline-block">
                            <input type="checkbox" class="filled-in" id="chkBajas">
                            <span>Ver proveedores dados de baja</span>
                        </label>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Proveedor</th>
                                <th>RTN</th>
                                <th>Teléfono</th>
                                <th>Correo</th>
                                <th>Dirección</th>
                                <th class="text-center">Compras</th>
                                <th class="text-end">Total comprado</th>
                                <th>Última compra</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

            </div><!-- /card-content -->
        </div><!-- /card -->
    </div>
</div>

<!-- Modal: agregar / editar -->
<div id="provModal" class="modal modal-md">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title" id="provTitulo"><i class="bi bi-truck"></i> Agregar proveedor</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger d-none" id="provError"></div>
        <input type="hidden" id="idProveedor">

        <div class="row mb-0">
            <div class="input-field col s12 m8">
                <input type="text" id="txtNombre" maxlength="100" autocomplete="off">
                <label for="txtNombre">Nombre del proveedor *</label>
            </div>
            <div class="input-field col s12 m4">
                <input type="text" id="txtRtn" maxlength="20" autocomplete="off" inputmode="numeric">
                <label for="txtRtn">RTN (14 dígitos)</label>
            </div>
        </div>
        <div class="row mb-0">
            <div class="input-field col s12 m5">
                <input type="text" id="txtTelefono" maxlength="20" autocomplete="off">
                <label for="txtTelefono">Teléfono</label>
            </div>
            <div class="input-field col s12 m7">
                <input type="email" id="txtCorreo" maxlength="100" autocomplete="off">
                <label for="txtCorreo">Correo</label>
            </div>
        </div>
        <div class="row mb-0">
            <div class="input-field col s12">
                <input type="text" id="txtDireccion" maxlength="255" autocomplete="off">
                <label for="txtDireccion">Dirección</label>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnGuardar">Guardar</button>
    </div>
</div>

<!-- Modal: compras del proveedor -->
<div id="comprasModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-bag"></i> <span id="cTitulo">Compras</span></h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="kv-row mb-2">
            <div>
                <div class="kv-label">Compras registradas</div>
                <div class="fs-4 fw-bold" id="cCantidad">0</div>
            </div>
            <div>
                <div class="kv-label">Total comprado</div>
                <div class="fs-4 fw-bold" id="cTotal">L 0.00</div>
            </div>
            <div>
                <div class="kv-label">Última compra</div>
                <div class="fs-5" id="cUltima">—</div>
            </div>
        </div>

        <p class="form-hint">Se muestran las últimas 20 compras. Para ver el detalle o anular una, use el historial de compras.</p>

        <div class="table-wrap">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Factura</th>
                        <th>Pago</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody id="cBody"></tbody>
            </table>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
    </div>
</div>

<!-- Modal: confirmar baja / reactivación -->
<div id="confModal" class="modal modal-sm">
    <div class="modal-content">
        <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> <span id="confTitulo"></span></h5>
        <p id="confTexto"></p>
        <div class="alert-box alert-info" id="confNota"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnConfirmar">Confirmar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ProveedorController.php';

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
            displayLength: 3000
        });
        const fechaTxt = s => s ? String(s).substring(0, 10).split('-').reverse().join('/') : '—';

        let lista = [];
        let verBajas = false;
        let guardando = false;
        let accionPendiente = null; // {accion, id}

        // ---------- modales ----------
        const provModal = M.Modal.init(document.getElementById('provModal'), {
            onOpenEnd: () => $('#txtNombre').trigger('focus')
        });
        const comprasModal = M.Modal.init(document.getElementById('comprasModal'));
        const confModal = M.Modal.init(document.getElementById('confModal'));

        // ---------- resumen ----------
        function cargarResumen() {
            $.getJSON(API, {
                action: 'resumen'
            }, function(r) {
                if (!r.success) return;
                const d = r.data;
                $('#resActivos').text(d.Activos);
                $('#resMes').text(money(d.CompradoMes));
                $('#resSin').text(d.SinCompras);
                $('#resBajas').text(d.Bajas);
            });
        }

        // ---------- listado ----------
        function cargarLista() {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'listar',
                    bajas: verBajas ? 1 : 0
                },
                success: function(r) {
                    if (!r.success) {
                        toast(r.error || 'No se pudo cargar el listado');
                        return;
                    }
                    lista = r.data;
                    pintar();
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar proveedores'));
                }
            });
        }

        function pintar() {
            const t = $('#txtFiltro').val().trim().toLowerCase();
            const filas = lista.map((p, i) => ({
                p,
                i
            })).filter(x => !t || [x.p.Nombre, x.p.RTN, x.p.Telefono, x.p.Correo, x.p.Direccion]
                .join(' ').toLowerCase().includes(t));

            if (!filas.length) {
                $('#dgvDatos tbody').html(`<tr><td colspan="9" class="empty-row"><i class="bi bi-inbox"></i>${
                    lista.length ? 'Ningún proveedor coincide con la búsqueda.' :
                    (verBajas ? 'No hay proveedores dados de baja.' : 'No hay proveedores registrados aún.')}</td></tr>`);
                return;
            }

            $('#dgvDatos tbody').html(filas.map(({
                p,
                i
            }) => {
                const acciones = verBajas ?
                    `<button class="btn-small waves-effect waves-light btn-reactivar" data-i="${i}" title="Reactivar"><i class="bi bi-arrow-counterclockwise"></i></button>` :
                    `<button class="btn-small btn-outline waves-effect btn-compras" data-i="${i}" title="Ver compras"><i class="bi bi-bag"></i></button>
                     <button class="btn-small waves-effect waves-light btn-editar" data-i="${i}" title="Editar"><i class="bi bi-pencil"></i></button>
                     <button class="btn-small red darken-1 waves-effect waves-light btn-eliminar" data-i="${i}" title="Dar de baja"><i class="bi bi-trash"></i></button>`;
                const n = parseInt(p.Compras);
                return `
                <tr>
                    <td class="fw-bold">${esc(p.Nombre)}</td>
                    <td>${esc(p.RTN) || '<span class="text-muted">—</span>'}</td>
                    <td>${esc(p.Telefono) || '<span class="text-muted">—</span>'}</td>
                    <td>${esc(p.Correo) || '<span class="text-muted">—</span>'}</td>
                    <td>${esc(p.Direccion) || '<span class="text-muted">—</span>'}</td>
                    <td class="text-center">${n > 0 ? `<span class="chip chip-sm chip-success">${n}</span>` : '<span class="text-muted">0</span>'}</td>
                    <td class="text-end">${money(p.TotalComprado)}</td>
                    <td class="nowrap">${fechaTxt(p.UltimaCompra)}</td>
                    <td class="text-center nowrap">${acciones}</td>
                </tr>`;
            }).join(''));
        }

        function recargar() {
            cargarLista();
            cargarResumen();
        }

        $('#txtFiltro').on('input', pintar);

        $('#chkBajas').on('change', function() {
            verBajas = this.checked;
            $('#tituloLista').text(verBajas ? 'Proveedores dados de baja' : 'Listado de proveedores');
            $('#btnNuevo').toggleClass('d-none', verBajas);
            cargarLista();
        });

        // ---------- agregar / editar ----------
        function limpiar() {
            $('#idProveedor').val('');
            $('#provModal input[type=text], #provModal input[type=email]').val('');
            $('#provError').addClass('d-none');
            $('#provTitulo').html('<i class="bi bi-truck"></i> Agregar proveedor');
            M.updateTextFields();
        }

        $('#btnNuevo').on('click', function() {
            limpiar();
            provModal.open();
        });

        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            const p = lista[$(this).data('i')];
            limpiar();
            $('#idProveedor').val(p.IdProveedor);
            $('#txtNombre').val(p.Nombre);
            $('#txtRtn').val(p.RTN);
            $('#txtTelefono').val(p.Telefono);
            $('#txtCorreo').val(p.Correo);
            $('#txtDireccion').val(p.Direccion);
            $('#provTitulo').html('<i class="bi bi-pencil"></i> Editar proveedor');
            M.updateTextFields();
            provModal.open();
        });

        function errorForm(msg) {
            $('#provError').text(msg).removeClass('d-none');
        }

        $('#provModal input').on('keydown', e => {
            if (e.key === 'Enter') guardar();
        });
        $('#btnGuardar').on('click', guardar);

        function guardar() {
            if (guardando) return;
            const nombre = $('#txtNombre').val().trim();
            const rtn = $('#txtRtn').val().trim();
            if (!nombre) return errorForm('El nombre del proveedor es obligatorio.');
            if (rtn && rtn.replace(/\D/g, '').length !== 14) return errorForm('El RTN debe tener 14 dígitos.');

            const id = $('#idProveedor').val();
            guardando = true;
            $('#btnGuardar').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: id ? 'actualizar' : 'guardar',
                    id: id || '',
                    nombre: nombre,
                    rtn: rtn,
                    telefono: $('#txtTelefono').val().trim(),
                    correo: $('#txtCorreo').val().trim(),
                    direccion: $('#txtDireccion').val().trim()
                },
                success: function(r) {
                    if (!r.success) return errorForm(r.error || 'No se pudo guardar');
                    provModal.close();
                    toast(id ? 'Proveedor actualizado.' : 'Proveedor agregado.');
                    recargar();
                },
                error: function(xhr) {
                    errorForm(errorDe(xhr, 'Error al guardar el proveedor'));
                },
                complete: function() {
                    guardando = false;
                    $('#btnGuardar').prop('disabled', false);
                }
            });
        }

        // ---------- compras del proveedor ----------
        $('#dgvDatos tbody').on('click', '.btn-compras', function() {
            const p = lista[$(this).data('i')];
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'compras',
                    id: p.IdProveedor
                },
                success: function(r) {
                    if (!r.success) return toast(r.error || 'No se pudieron cargar las compras');
                    const pr = r.proveedor;
                    $('#cTitulo').text('Compras: ' + pr.Nombre);
                    $('#cCantidad').text(pr.Compras);
                    $('#cTotal').text(money(pr.TotalComprado));
                    $('#cUltima').text(fechaTxt(pr.UltimaCompra));
                    $('#cBody').html(r.compras.length ? r.compras.map(c => {
                        const anulada = c.Estado === 'Anulada';
                        return `
                        <tr class="${anulada ? 'text-muted' : ''}">
                            <td class="nowrap">${fechaTxt(c.Fecha)}</td>
                            <td>${esc(c.NoDocumento) || '<span class="text-muted">—</span>'}</td>
                            <td>${parseInt(c.PagadaDeCaja) ? 'Desde caja' : 'Crédito / otro'}</td>
                            <td class="text-end ${anulada ? 'text-strike' : 'fw-bold'}">${money(c.Total)}</td>
                            <td><span class="chip chip-sm ${anulada ? 'chip-danger' : 'chip-success'}">${esc(c.Estado)}</span></td>
                        </tr>`;
                    }).join('') : '<tr><td colspan="5" class="empty-row"><i class="bi bi-inbox"></i>Este proveedor aún no tiene compras.</td></tr>');
                    comprasModal.open();
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar las compras'));
                }
            });
        });

        // ---------- baja / reactivar ----------
        function confirmar(accion, p) {
            accionPendiente = {
                accion: accion,
                id: p.IdProveedor
            };
            if (accion === 'eliminar') {
                $('#confTitulo').text('Dar de baja');
                $('#confTexto').html('¿Dar de baja a <strong>' + esc(p.Nombre) + '</strong>?');
                $('#confNota').text('Ya no aparecerá al registrar compras. Su historial se conserva y puede reactivarlo cuando quiera.');
            } else {
                $('#confTitulo').text('Reactivar proveedor');
                $('#confTexto').html('¿Reactivar a <strong>' + esc(p.Nombre) + '</strong>?');
                $('#confNota').text('Volverá a estar disponible para registrar compras.');
            }
            confModal.open();
        }

        $('#dgvDatos tbody').on('click', '.btn-eliminar', function() {
            confirmar('eliminar', lista[$(this).data('i')]);
        });
        $('#dgvDatos tbody').on('click', '.btn-reactivar', function() {
            confirmar('reactivar', lista[$(this).data('i')]);
        });

        $('#btnConfirmar').on('click', function() {
            if (!accionPendiente) return;
            const a = accionPendiente;
            const $btn = $(this).prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: a.accion,
                    id: a.id
                },
                success: function(r) {
                    confModal.close();
                    if (!r.success) return toast(r.error || 'No se pudo completar la acción');
                    toast(a.accion === 'eliminar' ? 'Proveedor dado de baja.' : 'Proveedor reactivado.');
                    recargar();
                },
                error: function(xhr) {
                    confModal.close();
                    toast(errorDe(xhr, 'Error al procesar la solicitud'));
                },
                complete: function() {
                    accionPendiente = null;
                    $btn.prop('disabled', false);
                }
            });
        });

        $(function() {
            recargar();
        });
    };
</script>