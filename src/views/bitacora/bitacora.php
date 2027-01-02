<?php
// Solo Administrador y Jefe
if (!in_array($_SESSION['rol'] ?? '', ['Administrador', 'Jefe'], true)) {
    echo '<div class="alert-box alert-danger">Solo el Administrador o el Jefe pueden ver la bitácora.</div>';
    return;
}
?>
<style>
    .bt-rapidos .btn-small {
        margin: 2px 4px 2px 0;
    }

    .bt-pie {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }

    .bt-resumen {
        max-width: 520px;
        word-break: break-word;
    }

    .bt-antes {
        color: #c62828;
    }

    .bt-despues {
        color: #2e7d32;
        font-weight: 600;
    }

    .bt-vacio {
        color: #9e9e9e;
        font-style: italic;
    }
</style>

<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header">
                <h3 class="card-header-title"><i class="fa-solid fa-clipboard-list me-2"></i>Bitácora del sistema</h3>
            </div>
            <div class="card-content">
                <div class="row row-flex mb-0">
                    <div class="input-field col s6 m2">
                        <input type="date" id="txtDesde">
                        <label for="txtDesde" class="active">Desde</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <input type="date" id="txtHasta">
                        <label for="txtHasta" class="active">Hasta</label>
                    </div>
                    <div class="col s12 m2">
                        <div class="select-field">
                            <label for="cmbUsuario">Usuario</label>
                            <select id="cmbUsuario" class="browser-default">
                                <option value="">Todos</option>
                            </select>
                        </div>
                    </div>
                    <div class="col s6 m2">
                        <div class="select-field">
                            <label for="cmbModulo">Módulo</label>
                            <select id="cmbModulo" class="browser-default">
                                <option value="">Todos</option>
                            </select>
                        </div>
                    </div>
                    <div class="col s6 m2">
                        <div class="select-field">
                            <label for="cmbAccion">Acción</label>
                            <select id="cmbAccion" class="browser-default">
                                <option value="">Todas</option>
                            </select>
                        </div>
                    </div>
                    <div class="input-field col s12 m2">
                        <input type="text" id="txtBuscar" maxlength="100" autocomplete="off">
                        <label for="txtBuscar">Buscar (nombre, factura…)</label>
                    </div>
                </div>
                <div class="bt-rapidos">
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="hoy">Hoy</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="7">Últimos 7 días</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="30">Últimos 30 días</button>
                    <button type="button" class="btn-small btn-flat btn-outline waves-effect" data-rango="mes">Este mes</button>
                    <button type="button" class="btn-small waves-effect waves-light" id="btnActualizar"><i class="bi bi-arrow-repeat"></i> Actualizar</button>
                </div>
            </div>
        </div>

        <div class="alert-box alert-danger d-none" id="btError"></div>

        <div class="card card-top-primary">
            <div class="card-content">
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvBitacora">
                        <thead class="thead-primary">
                            <tr>
                                <th style="white-space:nowrap">Fecha y hora</th>
                                <th>Usuario</th>
                                <th>Módulo</th>
                                <th>Acción</th>
                                <th>Detalle</th>
                                <th>Equipo (IP)</th>
                                <th class="text-center">Cambios</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="bt-pie">
                    <span class="text-sm text-muted" id="btInfo"></span>
                    <span>
                        <button type="button" class="btn-small btn-flat btn-outline waves-effect" id="btPrev"><i class="bi bi-chevron-left"></i> Anterior</button>
                        <span class="text-sm" id="btPag"></span>
                        <button type="button" class="btn-small btn-flat btn-outline waves-effect" id="btNext">Siguiente <i class="bi bi-chevron-right"></i></button>
                    </span>
                </div>
                <p class="form-hint">La bitácora se llena sola y no se puede editar ni borrar desde el sistema. Los cambios de contraseña se registran sin mostrar la contraseña.</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal: detalle de cambios -->
