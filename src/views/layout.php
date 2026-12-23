<?php
// Zona horaria de Honduras: la fecha/hora/día del modal de apertura salen de date()
date_default_timezone_set('America/Tegucigalpa');
$currentRoute = $currentRoute ?? 'dashboard';

include_once __DIR__ . '/../components/items_menu.php';
include_once __DIR__ . '/../components/header.php';

?>

<body data-route="<?= e($currentRoute) ?>">

    <!-- ══════════════════════════════════ SIDEBAR ══════════════════════════════ -->
    <aside class="sidebar" id="sidebar">

        <div class="sidebar-header">
            <div class="brand">
                <div class="brand-icon"><img src="src/assets/images/logo.png" alt="" height="30" width="30"></div>
                <div class="brand-text">
                    <strong>SMARTVENTA L&G</strong>
                    <small id="negocio">Sistema POS</small>
                </div>
            </div>
        </div>

        <!-- OJO: antes era <nav>. Materialize le da estilos globales a <nav>
             (fondo rosado, altura 56px, li flotantes) y rompía el sidebar. -->
        <div class="sidebar-nav" role="navigation">
            <?php foreach ($menuOrganizado as $nombreSeccion => $items): ?>

                <span class="nav-section-label"><?= $nombreSeccion ?></span>
                <ul>
                    <?php foreach ($items as $item): ?>
                        <li>
                            <?php if (!empty($item['dropdown'])): ?>

                                <?php
                                $dpActive = isDropdownActive($item, $currentRoute);
                                $dpOpen   = isSubmenuOpen($item, $currentRoute);
                                ?>
                                <a href="#"
                                    class="nav-link waves-effect <?= $dpActive ?> <?= $dpOpen ?>"
                                    data-dropdown="<?= e($item['route']) ?>">
                                    <i class="<?= e($item['icon']) ?>"></i>
                                    <span class="nav-label"><?= e($item['label']) ?></span>
                                    <i class="fas fa-chevron-right nav-arrow"></i>
                                </a>

                                <ul class="nav-submenu <?= $dpOpen ?>" id="sub-<?= e($item['route']) ?>">
                                    <?php foreach ($item['children'] as $child): ?>
                                        <li>
                                            <a href="#"
                                                class="nav-sublink waves-effect <?= isChildActive($child['route'], $currentRoute) ?>"
                                                data-route="<?= e($child['route']) ?>">
                                                <?= e($child['label']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                            <?php else: ?>

                                <a href="#"
                                    class="nav-link waves-effect <?= activeRoute($item['route'], $currentRoute) ?>"
                                    data-route="<?= e($item['route']) ?>">
                                    <i class="<?= e($item['icon']) ?>"></i>
                                    <span class="nav-label"><?= e($item['label']) ?></span>
                                </a>

                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($nombreSeccion !== $lastSectionKey): ?>
                    <div class="section-divider"></div>
                <?php endif; ?>

            <?php endforeach; ?>
        </div>

        <div class="sidebar-footer">
            <div class="user-card">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['usuario'] ?? 'U', 0, 1)) ?>
                </div>
                <div class="user-info">
                    <strong><?= e($_SESSION['usuario'] ?? 'Usuario') ?></strong>
                    <small><?= e($_SESSION['rol'] ?? '') ?></small>
                </div>
            </div>
            <a href="/logout.php" class="logout-btn waves-effect waves-red">
                <i class="fas fa-sign-out-alt"></i>
                <span class="nav-label">Cerrar Sesión</span>
            </a>
        </div>
    </aside>

    <!-- ════════════════════════════════ WRAPPER ════════════════════════════════ -->
    <div class="main-wrapper" id="mainWrapper">

        <!-- TOPBAR -->
        <?php include_once __DIR__ . '/../components/navbar.php'; ?>

        <!-- CONTENIDO SPA -->
        <main class="page-content" id="page-content">
            <div class="spa-loader">
                <div class="loader-ring"></div>
                <p>Cargando módulo…</p>
            </div>
        </main>

    </div>

    <!-- ═══════════════════════ Modal apertura de caja (Materialize) ═══════════════════════
         Estructura Materialize: .modal > .modal-content + .modal-footer
         "Static" (no se cierra con clic afuera ni ESC) se configura en JS: dismissible:false -->
    <div id="modalAbrirCaja" class="modal modal-caja">
        <div class="modal-content">
            <h5 class="modal-title">
                <i class="fas fa-cash-register"></i> Apertura de Caja
            </h5>

            <form id="formAbrirCaja" onsubmit="return false;">
                <table class="caja-info">
                    <tr>
                        <td><strong>Usuario:</strong></td>
                        <td><?= e($_SESSION['usuario'] ?? 'Desconocido') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Fecha y hora:</strong></td>
                        <td><?= date('Y-m-d H:i:s') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Día:</strong></td>
                        <td>
                            <?php
                            $dias = [
                                'Sunday'    => 'Domingo',
                                'Monday'    => 'Lunes',
                                'Tuesday'   => 'Martes',
                                'Wednesday' => 'Miércoles',
                                'Thursday'  => 'Jueves',
                                'Friday'    => 'Viernes',
                                'Saturday'  => 'Sábado'
                            ];
                            echo $dias[date('l')];
                            ?>
                        </td>
                    </tr>
                </table>

                <!-- input-field = label flotante de Materialize (reemplaza mb-3 + form-label + form-control) -->
                <div class="input-field">
                    <input type="number" step="0.01" min="0" id="montoInicial" class="validate" required>
                    <label for="montoInicial">Monto inicial</label>
                </div>

                <div id="alertAbrirCaja" class="alert-box alert-danger" style="display:none;"></div>
            </form>
        </div>

        <div class="modal-footer">
            <a href="../../logout.php" class="btn-flat waves-effect">
                <i class="fas fa-sign-out-alt"></i> Cancelar
            </a>
            <button type="button" class="btn waves-effect waves-light" id="btnAbrirCaja">
                <i class="fas fa-cash-register"></i> Abrir Caja
            </button>
        </div>
    </div>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <?php include_once __DIR__ . '/../components/footer.php'; ?>
    <script>
        (function() {
            const API = '/controllers/CajaController.php';
            const elModal = document.getElementById('modalAbrirCaja');
            const modalCaja = M.Modal.init(elModal, {
                dismissible: false // "static": no se cierra con clic afuera ni con ESC
            });
            // Un <input type="number"> descarta la coma en silencio ("450,50" quedaría como 45050).
            // Por eso el monto se captura como texto y se valida aquí.
            $('#montoInicial', elModal).attr({
                type: 'text',
                inputmode: 'decimal',
                autocomplete: 'off',
                maxlength: 14
            });
            const $chip = $('#statusCaja');
            const $btnCerrarCaja = $('#btnCerrarCaja'); // el botón "Cerrar Caja" de la barra superior

            // Acepta 500, 500.5, 500.50 y 1,500.50 (coma solo como separador de miles).
            // Devuelve null si el formato es dudoso (por ejemplo 450,50) para no abrir con un monto equivocado.
            function leerMonto(txt) {
                txt = String(txt || '').trim().replace(/^L\s*/i, '');
                if (/^\d+(\.\d{1,2})?$/.test(txt)) return parseFloat(txt);
                if (/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/.test(txt)) return parseFloat(txt.replace(/,/g, ''));
                return null;
            }

            function pintarChip(abierta, caja) {
                $chip.text(abierta ? 'CAJA ABIERTA' : 'CAJA CERRADA')
                    .attr('title', abierta ? 'Turno ' + caja.Turno + ' · desde ' + String(caja.FechaApertura).substring(11, 16) : '')
                    .toggleClass('chip-open', abierta)
                    .toggleClass('chip-closed', !abierta);
                $btnCerrarCaja.toggle(abierta);
            }

            function pedirApertura(turnos, sugerido) {
                // Si el modal YA está abierto no se toca lo que la persona está escribiendo
                if (modalCaja.isOpen) return;

                const $t = $('#turnoCaja', elModal);
                if ($t.length) {
                    $t.html(turnos.map(t => `<option value="${t.IdTurno}">${$('<i>').text(t.Nombre).html()}</option>`).join(''))
                        .val(sugerido);
                }
                $('#alertAbrirCaja').hide();
                $('#montoInicial', elModal).val('');
                M.updateTextFields();
                modalCaja.open();
            }

            // Consulta el estado y actúa. Devuelve la promesa por si otra pantalla quiere esperar.
            window.getStatusCaja = function() {
                return $.ajax({
                    url: API,
                    method: 'GET',
                    dataType: 'json',
                    cache: false, // que el navegador nunca reutilice una respuesta vieja del estado
                    data: {
                        action: 'estado'
                    }
                }).fail(function(xhr) {
                    // Antes un fallo aquí no mostraba nada y el modal simplemente no salía.
                    if (xhr.status === 401) return; // el manejador global ya manda al login
                    console.error('No se pudo consultar el estado de la caja:', xhr.status, xhr.responseText);
                    // Si el servidor respondió 200 pero no es JSON, se muestra el inicio de lo que devolvió
                    const vista = String(xhr.responseText || '').replace(/\s+/g, ' ').trim().substring(0, 140);
                    M.toast({
                        html: 'No se pudo consultar la caja (HTTP ' + xhr.status + '). ' +
                            (xhr.status === 200 ? 'La respuesta no es JSON válido: «' + $('<i>').text(vista || '(vacía)').html() + '»' :
                                'Revise la ruta ' + API + ' y la consola.'),
                        classes: 'toast-dark',
                        displayLength: 15000
                    });
                }).done(function(r) {
                    if (!r.success) return;
                    // Un CajaController viejo responde {success, data:{Estado}} y no trae "abierta":
                    // sin este aviso el modal se volvería a abrir una y otra vez sin explicación.
                    if (typeof r.abierta === 'undefined') {
                        console.error('CajaController.php responde en formato antiguo:', r);
                        M.toast({
                            html: 'CajaController.php no es la versión nueva (falta "abierta" en la acción estado).',
                            classes: 'toast-dark',
                            displayLength: 8000
                        });
                        return;
                    }
                    // Roles sin caja (p. ej. Administrador): no se muestra el modal de apertura
                    if (r.requiereCaja === false) {
                        $chip.text('SIN CAJA').attr('title', 'Este usuario no trabaja con caja').removeClass('chip-open chip-closed');
                        $btnCerrarCaja.hide();
                        if (modalCaja.isOpen) modalCaja.close();
                        return;
                    }
                    pintarChip(r.abierta, r.caja);
                    if (r.abierta) {
                        if (modalCaja.isOpen) modalCaja.close();
                    } else {
                        pedirApertura(r.turnos || [], r.turnoSugerido);
                    }
                });
            };

            $('#btnAbrirCaja').on('click', function() {
                // Se lee el campo DENTRO del modal (por si el id estuviera repetido en otra parte de la página)
                const campo = $('#montoInicial', elModal)[0];
                const monto = leerMonto(campo ? campo.value : '');
                if (monto === null) {
                    $('#alertAbrirCaja').text('Monto no válido. Use punto para los centavos, por ejemplo 500.00 (sin comas para los decimales).').show();
                    return;
                }
                const $b = $(this).prop('disabled', true);
                $.ajax({
                    url: API,
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'abrir',
                        monto: monto.toFixed(2),
                        idTurno: $('#turnoCaja', elModal).val() || ''
                    },
                    success: function(r) {
                        if (r.success) {
                            modalCaja.close();
                            // La caja YA se creó. Se confirma con el estado; si no la detecta, se explica
                            // en el modal en vez de pedir la apertura otra vez sin decir por qué.
                            getStatusCaja().done(function(e) {
                                if (e.success && e.abierta === false) {
                                    $('#alertAbrirCaja').text('La caja #' + r.IdCaja + ' se creó, pero el sistema no la detecta como abierta. ' +
                                        'Revise que CajaController.php sea la versión nueva y que sea el mismo usuario de la sesión.').show();
                                }
                            });
                            $(document).trigger('caja:cambio'); // las pantallas abiertas se refrescan
                        } else {
                            $('#alertAbrirCaja').text(r.error || 'Error al abrir caja').show();
                        }
                    },
                    error: function(xhr) {
                        $('#alertAbrirCaja').text((xhr.responseJSON && xhr.responseJSON.error) || 'Error de conexión').show();
                    },
                    complete: function() {
                        $b.prop('disabled', false);
                    }
                });
            });

            $('#montoInicial', elModal).on('keydown', function(e) {
                if (e.key === 'Enter') $('#btnAbrirCaja').trigger('click');
            });

            // Cualquier pantalla (caja.html al cerrar, ventas, etc.) puede avisar que la caja cambió
            $(document).on('caja:cambio', function() {
                getStatusCaja();
            });

            // Sesión vencida: cualquier petición que devuelva 401 manda al login
            $(document).ajaxError(function(_e, xhr) {
                if (xhr.status === 401) window.location.href = '/login.php';
            });

            getStatusCaja();
        })();
    </script>
</body>

</html>