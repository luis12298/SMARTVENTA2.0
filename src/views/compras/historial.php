<div class="row">
    <div class="col s12">

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="fa-solid fa-clock-rotate-left me-2"></i>Historial de compras</h3>
            </div>

            <div class="card-content">

                <!-- Filtros (row-flex: alineados abajo aunque mezclen inputs y selects) -->
                <div class="row row-flex mb-2">
                    <div class="input-field col s6 m2">
                        <input type="date" id="fDesde">
                        <label for="fDesde" class="active">Desde</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <input type="date" id="fHasta">
                        <label for="fHasta" class="active">Hasta</label>
                    </div>
                    <div class="col s12 m3">
                        <div class="select-field">
                            <label for="fProveedor">Proveedor</label>
                            <select id="fProveedor" class="browser-default">
                                <option value="">Todos</option>
                            </select>
                        </div>
                    </div>
                    <div class="col s12 m2">
                        <div class="select-field">
                            <label for="fEstado">Estado</label>
                            <select id="fEstado" class="browser-default">
                                <option value="">Todas</option>
                                <option value="Registrada">Registradas</option>
                                <option value="Anulada">Anuladas</option>
                            </select>
                        </div>
                    </div>
                    <div class="input-field col s12 m3">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fBuscar" autocomplete="off">
                        <label for="fBuscar">Documento o proveedor...</label>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Fecha</th>
                                <th>Documento</th>
                                <th>Proveedor</th>
                                <th class="text-center">Líneas</th>
                                <th>Pago</th>
                                <th>Usuario</th>
                                <th class="text-end">Total</th>
                                <th>Estado</th>
                                <th style="width:50px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbCompras"></tbody>
                        <tfoot class="tfoot-light">
                            <tr>
                                <td colspan="7" class="text-end">Total de compras registradas en el filtro</td>
                                <td class="text-end nowrap" id="totalFiltro">L 0.00</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div id="sinCompras" class="empty-row hide">No hay compras con ese filtro.</div>
            </div>
        </div>
    </div>
</div>

