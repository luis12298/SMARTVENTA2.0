<style>
    #tbUsuarios tr.inactivo td {
        color: #9e9e9e;
    }
</style>

<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-people me-2"></i>Usuarios</h3>
                <button type="button" class="btn" id="btnNuevoUsuario"><i class="bi bi-plus-lg me-1"></i>Nuevo usuario</button>
            </div>
            <div class="card-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Nombre</th>
                                <th>Rol</th>
                                <th>Último acceso</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbUsuarios"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: nuevo / editar -->
<div id="usModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title" id="usTitulo">Nuevo usuario</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="alert-box alert-danger d-none" id="usError"></div>
        <input type="hidden" id="usId">
        <div class="input-field">
            <input type="text" id="usUsuario" maxlength="50" autocomplete="off">
            <label for="usUsuario">Usuario (para iniciar sesión) *</label>
        </div>
        <div class="input-field">
            <input type="text" id="usNombre" maxlength="100" autocomplete="off">
            <label for="usNombre">Nombre completo *</label>
        </div>
        <div class="select-field mb-2">
            <label for="usRol">Rol *</label>
            <select id="usRol" class="browser-default"></select>
        </div>
        <div id="usBloqueClave">
            <div class="input-field">
                <input type="password" id="usClave" maxlength="72" autocomplete="new-password">
                <label for="usClave">Contraseña * (mínimo 6 caracteres)</label>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnGuardarUsuario">Guardar</button>
    </div>
</div>

