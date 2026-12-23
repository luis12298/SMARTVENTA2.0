<style>
    .cf-logo {
        max-width: 180px;
        max-height: 110px;
        border: 1px dashed #bbb;
        border-radius: 6px;
        padding: 6px;
        background: #fafafa;
    }

    .cf-logo-vacio {
        width: 180px;
        height: 110px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #9e9e9e;
        border: 1px dashed #bbb;
        border-radius: 6px;
    }
</style>

<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-gear me-2"></i>Configuración</h3>
                <button type="button" class="btn" id="btnGuardar"><i class="bi bi-save me-1"></i>Guardar cambios</button>
            </div>
            <div class="card-content">
                <div class="alert-box alert-danger d-none" id="cfError"></div>

                <h5>Datos del negocio</h5>
                <div class="row mb-0">
                    <div class="input-field col s12 m6">
                        <input type="text" id="cfNombre" maxlength="100" autocomplete="off">
                        <label for="cfNombre">Nombre del negocio *</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="text" id="cfRTN" maxlength="20" autocomplete="off">
                        <label for="cfRTN">RTN</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="text" id="cfTelefono" maxlength="50" autocomplete="off">
                        <label for="cfTelefono">Teléfono</label>
                    </div>
                </div>
                <div class="row mb-0">
                    <div class="input-field col s12 m8">
                        <input type="text" id="cfDireccion" maxlength="255" autocomplete="off">
                        <label for="cfDireccion">Dirección</label>
                    </div>
                    <div class="input-field col s12 m4">
                        <input type="email" id="cfCorreo" maxlength="100" autocomplete="off">
                        <label for="cfCorreo">Correo</label>
                    </div>
                </div>
                <div class="row">
                    <div class="col s12">
                        <label class="d-block mb-1">Logo (PNG, JPG, GIF o WEBP, máximo 1 MB)</label>
                        <div class="d-flex align-items-center" style="gap:16px;flex-wrap:wrap">
                            <img id="cfLogoImg" class="cf-logo d-none" alt="Logo">
                            <div id="cfLogoVacio" class="cf-logo-vacio">Sin logo</div>
                            <div>
                                <input type="file" id="cfLogoFile" accept="image/png,image/jpeg,image/gif,image/webp">
                                <p class="mb-0 mt-1"><label><input type="checkbox" id="cfQuitarLogo"><span>Quitar el logo actual</span></label></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-content">
                <h5>Pantalla de ventas</h5>
                <p><label><input type="checkbox" id="cfPantalla2"><span>Usar Pantalla 2 de ventas (mosaicos con imagen a la izquierda y carrito a la derecha)</span></label></p>
                <p class="form-hint">Al guardar, el módulo Ventas se abrirá con el diseño de mosaicos. Desmárquela para volver a la pantalla clásica. Se aplica al recargar el sistema.</p>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-content">
                <h5>Impuesto e impresión</h5>
                <div class="row mb-0">
                    <div class="input-field col s12 m3">
                        <input type="number" id="cfISV" min="0" max="100" step="0.01">
                        <label for="cfISV">ISV (%) *</label>
                    </div>
                    <div class="input-field col s12 m4">
                        <input type="text" id="cfImpresora" maxlength="100" autocomplete="off">
                        <label for="cfImpresora">Impresora (nombre)</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="text" id="cfPuerto" maxlength="50" autocomplete="off">
                        <label for="cfPuerto">Puerto (USB, COM1, IP...)</label>
                    </div>
                    <div class="col s12 m2">
                        <p><label><input type="checkbox" id="cfCajon"><span>Abrir cajón</span></label></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-content">
                <h5>Facturación autorizada (SAR)</h5>
                <div class="row mb-0">
                    <div class="input-field col s12 m6">
                        <input type="text" id="cfCAI" maxlength="50" autocomplete="off">
                        <label for="cfCAI">CAI</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="text" id="cfPrefijoFactura" maxlength="20" autocomplete="off" placeholder="000-001-01-">
                        <label for="cfPrefijoFactura" class="active">Prefijo de factura</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="date" id="cfLimite">
                        <label for="cfLimite" class="active">Fecha límite de emisión</label>
                    </div>
                </div>
                <div class="row mb-0">
                    <div class="input-field col s12 m4">
                        <input type="number" id="cfRangoIni" min="1" step="1">
                        <label for="cfRangoIni">Rango inicial</label>
                    </div>
                    <div class="input-field col s12 m4">
                        <input type="number" id="cfRangoFin" min="1" step="1">
                        <label for="cfRangoFin">Rango final</label>
                    </div>
                    <div class="input-field col s12 m4">
                        <input type="number" id="cfSigNum" min="1" step="1">
                        <label for="cfSigNum">Siguiente número de factura *</label>
                    </div>
                </div>
                <div class="alert-box alert-warning" id="cfAvisoRango">
                    Cambie el siguiente número solo al recibir un nuevo rango del SAR. Un número que ya se usó será rechazado al facturar.
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-content">
                <h5>Notas de crédito y cotizaciones</h5>
                <div class="row mb-0">
                    <div class="input-field col s12 m3">
                        <input type="text" id="cfPrefNC" maxlength="20" autocomplete="off">
                        <label for="cfPrefNC">Prefijo de nota de crédito</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="number" id="cfSigNC" min="1" step="1">
                        <label for="cfSigNC">Siguiente nota de crédito *</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="text" id="cfPrefCot" maxlength="20" autocomplete="off">
                        <label for="cfPrefCot">Prefijo de cotización *</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="number" id="cfSigCot" min="1" step="1">
                        <label for="cfSigCot">Siguiente cotización *</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ConfiguracionController.php';
        const $ = window.jQuery;
        const el = id => document.getElementById(id);
        const toast = msg => M.toast({
            html: String(msg).replace(/[&<>]/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;'
            } [c])),
            classes: 'toast-dark',
            displayLength: 3500
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        let guardando = false;

        const campos = {
            Nombre: 'cfNombre',
            RTN: 'cfRTN',
            Telefono: 'cfTelefono',
            Direccion: 'cfDireccion',
            Correo: 'cfCorreo',
            PorcentajeISV: 'cfISV',
            Impresora: 'cfImpresora',
            Puerto: 'cfPuerto',
            CAI: 'cfCAI',
            PrefijoFactura: 'cfPrefijoFactura',
            FechaLimiteEmision: 'cfLimite',
            RangoInicial: 'cfRangoIni',
            RangoFinal: 'cfRangoFin',
            SiguienteNumero: 'cfSigNum',
            PrefijoNotaCredito: 'cfPrefNC',
            SiguienteNotaCredito: 'cfSigNC',
            PrefijoCotizacion: 'cfPrefCot',
            SiguienteCotizacion: 'cfSigCot'
        };

        function mostrarLogo(src) {
            el('cfLogoImg').classList.toggle('d-none', !src);
            el('cfLogoVacio').classList.toggle('d-none', !!src);
            if (src) el('cfLogoImg').src = src;
        }

        function pintar(d) {
            Object.entries(campos).forEach(([k, id]) => {
                el(id).value = d[k] ?? '';
            });
            el('cfCajon').checked = parseInt(d.OpenCashDrawer) === 1;
            el('cfPantalla2').checked = parseInt(d.PantallaVentas2) === 1;
            el('cfQuitarLogo').checked = false;
            el('cfLogoFile').value = '';
            mostrarLogo(d.Logo);
            M.updateTextFields();
        }

        function cargar() {
            $.getJSON(API, {
                    action: 'obtener'
                })
                .done(r => r.success ? pintar(r.data) : mostrarError(r.error))
                .fail(xhr => mostrarError(errorDe(xhr, 'No se pudo cargar la configuración.')));
        }

        function mostrarError(msg) {
            const b = el('cfError');
            b.textContent = msg || '';
            b.classList.toggle('d-none', !msg);
            if (msg) b.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }

        el('cfLogoFile').addEventListener('change', e => {
            const f = e.target.files[0];
            if (!f) return;
            if (f.size > 1048576) {
                toast('El logo no puede pesar más de 1 MB.');
                e.target.value = '';
                return;
            }
            el('cfQuitarLogo').checked = false;
            mostrarLogo(URL.createObjectURL(f));
        });
        el('cfQuitarLogo').addEventListener('change', e => {
            if (e.target.checked) {
                el('cfLogoFile').value = '';
                mostrarLogo(null);
            }
        });

        el('btnGuardar').addEventListener('click', () => {
            if (guardando) return;
            mostrarError('');
            const fd = new FormData();
            fd.append('action', 'guardar');
            Object.entries(campos).forEach(([k, id]) => fd.append(k, el(id).value.trim()));
            fd.append('OpenCashDrawer', el('cfCajon').checked ? '1' : '0');
            fd.append('PantallaVentas2', el('cfPantalla2').checked ? '1' : '0');
            fd.append('quitarLogo', el('cfQuitarLogo').checked ? '1' : '0');
            if (el('cfLogoFile').files[0]) fd.append('logo', el('cfLogoFile').files[0]);
            guardando = true;
            el('btnGuardar').disabled = true;
            $.ajax({
                    url: API,
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json'
                })
                .done(r => {
                    if (!r.success) {
                        mostrarError(r.error || 'No se pudo guardar la configuración.');
                        return;
                    }
                    pintar(r.data);
                    toast('Configuración guardada');
                })
                .fail(xhr => mostrarError(errorDe(xhr, 'No se pudo guardar la configuración.')))
                .always(() => {
                    guardando = false;
                    el('btnGuardar').disabled = false;
                });
        });

        cargar();
    };
</script>