<style>
    .is-invalid {
        border-color: #dc3545 !important;
    }

    .mensaje-error {
        color: #dc3545;
        font-size: 0.875em;
        margin-top: 0.25rem;
    }
</style>
<div class="row g-3">
    <div class="col-12">
        <div class="card border-0 border-top border-primary border-3">

            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="fas fa-user-cog me-2"></i>Editar perfil
                </h3>

            </div>

            <div class="card-body">

                <!-- Filtros -->
                <div class="row g-2 mb-3">

                    <form action="">
                        <input type="hidden" id="idUsuario">
                        <input type="hidden" id="idRol">
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-building">
                                <label>Nombre completo</label>
                                <input class="floating-input" type="text" id="txtNombre" required autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-location-dot">
                                <label>Usuario</label>
                                <input class="floating-input" type="text" id="txtUsuario" required autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-phone">
                                <label>Contraseña</label>
                                <input class="floating-input" type="text" id="txtContrasena" required autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-id-card">
                                <label>Confirmar contraseña</label>
                                <input class="floating-input" type="text" id="txtContrasena2" required autocomplete="off">
                            </div>
                        </div>

                        <div class="mb-3">
                            <button class="btn btn-primary" id="btnGuardar">Guardar cambios</button>
                        </div>
                    </form>
                </div>



            </div><!-- /card-body -->


        </div><!-- /card -->
    </div>
</div>
<script>
    window.__moduleInit = function() {
        const API = '../../controllers/UsuarioController.php';
        const mensajeError = $('<div class="mensaje-error">Este usuario ya existe</div>');

        function cargarUsuarios() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'obtener',
                    id: <?= (int)($_SESSION['IdUsuario'] ?? 0) ?>
                },
                dataType: 'json',
                success: function(response) {

                    let user = response.data[0];
                    console.log(user);
                    $('#idUsuario').val(user.IdUsuario);
                    $('#idRol').val(user.IdRol);
                    $('#txtNombre').val(user.Nombre);
                    $('#txtUsuario').val(user.Usuario);
                    $('#txtContrasena').val(user.Contrasena);
                    $('#txtContrasena2').val(user.Contrasena);


                },
                error: function() {
                    alert('Error al conectar con el servidor.');
                }
            });
        }

        function validarUsuario(usuario) {
            let isValid = false;
            const id = $('#idUsuario').val();

            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'validar_usuario',
                    usuario: usuario,
                    id: id
                },
                async: false,
                dataType: 'json',
                success: function(response) {
                    isValid = response.valid;
                    if (!isValid) {
                        $("#btnGuardar").prop('disabled', true);
                        $('#txtUsuario').addClass('is-invalid');
                        if ($('#txtUsuario').next('.mensaje-error').length === 0) {
                            $('#txtUsuario').after(mensajeError);
                        }
                    } else {
                        $("#btnGuardar").prop('disabled', false);
                        $('#txtUsuario').removeClass('is-invalid');
                        $('#txtUsuario').next('.mensaje-error').remove();
                    }
                },
                error: function() {
                    alert('Error al validar el usuario.');
                }
            });
            return isValid; // <-- esto faltaba
        }
        // evento un blur de usuario
        $('#txtUsuario').blur(function() {
            let usuario = $(this).val();

            if (usuario.length > 0) {
                if (!validarUsuario(usuario)) {
                    $(this).focus();
                    $("#btnGuardar").prop('disabled', true);
                }
            }
        });
        $('#btnGuardar').click(function() {

            let data = {
                action: 'actualizar',
                id: <?= (int)($_SESSION['IdUsuario'] ?? 0) ?>,
                id_rol: $('#idRol').val(),
                nombre: $('#txtNombre').val(),
                usuario: $('#txtUsuario').val(),
                contrasena: $('#txtContrasena').val(),
            };
            if ($('#txtContrasena').val() !== $('#txtContrasena2').val()) {
                alert('Las contraseñas no coinciden');
                return;
            }
            console.log(data);
            $.ajax({
                url: API,
                method: 'POST',
                data: data,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        cargarUsuarios();
                    } else {
                        alert('Error: ' + (response.error || 'Desconocido'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error:', status, error);
                    alert('Error al guardar usuario');
                }
            });
        });
        cargarUsuarios();
    };
</script>