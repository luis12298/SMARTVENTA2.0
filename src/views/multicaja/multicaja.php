<style>
    .mc-url {
        font-family: ui-monospace, Consolas, monospace;
    }

    .mc-dato {
        display: flex;
        gap: 10px;
        align-items: baseline;
        margin: 6px 0;
    }

    .mc-dato .k {
        width: 140px;
        color: #757575;
        flex: none;
    }

    .mc-dato .v {
        font-family: ui-monospace, Consolas, monospace;
        word-break: break-all;
    }

    .mc-cmd {
        font-family: ui-monospace, Consolas, monospace;
        font-size: 12px;
        word-break: break-all;
        white-space: pre-wrap;
        background: #f5f5f5;
        border: 1px dashed #bbb;
        border-radius: 6px;
        padding: 10px 12px;
        margin: 8px 0;
    }

    .mc-sw {
        display: flex;
        align-items: center;
        gap: 12px;
    }
</style>

<div class="row">
    <div class="col s12">

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-pc-display-horizontal me-2"></i>Multicaja</h3>
                <div class="mc-sw">
                    <div class="switch">
                        <label>
                            Desactivada
                            <input type="checkbox" id="chkMulti">
                            <span class="lever"></span>
                            Activada
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-content">
                <p>Permite que otras PC del local usen el sistema con <strong>la misma base de datos de esta PC</strong>. Cada cajero
                    entra con su usuario y abre su propia caja.</p>
                <div class="alert-box alert-warning d-none" id="avisoCliente">
                    Esta PC es una <strong>caja secundaria</strong>: usa la base de datos de <span class="mc-url" id="txtServidorRemoto"></span>.
                    La multicaja se activa en la PC servidor. Para cambiar el servidor abra
                    <a href="/conectar_servidor.php">Conectar con el servidor</a>.
                </div>
                <div class="alert-box alert-danger d-none" id="avisoError"></div>
                <div class="alert-box alert-danger d-none" id="avisoMysql">
                    MySQL de esta PC <strong>no acepta conexiones de la red</strong> (<span id="txtMysqlMotivo"></span>). Abra el archivo
                    <span class="mc-url">my.ini</span> de MySQL (en XAMPP: <span class="mc-url">C:\xampp\mysql\bin\my.ini</span>), quite o
                    comente las líneas <span class="mc-url">skip-networking</span> y <span class="mc-url">bind-address</span>, guarde y reinicie MySQL
                    desde el panel de XAMPP.
                </div>
            </div>
        </div>

        <div class="card card-top-primary d-none" id="cardDatos">
            <div class="card-header">
                <h3 class="card-header-title"><i class="bi bi-hdd-network me-2"></i>Datos para conectar las otras cajas</h3>
            </div>
            <div class="card-content">
                <div class="mc-dato"><span class="k">Servidor (IP)</span><span class="v" id="dIp"></span></div>
                <div class="mc-dato"><span class="k">Puerto</span><span class="v" id="dPuerto"></span></div>
                <div class="mc-dato"><span class="k">Base de datos</span><span class="v" id="dBase"></span></div>
                <div class="mc-dato"><span class="k">Usuario</span><span class="v" id="dUsuario"></span></div>
                <div class="mc-dato"><span class="k">Contraseña</span><span class="v">Se muestra una sola vez, al activar o regenerar.</span></div>
                <p class="form-hint">Solo pueden conectarse equipos de la red <span class="mc-url" id="dRed"></span>.</p>
                <button type="button" class="btn-small waves-effect waves-light" id="btnRegenerar"><i class="bi bi-arrow-repeat"></i> Nueva contraseña</button>

                <div id="boxFirewall" class="d-none" style="margin-top:14px">
                    <strong>Permitir la conexión en el Firewall de Windows (una sola vez)</strong>
                    <p class="form-hint" style="margin:4px 0 6px">Abra <strong>CMD como administrador</strong>, pegue este comando y pulse Enter.</p>
                    <div class="mc-cmd" id="txtFirewall"></div>
                    <button type="button" class="btn-flat btn-sm btn-outline waves-effect" id="btnCopiarFw"><i class="bi bi-clipboard"></i> Copiar comando</button>
                </div>

                <div style="margin-top:14px">
                    <strong>En cada otra PC</strong>
                    <ol class="form-hint" style="margin:4px 0 0 18px">
                        <li>Instale el sistema (igual que en esta PC).</li>
                        <li>Al abrirlo, como todavía no tiene base de datos, mostrará un error con el enlace
                            <em>"Configurar la conexión con el servidor"</em>. También se abre en <span class="mc-url">/conectar_servidor.php</span>.
                        </li>
                        <li>Escriba los datos de arriba y pulse "Probar y guardar". Reinicie el sistema en esa PC.</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="card card-top-primary d-none" id="cardCajas">
            <div class="card-header">
                <h3 class="card-header-title"><i class="bi bi-cash-stack me-2"></i>Cajas abiertas ahora</h3>
            </div>
            <div class="card-content">
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm">
                        <thead class="thead-primary">
                            <tr>
                                <th>Caja</th>
                                <th>Cajero</th>
                                <th>Turno</th>
                                <th>Abierta</th>
                                <th class="text-end">Apertura</th>
                            </tr>
                        </thead>
                        <tbody id="tbCajas"></tbody>
                    </table>
                </div>
                <div class="mt-1"><span class="text-sm text-muted">Equipos conectados ahora a la base de datos: </span><span id="txtConexiones">ninguno</span></div>
            </div>
        </div>

    </div>