<!-- ═══ Modal: Detalle de la compra ═══ -->
<div id="detalleModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Compra <span id="dtId"></span></h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>

        <div class="alert-box alert-danger hide" id="detalleError"></div>

        <div class="row mb-2">
            <div class="col s12 m6">
                <div class="fw-semibold fs-5" id="dtProveedor"></div>
                <div class="text-sm text-muted" id="dtContacto"></div>
            </div>
            <div class="col s12 m6 text-m-end">
                <div>Documento: <strong id="dtDocumento"></strong> · <span id="dtEstado"></span></div>
                <div class="text-sm text-muted">Fecha: <span id="dtFecha"></span> · Registró: <span id="dtUsuario"></span></div>
                <div class="text-sm text-muted" id="dtPago"></div>
            </div>
        </div>

        <div class="alert-box alert-light text-sm hide" id="dtAnulada"></div>

        <div class="table-wrap">
            <table class="table table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th class="text-end">Cantidad</th>
                        <th class="text-end">Unidades</th>
                        <th class="text-end">Costo</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody id="tbDetalle"></tbody>
                <tfoot class="tfoot-light">
                    <tr>
                        <td colspan="5" class="text-end">Total</td>
                        <td class="text-end nowrap" id="dtTotal"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Anulación -->
        <div class="inline-box mt-3 hide" id="boxAnular">
            <div class="text-sm mb-1">Motivo de la anulación (el stock que entró con esta compra se descuenta):</div>
            <div class="field-row">
                <input type="text" class="browser-default input-sm" id="anMotivo" maxlength="250" autocomplete="off" placeholder="Obligatorio">
                <button class="btn btn-small red waves-effect waves-light" type="button" id="btnConfirmarAnular">Anular compra</button>
                <button class="btn-flat btn-sm btn-outline waves-effect" type="button" id="btnCancelarAnular">Cancelar</button>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat btn-outline-red waves-effect waves-red me-auto hide" id="btnAnular">
            <i class="bi bi-x-circle"></i> Anular compra
        </button>
        <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cerrar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CompraController.php';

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
        const qtyTxt = n => String(parseFloat(Number(n).toFixed(3)));
        const errorDe = (xhr, def) => (xhr.responseJSON && xhr.responseJSON.error) || def;
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

        let idAbierta = 0;
        let ocupado = false;
        let timer = null;

        // Antes: new bootstrap.Modal(...) dentro de $(function(){})
        const detalleModal = M.Modal.init(document.getElementById('detalleModal'));

        const hoy = new Date();
        const ini = new Date();
        ini.setDate(ini.getDate() - 30);
        $('#fDesde').val(iso(ini));
        $('#fHasta').val(iso(hoy));

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return;
            $('#fProveedor').append(r.proveedores.map(p => `<option value="${p.IdProveedor}">${esc(p.Nombre)}</option>`).join(''));
        });

        $('#fDesde, #fHasta, #fProveedor, #fEstado').on('change', cargar);
        $('#fBuscar').on('input', function() {
            clearTimeout(timer);
            timer = setTimeout(cargar, 300);
        });
        $('#btnAnular').on('click', function() {
            $('#boxAnular').removeClass('hide');
            $('#anMotivo').val('').trigger('focus');
        });
        $('#btnCancelarAnular').on('click', () => $('#boxAnular').addClass('hide'));
        $('#btnConfirmarAnular').on('click', anular);
        $('#anMotivo').on('keydown', e => {
            if (e.key === 'Enter') anular();
        });

        function cargar() {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'listar',
                    desde: $('#fDesde').val(),
                    hasta: $('#fHasta').val(),
                    idProveedor: $('#fProveedor').val(),
                    estado: $('#fEstado').val(),
                    buscar: $('#fBuscar').val().trim()
                },
                success: function(r) {
                    if (!r.success) {
                        alert(r.error || 'No se pudo cargar el historial');
                        return;
                    }
                    pintar(r.data);
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al cargar el historial'));
                }
            });
        }

        // Antes: badge bg-secondary / bg-success
        function badge(estado) {
            return estado === 'Anulada' ? '<span class="chip chip-sm">Anulada</span>' :
                '<span class="chip chip-sm chip-success">Registrada</span>';
        }

        function pintar(data) {
            $('#sinCompras').toggleClass('hide', data.length > 0);
            const suma = data.filter(c => c.Estado === 'Registrada').reduce((s, c) => s + parseFloat(c.Total), 0);
            $('#totalFiltro').text(money(suma));
            $('#tbCompras').html(data.map(c => `
                <tr class="${c.Estado === 'Anulada' ? 'text-muted' : ''}">
                    <td>${c.IdCompra}</td>
                    <td class="nowrap">${esc(String(c.Fecha).substring(0, 10))}</td>
                    <td>${esc(c.NoDocumento || '—')}</td>
                    <td>${esc(c.Proveedor)}</td>
                    <td class="text-center">${c.Lineas}</td>
                    <td>${parseInt(c.PagadaCaja) === 1 ? 'Caja' : '—'}</td>
                    <td>${esc(c.Usuario)}</td>
                    <td class="text-end fw-semibold nowrap">${money(c.Total)}</td>
                    <td>${badge(c.Estado)}</td>
                    <td class="text-end"><button class="btn-flat btn-xs btn-outline-blue waves-effect" onclick="verCompra(${c.IdCompra})" title="Ver detalle"><i class="bi bi-eye"></i></button></td>
                </tr>`).join(''));
        }

        function verCompra(id) {
            $.getJSON(API, {
                action: 'obtener',
                id: id
            }, function(r) {
                if (!r.success) {
                    alert(r.error || 'No se pudo cargar la compra');
                    return;
                }
                const c = r.compra;
                idAbierta = parseInt(c.IdCompra);
                $('#detalleError').addClass('hide');
                $('#boxAnular').addClass('hide');
                $('#dtId').text('#' + c.IdCompra);
                $('#dtProveedor').text(c.Proveedor);
                $('#dtContacto').text([c.RTN, c.Telefono].filter(Boolean).join(' · '));
                $('#dtDocumento').text(c.NoDocumento || '—');
                $('#dtEstado').html(badge(c.Estado));
                $('#dtFecha').text(String(c.Fecha).substring(0, 10));
                $('#dtUsuario').text(c.Usuario);
                $('#dtPago').text(parseInt(c.PagadaCaja) === 1 ? 'Pagada desde caja' : 'No se pagó desde caja');
                $('#dtTotal').text(money(c.Total));
                if (c.Estado === 'Anulada') {
                    $('#dtAnulada').removeClass('hide').text('Anulada' + (c.UsuarioAnulo ? ' por ' + c.UsuarioAnulo : '') +
                        (c.date_delete ? ' el ' + String(c.date_delete).substring(0, 16) : '') + '. Motivo: ' + (c.reason_delete || '—'));
                } else {
                    $('#dtAnulada').addClass('hide');
                }
                $('#btnAnular').toggleClass('hide', c.Estado !== 'Registrada');
                $('#tbDetalle').html(r.detalle.map(d => `
                    <tr>
                        <td class="text-muted">${esc(d.Codigo)}</td>
                        <td>${esc(d.Producto)}${d.Presentacion ? ` <small class="text-muted">(${esc(d.Presentacion)})</small>` : ''}</td>
                        <td class="text-end">${qtyTxt(d.Cantidad)}${d.Presentacion ? ' caja(s)' : ''}</td>
                        <td class="text-end">${qtyTxt(d.CantidadBase)}</td>
                        <td class="text-end nowrap">${money(d.PrecioCompra)}</td>
                        <td class="text-end nowrap">${money(d.Subtotal)}</td>
                    </tr>`).join(''));
                detalleModal.open(); // antes: .show(); si ya está abierto no hace nada y solo se refresca el contenido
            }).fail(xhr => alert(errorDe(xhr, 'Error al cargar la compra')));
        }

        function anular() {
            if (ocupado) return;
            const motivo = $('#anMotivo').val().trim();
            if (!motivo) {
                $('#detalleError').text('Indique el motivo de la anulación.').removeClass('hide');
                return;
            }
            ocupado = true;
            $('#btnConfirmarAnular').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'anular',
                    idCompra: idAbierta,
                    motivo: motivo
                },
                success: function(r) {
                    if (!r.success) {
                        $('#detalleError').text(r.error || 'No se pudo anular la compra.').removeClass('hide');
                        return;
                    }
                    verCompra(idAbierta); // recarga el detalle ya anulado
                    cargar();
                },
                error: function(xhr) {
                    $('#detalleError').text(errorDe(xhr, 'Error de red al anular la compra.')).removeClass('hide');
                },
                complete: function() {
                    ocupado = false;
                    $('#btnConfirmarAnular').prop('disabled', false);
                }
            });
        }

        window.verCompra = verCompra;

        cargar();
    };
</script>