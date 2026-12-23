<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-users me-2"></i>Listado de clientes
                </h3>
            </div><!-- /card-header -->

            <div class="card-content">

                <!-- Filtros -->
                <div class="row filtros-row">
                    <div class="col s12 m4">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtFiltro" autocomplete="off">
                            <label for="txtFiltro">Buscar cliente...</label>
                        </div>
                    </div>
                    <div class="col s12 m8 right-align">
                        <button type="button" class="btn waves-effect waves-light" id="btnNuevo">
                            <i class="bi bi-plus-lg"></i> Agregar Cliente
                        </button>
                    </div>
                </div>

                <!-- Modal (Materialize: .modal > .modal-content + .modal-footer) -->
                <div id="clientModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title" id="clientModalLabel">Agregar Cliente</h5>

                        <form id="clientForm" novalidate onsubmit="return false;">
                            <input type="hidden" id="idCliente">

                            <div class="row mb-0">
                                <div class="input-field col s12">
                                    <input type="text" id="txtIdentificacion" maxlength="20" autocomplete="off">
                                    <label for="txtIdentificacion">Identificación (RTN / DNI) — opcional</label>
                                </div>
                            </div>

                            <div class="row mb-0">
                                <div class="input-field col s12 m6">
                                    <input type="text" id="txtNombre" class="validate" maxlength="100" required autocomplete="off">
                                    <label for="txtNombre">Nombre</label>
                                </div>
                                <div class="input-field col s12 m6">
                                    <input type="text" id="txtApellido" maxlength="100" autocomplete="off">
                                    <label for="txtApellido">Apellido</label>
                                </div>
                            </div>

                            <div class="row mb-0">
                                <div class="input-field col s12 m5">
                                    <input type="text" id="txtTelefono" maxlength="20" autocomplete="off">
                                    <label for="txtTelefono">Teléfono</label>
                                </div>
                                <div class="input-field col s12 m7">
                                    <input type="email" id="txtCorreo" class="validate" maxlength="100" autocomplete="off">
                                    <label for="txtCorreo">Correo</label>
                                    <span class="helper-text" data-error="Correo no válido"></span>
                                </div>
                            </div>

                            <div class="row mb-0">
                                <div class="input-field col s12">
                                    <input type="text" id="txtDireccion" maxlength="255" autocomplete="off">
                                    <label for="txtDireccion">Dirección</label>
                                </div>
                            </div>

                            <div class="row mb-0">
                                <div class="input-field col s12">
                                    <input type="number" id="txtLimite" class="validate" min="0" step="0.01" value="0" required autocomplete="off">
                                    <!-- "active" porque el input ya trae valor y si no el label se encima -->
                                    <label for="txtLimite" class="active">Límite de crédito</label>
                                    <span class="helper-text">Déjelo en 0 si el cliente no maneja crédito.</span>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="modal-footer">
                        <!-- modal-close = data-bs-dismiss="modal" -->
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn waves-effect waves-light" id="btnGuardar">Guardar</button>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Identificación</th>
                                <th>Nombre</th>
                                <th>Teléfono</th>
                                <th>Correo</th>
                                <th>Dirección</th>
                                <th class="text-end">Límite crédito</th>
                                <th class="text-end">Saldo pendiente</th>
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

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ClienteController.php';
        const CONSUMIDOR_FINAL = 1; // cliente base: no se edita ni se da de baja

        // ---------- utilidades ----------
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const money = n => parseFloat(n || 0).toFixed(2);
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;

        // ---------- modal (Materialize) ----------
        // onCloseEnd reemplaza a $('#clientModal').on('hidden.bs.modal', ...)
        const modalEl = document.getElementById('clientModal');
        const modal = M.Modal.init(modalEl, {
            onCloseEnd: limpiar
        });

        $('#btnNuevo').on('click', function() {
            limpiar();
            modal.open();
        });

        // ---------- filtro ----------
        $('#txtFiltro').on('input', function() {
            const t = $(this).val().toLowerCase();
            $('#dgvDatos tbody tr').each(function() {
                $(this).toggle($(this).text().toLowerCase().includes(t));
            });
        });

        // ---------- listado ----------
        function cargarClientes() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'listar'
                },
                dataType: 'json',
                success: function(data) {
                    if (!Array.isArray(data)) {
                        console.error('Respuesta inesperada del servidor:', data);
                        alert((data && data.error) || 'No se pudo cargar el listado de clientes');
                        return;
                    }
                    const tbody = $('#dgvDatos tbody');
                    if (data.length === 0) {
                        tbody.html(`
                            <tr>
                                <td colspan="8" class="empty-row">
                                    <i class="bi bi-inbox"></i>
                                    No hay clientes registrados aún.
                                </td>
                            </tr>`);
                        return;
                    }

                    tbody.html(data.map(c => {
                        const base = parseInt(c.IdCliente) === CONSUMIDOR_FINAL;
                        const saldo = parseFloat(c.SaldoPendiente);
                        const limite = parseFloat(c.LimiteCredito);
                        const excedido = saldo > limite;
                        const acciones = base ?
                            '<span class="chip chip-sm">Cliente base</span>' :
                            `<button class="btn-small waves-effect waves-light btn-editar" data-id="${c.IdCliente}" title="Editar"><i class="bi bi-pencil"></i></button>
                             <button class="btn-small red waves-effect waves-light btn-eliminar" data-id="${c.IdCliente}" title="Dar de baja"><i class="bi bi-trash"></i></button>`;
                        return `
                        <tr>
                            <td>${esc(c.Identificacion) || '<span class="text-muted">—</span>'}</td>
                            <td>${esc(c.Nombre)} ${esc(c.Apellido)}</td>
                            <td>${esc(c.Telefono)}</td>
                            <td>${esc(c.Correo)}</td>
                            <td>${esc(c.Direccion)}</td>
                            <td class="text-end">${money(limite)}</td>
                            <td class="text-end ${saldo > 0 ? 'fw-bold' : ''} ${excedido ? 'text-danger' : ''}">${money(saldo)}</td>
                            <td class="text-center nowrap">${acciones}</td>
                        </tr>`;
                    }).join(''));
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al cargar clientes'));
                }
            });
        }

        // ---------- guardar ----------
        $('#btnGuardar').on('click', function() {
            const form = document.getElementById('clientForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const id = $('#idCliente').val();
            const formData = {
                action: id ? 'actualizar' : 'guardar',
                id: id || null,
                identificacion: $('#txtIdentificacion').val().trim(),
                nombre: $('#txtNombre').val().trim(),
                apellido: $('#txtApellido').val().trim(),
                telefono: $('#txtTelefono').val().trim(),
                correo: $('#txtCorreo').val().trim(),
                direccion: $('#txtDireccion').val().trim(),
                limiteCredito: $('#txtLimite').val()
            };

            const $btn = $(this).prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        modal.close(); // antes: $('#clientModal').modal('hide')
                        cargarClientes();
                    } else {
                        alert('Error: ' + (response.error || 'Desconocido'));
                    }
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al guardar cliente'));
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });

        // ---------- editar ----------
        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'obtener',
                    id: $(this).data('id')
                },
                dataType: 'json',
                success: function(resp) {
                    if (!resp.success) {
                        alert('Error: ' + (resp.error || 'Desconocido'));
                        return;
                    }
                    const c = resp.data;
                    limpiar();
                    $('#idCliente').val(c.IdCliente);
                    $('#txtIdentificacion').val(c.Identificacion);
                    $('#txtNombre').val(c.Nombre);
                    $('#txtApellido').val(c.Apellido);
                    $('#txtTelefono').val(c.Telefono);
                    $('#txtCorreo').val(c.Correo);
                    $('#txtDireccion').val(c.Direccion);
                    $('#txtLimite').val(money(c.LimiteCredito));
                    $('#clientModalLabel').text('Editar Cliente');

                    // Sube los labels de los campos que ahora tienen valor
                    M.updateTextFields();
                    modal.open(); // antes: $('#clientModal').modal('show')
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al cargar cliente'));
                }
            });
        });

        // ---------- eliminar (baja lógica) ----------
        $('#dgvDatos tbody').on('click', '.btn-eliminar', function() {
            if (!confirm('¿Confirma que desea dar de baja este cliente?')) return;
            $.ajax({
                url: API,
                method: 'POST',
                data: {
                    action: 'eliminar',
                    id: $(this).data('id')
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        cargarClientes();
                    } else {
                        alert('Error: ' + (response.error || 'Desconocido'));
                    }
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al eliminar cliente'));
                }
            });
        });

        // ---------- limpiar ----------
        function limpiar() {
            $('#clientForm')[0].reset();
            $('#idCliente').val('');
            $('#txtLimite').val('0');
            $('#clientModalLabel').text('Agregar Cliente');

            // Quita los estados rojo/verde de .validate y reacomoda labels
            $('#clientForm input').removeClass('valid invalid');
            M.updateTextFields();
        }

        limpiar();
        cargarClientes();
    };
</script>