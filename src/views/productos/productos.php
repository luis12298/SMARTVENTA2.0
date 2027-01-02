<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-cube me-2"></i>Listado de productos
                </h3>
            </div><!-- /card-header -->

            <div class="card-content">

                <!-- Filtros -->
                <div class="row filtros-row">
                    <div class="col s12 m4">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtFiltro" autocomplete="off">
                            <label for="txtFiltro">Buscar producto...</label>
                        </div>
                    </div>
                    <div class="col s12 m8 right-align">
                        <button type="button" class="btn waves-effect waves-light" id="btnNuevo">
                            <i class="bi bi-plus-lg"></i> Agregar Producto
                        </button>
                    </div>
                </div>

                <!-- Modal (modal-fixed-footer: el formulario hace scroll y los botones quedan siempre visibles) -->
                <div id="productModal" class="modal modal-lg modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="productModalLabel">Agregar Producto</h5>

                        <form id="productForm" novalidate onsubmit="return false;">
                            <input type="hidden" id="idProducto">

                            <!-- Cada línea en su propio .row: en Materialize las columnas flotan
                                 y si tienen alturas distintas en la misma fila se descuadran -->
                            <div class="row mb-0">
                                <div class="input-field col s12 m4">
                                    <input type="text" id="txtCodigo" class="validate" maxlength="50" required autocomplete="off">
                                    <label for="txtCodigo">Código</label>
                                </div>
                                <div class="input-field col s12 m8">
                                    <input type="text" id="txtNombre" class="validate" maxlength="150" required autocomplete="off">
                                    <label for="txtNombre">Nombre</label>
                                </div>
                            </div>

                            <div class="row mb-0">
                                <!-- browser-default: <select> nativo (Materialize oculta los que no lo llevan) -->
                                <div class="select-field col s12 m6">
                                    <label for="categoria">Categoría</label>
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <select class="browser-default" id="categoria" required style="flex:1;">
                                            <option value="">Seleccione una categoría</option>
                                        </select>
                                        <button type="button" class="btn-flat waves-effect" id="btnNuevaCat" title="Nueva categoría" style="padding:0 10px;"><i class="bi bi-plus-lg"></i></button>
                                    </div>
                                    <div id="boxNuevaCat" style="display:none;margin-top:6px;">
                                        <div style="display:flex;gap:6px;align-items:center;">
                                            <input type="text" id="txtNuevaCat" maxlength="100" placeholder="Nombre de la nueva categoría" autocomplete="off" style="margin:0;flex:1;">
                                            <button type="button" class="btn btn-small" id="btnGuardarCat">Agregar</button>
                                            <button type="button" class="btn-flat btn-small" id="btnCancelarCat">&times;</button>
                                        </div>
                                        <small id="errNuevaCat" style="color:#c62828;"></small>
                                    </div>
                                </div>
                                <div class="select-field col s12 m6">
                                    <label for="unidad">Unidad base</label>
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <select class="browser-default" id="unidad" required style="flex:1;">
                                            <option value="">Seleccione una unidad</option>
                                        </select>
                                        <button type="button" class="btn-flat waves-effect" id="btnNuevaUni" title="Nueva unidad" style="padding:0 10px;"><i class="bi bi-plus-lg"></i></button>
                                    </div>
                                    <label id="lblUnidadDec" style="display:none;margin-top:4px;">
                                        <input type="checkbox" id="chkUnidadDec">
                                        <span>Se vende por fracción (ej. 2.5 yardas) · vale para todos los productos con esta unidad</span>
                                    </label>
                                    <div id="boxNuevaUni" style="display:none;margin-top:6px;">
                                        <div style="display:flex;gap:6px;align-items:center;">
                                            <input type="text" id="txtUniPrefijo" maxlength="10" placeholder="Prefijo (CJ)" autocomplete="off" style="margin:0;width:90px;text-transform:uppercase;">
                                            <input type="text" id="txtUniNombre" maxlength="30" placeholder="Nombre (Caja)" autocomplete="off" style="margin:0;flex:1;">
                                            <button type="button" class="btn btn-small" id="btnGuardarUni">Agregar</button>
                                            <button type="button" class="btn-flat btn-small" id="btnCancelarUni">&times;</button>
                                        </div>
                                        <label style="display:block;margin-top:4px;">
                                            <input type="checkbox" id="chkUniDec">
                                            <span>Se vende por fracción (yardas, libras, litros, metros…)</span>
                                        </label>
                                        <small id="errNuevaUni" style="color:#c62828;"></small>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-0">
                                <div class="input-field col s12 m4">
                                    <input type="number" id="txtPrecioCompra" class="validate" min="0" step="0.01" value="0" required autocomplete="off">
                                    <label for="txtPrecioCompra" class="active">Precio de compra</label>
                                </div>
                                <div class="input-field col s12 m4">
                                    <input type="number" id="txtPrecioVenta" class="validate" min="0" step="0.01" value="0" required autocomplete="off">
                                    <label for="txtPrecioVenta" class="active">Precio de venta</label>
                                </div>
                                <div class="col s12 m4 switch-field">
                                    <!-- Antes: form-check form-switch -->
                                    <label style="display:inline-block;margin-top:18px;">
                                        <input type="checkbox" id="chkExento">
                                        <span>Exento de ISV</span>
                                    </label>
                                </div>
                            </div>

                            <div class="row mb-0">
                                <div class="input-field col s12 m4">
                                    <input type="number" id="txtPrecioMayorista" class="validate" min="0" step="0.01" autocomplete="off">
                                    <label for="txtPrecioMayorista">Precio mayorista (opcional)</label>
                                    <span class="helper-text">Se cobra a clientes mayoristas. Vacío = precio normal.</span>
                                </div>
                            </div>

                            <p class="form-hint">
                                Los precios de arriba son <strong>por unidad</strong> (ej. 1 lápiz). El porcentaje de ISV se toma de la configuración del negocio.
                            </p>

                            <div class="row mb-0">
                                <div class="input-field col s12 m6">
                                    <input type="number" id="txtStock" class="validate" min="0" step="any" value="0" required autocomplete="off">
                                    <label for="txtStock" class="active">Stock (en unidades)</label>
                                    <span class="helper-text" id="stockAyuda"></span>
                                </div>
                                <div class="input-field col s12 m6">
                                    <input type="number" id="txtStockMinimo" class="validate" min="0" step="any" value="0" required autocomplete="off">
                                    <label for="txtStockMinimo" class="active">Stock mínimo (en unidades)</label>
                                </div>
                            </div>

                            <div class="row mb-0">
                                <div class="input-field col s12 m6">
                                    <input type="date" id="txtVence">
                                    <label for="txtVence" class="active">Fecha de vencimiento (opcional)</label>
                                    <span class="helper-text">Vacío = el producto no vence. Alimenta el reporte "Por vencer" del inventario.</span>
                                </div>
                            </div>

                            <div class="row mb-0" id="imgFilaUnica">
                                <div class="col s12">
                                    <label class="active">Imagen del producto (opcional)</label>
                                    <div class="d-flex align-items-center" style="gap:14px; margin-top:6px;">
                                        <div style="width:88px;height:88px;border:1px dashed #bdbdbd;border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden;background:#fafafa;">
                                            <img id="imgPrev" class="d-none" alt="Imagen del producto" style="max-width:100%;max-height:100%;">
                                            <i class="bi bi-image" id="imgIcono" style="font-size:2rem;color:#bdbdbd;"></i>
                                        </div>
                                        <div>
                                            <input type="file" id="fileImagen" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none">
                                            <button type="button" class="btn-flat btn-sm waves-effect" id="btnImagen"><i class="bi bi-upload"></i> Elegir imagen</button>
                                            <button type="button" class="btn-flat btn-sm waves-effect d-none" id="btnQuitarImg"><i class="bi bi-trash"></i> Quitar</button>
                                            <div class="helper-text">JPG, PNG, WEBP o GIF. Se reduce automáticamente. Después de guardar podrá agregar más imágenes.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-0 d-none" id="imgFilaGaleria">
                                <div class="col s12">
                                    <label class="active">Imágenes del producto</label>
                                    <div style="margin-top:6px;">
                                        <button type="button" class="btn-flat btn-sm waves-effect" id="btnGaleriaForm"><i class="bi bi-images"></i> Administrar imágenes</button>
                                        <div class="helper-text">Puede tener varias imágenes por producto (para compartirlas con el cliente).</div>
                                    </div>
                                </div>
                            </div>

                            <div class="divider form-divider"></div>

                            <!-- Presentaciones (caja, docena, paquete...) -->
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h6 class="pres-title"><i class="bi bi-box-seam me-1"></i>Presentaciones (opcional)</h6>
                                <button type="button" class="btn-flat btn-sm btn-outline-blue waves-effect" id="btnAgregarPres">
                                    <i class="bi bi-plus-lg"></i> Agregar presentación
                                </button>
                            </div>
                            <p class="form-hint mb-2">
                                Para vender o comprar el mismo producto en caja. Indique cuántas unidades trae y el precio de la <strong>caja completa</strong>. El stock sigue contándose en unidades.
                            </p>

                            <!-- Antes era una cuadrícula de .row; ahora tabla compacta con inputs pequeños -->
                            <div class="table-wrap">
                                <table class="table table-sm pres-table">
                                    <thead class="hide" id="presEncabezado">
                                        <tr>
                                            <th style="width:20%">Nombre</th>
                                            <th style="width:15%">Código de barras</th>
                                            <th style="width:12%">Unidades que trae</th>
                                            <th style="width:15%">Precio compra</th>
                                            <th style="width:15%">Precio venta</th>
                                            <th style="width:15%">Precio mayorista</th>
                                            <th style="width:8%"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="presentaciones"></tbody>
                                </table>
                            </div>
                        </form>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn waves-effect waves-light" id="btnGuardar">Guardar</button>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="table-wrap" id="dgvDatos_wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Categoría</th>
                                <th class="text-end">P. compra</th>
                                <th class="text-end">P. venta</th>
                                <th class="text-end">P. mayorista</th>
                                <th class="text-center">ISV</th>
                                <th class="text-end">Stock</th>
                                <th>Presentaciones</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

            </div><!-- /card-content -->
        </div><!-- /card -->
    </div>
