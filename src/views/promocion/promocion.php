<style>
    .pr-ejemplo {
        font-size: 13px;
        color: #616161;
    }

    #tbPromo tr.inactiva td {
        color: #9e9e9e;
    }
</style>

<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-tags me-2"></i>Promociones</h3>
                <button type="button" class="btn" id="btnNueva"><i class="bi bi-plus-lg me-1"></i>Nueva promoción</button>
            </div>
            <div class="card-content">
                <div class="alert-box alert-info mb-2">
                    Promociones de paquete: <strong>llevando 3 jabones de L 10 se pagan L 20</strong>. Por cada grupo completo se cobra el precio
                    del paquete y las unidades que sobran, a precio normal. Se aplican solas al vender, dentro de las fechas indicadas.
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Lleva</th>
                                <th class="text-end">Precio normal</th>
                                <th class="text-end">Precio del paquete</th>
                                <th>Vigencia</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbPromo"></tbody>
                    </table>
                </div>
                <p class="text-muted d-none" id="sinPromo">Todavía no hay promociones.</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal: nueva / editar -->
<div id="prModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title" id="prTitulo">Nueva promoción</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="alert-box alert-danger d-none" id="prError"></div>
        <input type="hidden" id="prId">
        <div class="select-field mb-2">
            <label for="prProducto">Producto *</label>
            <select id="prProducto" class="browser-default"></select>
        </div>
        <p class="pr-ejemplo mb-2" id="prPrecioNormal">Precio normal: —</p>
        <div class="row mb-0">
            <div class="input-field col s6">
                <input type="number" id="prCantidad" min="1" step="1" value="3">
                <label for="prCantidad" class="active">Lleva (unidades) *</label>
            </div>
            <div class="input-field col s6">
                <input type="number" id="prPrecio" min="0.01" step="0.01">
                <label for="prPrecio" class="active">Paga en total (L) *</label>
            </div>
        </div>
        <p class="pr-ejemplo" id="prResumen"></p>
        <div class="row mb-0">
            <div class="input-field col s6">
                <input type="date" id="prInicio">
                <label for="prInicio" class="active">Desde (opcional)</label>
            </div>
            <div class="input-field col s6">
                <input type="date" id="prFin">
                <label for="prFin" class="active">Hasta (opcional)</label>
            </div>
        </div>
        <p class="mb-0"><label><input type="checkbox" id="prActiva" checked><span>Promoción activa</span></label></p>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnGuardarPromo">Guardar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/PromocionController.php';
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
        const fecha = s => s ? String(s).substring(0, 10).split('-').reverse().join('/') : '';
        const L = n => 'L ' + Number(n).toFixed(2);

        let promos = [];
        let productos = [];
        let guardando = false;
        const modal = M.Modal.init(el('prModal'), {
            onOpenEnd: () => el('prCantidad').focus()
        });

        const clave = p => p.IdProducto + '-' + (p.IdPresentacion || 0);
        const producto = () => productos.find(p => clave(p) === el('prProducto').value);

        function resumen() {
            const p = producto();
            const c = parseInt(el('prCantidad').value) || 0;
            const n = parseFloat(el('prPrecio').value) || 0;
            el('prPrecioNormal').textContent = p ? 'Precio normal: ' + L(p.Precio) + ' c/u' : 'Precio normal: —';
            const box = el('prResumen');
            if (!p || c < 1 || n <= 0) {
                box.textContent = '';
                return;
            }
            const normal = c * Number(p.Precio);
            box.textContent = n < normal ?
                `Llevando ${c} pagan ${L(n)} en vez de ${L(normal)} (ahorran ${L(normal - n)}; ${L(n / c)} c/u).` :
                `El paquete debe costar menos de ${L(normal)}.`;
        }

        function mostrarError(m) {
            el('prError').textContent = m || '';
            el('prError').classList.toggle('d-none', !m);
        }

        function chipSit(s) {
            const c = {
                Vigente: 'chip-success',
                Programada: 'chip-warning',
                Vencida: 'chip-danger',
                Inactiva: ''
            } [s] || '';
            return `<span class="chip chip-sm ${c}">${esc(s)}</span>`;
        }

        function pintar() {
            el('sinPromo').classList.toggle('d-none', promos.length > 0);
            el('tbPromo').innerHTML = promos.map(p => {
                const act = parseInt(p.Estado) === 1;
                const vig = p.FechaInicio || p.FechaFin ?
                    (p.FechaInicio ? 'Desde ' + fecha(p.FechaInicio) : '') + (p.FechaInicio && p.FechaFin ? ' ' : '') + (p.FechaFin ? 'hasta ' + fecha(p.FechaFin) : '') :
                    'Sin fecha límite';
                return `<tr class="${act ? '' : 'inactiva'}">
                    <td>${esc(p.Producto)}<br><small class="text-muted">${esc(p.Codigo)}</small></td>
                    <td class="text-center">${p.Cantidad}</td>
                    <td class="text-end">${L(p.PrecioAnterior)}</td>
                    <td class="text-end"><strong>${L(p.PrecioNuevo)}</strong><br><small class="text-muted">${L(p.PrecioNuevo / p.Cantidad)} c/u</small></td>
                    <td>${vig}</td>
                    <td>${chipSit(p.Situacion)}</td>
                    <td class="text-end">
                        <button class="btn-flat btn-sm" data-a="editar" data-id="${p.IdPromocion}" title="Editar"><i class="bi bi-pencil"></i></button>
                        <button class="btn-flat btn-sm" data-a="estado" data-id="${p.IdPromocion}" data-on="${act ? 0 : 1}" title="${act ? 'Desactivar' : 'Activar'}"><i class="bi ${act ? 'bi-pause-circle' : 'bi-play-circle'}"></i></button>
                        <button class="btn-flat btn-sm" data-a="eliminar" data-id="${p.IdPromocion}" title="Eliminar"><i class="bi bi-trash"></i></button>
                    </td></tr>`;
            }).join('');
        }

        function cargar() {
            $.getJSON(API, {
                    action: 'listar'
                })
                .done(r => {
                    if (r.success) {
                        promos = r.data;
                        pintar();
                    } else toast(r.error);
                })
                .fail(xhr => toast(errorDe(xhr, 'No se pudieron cargar las promociones.')));
        }

        function abrir(p) {
            mostrarError('');
            el('prTitulo').textContent = p ? 'Editar promoción' : 'Nueva promoción';
            el('prId').value = p ? p.IdPromocion : '';
            el('prProducto').innerHTML = productos.map(x =>
                `<option value="${clave(x)}">${esc(x.Codigo)} · ${esc(x.Nombre)}</option>`).join('');
            if (p) el('prProducto').value = p.IdProducto + '-' + (p.IdPresentacion || 0);
            el('prCantidad').value = p ? p.Cantidad : 3;
            el('prPrecio').value = p ? p.PrecioNuevo : '';
            el('prInicio').value = p && p.FechaInicio ? String(p.FechaInicio).substring(0, 10) : '';
            el('prFin').value = p && p.FechaFin ? String(p.FechaFin).substring(0, 10) : '';
            el('prActiva').checked = p ? parseInt(p.Estado) === 1 : true;
            resumen();
            modal.open();
        }

        el('btnNueva').addEventListener('click', () => {
            if (!productos.length) return toast('No hay productos para promocionar.');
            abrir(null);
        });
        ['prProducto', 'prCantidad', 'prPrecio'].forEach(id => el(id).addEventListener('input', resumen));

        el('btnGuardarPromo').addEventListener('click', () => {
            if (guardando) return;
            const p = producto();
            if (!p) return mostrarError('Seleccione un producto.');
            const id = el('prId').value;
            guardando = true;
            $.post(API, {
                    action: id ? 'actualizar' : 'crear',
                    id,
                    IdProducto: p.IdProducto,
                    IdPresentacion: p.IdPresentacion || 0,
                    Cantidad: el('prCantidad').value,
                    PrecioNuevo: el('prPrecio').value,
                    FechaInicio: el('prInicio').value,
                    FechaFin: el('prFin').value,
                    Estado: el('prActiva').checked ? 1 : 0
                }, null, 'json')
                .done(r => {
                    if (!r.success) return mostrarError(r.error);
                    modal.close();
                    toast('Promoción guardada');
                    cargar();
                })
                .fail(xhr => mostrarError(errorDe(xhr, 'No se pudo guardar.')))
                .always(() => {
                    guardando = false;
                });
        });

        el('tbPromo').addEventListener('click', e => {
            const b = e.target.closest('button[data-a]');
            if (!b) return;
            const id = parseInt(b.dataset.id);
            const p = promos.find(x => parseInt(x.IdPromocion) === id);
            if (b.dataset.a === 'editar') return abrir(p);
            if (b.dataset.a === 'eliminar' && !confirm('¿Eliminar la promoción de "' + p.Producto + '"? Las ventas ya hechas no cambian.')) return;
            const datos = b.dataset.a === 'estado' ? {
                action: 'estado',
                id,
                activa: b.dataset.on
            } : {
                action: 'eliminar',
                id
            };
            $.post(API, datos, null, 'json')
                .done(r => {
                    if (r.success) cargar();
                    else toast(r.error);
                })
                .fail(xhr => toast(errorDe(xhr, 'No se pudo completar la acción.')));
        });

        $.getJSON(API, {
            action: 'productos'
        }).done(r => {
            if (r.success) productos = r.data;
        });
        cargar();
    };
</script>