<?php require_once 'config/auth.php'; ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMARTVENTA POS</title>
    <meta name="description" content="Sistema de créditos y cobros SYSTEM POS">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="src/assets/images/logo.png">
    <link rel="stylesheet" href="/src/assets/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="src/assets/css/login.css">
</head>

<body>

    <div class="login-card">

        <div class="login-logo">
            <!-- <i class="fas fa-university"></i> -->
            <img src="src/assets/images/logo.png" alt="Logo">
        </div>
        <h1 class="login-title">SMARTVENTA POS</h1>
        <p class="login-sub">Punto de Venta</p>

        <div id="alertBox"></div>

        <form id="frmLogin" novalidate>
            <div class="custom-floating" data-label="Usuario">
                <input type="text" id="txtUsuario" placeholder="" autocomplete="off">
            </div>
            <div class="custom-floating" data-label="Contraseña">
                <input type="password" id="txtContrasena" placeholder="" autocomplete="off">
                <span class="toggle-pass" id="togglePass">
                    <i class="fa fa-eye fa-sm"></i>
                </span>
            </div>
            <button type="submit" id="btnLogin">
                <span id="btnText">Ingresar</span>
                <span id="btnSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
            </button>
        </form>

        <!-- Licencia -->
        <small class="d-block text-center mt-2 d-none" id="licInfo"></small>
        <a href="#" class="d-block text-center mt-1 d-none" id="lnkLicencia"><small>Tengo una clave de licencia</small></a>
        <!-- Multicaja: caja secundaria que usa la base de datos de otra PC -->
        <a href="conectar_servidor.php" class="d-block text-center mt-1" id="lnkServidor"><small>¿Caja secundaria? Conectar con el servidor</small></a>
        <div id="licBox" class="d-none mt-3">
            <div id="licMsg"></div>
            <form id="frmLic" novalidate>
                <div class="custom-floating" data-label="Clave de licencia">
                    <input type="password" id="txtLicencia" placeholder="" autocomplete="off">
                </div>
                <button type="submit" id="btnActivar" class="btn btn-outline-secondary w-100 mt-2">Activar licencia</button>
            </form>
        </div>

        <span class="forgot-link">SMARTVENTA POS L&G v.1.0</span>

    </div>

    <script src="src/assets/jquery/jquery-3.6.0.js"></script>
    <script src="src/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        $('#togglePass').on('click', function() {
            const inp = $('#txtContrasena');
            const show = inp.attr('type') === 'password';
            inp.attr('type', show ? 'text' : 'password');
            $(this).find('i').toggleClass('fa-eye fa-eye-slash');
        });

        $('#frmLogin').on('submit', function(e) {
            e.preventDefault();
            const usuario = $('#txtUsuario').val().trim();
            const contrasena = $('#txtContrasena').val().trim();

            $('#alertBox').html('');
            $('#txtUsuario, #txtContrasena').removeClass('is-invalid');

            if (!usuario) {
                $('#txtUsuario').addClass('is-invalid');
                return;
            }
            if (!contrasena) {
                $('#txtContrasena').addClass('is-invalid');
                return;
            }

            $('#btnText').text('Verificando…');
            $('#btnSpinner').removeClass('d-none');
            $('#btnLogin').prop('disabled', true);

            // ── Reemplazar con AJAX ──
            $.ajax({
                url: 'controllers/AuthController.php',
                type: 'POST', // antes: 'GET'
                dataType: 'json',
                data: {
                    action: 'auth',
                    usuario: usuario,
                    contrasena: contrasena // (sin .trim(), ver abajo)
                },
                success: function(res) {
                    if (res.ok) {
                        //limpiar campos

                        $('#txtUsuario').val('');
                        $('#txtContrasena').val('');
                        window.location.href = 'index.php';
                    } else {
                        $('#alertBox').html(`
                <div class="alert d-flex align-items-center gap-2">
                    <i class="fas fa-circle-exclamation"></i>
                    ${res.msg}
                </div>`);
                        $('#btnText').text('Ingresar');
                        $('#btnSpinner').addClass('d-none');
                        $('#btnLogin').prop('disabled', false);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("Error al autenticar:", error);
                    // Si la base de datos no responde (p. ej. caja secundaria sin configurar), se indica cómo resolverlo
                    const sinBD = (xhr.responseText || '').indexOf('Error de conexión') !== -1;
                    $('#alertBox').html(`
            <div class="alert d-flex align-items-center gap-2">
                <i class="fas fa-circle-exclamation"></i>
                <span>${sinBD ? 'No se pudo conectar con la base de datos. Si esta PC es una caja secundaria, <a href="conectar_servidor.php">configure el servidor</a>.' : 'Error de conexión, intenta de nuevo.'}</span>
            </div>`);
                    $('#btnText').text('Ingresar');
                    $('#btnSpinner').addClass('d-none');
                    $('#btnLogin').prop('disabled', false);
                }
            });
        });

        // ── Licencia: 7 días de prueba y activación con clave ──
        function licAlerta(msg) {
            $('#licMsg').html(`
                <div class="alert d-flex align-items-center gap-2">
                    <i class="fas fa-circle-exclamation"></i>
                    ${$('<div>').text(msg).html()}
                </div>`);
        }

        function aplicarLicencia(l) {
            if (!l.permitido) {
                // servicio suspendido: no se puede iniciar sesión hasta activar
                $('#frmLogin input, #frmLogin button').prop('disabled', true);
                $('#licInfo, #lnkLicencia').addClass('d-none');
                $('#licBox').removeClass('d-none');
                licAlerta(l.mensaje);
            } else if (l.estado === 'Prueba') {
                $('#licInfo').text(l.mensaje).removeClass('d-none');
                $('#lnkLicencia').removeClass('d-none');
            }
        }

        $.getJSON('controllers/LicenciaController.php', {
            action: 'estado'
        }, function(r) {
            if (r.success) aplicarLicencia(r.licencia);
        });

        $('#lnkLicencia').on('click', function(e) {
            e.preventDefault();
            $('#licBox').toggleClass('d-none');
            $('#txtLicencia').trigger('focus');
        });

        $('#frmLic').on('submit', function(e) {
            e.preventDefault();
            const clave = $('#txtLicencia').val().trim();
            $('#licMsg').html('');
            if (!clave) return licAlerta('Escriba la clave de licencia.');
            $('#btnActivar').prop('disabled', true).text('Verificando…');
            $.ajax({
                url: 'controllers/LicenciaController.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'activar',
                    clave: clave
                },
                success: function(r) {
                    if (r.success) {
                        $('#txtLicencia').val('');
                        $('#licMsg').html('<div class="alert d-flex align-items-center gap-2"><i class="fas fa-circle-check"></i> Licencia activada correctamente.</div>');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        licAlerta(r.error || 'No se pudo activar la licencia.');
                        $('#btnActivar').prop('disabled', false).text('Activar licencia');
                    }
                },
                error: function() {
                    licAlerta('Error de conexión, intenta de nuevo.');
                    $('#btnActivar').prop('disabled', false).text('Activar licencia');
                }
            });
        });

        history.pushState(null, null, location.href);
        window.onpopstate = function() {
            history.go(1);
        };
    </script>
</body>

</html>