</div>

<!-- Modal: datos con la contraseña (se ve UNA sola vez) -->
<div id="claveModal" class="modal modal-md">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-key"></i> Datos de conexión</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="alert-box alert-warning">
            <strong>Guarde esto ahora.</strong> La contraseña se muestra una sola vez. Si se pierde, use "Nueva contraseña"
            (las otras cajas tendrán que escribir la nueva).
        </div>
        <div class="mc-dato"><span class="k">Servidor (IP)</span><span class="v" id="mIp"></span></div>
        <div class="mc-dato"><span class="k">Puerto</span><span class="v" id="mPuerto"></span></div>
        <div class="mc-dato"><span class="k">Base de datos</span><span class="v" id="mBase"></span></div>
        <div class="mc-dato"><span class="k">Usuario</span><span class="v" id="mUsuario"></span></div>
        <div class="mc-dato"><span class="k">Contraseña</span><span class="v" id="mClave"></span></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect" id="btnCopiarClave"><i class="bi bi-clipboard"></i> Copiar contraseña</button>
        <button type="button" class="btn-flat waves-effect" id="btnCopiarTodo"><i class="bi bi-clipboard"></i> Copiar todo</button>
        <button type="button" class="btn waves-effect waves-light modal-close">Listo, ya lo guardé</button>
    </div>
</div>