</div>

<style>
    /* DataTables ajustado al tema Materialize del sistema */
    #dgvDatos_wrap .dt-container {
        font-size: 14px;
    }

    #dgvDatos_wrap .dt-container select.dt-input {
        display: inline-block;
        width: auto;
        height: 34px;
        margin: 0 6px;
        padding: 0 6px;
        border: 1px solid #cfd8dc;
        border-radius: 4px;
        background: #fff;
    }

    #dgvDatos_wrap table.dataTable {
        width: 100% !important;
        border-collapse: collapse;
    }

    #dgvDatos_wrap table.dataTable>thead>tr>th,
    #dgvDatos_wrap table.dataTable>tbody>tr>td {
        padding: 8px 10px;
    }

    #dgvDatos_wrap table.dataTable>thead>tr>th {
        padding-right: 26px;
        /* espacio para las flechas de orden */
    }

    #dgvDatos_wrap table.dataTable>thead>tr>th.dt-orderable-none {
        padding-right: 10px;
    }

    /* Fila de filtros por columna */
    #dgvDatos_wrap thead tr.fila-filtros th {
        padding: 4px 6px !important;
        background: #f5f8fb;
        font-weight: normal;
    }

    #dgvDatos_wrap thead tr.fila-filtros input,
    #dgvDatos_wrap thead tr.fila-filtros select {
        display: block;
        width: 100%;
        height: 30px;
        margin: 0;
        padding: 0 3px;
        font-size: 13px;
        background: #fff;
        border: 1px solid #cfd8dc;
        border-radius: 4px;
        box-sizing: border-box;
    }

    #dgvDatos_wrap thead tr.fila-filtros input:focus,
    #dgvDatos_wrap thead tr.fila-filtros select:focus {
        outline: none;
        border-color: #1976d2;
        box-shadow: 0 0 0 2px rgba(25, 118, 210, .15);
    }

    /* Materialize le da estilos globales a <nav> (fondo rosado, 56px de alto): se anulan en la paginación */
    #dgvDatos_wrap .dt-paging nav {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        width: auto;
        height: auto;
        line-height: normal;
        background: transparent;
        box-shadow: none;
        color: inherit;
    }

    #dgvDatos_wrap .dt-paging .dt-paging-button {
        background: transparent;
        border: 1px solid transparent;
        color: #455a64;
        cursor: pointer;
        min-width: 32px;
        height: 32px;
        line-height: 1;
    }

    #dgvDatos_wrap .dt-paging .dt-paging-button:hover:not(.disabled):not(.current) {
        background: #e3f2fd;
        color: #1976d2;
    }

    #dgvDatos_wrap .dt-paging .dt-paging-button.disabled {
        opacity: .4;
        cursor: default;
    }

    #dgvDatos_wrap .dt-paging .dt-paging-button {
        margin: 0 2px;
        padding: 4px 10px;
        border-radius: 4px;
    }

    #dgvDatos_wrap .dt-paging .dt-paging-button.current {
        background: #1976d2;
        color: #fff !important;
        border-color: #1976d2;
    }