<div id="btModal" class="modal">
    <div class="modal-content">
        <h5 class="modal-title">Detalle del registro</h5>
        <p id="btCabecera" class="text-sm text-muted"></p>
        <p><strong id="btResumen"></strong></p>
        <div class="table-wrap">
            <table class="table table-bordered table-sm">
                <thead class="thead-primary">
                    <tr>
                        <th>Campo</th>
                        <th>Antes</th>
                        <th>Después</th>
                    </tr>
                </thead>
                <tbody id="btCambios"></tbody>
            </table>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/BitacoraController.php';
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const fechaHora = s => {
            const [f, h] = String(s).split(' ');
            return f.split('-').reverse().join('/') + ' ' + (h || '');
        };
        const CAMPOS = {
            PrecioVenta: 'Precio de venta',
            PrecioCompra: 'Precio de compra',
            PrecioMayorista: 'Precio mayorista',
            StockMinimo: 'Stock mínimo',
            AplicaISV: 'Aplica ISV',
            FechaVencimiento: 'Fecha de vencimiento',
            IdCategoria: 'Categoría (id)',
            IdUnidad: 'Unidad (id)',
            EsServicio: 'Es servicio',
            EsMayorista: 'Es mayorista',
            NombreCompleto: 'Nombre completo',
            Contrasena: 'Contraseña',
            IdNivelUsuario: 'Rol (id)',
            LimiteCredito: 'Límite de crédito',
            Estado: 'Estado',
            reason_delete: 'Motivo',
            date_delete: 'Fecha de eliminación',
            NoDocumento: 'No. de documento',
            Telefono: 'Teléfono',
            Correo: 'Correo',
            Direccion: 'Dirección',
            Identificacion: 'Identificación',
            PorcentajeISV: '% ISV',
            RangoInicial: 'Rango inicial',
            RangoFinal: 'Rango final',
            FechaLimiteEmision: 'Fecha límite de emisión',
            PrefijoFactura: 'Prefijo de factura',
            PantallaVentas2: 'Pantalla 2 de ventas',
            OpenCashDrawer: 'Abrir gaveta',
            PrecioAnterior: 'Precio anterior',
            PrecioNuevo: 'Precio nuevo',
            FechaInicio: 'Fecha de inicio',
            FechaFin: 'Fecha fin',
            PuedeComprar: 'Puede comprar',
            PuedeAjustar: 'Puede ajustar',
            PuedeReportes: 'Puede ver reportes',
            Habilitada: 'Habilitada'
        };
        const CHIP = {
            'Crear': 'chip-success',
            'Activar': 'chip-success',
            'Ingreso': 'chip-success',
            'Abrir caja': 'chip-success',
            'Modificar': 'chip-warning',
            'Ajuste inventario': 'chip-warning',
            'Salida': 'chip-warning',
            'Cerrar caja': 'chip-warning',
            'Anular': 'chip-danger',
            'Eliminar': 'chip-danger',
            'Desactivar': 'chip-danger',
            'Ingreso fallido': 'chip-danger'
        };
        let pagina = 1;
        let paginas = 1;
        let cargando = false;

        function rango(t) {
            const h = new Date();
            let d = new Date(h);
            if (t === '7') d.setDate(h.getDate() - 6);
            else if (t === '30') d.setDate(h.getDate() - 29);
            else if (t === 'mes') d = new Date(h.getFullYear(), h.getMonth(), 1);
            $('#txtDesde').val(iso(d));
            $('#txtHasta').val(iso(h));
            cargar(1);
        }
        $('.bt-rapidos').on('click', '[data-rango]', function() {
            rango($(this).data('rango'));
        });

        const modal = M.Modal.init(document.getElementById('btModal'), {});

        function cargarFiltros() {
            $.getJSON(API, {
                action: 'filtros'
            }, function(r) {
                if (!r.success) return;
                const u = $('#cmbUsuario').val(),
                    m = $('#cmbModulo').val(),
                    a = $('#cmbAccion').val();
                $('#cmbUsuario').html('<option value="">Todos</option>' + r.data.usuarios.map(x => `<option value="${x.IdUsuario}">${esc(x.Usuario)}</option>`).join('')).val(u);
                $('#cmbModulo').html('<option value="">Todos</option>' + r.data.modulos.map(x => `<option>${esc(x)}</option>`).join('')).val(m);
                $('#cmbAccion').html('<option value="">Todas</option>' + r.data.acciones.map(x => `<option>${esc(x)}</option>`).join('')).val(a);
            });
        }

        function cargar(p) {
            if (cargando) return;
            cargando = true;
            pagina = p || 1;
            $('#btError').addClass('d-none');
            $.getJSON(API, {
                    action: 'listar',
                    desde: $('#txtDesde').val(),
                    hasta: $('#txtHasta').val(),
                    usuario: $('#cmbUsuario').val(),
                    modulo: $('#cmbModulo').val(),
                    accion: $('#cmbAccion').val(),
                    buscar: $('#txtBuscar').val().trim(),
                    pagina: pagina
                }, function(r) {
                    if (!r.success) return $('#btError').text(r.error || 'No se pudo cargar').removeClass('d-none');
                    pintar(r.data);
                }).fail(xhr => $('#btError').text(errorDe(xhr, 'Error al cargar la bitácora')).removeClass('d-none'))
                .always(() => {
                    cargando = false;
                });
        }

        function pintar(d) {
            pagina = d.pagina;
            paginas = d.paginas;
            const tb = $('#dgvBitacora tbody').empty();
            if (!d.filas.length) {
                tb.html('<tr><td colspan="7"><div class="empty-row"><i class="bi bi-inbox"></i>No hay registros con esos filtros.</div></td></tr>');
            }
            d.filas.forEach(f => {
                tb.append(`<tr>
                    <td style="white-space:nowrap">${esc(fechaHora(f.Fecha))}</td>
                    <td>${esc(f.Usuario)}</td>
                    <td>${esc(f.Modulo)}</td>
                    <td><span class="chip chip-sm ${CHIP[f.Accion] || ''}">${esc(f.Accion)}</span></td>
                    <td class="bt-resumen">${esc(f.Resumen)}</td>
                    <td>${esc(f.IP || '')}</td>
                    <td class="text-center">${+f.TieneCambios ? `<a href="#!" class="btn-small btn-flat waves-effect" data-ver="${f.IdBitacora}"><i class="bi bi-eye"></i></a>` : ''}</td>
                </tr>`);
            });
            const ini = d.total ? (d.pagina - 1) * d.por_pagina + 1 : 0;
            const fin = Math.min(d.total, d.pagina * d.por_pagina);
            $('#btInfo').text(d.total ? `Mostrando ${ini}–${fin} de ${d.total} registros` : '');
            $('#btPag').text(`Página ${d.pagina} de ${d.paginas}`);
            $('#btPrev').prop('disabled', d.pagina <= 1);
            $('#btNext').prop('disabled', d.pagina >= d.paginas);
        }

        $('#btPrev').on('click', () => pagina > 1 && cargar(pagina - 1));
        $('#btNext').on('click', () => pagina < paginas && cargar(pagina + 1));
        $('#btnActualizar').on('click', () => {
            cargarFiltros();
            cargar(1);
        });
        $('#txtDesde, #txtHasta, #cmbUsuario, #cmbModulo, #cmbAccion').on('change', () => cargar(1));
        let tmr = null;
        $('#txtBuscar').on('input', () => {
            clearTimeout(tmr);
            tmr = setTimeout(() => cargar(1), 400);
        });

        $('#dgvBitacora').on('click', '[data-ver]', function(e) {
            e.preventDefault();
            $.getJSON(API, {
                action: 'detalle',
                id: $(this).data('ver')
            }, function(r) {
                if (!r.success) return M.toast({
                    html: esc(r.error || 'No se pudo cargar el detalle')
                });
                const d = r.data;
                $('#btCabecera').text(`${fechaHora(d.Fecha)} · ${d.Usuario} · ${d.Modulo} · ${d.Accion}`);
                $('#btResumen').text(d.Resumen);
                const val = v => v === null ? '<span class="bt-vacio">(vacío)</span>' : esc(v);
                $('#btCambios').html(d.cambios.map(c =>
                    `<tr><td>${esc(CAMPOS[c.campo] || c.campo)}</td><td class="bt-antes">${val(c.antes)}</td><td class="bt-despues">${val(c.despues)}</td></tr>`).join(''));
                modal.open();
            }).fail(xhr => M.toast({
                html: esc(errorDe(xhr, 'No se pudo cargar el detalle'))
            }));
        });

        cargarFiltros();
        rango('7');
    };
</script>