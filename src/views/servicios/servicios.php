<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-tools me-2"></i>Servicios</h3>
                <button type="button" class="btn" id="btnNuevoSrv"><i class="bi bi-plus-lg me-1"></i>Nuevo servicio</button>
            </div>
            <div class="card-content">
                <p class="text-muted" style="font-size:12px;margin:0 0 8px">
                    Los servicios se facturan y cotizan igual que un producto, pero <strong>no llevan inventario</strong>: no descuentan stock, no se compran y no salen en Inventario.
                </p>
                <div class="input-field" style="margin:0 0 8px">
                    <input type="text" id="srvBuscar" placeholder="Buscar por código, nombre o categoría" autocomplete="off">
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Servicio</th>
                                <th>Categoría</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Mayorista</th>
                                <th>ISV</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbServicios"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="srvModal" class="modal">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title" id="srvTitulo">Nuevo servicio</h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="alert-box alert-danger d-none" id="srvError"></div>
        <input type="hidden" id="srvId">
        <div class="row mb-0">
            <div class="input-field col s12 m4">
                <input type="text" id="srvCodigo" maxlength="50" autocomplete="off">
                <label for="srvCodigo">Código</label>
                <span class="helper-text">Vacío = se genera (SRV-0001...)</span>
            </div>
            <div class="input-field col s12 m8">
                <input type="text" id="srvNombre" maxlength="150" autocomplete="off">
                <label for="srvNombre">Nombre del servicio *</label>
            </div>
        </div>
        <div class="row mb-0">
            <div class="select-field col s12 m6">
                <label for="srvCategoria">Categoría *</label>
                <div style="display:flex;gap:6px;align-items:center;">
                    <select class="browser-default" id="srvCategoria" style="flex:1;"></select>
                    <button type="button" class="btn-flat waves-effect" id="btnNuevaCatSrv" title="Nueva categoría" style="padding:0 10px;"><i class="bi bi-plus-lg"></i></button>
                </div>
                <div id="boxNuevaCatSrv" style="display:none;margin-top:6px;">
                    <div style="display:flex;gap:6px;align-items:center;">
                        <input type="text" id="txtNuevaCatSrv" maxlength="100" placeholder="Nombre de la nueva categoría" autocomplete="off" style="margin:0;flex:1;">
                        <button type="button" class="btn btn-small" id="btnGuardarCatSrv">Agregar</button>
                        <button type="button" class="btn-flat btn-small" id="btnCancelarCatSrv">&times;</button>
                    </div>
                    <small id="errNuevaCatSrv" style="color:#c62828;"></small>
                </div>
            </div>
            <div class="col s12 m6">
                <label style="display:inline-block;margin-top:30px;">
                    <input type="checkbox" id="srvExento">
                    <span>Exento de ISV</span>
                </label>
            </div>
        </div>
        <div class="row mb-0">
            <div class="input-field col s12 m6">
                <input type="number" id="srvPrecio" min="0" step="0.01" autocomplete="off">
                <label for="srvPrecio">Precio *</label>
            </div>
            <div class="input-field col s12 m6">
                <input type="number" id="srvMayorista" min="0" step="0.01" autocomplete="off">
                <label for="srvMayorista">Precio mayorista (opcional)</label>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnGuardarSrv">Guardar</button>
    </div>
</div>