</style>

<?php include __DIR__ . '/galeria.php'; ?>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ProductoController.php';

        // Librería DataTables (copiada en el proyecto; si no está, se baja de internet como respaldo)
        const DT_BASE = '/src/assets/vendor/datatables/';
        const DT_CDN = 'https://cdn.datatables.net/2.1.8/';

        // ---------- utilidades ----------
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const money = n => parseFloat(n || 0).toFixed(2);
        const qty = n => {
            const v = parseFloat(n || 0);
            return Number.isInteger(v) ? String(v) : v.toFixed(3).replace(/\.?0+$/, '');
        };
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;

        // ---------- modal (Materialize) ----------
        // onCloseEnd reemplaza a $('#productModal').on('hidden.bs.modal', ...)
        const modal = M.Modal.init(document.getElementById('productModal'), {
            onCloseEnd: limpiar
        });

        $('#btnNuevo').on('click', function() {
            limpiar();
            modal.open();
        });

        // ---------- tabla (plugin DataTables) ----------
        let dt = null;
        const COL_TEXTO = [0, 1, 8]; // Código, Nombre, Presentaciones: caja de texto
        const COL_LISTA = [2, 6]; // Categoría, ISV: lista desplegable
        const COL_NUM = [3, 4, 5, 7]; // precios y stock: admite >50, <=20, 10-30 o valor exacto

        function cargarLibreria(cb) {
            if ($.fn.DataTable) return cb();
            const css = href => {
                if (!$('link[data-dt]').length) $('<link rel="stylesheet" data-dt="1">').attr('href', href).appendTo('head');
            };
            css(DT_BASE + 'dataTables.min.css');
            $.getScript(DT_BASE + 'dataTables.min.js').done(cb).fail(function() {
                $('link[data-dt]').remove();
                css(DT_CDN + 'css/dataTables.dataTables.min.css');
                $.getScript(DT_CDN + 'js/dataTables.min.js').done(cb)
                    .fail(() => alert('No se pudo cargar la librería de tablas (DataTables). Revise la carpeta ' + DT_BASE));
            });
        }

        // Interpreta el filtro numérico: ">50", ">=10", "<5", "<=20", "10-30" o un valor exacto
        function filtroNumero(txt) {
            txt = String(txt || '').trim().replace(/,/g, '');
            let m;
            if (!txt) return null;
            if ((m = txt.match(/^(>=|<=|>|<|=)\s*(-?\d+(?:\.\d+)?)$/))) {
                const n = parseFloat(m[2]);
                return {
                    '>': v => v > n,
                    '>=': v => v >= n,
                    '<': v => v < n,
                    '<=': v => v <= n,
                    '=': v => v === n
                } [m[1]];
            }
            if ((m = txt.match(/^(-?\d+(?:\.\d+)?)\s*-\s*(-?\d+(?:\.\d+)?)$/))) {
                const a = parseFloat(m[1]),
                    b = parseFloat(m[2]);
                return v => v >= Math.min(a, b) && v <= Math.max(a, b);
            }
            if (/^-?\d+(?:\.\d+)?$/.test(txt)) {
                const n = parseFloat(txt);
                return v => v === n;
            }
            return null; // texto no válido: no filtra
        }

        // Texto de una columna: escapado al mostrarse, tal cual al ordenar/filtrar
        const texto = (d, t) => t === 'display' ? esc(d) : (d ?? '');

        // ---------- imagen del producto ----------
        let imgBlob = null; // imagen nueva elegida (ya reducida)
        let imgQuitar = false; // true = borrar la imagen existente al guardar

        // Las imágenes son archivos en la carpeta imagenes/productos; la base guarda solo el nombre
        const RUTA_IMG = '../../imagenes/productos/';
        const urlImagen = nombre => RUTA_IMG + encodeURIComponent(nombre);
        const miniatura = r => r.Imagen ?
            `<img src="${urlImagen(r.Imagen)}" loading="lazy" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:4px;border:1px solid #e0e0e0;">` :
            `<span style="width:36px;height:36px;border-radius:4px;background:#f1f1f1;display:inline-flex;align-items:center;justify-content:center;color:#bdbdbd;"><i class="bi bi-image"></i></span>`;

        function verImagen(src) {
            if (src) {
                $('#imgPrev').attr('src', src).removeClass('d-none');
                $('#imgIcono').addClass('d-none');
                $('#btnQuitarImg').removeClass('d-none');
            } else {
                $('#imgPrev').addClass('d-none').removeAttr('src');
                $('#imgIcono').removeClass('d-none');
                $('#btnQuitarImg').addClass('d-none');
            }
        }

        // Reduce la imagen a 1000 px máx. en el navegador (más rápido de subir y de cargar)
        function reducirImagen(file, ok, fallo) {
            const url = URL.createObjectURL(file);
            const im = new Image();
            im.onload = function() {
                const e = Math.min(1, 1000 / Math.max(im.width, im.height));
                const c = document.createElement('canvas');
                c.width = Math.max(1, Math.round(im.width * e));
                c.height = Math.max(1, Math.round(im.height * e));
                const x = c.getContext('2d');
                const conAlfa = file.type !== 'image/jpeg';
                if (!conAlfa) {
                    x.fillStyle = '#fff';
                    x.fillRect(0, 0, c.width, c.height);
                }
                x.drawImage(im, 0, 0, c.width, c.height);
                c.toBlob(b => {
                    URL.revokeObjectURL(url);
                    b ? ok(b) : fallo();
                }, conAlfa ? 'image/png' : 'image/jpeg', 0.85);
            };
            im.onerror = function() {
                URL.revokeObjectURL(url);
                fallo();
            };
            im.src = url;
        }

        $('#btnImagen').on('click', () => $('#fileImagen').trigger('click'));
        $('#fileImagen').on('change', function() {
            const f = this.files[0];
            this.value = '';
            if (!f) return;
            if (!/^image\/(jpeg|png|webp|gif)$/.test(f.type)) {
                alert('Elija una imagen JPG, PNG, WEBP o GIF.');
                return;
            }
            reducirImagen(f, function(b) {
                if (b.size > 1500000) {
                    alert('La imagen sigue pesando más de 1.5 MB. Use una más pequeña.');
                    return;
                }
                imgBlob = b;
                imgQuitar = false;
                verImagen(URL.createObjectURL(b));
            }, () => alert('No se pudo leer la imagen.'));
        });
        $('#btnQuitarImg').on('click', function() {
            imgBlob = null;
            imgQuitar = true;
            verImagen(null);
        });
        // Si el archivo no existe en la carpeta, se muestra el ícono
        $('#imgPrev').on('error', function() {
            if (!imgBlob) verImagen(null);
        });

        // Sube la imagen (o la quita) después de guardar el producto; luego llama a fin()
        function subirImagen(idProd, fin) {
            if (!imgBlob && !imgQuitar) return fin();
            const fd = new FormData();
            fd.append('action', 'imagen_guardar');
            fd.append('id', idProd);
            if (imgQuitar && !imgBlob) fd.append('quitar', '1');
            else fd.append('imagen', imgBlob, 'producto.' + (imgBlob.type === 'image/png' ? 'png' : 'jpg'));
            $.ajax({
                url: API,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(r) {
                    if (!r.success) alert('El producto se guardó, pero la imagen no: ' + (r.error || 'Desconocido'));
                },
                error: function(xhr) {
                    alert('El producto se guardó, pero la imagen no: ' + errorDe(xhr, 'error al subir'));
                },
                complete: fin
            });
        }

        function iniciarTabla() {
            const $thead = $('#dgvDatos thead');
            // Segunda fila del encabezado: un filtro por columna
            const $f = $('<tr class="fila-filtros"></tr>');
            $thead.find('tr:first th').each(function(i) {
                const $th = $('<th></th>');
                if (COL_TEXTO.includes(i)) {
                    $th.append('<input type="text" class="browser-default" placeholder="Filtrar" autocomplete="off" data-col="' + i + '">');
                } else if (COL_NUM.includes(i)) {
                    $th.append('<input type="text" class="browser-default text-end" placeholder="ej. >50" title="Use >50, <=20, 10-30 o un valor exacto" autocomplete="off" data-col="' + i + '" data-num="1">');
                } else if (COL_LISTA.includes(i)) {
                    $th.append('<select class="browser-default" data-col="' + i + '"><option value="">Todos</option></select>');
                }
                $f.append($th);
            });
            $thead.append($f);

            // Filtros numéricos (una sola vez por pantalla)
            const filtrosNum = {};
            if (window.__dtProdSearch) {
                const k = $.fn.dataTable.ext.search.indexOf(window.__dtProdSearch);
                if (k >= 0) $.fn.dataTable.ext.search.splice(k, 1);
            }
            window.__dtProdSearch = function(settings, data) {
                const tabla = settings.table || settings.nTable; // DataTables 3 / 2
                if (!tabla || tabla.id !== 'dgvDatos') return true;
                for (const col in filtrosNum) {
                    const v = parseFloat(String(data[col]).replace(/,/g, ''));
                    if (isNaN(v) || !filtrosNum[col](v)) return false;
                }
                return true;
            };
            $.fn.dataTable.ext.search.push(window.__dtProdSearch);

            dt = $('#dgvDatos').DataTable({
                titleRow: true, // el orden se hace con la primera fila del encabezado
                order: [], // conserva el orden que viene del servidor
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                // Cada columna dice cómo se MUESTRA, cómo se ORDENA y cómo se FILTRA
                columns: [{
                        data: 'Codigo',
                        render: texto
                    },
                    {
                        data: 'Nombre',
                        render: (d, t, row) => t === 'display' ?
                            `<div class="d-flex align-items-center" style="gap:8px;">${miniatura(row)}<span>${esc(d)}</span></div>` : (d ?? '')
                    },
                    {
                        data: 'Categoria',
                        render: texto
                    },
                    {
                        data: 'PrecioCompra',
                        className: 'text-end',
                        render: (d, t) => t === 'display' || t === 'filter' ? money(d) : (parseFloat(d) || 0)
                    },
                    {
                        data: 'PrecioVenta',
                        className: 'text-end',
                        render: (d, t) => t === 'display' || t === 'filter' ? money(d) : (parseFloat(d) || 0)
                    },
                    {
                        data: 'PrecioMayorista',
                        className: 'text-end',
                        render: function(d, t) {
                            const n = parseFloat(d) > 0 ? parseFloat(d) : null;
                            if (t === 'display') return n !== null ? money(n) : '<span class="text-muted">—</span>';
                            if (t === 'filter') return n !== null ? money(n) : '';
                            return n !== null ? n : -1; // sin precio mayorista
                        }
                    },
                    {
                        data: 'AplicaISV',
                        className: 'text-center',
                        render: (d, t) => t === 'display' || t === 'filter' ? (parseInt(d) ? 'Sí' : 'Exento') : (parseInt(d) ? 1 : 0)
                    },
                    {
                        data: 'Stock',
                        className: 'text-end nowrap',
                        render: function(d, t, row) {
                            if (t === 'display') {
                                const min = parseFloat(row.StockMinimo);
                                const bajo = min > 0 && parseFloat(d) <= min;
                                return `${qty(d)} ${esc(row.Unidad)} ${bajo ? '<span class="chip chip-sm chip-danger">Bajo</span>' : ''}`;
                            }
                            if (t === 'filter') return `${qty(d)} ${row.Unidad}`;
                            return parseFloat(d) || 0;
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        render: function(d, t, row) {
                            const pr = row.Presentaciones || [];
                            if (t !== 'display') return pr.map(x => x.Nombre).join(' ');
                            return pr.length ?
                                pr.map(x => `<span class="chip chip-sm">${esc(x.Nombre)} (${qty(x.Factor)})</span>`).join('') :
                                '<span class="text-muted">—</span>';
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-center nowrap',
                        render: (d, t, row) => `
                            <button class="btn-small waves-effect waves-light btn-editar" data-id="${row.IdProducto}" title="Editar"><i class="bi bi-pencil"></i></button>
                            <button class="btn-small teal waves-effect waves-light btn-galeria" data-id="${row.IdProducto}" title="Imágenes del producto"><i class="bi bi-images"></i></button>
                            <button class="btn-small red waves-effect waves-light btn-eliminar" data-id="${row.IdProducto}" title="Dar de baja"><i class="bi bi-trash"></i></button>`
                    }
                ],
                layout: {
                    topStart: 'pageLength',
                    topEnd: null,
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                language: {
                    emptyTable: 'No hay productos registrados aún.',
                    zeroRecords: 'No se encontraron productos con ese filtro.',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ productos',
                    infoEmpty: 'Sin productos',
                    infoFiltered: '(filtrado de _MAX_)',
                    lengthLabels: {
                        '-1': 'Todos'
                    },
                    paginate: {
                        first: '«',
                        previous: '‹',
                        next: '›',
                        last: '»'
                    },
                    lengthMenu: 'Mostrar _MENU_ por página'
                },
                initComplete: function() {
                    $('#dgvDatos_wrap select.dt-input').addClass('browser-default');
                }
            });

            // Filtros por columna
            const escRe = $.fn.dataTable.util.escapeRegex;
            $thead.on('input change', 'tr.fila-filtros input[data-col], tr.fila-filtros select[data-col]', function() {
                const col = parseInt($(this).data('col'));
                const val = $(this).val();
                if ($(this).is('[data-num]')) {
                    const fn = filtroNumero(val);
                    if (fn) filtrosNum[col] = fn;
                    else delete filtrosNum[col];
                    dt.draw();
                } else if ($(this).is('select')) {
                    dt.column(col).search(val ? '^' + escRe(val) + '$' : '', true, false).draw();
                } else {
                    dt.column(col).search(val).draw();
                }
            });
        }

        // Rellena la lista de Categoría con lo que existe en la tabla (conserva la selección)
        function llenarListas(data) {
            const cats = [...new Set(data.map(p => p.Categoria).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'es', {
                sensitivity: 'base'
            }));
            const $c = $('#dgvDatos thead select[data-col="2"]');
            const actual = $c.val();
            $c.html('<option value="">Todas</option>' + cats.map(x => `<option value="${esc(x)}">${esc(x)}</option>`).join('')).val(cats.includes(actual) ? actual : '');
            const $i = $('#dgvDatos thead select[data-col="6"]');
            if (!$i.find('option[value="Sí"]').length) $i.html('<option value="">Todos</option><option value="Sí">Sí</option><option value="Exento">Exento</option>');
        }

        // ---------- filtro general (caja "Buscar producto") ----------
        $('#txtFiltro').on('input', function() {
            if (dt) dt.search($(this).val()).draw();
        });

        // ---------- listado ----------
        function cargarProductos() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'listar'
                },
                dataType: 'json',
                success: function(data) {
                    // Se recarga sin destruir la tabla: conserva página, orden y filtros
                    dt.clear();
                    dt.rows.add(data);
                    dt.draw(false);
                    llenarListas(data);
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al cargar productos'));
                }
            });
        }

        // ---------- catálogos ----------
        // Como son <select class="browser-default">, basta con agregar las opciones (no hay que reinicializar nada)
        $.get(API, {
            action: 'categorias'
        }, function(data) {
            const select = $('#categoria');
            data.forEach(c => select.append(new Option(c.Categoria, c.IdCategoria)));
        }, 'json').fail(xhr => alert(errorDe(xhr, 'Error al cargar categorías')));

        // Nueva categoría desde el mismo formulario (botón +)
        function cerrarNuevaCat() {
            $('#boxNuevaCat').hide();
            $('#txtNuevaCat').val('');
            $('#errNuevaCat').text('');
        }
        $('#btnNuevaCat').on('click', function() {
            $('#boxNuevaCat').toggle();
            if ($('#boxNuevaCat').is(':visible')) $('#txtNuevaCat').focus();
        });
        $('#btnCancelarCat').on('click', cerrarNuevaCat);
        $('#txtNuevaCat').on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#btnGuardarCat').click();
            } else if (e.key === 'Escape') cerrarNuevaCat();
        });
        $('#btnGuardarCat').on('click', function() {
            const nombre = $('#txtNuevaCat').val().trim();
            if (!nombre) return $('#errNuevaCat').text('Escriba el nombre de la categoría.');
            const $b = $(this).prop('disabled', true);
            $.post('../../controllers/CategoriaController.php', {
                    action: 'crear',
                    descripcion: nombre
                }, function(r) {
                    if (!r.success) return $('#errNuevaCat').text(r.error || 'No se pudo crear la categoría.');
                    const op = new Option(nombre.replace(/\s+/g, ' '), r.id);
                    const $s = $('#categoria');
                    // mantiene el orden alfabético de la lista
                    let puesto = false;
                    $s.find('option[value!=""]').each(function() {
                        if (this.text.localeCompare(op.text, 'es', {
                                sensitivity: 'base'
                            }) > 0) {
                            $(this).before(op);
                            puesto = true;
                            return false;
                        }
                    });
                    if (!puesto) $s.append(op);
                    $s.val(r.id);
                    cerrarNuevaCat();
                }, 'json').fail(xhr => $('#errNuevaCat').text(errorDe(xhr, 'No se pudo crear la categoría.')))
                .always(() => $b.prop('disabled', false));
        });

        // Nueva unidad desde el mismo formulario (botón +)
        function cerrarNuevaUni() {
            $('#boxNuevaUni').hide();
            $('#txtUniPrefijo, #txtUniNombre').val('');
            $('#chkUniDec').prop('checked', false);
            $('#errNuevaUni').text('');
        }
        $('#btnNuevaUni').on('click', function() {
            $('#boxNuevaUni').toggle();
            if ($('#boxNuevaUni').is(':visible')) $('#txtUniPrefijo').focus();
        });
        $('#btnCancelarUni').on('click', cerrarNuevaUni);
        $('#txtUniPrefijo, #txtUniNombre').on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#btnGuardarUni').click();
            } else if (e.key === 'Escape') cerrarNuevaUni();
        });
        $('#btnGuardarUni').on('click', function() {
            const prefijo = $('#txtUniPrefijo').val().trim().toUpperCase();
            const nombre = $('#txtUniNombre').val().trim();
            if (!prefijo || !nombre) return $('#errNuevaUni').text('Escriba el prefijo y el nombre de la unidad.');
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'unidad_crear',
                    prefijo,
                    nombre,
                    decimales: $('#chkUniDec').is(':checked') ? 1 : 0
                }, function(r) {
                    if (!r.success) return $('#errNuevaUni').text(r.error || 'No se pudo crear la unidad.');
                    UNI_DEC[r.id] = $('#chkUniDec').is(':checked') ? 1 : 0;
                    $('#unidad').append(new Option(nombre + ' (' + prefijo + ')', r.id));
                    $('#unidad').val(r.id);
                    cerrarNuevaUni();
                    syncUniDec();
                }, 'json').fail(xhr => $('#errNuevaUni').text(errorDe(xhr, 'No se pudo crear la unidad.')))
                .always(() => $b.prop('disabled', false));
        });

        // Casilla "se vende por fracción" de la unidad elegida
        const UNI_DEC = {};

        $.get(API, {
            action: 'unidades'
        }, function(data) {
            const select = $('#unidad');
            data.forEach(u => {
                UNI_DEC[u.IdUnidad] = parseInt(u.PermiteDecimales) || 0;
                select.append(new Option(`${u.Nombre} (${u.Prefijo})`, u.IdUnidad));
            });
            syncUniDec();
        }, 'json').fail(xhr => alert(errorDe(xhr, 'Error al cargar unidades')));

        function syncUniDec() {
            const id = $('#unidad').val();
            $('#lblUnidadDec').toggle(!!id);
            $('#chkUnidadDec').prop('checked', !!UNI_DEC[id]);
        }
        $('#unidad').on('change', syncUniDec);
        $('#chkUnidadDec').on('change', function() {
            const id = $('#unidad').val();
            const $c = $(this).prop('disabled', true);
            const v = $c.is(':checked') ? 1 : 0;
            $.post(API, {
                action: 'unidad_decimales',
                id,
                valor: v
            }, function(r) {
                if (!r.success) {
                    alert(r.error || 'No se pudo cambiar la unidad.');
                    return $c.prop('checked', !v);
                }
                UNI_DEC[id] = v;
            }, 'json').fail(xhr => {
                alert(errorDe(xhr, 'No se pudo cambiar la unidad.'));
                $c.prop('checked', !v);
            }).always(() => $c.prop('disabled', false));
        });

        // ---------- presentaciones ----------
        function actualizarEncabezadoPres() {
            const hay = $('#presentaciones .fila-pres').length > 0;
            $('#presEncabezado').toggleClass('hide', !hay);
        }

        function agregarFilaPres(p = {}) {
            $('#presentaciones').append(`
                <tr class="fila-pres" data-id="${p.IdPresentacion || ''}">
                    <td>
                        <input type="text" class="browser-default input-sm pres-nombre" maxlength="50"
                               placeholder="Caja x12" value="${esc(p.Nombre)}" required>
                    </td>
                    <td>
                        <input type="text" class="browser-default input-sm pres-codigo" maxlength="50"
                               placeholder="Opcional" value="${esc(p.Codigo)}">
                    </td>
                    <td>
                        <input type="number" class="browser-default input-sm text-end pres-factor" min="1.001" step="any"
                               placeholder="12" value="${p.Factor ? qty(p.Factor) : ''}" required>
                    </td>
                    <td>
                        <input type="number" class="browser-default input-sm text-end pres-compra" min="0" step="0.01"
                               value="${p.PrecioCompra !== undefined ? money(p.PrecioCompra) : '0.00'}" required>
                    </td>
                    <td>
                        <input type="number" class="browser-default input-sm text-end pres-venta" min="0" step="0.01"
                               value="${p.PrecioVenta !== undefined ? money(p.PrecioVenta) : '0.00'}" required>
                    </td>
                    <td>
                        <input type="number" class="browser-default input-sm text-end pres-mayorista" min="0" step="0.01"
                               placeholder="Opcional" value="${p.PrecioMayorista ? money(p.PrecioMayorista) : ''}">
                    </td>
                    <td class="text-end">
                        <button type="button" class="btn-flat btn-xs btn-outline-red btn-quitar-pres" title="Quitar">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </td>
                </tr>`);
            actualizarEncabezadoPres();
        }

        $('#btnAgregarPres').on('click', () => agregarFilaPres());
        $('#presentaciones').on('click', '.btn-quitar-pres', function() {
            $(this).closest('.fila-pres').remove();
            actualizarEncabezadoPres();
        });

        function recolectarPresentaciones() {
            return $('#presentaciones .fila-pres').map(function() {
                const $r = $(this);
                return {
                    IdPresentacion: $r.data('id') || null,
                    nombre: $r.find('.pres-nombre').val().trim(),
                    codigo: $r.find('.pres-codigo').val().trim(),
                    factor: parseFloat($r.find('.pres-factor').val()),
                    precioCompra: parseFloat($r.find('.pres-compra').val()) || 0,
                    precioVenta: parseFloat($r.find('.pres-venta').val()) || 0,
                    precioMayorista: $r.find('.pres-mayorista').val()
                };
            }).get();
        }

        // ---------- guardar ----------
        $('#btnGuardar').on('click', function() {
            const form = document.getElementById('productForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const id = $('#idProducto').val();
            const formData = {
                action: id ? 'actualizar' : 'guardar',
                id: id || null,
                codigo: $('#txtCodigo').val().trim(),
                nombre: $('#txtNombre').val().trim(),
                categoria: $('#categoria').val(),
                unidad: $('#unidad').val(),
                precioCompra: $('#txtPrecioCompra').val(),
                precioVenta: $('#txtPrecioVenta').val(),
                precioMayorista: $('#txtPrecioMayorista').val(),
                aplicaISV: $('#chkExento').is(':checked') ? 0 : 1,
                stock: $('#txtStock').val(),
                stockMinimo: $('#txtStockMinimo').val(),
                fechaVencimiento: $('#txtVence').val(),
                presentaciones: JSON.stringify(recolectarPresentaciones())
            };

            const $btn = $(this).prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        subirImagen(id || response.id, function() {
                            modal.close(); // antes: $('#productModal').modal('hide')
                            cargarProductos();
                        });
                    } else {
                        alert('Error: ' + (response.error || 'Desconocido'));
                    }
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al guardar producto'));
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });

        // ---------- editar ----------
        // ---------- galería de imágenes ----------
        function abrirGaleria(id, nombre) {
            GaleriaProducto.abrir(id, nombre, function() {
                cargarProductos(); // refresca la miniatura de la lista
            });
        }
        $('#dgvDatos tbody').on('click', '.btn-galeria', function() {
            const fila = dt.row($(this).closest('tr')).data();
            abrirGaleria(fila.IdProducto, fila.Nombre);
        });
        $('#btnGaleriaForm').on('click', function() {
            abrirGaleria(parseInt($('#idProducto').val()), $('#txtNombre').val());
        });

        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            const id = $(this).data('id');
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'obtener',
                    id: id
                },
                dataType: 'json',
                success: function(resp) {
                    if (!resp.success) {
                        alert('Error: ' + (resp.error || 'Desconocido'));
                        return;
                    }
                    const p = resp.data;
                    limpiar();
                    $('#idProducto').val(p.IdProducto);
                    $('#txtCodigo').val(p.Codigo);
                    $('#txtNombre').val(p.Nombre);
                    $('#categoria').val(p.IdCategoria);
                    $('#unidad').val(p.IdUnidad);
                    syncUniDec();
                    $('#txtPrecioCompra').val(money(p.PrecioCompra));
                    $('#txtPrecioVenta').val(money(p.PrecioVenta));
                    $('#txtPrecioMayorista').val(p.PrecioMayorista ? money(p.PrecioMayorista) : '');
                    $('#chkExento').prop('checked', parseInt(p.AplicaISV) !== 1);
                    $('#txtStock').val(qty(p.Stock)).prop('disabled', true);
                    $('#stockAyuda').text('El stock cambia con compras, ventas y ajustes de inventario.');
                    $('#txtStockMinimo').val(qty(p.StockMinimo));
                    $('#txtVence').val(p.FechaVencimiento ? String(p.FechaVencimiento).substring(0, 10) : '');
                    p.presentaciones.forEach(agregarFilaPres);
                    verImagen(p.Imagen ? urlImagen(p.Imagen) : null);
                    $('#imgFilaUnica').addClass('d-none'); // al editar, las imágenes se manejan en la galería
                    $('#imgFilaGaleria').removeClass('d-none');
                    $('#productModalLabel').text('Editar Producto');

                    M.updateTextFields(); // sube los labels de los campos con valor
                    modal.open(); // antes: $('#productModal').modal('show')
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al cargar producto'));
                }
            });
        });

        // ---------- eliminar (baja lógica) ----------
        $('#dgvDatos tbody').on('click', '.btn-eliminar', function() {
            if (!confirm('¿Confirma que desea dar de baja este producto?')) return;
            $.ajax({
                url: API,
                method: 'POST',
                data: {
                    action: 'eliminar',
                    id: $(this).data('id')
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        cargarProductos();
                    } else {
                        alert('Error: ' + (response.error || 'Desconocido'));
                    }
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al eliminar producto'));
                }
            });
        });

        // ---------- limpiar ----------
        function limpiar() {
            $('#productForm')[0].reset();
            syncUniDec();
            cerrarNuevaCat();
            cerrarNuevaUni();
            $('#idProducto').val('');
            $('#txtStock').prop('disabled', false).val('0');
            $('#stockAyuda').text('');
            $('#chkExento').prop('checked', false);
            $('#presentaciones').empty();
            actualizarEncabezadoPres();
            imgBlob = null;
            imgQuitar = false;
            verImagen(null);
            $('#imgFilaUnica').removeClass('d-none');
            $('#imgFilaGaleria').addClass('d-none');
            $('#productModalLabel').text('Agregar Producto');

            // Quita los estados rojo/verde de .validate y reacomoda labels
            $('#productForm input').removeClass('valid invalid');
            M.updateTextFields();
        }

        limpiar();
        cargarLibreria(function() {
            iniciarTabla();
            cargarProductos();
        });
    };
</script>