<!-- Modal: cambiar contraseña -->
<div id="clModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title" id="clTitulo">Cambiar contraseña</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="alert-box alert-danger d-none" id="clError"></div>
        <input type="hidden" id="clId">
        <div class="input-field">
            <input type="password" id="clNueva" maxlength="72" autocomplete="new-password">
            <label for="clNueva">Nueva contraseña * (mínimo 6 caracteres)</label>
        </div>
        <div class="input-field">
            <input type="password" id="clRepetir" maxlength="72" autocomplete="new-password">
            <label for="clRepetir">Repetir contraseña *</label>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnGuardarClave">Cambiar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/UsuarioController.php';
        const $ = window.jQuery;
        const el = id => document.getElementById(id);
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3500
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const fechaHora = s => {
            if (!s) return '<span class="text-muted">Nunca</span>';
            const p = String(s).split(/[ T]/);
            return esc(p[0].split('-').reverse().join('/') + ' ' + (p[1] || '').substring(0, 5));
        };

        let usuarios = [];
        let roles = [];
        let yo = 0;
        let guardando = false;
        const modal = M.Modal.init(el('usModal'), {
            onOpenEnd: () => el('usUsuario').focus()
        });
        const modalClave = M.Modal.init(el('clModal'), {
            onOpenEnd: () => el('clNueva').focus()
        });

        function error(id, m) {
            el(id).textContent = m || '';
            el(id).classList.toggle('d-none', !m);
        }

        function pintar() {
            el('tbUsuarios').innerHTML = usuarios.map(u => {
                const act = parseInt(u.Estado) === 1;
                const soyYo = parseInt(u.IdUsuario) === yo;
                return `<tr class="${act ? '' : 'inactivo'}">
                    <td><strong>${esc(u.Usuario)}</strong>${soyYo ? ' <span class="chip chip-sm">Usted</span>' : ''}</td>
                    <td>${esc(u.NombreCompleto)}</td>
                    <td><span class="chip chip-sm">${esc(u.Rol)}</span></td>
                    <td>${fechaHora(u.UltimoAcceso)}</td>
                    <td>${act ? '<span class="chip chip-sm chip-success">Activo</span>' : '<span class="chip chip-sm">Inactivo</span>'}
                        ${parseInt(u.CajaAbierta) ? '<span class="chip chip-sm chip-warning">Caja abierta</span>' : ''}</td>
                    <td class="text-end">
                        <span class="vclave"></span>
                        <button class="btn-flat btn-sm" data-a="ver" data-id="${u.IdUsuario}" title="Ver contraseña"><i class="bi bi-eye"></i></button>
                        <button class="btn-flat btn-sm" data-a="editar" data-id="${u.IdUsuario}" title="Editar"><i class="bi bi-pencil"></i></button>
                        <button class="btn-flat btn-sm" data-a="clave" data-id="${u.IdUsuario}" title="Cambiar contraseña"><i class="bi bi-key"></i></button>
                        ${soyYo ? '' : `<button class="btn-flat btn-sm" data-a="estado" data-id="${u.IdUsuario}" data-on="${act ? 0 : 1}" title="${act ? 'Desactivar' : 'Activar'}"><i class="bi ${act ? 'bi-person-dash' : 'bi-person-check'}"></i></button>`}
                    </td></tr>`;
            }).join('');
        }

        function cargar() {
            $.getJSON(API, {
                    action: 'listar'
                })
                .done(r => {
                    if (!r.success) return toast(r.error);
                    usuarios = r.data;
                    roles = r.roles;
                    yo = parseInt(r.yo);
                    pintar();
                })
                .fail(xhr => toast(errorDe(xhr, 'No se pudieron cargar los usuarios.')));
        }

        function abrir(u) {
            error('usError', '');
            el('usTitulo').textContent = u ? 'Editar usuario' : 'Nuevo usuario';
            el('usId').value = u ? u.IdUsuario : '';
            el('usUsuario').value = u ? u.Usuario : '';
            el('usNombre').value = u ? (u.NombreCompleto || '') : '';
            el('usRol').innerHTML = roles.map(r => `<option value="${r.IdNivelUsuario}">${esc(r.Nombre)}</option>`).join('');
            if (u) el('usRol').value = u.IdNivelUsuario;
            el('usClave').value = '';
            el('usBloqueClave').classList.toggle('d-none', !!u); // al editar, la clave se cambia con su propio botón
            M.updateTextFields();
            modal.open();
        }

        el('btnNuevoUsuario').addEventListener('click', () => abrir(null));

        el('btnGuardarUsuario').addEventListener('click', () => {
            if (guardando) return;
            const id = el('usId').value;
            guardando = true;
            $.post(API, {
                    action: id ? 'actualizar' : 'crear',
                    id,
                    usuario: el('usUsuario').value.trim(),
                    nombreCompleto: el('usNombre').value.trim(),
                    idNivelUsuario: el('usRol').value,
                    clave: el('usClave').value
                }, null, 'json')
                .done(r => {
                    if (!r.success) return error('usError', r.error);
                    modal.close();
                    toast('Usuario guardado');
                    cargar();
                })
                .fail(xhr => error('usError', errorDe(xhr, 'No se pudo guardar.')))
                .always(() => {
                    guardando = false;
                });
        });

        el('btnGuardarClave').addEventListener('click', () => {
            if (guardando) return;
            if (el('clNueva').value !== el('clRepetir').value) return error('clError', 'Las contraseñas no coinciden.');
            guardando = true;
            $.post(API, {
                    action: 'clave',
                    id: el('clId').value,
                    clave: el('clNueva').value
                }, null, 'json')
                .done(r => {
                    if (!r.success) return error('clError', r.error);
                    modalClave.close();
                    toast('Contraseña actualizada');
                })
                .fail(xhr => error('clError', errorDe(xhr, 'No se pudo cambiar la contraseña.')))
                .always(() => {
                    guardando = false;
                });
        });

        el('tbUsuarios').addEventListener('click', e => {
            const b = e.target.closest('button[data-a]');
            if (!b) return;
            const id = parseInt(b.dataset.id);
            const u = usuarios.find(x => parseInt(x.IdUsuario) === id);
            if (b.dataset.a === 'editar') return abrir(u);
            if (b.dataset.a === 'ver') {
                const caja = b.parentElement.querySelector('.vclave');
                const icono = b.querySelector('i');
                if (caja.textContent !== '') { // ya visible: se oculta
                    caja.textContent = '';
                    icono.className = 'bi bi-eye';
                    return;
                }
                $.post(API, {
                    action: 'ver_clave',
                    id
                }, null, 'json').done(r => {
                    if (!r.success) return toast(r.error);
                    if (r.clave === null) return toast('Esta contraseña está protegida con el formato anterior y no se puede ver. Asigne una nueva con el botón de la llave.');
                    caja.innerHTML = '<code style="margin-right:6px;padding:2px 6px;background:#f1f3f5;border-radius:4px;">' + esc(r.clave) + '</code>';
                    icono.className = 'bi bi-eye-slash';
                }).fail(() => toast('No se pudo consultar la contraseña.'));
                return;
            }
            if (b.dataset.a === 'clave') {
                error('clError', '');
                el('clId').value = id;
                el('clTitulo').textContent = 'Contraseña de ' + u.Usuario;
                el('clNueva').value = '';
                el('clRepetir').value = '';
                M.updateTextFields();
                return modalClave.open();
            }
            if (b.dataset.on === '0' && !confirm('¿Desactivar a "' + u.Usuario + '"? No podrá iniciar sesión.')) return;
            $.post(API, {
                    action: 'estado',
                    id,
                    activo: b.dataset.on
                }, null, 'json')
                .done(r => {
                    if (r.success) cargar();
                    else toast(r.error);
                })
                .fail(xhr => toast(errorDe(xhr, 'No se pudo completar la acción.')));
        });

        cargar();
    };
</script>