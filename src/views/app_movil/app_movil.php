<style>
    .am-url { font-family: ui-monospace, Consolas, monospace; }
    .am-token {
        font-family: ui-monospace, Consolas, monospace;
        font-size: 12px;
        word-break: break-all;
        background: #f5f5f5;
        border: 1px dashed #bbb;
        border-radius: 6px;
        padding: 10px 12px;
        margin: 8px 0;
    }
    .am-qr { display: flex; justify-content: center; margin: 10px 0; }
    .am-qr svg { width: 220px; height: 220px; }
    .am-perm .chip { margin-right: 4px; }
    #tbDisp tr.revocado td { color: #9e9e9e; }
    .am-sw { display: flex; align-items: center; gap: 12px; }
</style>

<div class="row">
    <div class="col s12">

        <!-- Estado general -->
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-phone me-2"></i>App móvil</h3>
                <div class="am-sw">
                    <div class="switch">
                        <label>
                            Desactivada
                            <input type="checkbox" id="chkHabilitada">
                            <span class="lever"></span>
                            Activada
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-content">
                <div class="alert-box alert-warning d-none" id="avisoApagada">
                    La app está <strong>desactivada</strong>: ningún celular puede conectarse, aunque tenga un dispositivo autorizado.
                </div>
                <p class="text-sm text-muted mb-0">
                    Desde la app, cada celular autorizado puede consultar el inventario y, si usted se lo permite, registrar compras
                    y ajustar existencias. Todo queda a nombre del usuario que elija para ese celular y en la bitácora de abajo.
                </p>
            </div>
        </div>

        <!-- Conexión -->
        <div class="card card-top-primary">
            <div class="card-header">
                <h3 class="card-header-title"><i class="bi bi-wifi me-2"></i>Conexión</h3>
            </div>
            <div class="card-content">
                <div class="input-field">
                    <input type="text" id="txtServidor" class="am-url" autocomplete="off">
                    <label for="txtServidor" class="active">Dirección que usará el celular</label>
                </div>
                <div class="alert-box alert-warning d-none" id="avisoLocalhost">
                    Esta dirección usa <strong>localhost</strong>: el celular no puede llegar así. Escriba la IP de este equipo en su red
                    (por ejemplo <span class="am-url">http://192.168.1.10/...</span>). El celular debe estar en el mismo Wi-Fi.
                </div>
                <div class="alert-box alert-danger d-none" id="avisoRed">
                    <strong>El celular no podrá conectarse:</strong> el servidor de este sistema solo atiende dentro de esta PC
                    (está arrancado en <span class="am-url">localhost / 127.0.0.1</span>) y no se pudo abrir un acceso aparte para el celular.
                    Revise que exista <span class="am-url">api_publica.php</span> en la carpeta raíz del sistema, o arranque el servidor
                    escuchando en la red (<span class="am-url">0.0.0.0</span>).
                    <div id="txtMotivoRed" class="am-url mt-1" style="word-break:break-all"></div>
                </div>
                <div class="alert-box alert-success d-none" id="avisoRedOk">
                    <span id="txtRedOk">El servidor es visible en la red de este equipo.</span> Si el celular aún no conecta, revise que el Firewall de Windows
                    permita <span class="am-url">php.exe</span> en redes privadas y que el celular esté en el mismo Wi-Fi.
                </div>
                <div id="boxFirewall" class="d-none mb-1">
                    <strong>Permitir la conexión en el Firewall de Windows (una sola vez)</strong>
                    <p class="form-hint" style="margin:4px 0 6px">
                        Abra <strong>CMD como administrador</strong> (menú Inicio → escriba <span class="am-url">cmd</span> → clic derecho →
                        "Ejecutar como administrador"), pegue este comando y pulse Enter. Abre el puerto TCP del servidor para el celular.
                    </p>
                    <div class="am-token" id="txtFirewall" style="margin:0 0 6px"></div>
                    <button type="button" class="btn-flat btn-sm btn-outline waves-effect" id="btnCopiarFw"><i class="bi bi-clipboard"></i> Copiar comando</button>
                    <p class="form-hint" style="margin:8px 0 0">
                        Para comprobar desde el celular, abra en Chrome:
                        <span class="am-url" id="txtPing"></span>
                        Si muestra <span class="am-url">Falta el token del dispositivo</span>, la conexión ya funciona.
                    </p>
                </div>
                <div id="boxPuente" class="d-none mb-1">
                    <strong>Publicar el sistema para el celular (puente de Windows)</strong>
                    <p class="form-hint" style="margin:4px 0 6px">
                        El sistema solo atiende dentro de esta PC. Abra <strong>CMD como administrador</strong>, pegue estas dos líneas y
                        pulse Enter. Luego recargue esta pantalla. Si cierra y vuelve a abrir el sistema, su puerto cambia: repita el comando.
                    </p>
                    <div class="am-token" id="txtPuente" style="margin:0 0 6px;white-space:pre-wrap"></div>
                    <button type="button" class="btn-flat btn-sm btn-outline waves-effect" id="btnCopiarPuente"><i class="bi bi-clipboard"></i> Copiar comandos</button>
                </div>
                <div id="boxIps" class="d-none mb-1">
                    <span class="text-sm text-muted">IP de este equipo (elija la de su Wi-Fi, normalmente empieza con 192.168):</span>
                    <div id="listaIps" class="mt-1"></div>
                </div>
                <p class="form-hint">Esta es la dirección que se escribe en la app del celular. Si cambia, escríbala de nuevo en la app. Para ver la IP correcta de la PC: <span class="am-url">ipconfig</span> en CMD, línea "Dirección IPv4" del adaptador Wi-Fi o Ethernet (ignore los "vEthernet", WSL o VPN).</p>
            </div>
        </div>

        <!-- Dispositivos -->
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-phone-vibrate me-2"></i>Dispositivos autorizados</h3>
                <button type="button" class="btn-small waves-effect waves-light" id="btnNuevo"><i class="bi bi-plus-circle"></i> Nuevo dispositivo</button>
            </div>
            <div class="card-content">
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm">
                        <thead class="thead-primary">
                            <tr>
                                <th>Dispositivo</th>
                                <th>Opera como</th>
                                <th>Permisos</th>
                                <th>Último acceso</th>
                                <th class="text-end">Operaciones</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbDisp"></tbody>
                    </table>
                </div>
                <label class="mt-1">
                    <input type="checkbox" id="chkRevocados">
                    <span>Mostrar dispositivos revocados</span>
                </label>
            </div>
        </div>

        <!-- Bitácora -->
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-journal-text me-2"></i>Bitácora de la app</h3>
                <div style="min-width:240px">
                    <div class="select-field">
                        <select id="cmbBitacora" class="browser-default"></select>
                    </div>
                </div>
            </div>
            <div class="card-content">
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm">
                        <thead class="thead-primary">
                            <tr>
                                <th>Fecha</th>
                                <th>Dispositivo</th>
                                <th>Acción</th>
                                <th>Detalle</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody id="tbBitacora"></tbody>
                    </table>
                </div>
                <p class="form-hint">Se muestran las últimas 200 operaciones de escritura (compras y ajustes).</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal: nuevo / editar dispositivo -->
<div id="devModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title" id="devTitulo">Nuevo dispositivo</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="alert-box alert-danger d-none" id="devError"></div>
        <input type="hidden" id="devId">
        <div class="input-field">
            <input type="text" id="devNombre" maxlength="80" autocomplete="off">
            <label for="devNombre">Nombre del dispositivo *</label>
        </div>
        <div class="select-field mb-2">
            <label for="devUsuario">Las operaciones quedan a nombre de *</label>
            <select id="devUsuario" class="browser-default"></select>
        </div>
        <p class="mb-0">
            <label><input type="checkbox" checked disabled><span>Consultar inventario, productos y compras</span></label>
        </p>
        <p class="mb-0">
            <label><input type="checkbox" id="devComprar"><span>Registrar compras</span></label>
        </p>
        <p class="mb-0">
            <label><input type="checkbox" id="devAjustar"><span>Ajustar existencias (conteo físico)</span></label>
        </p>
        <p class="mb-0">
            <label><input type="checkbox" id="devReportes"><span>Ver reportes de inventario y ventas</span></label>
        </p>
        <p class="form-hint">Las compras hechas desde la app no descuentan dinero de caja: las de contado quedan registradas y las de crédito pasan a Cuentas por pagar.</p>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnGuardarDev">Guardar</button>
    </div>
</div>

<!-- Modal: token + QR (se ve UNA sola vez) -->
<div id="tokModal" class="modal modal-md">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-qr-code"></i> Conectar <span id="tokNombre"></span></h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="alert-box alert-warning">
            <strong>Guarde esto ahora.</strong> El token se muestra una sola vez y no se puede volver a ver. Si se pierde, use "Nuevo token".
        </div>
        <div class="alert-box alert-danger d-none" id="tokLocalhost">
            La dirección usa <strong>localhost</strong>; el celular no podrá conectarse. Corríjala aquí abajo.
        </div>
        <div class="am-qr" id="tokQR"></div>
        <p class="text-center text-sm text-muted">Escanee este código desde la app del celular, o escriba/copie los datos a mano.</p>
        <div class="input-field">
            <input type="text" id="tokServidor" class="am-url" autocomplete="off">
            <label for="tokServidor" class="active">Dirección del servidor</label>
        </div>
        <div class="text-sm text-muted">Token</div>
        <div class="am-token" id="tokValor"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect" id="btnCopiarUrl"><i class="bi bi-clipboard"></i> Copiar dirección</button>
        <button type="button" class="btn-flat waves-effect" id="btnCopiarToken"><i class="bi bi-clipboard"></i> Copiar token</button>
        <button type="button" class="btn waves-effect waves-light modal-close">Listo, ya lo guardé</button>
    </div>
</div>

<!-- Modal: revocar -->
<div id="revModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Revocar dispositivo</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <p>El celular <strong id="revNombre"></strong> dejará de conectarse de inmediato. No se puede deshacer (para volver a usarlo, cree un dispositivo nuevo).</p>
        <div class="alert-box alert-danger d-none" id="revError"></div>
        <input type="hidden" id="revId">
        <div class="input-field">
            <input type="text" id="revMotivo" maxlength="250" autocomplete="off">
            <label for="revMotivo">Motivo *</label>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn red darken-1 waves-effect waves-light" id="btnRevocar">Revocar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/AppMovilController.php';
        const API_APP = '../../controllers/ApiController.php';

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const fecha = s => s ? String(s).substring(0, 10).split('-').reverse().join('/') : '—';
        const fechaHora = s => s ? fecha(s) + ' ' + String(s).substring(11, 16) : 'Nunca';
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3500
        });
        const $ = window.jQuery;

        let dispositivos = [];
        let usuarios = [];
        let ipLocal = '';
        let ips = [];
        let guardando = false;
        let tokenActual = '';

        const devModal = M.Modal.init(document.getElementById('devModal'), {
            onOpenEnd: () => document.getElementById('devNombre').focus()
        });
        const tokModal = M.Modal.init(document.getElementById('tokModal'), {
            dismissible: false, // no se cierra por accidente: el token no se vuelve a mostrar
            onCloseEnd: () => { // el token no se queda en la pantalla
                tokenActual = '';
                document.getElementById('tokValor').textContent = '';
                document.getElementById('tokQR').innerHTML = '';
                cargar();
            }
        });
        const revModal = M.Modal.init(document.getElementById('revModal'), {
            onOpenEnd: () => document.getElementById('revMotivo').focus()
        });

        /* ---------------- código QR (archivo qrcode.js, con respaldo en CDN) ---------------- */
        let qrListo = null;

        function cargarQR() {
            if (window.qrcode) return Promise.resolve();
            if (qrListo) return qrListo;
            const cargar = src => new Promise((ok, mal) => {
                const s = document.createElement('script');
                s.src = src;
                s.onload = ok;
                s.onerror = () => mal(new Error('No se pudo cargar ' + src));
                document.head.appendChild(s);
            });
            qrListo = cargar('/src/assets/vendor/qrcode/qrcode.js')
                .catch(() => cargar('https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js'))
                .catch(e => {
                    qrListo = null;
                    throw e;
                });
            return qrListo;
        }

        function dibujarQR() {
            const box = document.getElementById('tokQR');
            const url = document.getElementById('tokServidor').value.trim();
            document.getElementById('tokLocalhost').classList.toggle('d-none', !esLocalhost(url));
            if (!tokenActual || !url) {
                box.innerHTML = '';
                return;
            }
            cargarQR().then(() => {
                const qr = window.qrcode(0, 'M');
                qr.addData(JSON.stringify({ v: 1, url, token: tokenActual }));
                qr.make();
                box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
            }).catch(() => {
                box.innerHTML = '<div class="text-muted text-sm">No se pudo generar el QR. Use los datos de abajo a mano.</div>';
            });
        }

        function esLocalhost(url) {
            try {
                return ['localhost', '127.0.0.1', '[::1]', '::1'].includes(new URL(url).hostname);
            } catch (e) {
                return false;
            }
        }

        /* ---------------- dirección del servidor ---------------- */
        function urlInicial() {
            let u;
            try {
                u = new URL(API_APP, window.location.href);
            } catch (e) {
                return '';
            }
            if (esLocalhost(u.href) && ipLocal) u.hostname = ipLocal; // el celular no puede llegar a "localhost"
            return u.href;
        }

        const txtServidor = document.getElementById('txtServidor');
        let urlAuto = '';   // última dirección puesta por el sistema (si el usuario no la editó, se actualiza sola)

        function pintarServidor() {
            document.getElementById('avisoLocalhost').classList.toggle('d-none', !esLocalhost(txtServidor.value));
            M.updateTextFields();
        }
        txtServidor.addEventListener('input', pintarServidor);

        // Chips con las IP del equipo: un clic cambia el servidor de la dirección
        function pintarIps() {
            document.getElementById('boxIps').classList.toggle('d-none', !ips.length);
            document.getElementById('listaIps').innerHTML = ips.map(ip =>
                `<button type="button" class="btn-flat btn-sm btn-outline waves-effect" data-ip="${esc(ip)}" style="margin:0 6px 6px 0">${esc(ip)}</button>`).join('');
        }
        document.getElementById('btnCopiarPuente').addEventListener('click', function() {
            const txt = document.getElementById('txtPuente').textContent;
            const ok = () => toast('Comandos copiados');
            const alt = () => {
                const ta = document.createElement('textarea');
                ta.value = txt;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); ok(); } catch (e) { toast('Seleccione el texto y cópielo con Ctrl+C'); }
                ta.remove();
            };
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(txt).then(ok, alt);
            else alt();
        });
        document.getElementById('btnCopiarFw').addEventListener('click', function() {
            const txt = document.getElementById('txtFirewall').textContent;
            const ok = () => toast('Comando copiado');
            const alt = () => {
                const ta = document.createElement('textarea');
                ta.value = txt;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); ok(); } catch (e) { toast('Seleccione el texto y cópielo con Ctrl+C'); }
                ta.remove();
            };
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(txt).then(ok, alt);
            else alt();
        });
        document.getElementById('listaIps').addEventListener('click', function(ev) {
            const b = ev.target.closest('[data-ip]');
            if (!b) return;
            try {
                const u = new URL(txtServidor.value.trim() || urlInicial());
                u.hostname = b.dataset.ip;
                txtServidor.value = u.href;
            } catch (e) {
                txtServidor.value = urlInicial();
            }
            pintarServidor();
        });

        /* ---------------- carga y pintado ---------------- */
        function cargar() {
            $.getJSON(API, {
                action: 'inicio'
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                dispositivos = r.dispositivos;
                usuarios = r.usuarios;
                ipLocal = r.ipLocal || '';
                ips = r.ips || [];
                document.getElementById('avisoRed').classList.toggle('d-none', !(r.escuchaEnRed === false || (r.escuchaEnRed === null && r.habilitada && r.comandoPuente)));
                document.getElementById('avisoRedOk').classList.toggle('d-none', r.escuchaEnRed !== true);
                document.getElementById('txtMotivoRed').textContent = r.motivoServidor || '';
                document.getElementById('boxPuente').classList.toggle('d-none', !r.comandoPuente);
                document.getElementById('txtPuente').textContent = r.comandoPuente || '';
                document.getElementById('boxFirewall').classList.toggle('d-none', !r.comandoFirewall || !!r.puenteActivo);
                document.getElementById('txtFirewall').textContent = r.comandoFirewall || '';
                document.getElementById('txtPing').textContent = (r.urlApi || '') + '?action=ping';
                document.getElementById('txtRedOk').textContent = r.servidorAparte
                    ? 'Se abrió un acceso aparte para el celular (solo la API de la app móvil, no el sistema completo).'
                    : (r.puenteActivo ? 'Se detectó el puente de Windows: el celular entra por el puerto 8081.'
                                      : 'El servidor es visible en la red de este equipo.');
                document.getElementById('chkHabilitada').checked = !!r.habilitada;
                document.getElementById('avisoApagada').classList.toggle('d-none', !!r.habilitada);
                if (!txtServidor.value || txtServidor.value === urlAuto) {
                    urlAuto = r.urlApi || urlInicial();
                    txtServidor.value = urlAuto;
                }
                pintarIps();
                pintarServidor();
                pintarDispositivos();
                pintarFiltroBitacora();
                cargarBitacora();
            }).fail(xhr => toast(errorDe(xhr, 'No se pudo cargar')));
        }

        function pintarDispositivos() {
            const ver = document.getElementById('chkRevocados').checked;
            const filas = dispositivos.filter(d => ver || parseInt(d.Estado) === 1);
            const tb = document.getElementById('tbDisp');
            if (!filas.length) {
                tb.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Aún no hay dispositivos. Cree uno con "Nuevo dispositivo".</td></tr>';
                return;
            }
            tb.innerHTML = filas.map(d => {
                const activo = parseInt(d.Estado) === 1;
                const perm = '<span class="chip chip-sm">Consultar</span>' +
                    (parseInt(d.PuedeComprar) ? '<span class="chip chip-sm chip-success">Comprar</span>' : '') +
                    (parseInt(d.PuedeAjustar) ? '<span class="chip chip-sm chip-warning">Ajustar</span>' : '') +
                    (parseInt(d.PuedeReportes) ? '<span class="chip chip-sm">Reportes</span>' : '');
                const estado = activo ? '<span class="chip chip-sm chip-success">Activo</span>' :
                    `<span class="chip chip-sm chip-danger" title="${esc(d.reason_delete || '')}">Revocado</span>`;
                const acc = activo ? `
                    <button type="button" class="btn-flat btn-xs" data-act="edit" data-id="${d.IdDispositivo}" title="Editar"><i class="bi bi-pencil"></i></button>
                    <button type="button" class="btn-flat btn-xs" data-act="token" data-id="${d.IdDispositivo}" title="Nuevo token / QR"><i class="bi bi-qr-code"></i></button>
                    <button type="button" class="btn-flat btn-xs red-text" data-act="rev" data-id="${d.IdDispositivo}" title="Revocar"><i class="bi bi-slash-circle"></i></button>` :
                    `<span class="text-sm text-muted">${esc(fecha(d.date_delete))}</span>`;
                return `<tr class="${activo ? '' : 'revocado'}">
                    <td class="fw-semibold">${esc(d.Nombre)}</td>
                    <td>${esc(d.Usuario)}</td>
                    <td class="am-perm">${perm}</td>
                    <td>${esc(fechaHora(d.UltimoAcceso))}${d.UltimaIP ? `<div class="text-sm text-muted">${esc(d.UltimaIP)}</div>` : ''}</td>
                    <td class="text-end">${esc(d.Operaciones)}</td>
                    <td>${estado}</td>
                    <td class="text-center">${acc}</td></tr>`;
            }).join('');
        }

        function pintarFiltroBitacora() {
            const c = document.getElementById('cmbBitacora');
            const previo = c.value;
            c.innerHTML = '<option value="0">Todos los dispositivos</option>' +
                dispositivos.map(d => `<option value="${d.IdDispositivo}">${esc(d.Nombre)}${parseInt(d.Estado) === 1 ? '' : ' (revocado)'}</option>`).join('');
            if (previo && [...c.options].some(o => o.value === previo)) c.value = previo;
        }

        function cargarBitacora() {
            $.getJSON(API, {
                action: 'bitacora',
                id: document.getElementById('cmbBitacora').value || 0
            }, function(r) {
                const tb = document.getElementById('tbBitacora');
                if (!r.success || !r.data.length) {
                    tb.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Todavía no hay operaciones desde la app.</td></tr>';
                    return;
                }
                const nombres = {
                    compra_crear: 'Compra',
                    ajustar_stock: 'Ajuste de inventario'
                };
                tb.innerHTML = r.data.map(b => `<tr>
                    <td>${esc(fechaHora(b.Fecha))}</td>
                    <td>${esc(b.Dispositivo)}</td>
                    <td>${esc(nombres[b.Accion] || b.Accion)}</td>
                    <td>${esc(b.Detalle || (b.IdReferencia === null ? 'No terminó (se reintentó o falló)' : ''))}</td>
                    <td class="text-muted">${esc(b.IP || '')}</td></tr>`).join('');
            });
        }
        document.getElementById('cmbBitacora').addEventListener('change', cargarBitacora);
        document.getElementById('chkRevocados').addEventListener('change', pintarDispositivos);

        /* ---------------- interruptor general ---------------- */
        document.getElementById('chkHabilitada').addEventListener('change', function() {
            const chk = this,
                quiere = chk.checked;
            $.post(API, {
                action: 'habilitar',
                habilitada: quiere ? 1 : 0
            }, function(r) {
                if (!r.success) {
                    chk.checked = !quiere;
                    return toast(r.error || 'No se pudo cambiar');
                }
                document.getElementById('avisoApagada').classList.toggle('d-none', quiere);
                toast(quiere ? 'App móvil activada' : 'App móvil desactivada');
                cargar();   // al activar, el sistema comprueba/levanta el acceso para el celular y actualiza la dirección
            }, 'json').fail(xhr => {
                chk.checked = !quiere;
                toast(errorDe(xhr, 'No se pudo cambiar'));
            });
        });

        /* ---------------- nuevo / editar ---------------- */
        function errorDev(m) {
            const e = document.getElementById('devError');
            e.textContent = m || '';
            e.classList.toggle('d-none', !m);
        }

        function abrirDev(d) {
            errorDev('');
            document.getElementById('devTitulo').textContent = d ? 'Editar dispositivo' : 'Nuevo dispositivo';
            document.getElementById('devId').value = d ? d.IdDispositivo : '';
            document.getElementById('devNombre').value = d ? d.Nombre : '';
            const sel = document.getElementById('devUsuario');
            sel.innerHTML = usuarios.map(u => `<option value="${u.IdUsuario}">${esc(u.Usuario)} — ${esc(u.NombreCompleto || '')} (${esc(u.Rol)})</option>`).join('');
            if (d) sel.value = d.IdUsuario;
            document.getElementById('devComprar').checked = d ? !!parseInt(d.PuedeComprar) : false;
            document.getElementById('devAjustar').checked = d ? !!parseInt(d.PuedeAjustar) : false;
            document.getElementById('devReportes').checked = d ? !!parseInt(d.PuedeReportes) : false;
            M.updateTextFields();
            devModal.open();
        }
        document.getElementById('btnNuevo').addEventListener('click', () => abrirDev(null));

        document.getElementById('btnGuardarDev').addEventListener('click', function() {
            if (guardando) return;
            const id = document.getElementById('devId').value;
            const nombre = document.getElementById('devNombre').value.trim();
            if (!nombre) return errorDev('Escriba el nombre del dispositivo.');
            guardando = true;
            this.disabled = true;
            const btn = this;
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: id ? 'actualizar' : 'crear',
                    id,
                    nombre,
                    idUsuario: document.getElementById('devUsuario').value,
                    puedeComprar: document.getElementById('devComprar').checked ? 1 : 0,
                    puedeAjustar: document.getElementById('devAjustar').checked ? 1 : 0,
                    puedeReportes: document.getElementById('devReportes').checked ? 1 : 0
                },
                success: function(r) {
                    if (!r.success) return errorDev(r.error || 'No se pudo guardar');
                    devModal.close();
                    if (id) {
                        toast('Dispositivo actualizado');
                        cargar();
                    } else {
                        mostrarToken(r.dispositivo);
                    }
                },
                error: xhr => errorDev(errorDe(xhr, 'Error de red al guardar')),
                complete: () => {
                    guardando = false;
                    btn.disabled = false;
                }
            });
        });

        /* ---------------- token y QR ---------------- */
        function mostrarToken(d) {
            tokenActual = d.Token;
            document.getElementById('tokNombre').textContent = d.Nombre;
            document.getElementById('tokValor').textContent = d.Token;
            document.getElementById('tokServidor').value = txtServidor.value.trim() || urlInicial();
            M.updateTextFields();
            dibujarQR();
            tokModal.open();
        }
        document.getElementById('tokServidor').addEventListener('input', dibujarQR);

        document.getElementById('btnCopiarUrl').addEventListener('click', function() {
            const t = document.getElementById('tokServidor').value.trim();
            if (!t) return;
            const ok = () => toast('Dirección copiada');
            const alt = () => {
                const ta = document.createElement('textarea');
                ta.value = t;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); ok(); } catch (e) { toast('Seleccione la dirección y cópiela con Ctrl+C'); }
                ta.remove();
            };
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(t).then(ok, alt);
            else alt();
        });

        document.getElementById('btnCopiarToken').addEventListener('click', function() {
            const t = tokenActual;
            if (!t) return;
            const listo = () => toast('Token copiado');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(t).then(listo, () => toast('No se pudo copiar; selecciónelo a mano'));
            } else { // http en la red local: el portapapeles moderno no está disponible
                const ta = document.createElement('textarea');
                ta.value = t;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy') ? listo() : toast('No se pudo copiar; selecciónelo a mano');
                } catch (e) {
                    toast('No se pudo copiar; selecciónelo a mano');
                }
                ta.remove();
            }
        });

        /* ---------------- acciones de la tabla ---------------- */
        document.getElementById('tbDisp').addEventListener('click', function(ev) {
            const b = ev.target.closest('[data-act]');
            if (!b) return;
            const d = dispositivos.find(x => String(x.IdDispositivo) === b.dataset.id);
            if (!d) return;
            if (b.dataset.act === 'edit') {
                abrirDev(d);
            } else if (b.dataset.act === 'token') {
                if (!confirm('Se generará un token NUEVO para "' + d.Nombre + '". El token anterior dejará de funcionar y hay que volver a conectar el celular. ¿Continuar?')) return;
                $.post(API, {
                    action: 'regenerar',
                    id: d.IdDispositivo
                }, function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo generar');
                    mostrarToken(r.dispositivo);
                }, 'json').fail(xhr => toast(errorDe(xhr, 'No se pudo generar')));
            } else if (b.dataset.act === 'rev') {
                document.getElementById('revError').classList.add('d-none');
                document.getElementById('revId').value = d.IdDispositivo;
                document.getElementById('revNombre').textContent = d.Nombre;
                document.getElementById('revMotivo').value = '';
                M.updateTextFields();
                revModal.open();
            }
        });

        function errorRev(m) {
            const e = document.getElementById('revError');
            e.textContent = m;
            e.classList.remove('d-none');
        }
        document.getElementById('btnRevocar').addEventListener('click', function() {
            if (guardando) return;
            const motivo = document.getElementById('revMotivo').value.trim();
            if (!motivo) return errorRev('Indique el motivo.');
            guardando = true;
            this.disabled = true;
            const btn = this;
            $.post(API, {
                action: 'revocar',
                id: document.getElementById('revId').value,
                motivo
            }, function(r) {
                if (!r.success) return errorRev(r.error || 'No se pudo revocar');
                revModal.close();
                toast('Dispositivo revocado');
                cargar();
            }, 'json').fail(xhr => errorRev(errorDe(xhr, 'Error de red'))).always(() => {
                guardando = false;
                btn.disabled = false;
            });
        });

        cargar();
    };
</script>