<div class="row">
    <div class="col s12 m8 l6">
        <div class="card card-top-primary">
            <div class="card-header">
                <h3 class="card-header-title"><i class="bi bi-person-gear me-2"></i>Editar perfil</h3>
            </div>
            <div class="card-content">
                <div class="alert-box alert-danger d-none" id="pfError"></div>
                <p class="mb-2">Rol: <span class="chip chip-sm" id="pfRol">—</span></p>

                <div class="input-field">
                    <input type="text" id="pfNombre" maxlength="100" autocomplete="off">
                    <label for="pfNombre">Nombre completo *</label>
                </div>
                <div class="input-field">
                    <input type="text" id="pfUsuario" maxlength="50" autocomplete="off">
                    <label for="pfUsuario">Usuario *</label>
                    <span class="helper-text" id="pfUsuarioAyuda"></span>
                </div>

                <div class="divider form-divider"></div>
                <h6 class="mb-1">Cambiar contraseña <small class="text-muted">(opcional: déjelo vacío para no cambiarla)</small></h6>

                <div class="input-field">
                    <input type="password" id="pfActual" maxlength="72" autocomplete="current-password">
                    <label for="pfActual">Contraseña actual</label>
                </div>
                <div class="input-field">
                    <input type="password" id="pfNueva" maxlength="72" autocomplete="new-password">
                    <label for="pfNueva">Nueva contraseña (mínimo 6 caracteres)</label>
                </div>
                <div class="input-field">
                    <input type="password" id="pfNueva2" maxlength="72" autocomplete="new-password">
                    <label for="pfNueva2">Repetir nueva contraseña</label>
                </div>

                <button type="button" class="btn waves-effect waves-light" id="btnGuardarPerfil">
                    <i class="bi bi-save me-1"></i>Guardar cambios
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/PerfilController.php';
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
        let guardando = false;
        let usuarioOriginal = '';
        let usuarioLibre = true;
        let temporizador = null;

        function mostrarError(m) {
            el('pfError').textContent = m || '';
            el('pfError').classList.toggle('d-none', !m);
        }

        function pintar(p) {
            usuarioOriginal = p.Usuario;
            el('pfRol').textContent = p.Rol;
            el('pfNombre').value = p.Nombre || '';
            el('pfUsuario').value = p.Usuario;
            el('pfActual').value = '';
            el('pfNueva').value = '';
            el('pfNueva2').value = '';
            usuarioLibre = true;
            avisoUsuario();
            M.updateTextFields();
        }

        function avisoUsuario() {
            el('pfUsuario').classList.toggle('invalid', !usuarioLibre);
            el('pfUsuarioAyuda').textContent = usuarioLibre ? '' : 'Este usuario ya existe';
            el('pfUsuarioAyuda').style.color = usuarioLibre ? '' : '#dc3545';
            el('btnGuardarPerfil').disabled = !usuarioLibre;
        }

        // Validación del usuario mientras escribe (sin bloquear la pantalla)
        el('pfUsuario').addEventListener('input', () => {
            clearTimeout(temporizador);
            const u = el('pfUsuario').value.trim();
            if (u === '' || u === usuarioOriginal) {
                usuarioLibre = true;
                avisoUsuario();
                return;
            }
            temporizador = setTimeout(() => {
                $.getJSON(API, {
                        action: 'validar_usuario',
                        usuario: u
                    })
                    .done(r => {
                        if (el('pfUsuario').value.trim() === u) {
                            usuarioLibre = !!r.valid;
                            avisoUsuario();
                        }
                    });
            }, 350);
        });

        el('btnGuardarPerfil').addEventListener('click', () => {
            if (guardando) return;
            mostrarError('');
            if (el('pfNueva').value !== el('pfNueva2').value) return mostrarError('Las contraseñas nuevas no coinciden.');
            guardando = true;
            el('btnGuardarPerfil').disabled = true;
            $.post(API, {
                    action: 'actualizar',
                    nombre: el('pfNombre').value.trim(),
                    usuario: el('pfUsuario').value.trim(),
                    claveActual: el('pfActual').value,
                    claveNueva: el('pfNueva').value,
                    claveNueva2: el('pfNueva2').value
                }, null, 'json')
                .done(r => {
                    if (!r.success) return mostrarError(r.error);
                    pintar(r.data);
                    toast('Perfil actualizado');
                })
                .fail(xhr => mostrarError(errorDe(xhr, 'No se pudo guardar el perfil.')))
                .always(() => {
                    guardando = false;
                    el('btnGuardarPerfil').disabled = !usuarioLibre;
                });
        });

        $.getJSON(API, {
                action: 'obtener'
            })
            .done(r => r.success ? pintar(r.data) : mostrarError(r.error))
            .fail(xhr => mostrarError(errorDe(xhr, 'No se pudo cargar el perfil.')));
    };
</script>