<!-- Modal: desactivar -->
<div id="offModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Desactivar multicaja</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <p>Las otras cajas <strong>dejarán de conectarse</strong> de inmediato. Las ventas ya hechas no se pierden. Para volver a usarlas,
            active de nuevo y escriba la nueva contraseña en cada una.</p>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect" id="btnOffNo">Cancelar</button>
        <button type="button" class="btn red waves-effect waves-light" id="btnOffSi">Desactivar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/MultiCajaController.php';
        const $ = window.jQuery;
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const fechaHora = s => s ? String(s).substring(0, 10).split('-').reverse().join('/') + ' ' + String(s).substring(11, 16) : '—';
        const dinero = n => 'L ' + Number(n || 0).toLocaleString('es-HN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3500
        });
        const el = id => document.getElementById(id);

        let est = null;
        let datosClave = null;
        let ocupado = false;

        const claveModal = M.Modal.init(el('claveModal'), {
            dismissible: false,
            onCloseEnd: () => {
                datosClave = null;
                el('mClave').textContent = '';
                cargar();
            }
        });
        const offModal = M.Modal.init(el('offModal'));

        function copiar(txt, msg) {
            const ok = () => toast(msg);
            const alt = () => {
                const ta = document.createElement('textarea');
                ta.value = txt;
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy');
                    ok();
                } catch (e) {
                    toast('Seleccione el texto y cópielo con Ctrl+C');
                }
                ta.remove();
            };
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(txt).then(ok, alt);
            else alt();
        }

        function mostrarError(m) {
            const b = el('avisoError');
            b.textContent = m || '';
            b.style.whiteSpace = 'pre-wrap';
            b.classList.toggle('d-none', !m);
        }

        function pintar() {
            const r = est;
            const cli = r.modo === 'cliente';
            el('chkMulti').checked = !!r.habilitado;
            el('chkMulti').disabled = cli;
            el('avisoCliente').classList.toggle('d-none', !cli);
            if (cli) el('txtServidorRemoto').textContent = r.servidorRemoto.host + ':' + r.servidorRemoto.port;

            const motivo = r.sinRed ? 'skip-networking está activado' : (r.bind && /^(127\.|::1|localhost)/.test(r.bind) ? 'bind-address = ' + r.bind : 'no responde por ' + r.ip);
            el('avisoMysql').classList.toggle('d-none', !(r.habilitado && r.mysqlVisible === false));
            el('txtMysqlMotivo').textContent = motivo;

            el('cardDatos').classList.toggle('d-none', cli || !r.habilitado);
            el('dIp').textContent = r.ip || '(no detectada)';
            el('dPuerto').textContent = r.puerto;
            el('dBase').textContent = r.base;
            el('dUsuario').textContent = r.usuarioRed;
            el('dRed').textContent = (r.hostsPermitidos || []).join(', ') || '—';
            el('boxFirewall').classList.toggle('d-none', !r.comandoFirewall);
            el('txtFirewall').textContent = r.comandoFirewall || '';

            el('cardCajas').classList.toggle('d-none', false);
            const f = r.cajas || [];
            el('tbCajas').innerHTML = f.length ? f.map(c => `<tr>
                <td>#${c.IdCaja}</td><td>${esc(c.Cajero)} <span class="text-muted">(${esc(c.Usuario)})</span></td>
                <td>${esc(c.Turno)}</td><td>${fechaHora(c.FechaApertura)}</td><td class="text-end">${dinero(c.Apertura)}</td></tr>`).join('') :
                '<tr><td colspan="5" class="text-center text-muted">No hay cajas abiertas.</td></tr>';
            const cx = r.conexiones || [];
            el('txtConexiones').innerHTML = cx.length ? cx.map(c => `<span class="chip chip-sm chip-success">${esc(c.ip)} · ${c.conexiones}</span>`).join(' ') : 'ninguno';
        }

        function cargar() {
            $.getJSON(API, {
                action: 'inicio'
            }, function(r) {
                if (!r.success) return mostrarError(r.error || 'No se pudo cargar');
                mostrarError('');
                est = r;
                pintar();
            }).fail(xhr => mostrarError(errorDe(xhr, 'No se pudo cargar')));
        }

        function activar(accion) {
            if (ocupado) return;
            ocupado = true;
            $.post(API, {
                action: accion
            }, function(r) {
                ocupado = false;
                if (!r.success) {
                    el('chkMulti').checked = !!(est && est.habilitado);
                    return mostrarError(r.error || 'No se pudo activar');
                }
                mostrarError('');
                datosClave = r.datos;
                el('mIp').textContent = r.datos.host || '(no detectada)';
                el('mPuerto').textContent = r.datos.puerto;
                el('mBase').textContent = r.datos.base;
                el('mUsuario').textContent = r.datos.usuario;
                el('mClave').textContent = r.datos.clave;
                claveModal.open();
            }, 'json').fail(xhr => {
                ocupado = false;
                el('chkMulti').checked = !!(est && est.habilitado);
                mostrarError(errorDe(xhr, 'Error de red'));
            });
        }

        el('chkMulti').addEventListener('change', function() {
            if (this.checked) activar('habilitar');
            else {
                this.checked = true; // se confirma antes de desactivar
                offModal.open();
            }
        });
        el('btnRegenerar').addEventListener('click', () => activar('regenerar'));
        el('btnOffNo').addEventListener('click', () => offModal.close());
        el('btnOffSi').addEventListener('click', function() {
            offModal.close();
            $.post(API, {
                action: 'deshabilitar'
            }, function(r) {
                if (!r.success) return mostrarError(r.error || 'No se pudo desactivar');
                mostrarError('');
                toast('Multicaja desactivada');
                cargar();
            }, 'json').fail(xhr => mostrarError(errorDe(xhr, 'Error de red')));
        });

        el('btnCopiarFw').addEventListener('click', () => copiar(el('txtFirewall').textContent, 'Comando copiado'));
        el('btnCopiarClave').addEventListener('click', () => {
            if (datosClave) copiar(datosClave.clave, 'Contraseña copiada');
        });
        el('btnCopiarTodo').addEventListener('click', function() {
            if (!datosClave) return;
            const d = datosClave;
            copiar('Servidor: ' + d.host + '\nPuerto: ' + d.puerto + '\nBase de datos: ' + d.base + '\nUsuario: ' + d.usuario + '\nContraseña: ' + d.clave, 'Datos copiados');
        });

        cargar();
        setInterval(() => {
            if (document.getElementById('tbCajas') && !claveModal.isOpen) cargar();
        }, 30000);
    };
</script>