<?php include __DIR__ . '/../productos/galeria.php'; ?>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ServicioController.php';
        const API_CAT = '../../controllers/CategoriaController.php';
        const API_PROD = '../../controllers/ProductoController.php';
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
        const lps = n => 'L ' + Number(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        let lista = [];
        let guardando = false;
        const modal = M.Modal.init(el('srvModal'), {
            onOpenEnd: () => el('srvNombre').focus()
        });

        function error(m) {
            el('srvError').textContent = m || '';
            el('srvError').classList.toggle('d-none', !m);
        }

        // La imagen es un archivo en imagenes/productos; un servicio admite una sola
        const miniatura = s => s.Imagen ?
            `<img src="../../imagenes/productos/${encodeURIComponent(s.Imagen)}" loading="lazy" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:4px;border:1px solid #e0e0e0;">` :
            `<span style="width:36px;height:36px;border-radius:4px;background:#f1f1f1;display:inline-flex;align-items:center;justify-content:center;color:#bdbdbd;"><i class="bi bi-image"></i></span>`;

        function pintar() {
            const q = el('srvBuscar').value.trim().toLowerCase();
            const filas = lista.filter(s => !q || (s.Codigo + ' ' + s.Nombre + ' ' + s.Categoria).toLowerCase().includes(q));
            el('tbServicios').innerHTML = filas.map(s => `<tr>
                <td>${esc(s.Codigo)}</td>
                <td><div class="d-flex align-items-center" style="gap:8px;">${miniatura(s)}<strong>${esc(s.Nombre)}</strong></div></td>
                <td>${esc(s.Categoria)}</td>
                <td class="text-end">${lps(s.PrecioVenta)}</td>
                <td class="text-end">${s.PrecioMayorista ? lps(s.PrecioMayorista) : '—'}</td>
                <td>${parseInt(s.AplicaISV) === 1 ? 'Sí' : 'Exento'}</td>
                <td class="text-end">
                    <button class="btn-flat btn-sm" data-a="imagen" data-id="${s.IdProducto}" title="Imagen del servicio"><i class="bi bi-image"></i></button>
                    <button class="btn-flat btn-sm" data-a="editar" data-id="${s.IdProducto}" title="Editar"><i class="bi bi-pencil"></i></button>
                    <button class="btn-flat btn-sm" data-a="eliminar" data-id="${s.IdProducto}" title="Eliminar"><i class="bi bi-trash"></i></button>
                </td></tr>`).join('') ||
                `<tr><td colspan="7" class="text-center text-muted">${lista.length ? 'Sin resultados.' : 'Aún no hay servicios. Use "Nuevo servicio".'}</td></tr>`;
        }

        function cargar() {
            $.getJSON(API, {
                    action: 'listar'
                })
                .done(r => {
                    if (!r.success) return toast(r.error);
                    lista = r.data;
                    pintar();
                })
                .fail(xhr => toast(errorDe(xhr, 'No se pudieron cargar los servicios.')));
        }

        function cargarCategorias(seleccionar) {
            return $.getJSON(API_PROD, {
                action: 'categorias'
            }).done(data => {
                el('srvCategoria').innerHTML = '<option value="">Seleccione una categoría</option>' +
                    data.map(c => `<option value="${c.IdCategoria}">${esc(c.Categoria)}</option>`).join('');
                if (seleccionar) el('srvCategoria').value = seleccionar;
            });
        }

        function abrir(s) {
            error('');
            cerrarCat();
            el('srvTitulo').textContent = s ? 'Editar servicio' : 'Nuevo servicio';
            el('srvId').value = s ? s.IdProducto : '';
            el('srvCodigo').value = s ? s.Codigo : '';
            el('srvNombre').value = s ? s.Nombre : '';
            el('srvPrecio').value = s ? s.PrecioVenta : '';
            el('srvMayorista').value = s && s.PrecioMayorista ? s.PrecioMayorista : '';
            el('srvExento').checked = s ? parseInt(s.AplicaISV) !== 1 : false;
            cargarCategorias(s ? s.IdCategoria : '').always(() => {
                M.updateTextFields();
                modal.open();
            });
        }

        // categoría nueva sin salir del formulario
        function cerrarCat() {
            el('boxNuevaCatSrv').style.display = 'none';
            el('txtNuevaCatSrv').value = '';
            el('errNuevaCatSrv').textContent = '';
        }
        el('btnNuevaCatSrv').addEventListener('click', () => {
            const b = el('boxNuevaCatSrv');
            b.style.display = b.style.display === 'none' ? 'block' : 'none';
            if (b.style.display === 'block') el('txtNuevaCatSrv').focus();
        });
        el('btnCancelarCatSrv').addEventListener('click', cerrarCat);
        el('txtNuevaCatSrv').addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                el('btnGuardarCatSrv').click();
            } else if (e.key === 'Escape') cerrarCat();
        });
        el('btnGuardarCatSrv').addEventListener('click', () => {
            const nombre = el('txtNuevaCatSrv').value.trim();
            if (!nombre) return el('errNuevaCatSrv').textContent = 'Escriba el nombre de la categoría.';
            $.post(API_CAT, {
                    action: 'crear',
                    descripcion: nombre
                }, null, 'json')
                .done(r => {
                    if (!r.success) return el('errNuevaCatSrv').textContent = r.error;
                    cerrarCat();
                    cargarCategorias(r.id);
                })
                .fail(xhr => el('errNuevaCatSrv').textContent = errorDe(xhr, 'No se pudo crear la categoría.'));
        });

        el('btnNuevoSrv').addEventListener('click', () => abrir(null));
        el('srvBuscar').addEventListener('input', pintar);

        el('btnGuardarSrv').addEventListener('click', () => {
            if (guardando) return;
            const id = el('srvId').value;
            guardando = true;
            $.post(API, {
                    action: id ? 'actualizar' : 'guardar',
                    id,
                    codigo: el('srvCodigo').value,
                    nombre: el('srvNombre').value,
                    idCategoria: el('srvCategoria').value,
                    precioVenta: el('srvPrecio').value,
                    precioMayorista: el('srvMayorista').value,
                    aplicaISV: el('srvExento').checked ? 0 : 1
                }, null, 'json')
                .done(r => {
                    if (!r.success) return error(r.error);
                    modal.close();
                    toast('Servicio guardado');
                    cargar();
                })
                .fail(xhr => error(errorDe(xhr, 'No se pudo guardar.')))
                .always(() => {
                    guardando = false;
                });
        });

        el('tbServicios').addEventListener('click', e => {
            const b = e.target.closest('button[data-a]');
            if (!b) return;
            const id = parseInt(b.dataset.id);
            const s = lista.find(x => parseInt(x.IdProducto) === id);
            if (b.dataset.a === 'editar') return abrir(s);
            if (b.dataset.a === 'imagen') {
                return GaleriaProducto.abrir(id, s.Nombre, function(principal) {
                    s.Imagen = principal;
                    pintar();
                });
            }
            if (!confirm('¿Eliminar el servicio "' + s.Nombre + '"? Las facturas ya emitidas no se afectan.')) return;
            $.post(API, {
                    action: 'eliminar',
                    id
                }, null, 'json')
                .done(r => {
                    if (r.success) {
                        toast('Servicio eliminado');
                        cargar();
                    } else toast(r.error);
                })
                .fail(xhr => toast(errorDe(xhr, 'No se pudo eliminar.')));
        });

        cargar();
    };
</script>