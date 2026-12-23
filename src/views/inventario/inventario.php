<style>
    .card-link {
        cursor: pointer;
    }

    .card-link:hover {
        box-shadow: var(--shadow-md);
    }

    .font-mono {
        font-family: ui-monospace, Consolas, monospace;
    }
</style>

<div class="row">
    <div class="col s12">

        <!-- Resumen -->
        <div class="row mb-0">
            <div class="col s12 m6 l3">
                <div class="card card-left-primary card-compact">
                    <div class="card-content">
                        <div class="kv-label">Valor del inventario (a costo)</div>
                        <div class="fs-4 fw-bold" id="resCosto">L 0.00</div>
                        <div class="text-sm text-muted">A precio de venta: <span id="resVenta">L 0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-success card-compact card-link" data-estado="Disponible">
                    <div class="card-content">
                        <div class="kv-label">Productos activos</div>
                        <div class="fs-4 fw-bold" id="resProductos">0</div>
                        <div class="text-sm text-muted">Clic para ver los que tienen existencia</div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-danger card-compact">
                    <div class="card-content">
                        <div class="kv-label">Sin existencia / bajo mínimo</div>
                        <div class="fs-4 fw-bold">
                            <a class="text-danger card-link" data-estado="Agotado"><span id="resAgotados">0</span> agotados</a>
                        </div>
                        <div class="text-sm"><a class="card-link text-warning fw-bold" data-estado="Bajo"><span id="resBajo">0</span> bajo el mínimo</a></div>
                    </div>
                </div>
            </div>
            <div class="col s12 m6 l3">
                <div class="card card-left-warning card-compact card-link" data-estado="Vencimiento">
                    <div class="card-content">
                        <div class="kv-label">Por vencer (30 días) o vencidos</div>
                        <div class="fs-4 fw-bold" id="resVencer">0</div>
                        <div class="text-sm text-muted">Clic para ver el detalle</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-boxes-stacked me-2"></i>Inventario
                </h3>
                <div class="d-flex gap-2">
                    <button type="button" class="btn-small green darken-1 waves-effect waves-light" id="btnExcel" title="Exportar a Excel con los filtros actuales">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </button>
                    <button type="button" class="btn-small red darken-1 waves-effect waves-light" id="btnPdf" title="Exportar a PDF con los filtros actuales">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </button>
                </div>
            </div>

            <div class="card-content">

                <!-- Filtros -->
                <div class="row filtros-row">
                    <div class="col s12 m5">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtFiltro" autocomplete="off">
                            <label for="txtFiltro">Buscar por nombre o código (producto o caja)...</label>
                        </div>
                    </div>
                    <div class="col s12 m3">
                        <div class="select-field">
                            <label for="cmbCategoria">Categoría</label>
                            <select id="cmbCategoria" class="browser-default">
                                <option value="">Todas</option>
                            </select>
                        </div>
                    </div>
                    <div class="col s12 m4">
                        <div class="select-field">
                            <label for="cmbEstado">Estado</label>
                            <select id="cmbEstado" class="browser-default">
                                <option value="">Todos</option>
                                <option value="Disponible">Con existencia</option>
                                <option value="Agotado">Agotados</option>
                                <option value="Bajo">Bajo el mínimo</option>
                                <option value="Vencimiento">Por vencer o vencidos</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th class="text-end">Stock</th>
                                <th>Cajas / presentaciones</th>
                                <th class="text-end">Mínimo</th>
                                <th class="text-end">Costo</th>
                                <th class="text-end">Valor a costo</th>
                                <th>Vence</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot class="tfoot-light">
                            <tr>
                                <td colspan="6" class="text-end">Total del listado</td>
                                <td class="text-end" id="totalListado">L 0.00</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div><!-- /card-content -->
        </div><!-- /card -->
    </div>
</div>

<!-- Modal: kardex -->
<div id="kardexModal" class="modal modal-lg">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title"><i class="bi bi-journal-text"></i> <span id="kTitulo">Kardex</span></h5>
            <a href="#!" class="modal-x modal-close" aria-label="Cerrar">&times;</a>
        </div>

        <div class="kv-row mb-2">
            <div>
                <div class="kv-label">Stock actual</div>
                <div class="fs-4 fw-bold" id="kStock"></div>
            </div>
            <div>
                <div class="kv-label">Código</div>
                <div class="fs-5 font-mono" id="kCodigo"></div>
            </div>
        </div>

        <div class="row row-flex mb-0">
            <div class="input-field col s6 m3">
                <input type="date" id="kDesde">
                <label for="kDesde" class="active">Desde</label>
            </div>
            <div class="input-field col s6 m3">
                <input type="date" id="kHasta">
                <label for="kHasta" class="active">Hasta</label>
            </div>
            <div class="col s12 m6 mb-3">
                <button type="button" class="btn-flat waves-effect" id="btnKFiltrar"><i class="bi bi-funnel"></i> Filtrar</button>
                <button type="button" class="btn-flat waves-effect" id="btnKLimpiar">Quitar filtro</button>
            </div>
        </div>
        <p class="form-hint">Se muestran los últimos 300 movimientos. Las cantidades están en unidad base.</p>

        <div class="table-wrap">
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Movimiento</th>
                        <th>Referencia</th>
                        <th class="text-end">Cantidad</th>
                        <th class="text-end">Stock resultante</th>
                        <th>Usuario</th>
                        <th>Observación</th>
                    </tr>
                </thead>
                <tbody id="kBody"></tbody>
            </table>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
    </div>
</div>

<!-- Modal: ajuste por conteo físico -->
<div id="ajusteModal" class="modal modal-sm">
    <div class="modal-content">
        <h5 class="modal-title"><i class="bi bi-sliders"></i> Ajustar stock</h5>

        <div class="alert-box alert-danger d-none" id="ajError"></div>
        <input type="hidden" id="ajId">

        <div class="mb-3">
            <div class="fw-bold" id="ajNombre"></div>
            <div class="text-sm text-muted">Stock actual: <strong id="ajActual"></strong> <span id="ajUnidad"></span></div>
        </div>

        <div class="input-field">
            <input type="number" id="ajContado" min="0" step="0.001" autocomplete="off">
            <label for="ajContado">Stock contado (unidades)</label>
            <span class="helper-text" id="ajDif"></span>
        </div>

        <div class="input-field">
            <input type="text" id="ajMotivo" maxlength="250" autocomplete="off">
            <label for="ajMotivo">Motivo del ajuste</label>
            <span class="helper-text">Ej: conteo físico, mercadería dañada, caja rota.</span>
        </div>

        <div class="alert-box alert-info">
            El stock quedará exactamente en lo contado y el cambio se guarda en el kardex.
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnAjustar">Guardar ajuste</button>
    </div>
</div>

<!-- Modal: imagen del producto -->
<div id="imagenModal" class="modal modal-sm">
    <div class="modal-content">
        <h5 class="modal-title"><i class="bi bi-image"></i> Imagen del producto</h5>
        <div class="fw-bold mb-2" id="imNombre"></div>
        <div class="center-align">
            <div style="width:200px;height:200px;margin:0 auto;border:1px dashed #bdbdbd;border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden;background:#fafafa;">
                <img id="imPrev" class="d-none" alt="Imagen del producto" style="max-width:100%;max-height:100%;">
                <i class="bi bi-image" id="imIcono" style="font-size:3.5rem;color:#bdbdbd;"></i>
            </div>
            <div class="text-sm text-muted mt-2" id="imEstado">Procesando...</div>
        </div>
        <input type="file" id="imArchivo" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none">
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect red-text" id="btnImQuitar"><i class="bi bi-trash"></i> Quitar</button>
        <button type="button" class="btn waves-effect waves-light" id="btnImElegir"><i class="bi bi-upload"></i> Elegir imagen</button>
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/InventarioController.php';
        const API_PROD = '../../controllers/ProductoController.php'; // la imagen la gestiona el módulo de productos

        // ---------- utilidades ----------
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
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3000
        });

        // ---------- imagen del producto ----------
        // Las imágenes son archivos en la carpeta imagenes/productos; la base guarda solo el nombre
        const urlImagen = nombre => '../../imagenes/productos/' + encodeURIComponent(nombre);
        const miniatura = p => p.Imagen ?
            `<img src="${urlImagen(p.Imagen)}" loading="lazy" alt="" class="img-ver" data-i="__I__" style="width:40px;height:40px;object-fit:cover;border-radius:4px;border:1px solid #e0e0e0;cursor:pointer;">` :
            `<span style="width:40px;height:40px;border-radius:4px;background:#f1f1f1;display:inline-flex;align-items:center;justify-content:center;color:#bdbdbd;"><i class="bi bi-image"></i></span>`;

        let imIdx = -1;
        let imModal = null;

        function imVer(p) {
            if (p.Imagen) {
                $('#imPrev').attr('src', urlImagen(p.Imagen)).removeClass('d-none');
                $('#imIcono').addClass('d-none');
                $('#imEstado').text('');
                $('#btnImQuitar').removeClass('d-none');
            } else {
                $('#imPrev').addClass('d-none').removeAttr('src');
                $('#imIcono').removeClass('d-none');
                $('#imEstado').text('Este producto aún no tiene imagen.');
                $('#btnImQuitar').addClass('d-none');
            }
        }

        function imAbrir(i) {
            imIdx = i;
            const p = lista[i];
            $('#imNombre').text(p.Nombre);
            imVer(p);
            if (!imModal) imModal = M.Modal.init(document.getElementById('imagenModal'));
            imModal.open();
        }

        // Reduce a 600 px máx. en el navegador antes de subir
        function reducirImagen(file, ok, fallo) {
            const url = URL.createObjectURL(file);
            const im = new Image();
            im.onload = function() {
                const e = Math.min(1, 600 / Math.max(im.width, im.height));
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

        function imEnviar(fd) {
            fd.append('action', 'imagen_guardar');
            fd.append('id', lista[imIdx].IdProducto);
            $('#imEstado').text('Guardando...');
            $.ajax({
                url: API_PROD,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(r) {
                    if (!r.success) {
                        $('#imEstado').text('');
                        alert(r.error || 'No se pudo guardar la imagen');
                        return;
                    }
                    lista[imIdx].Imagen = r.Imagen; // null cuando se quitó
                    imVer(lista[imIdx]);
                    if (r.Imagen) $('#imEstado').text('Imagen guardada.');
                    pintar();
                },
                error: function(xhr) {
                    $('#imEstado').text('');
                    alert(errorDe(xhr, 'Error al guardar la imagen'));
                }
            });
        }

        $('#btnImElegir').on('click', () => $('#imArchivo').trigger('click'));
        $('#imArchivo').on('change', function() {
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
                const fd = new FormData();
                fd.append('imagen', b, 'producto.' + (b.type === 'image/png' ? 'png' : 'jpg'));
                imEnviar(fd);
            }, () => alert('No se pudo leer la imagen.'));
        });
        $('#btnImQuitar').on('click', function() {
            if (!confirm('¿Quitar la imagen de este producto?')) return;
            const fd = new FormData();
            fd.append('quitar', '1');
            imEnviar(fd);
        });
        $('#dgvDatos tbody').on('click', '.btn-imagen, .img-ver', function() {
            imAbrir($(this).data('i'));
        });

        let lista = [];
        let kardexId = 0;
        let ajustando = false;
        let timer = null;

        // ---------- modales ----------
        const kardexModal = M.Modal.init(document.getElementById('kardexModal'));
        const ajusteModal = M.Modal.init(document.getElementById('ajusteModal'), {
            onOpenEnd: () => $('#ajContado').trigger('focus').trigger('select')
        });

        // ---------- carga ----------
        function cargarCategorias() {
            $.getJSON(API, {
                action: 'inicio'
            }, function(r) {
                if (!r.success) return;
                $('#cmbCategoria').append(r.categorias.map(c =>
                    `<option value="${c.IdCategoria}">${esc(c.Descripcion)}</option>`).join(''));
            });
        }

        function cargarResumen() {
            $.getJSON(API, {
                action: 'resumen'
            }, function(r) {
                if (!r.success) return;
                const d = r.data;
                $('#resCosto').text(money(d.ValorCosto));
                $('#resVenta').text(money(d.ValorVenta));
                $('#resProductos').text(d.Productos);
                $('#resAgotados').text(d.Agotados);
                $('#resBajo').text(d.BajoMinimo);
                $('#resVencer').text(d.PorVencer);
            });
        }

        function cargarLista() {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'listar',
                    buscar: $('#txtFiltro').val().trim(),
                    idCategoria: $('#cmbCategoria').val(),
                    estado: $('#cmbEstado').val()
                },
                success: function(r) {
                    if (!r.success) {
                        alert(r.error || 'No se pudo cargar el inventario');
                        return;
                    }
                    lista = r.data;
                    pintar();
                },
                error: function(xhr) {
                    alert(errorDe(xhr, 'Error al cargar el inventario'));
                }
            });
        }

        function chipEstado(p) {
            const chips = [];
            if (p.EstadoStock === 'Agotado') chips.push('<span class="chip chip-sm chip-danger">Agotado</span>');
            else if (p.EstadoStock === 'Bajo') chips.push('<span class="chip chip-sm chip-warning">Bajo mínimo</span>');
            else chips.push('<span class="chip chip-sm chip-success">Disponible</span>');
            return chips.join('');
        }

        function celdaVence(p) {
            if (!p.FechaVencimiento) return '<span class="text-muted">—</span>';
            const chip = p.EstadoVencimiento === 'Vencido' ? ' <span class="chip chip-sm chip-danger">Vencido</span>' :
                p.EstadoVencimiento === 'PorVencer' ? ' <span class="chip chip-sm chip-warning">Por vencer</span>' : '';
            return esc(String(p.FechaVencimiento).substring(0, 10)) + chip;
        }

        function celdaPresentaciones(p) {
            if (!p.Presentaciones.length) return '<span class="text-muted">—</span>';
            return p.Presentaciones.map(x =>
                `${esc(x.Nombre)}: <strong>${x.Cajas}</strong>` +
                (x.Sueltas > 0 ? ` <span class="text-muted">+ ${qtyTxt(x.Sueltas)} suelta(s)</span>` : '')).join('<br>');
        }

        function pintar() {
            const tbody = $('#dgvDatos tbody');
            if (!lista.length) {
                tbody.html(`
                    <tr>
                        <td colspan="10" class="empty-row">
                            <i class="bi bi-inbox"></i>
                            No hay productos con ese filtro.
                        </td>
                    </tr>`);
                $('#totalListado').text(money(0));
                return;
            }
            $('#totalListado').text(money(lista.reduce((s, p) => s + parseFloat(p.ValorCosto), 0)));
            tbody.html(lista.map((p, i) => `
                <tr>
                    <td class="font-mono text-muted nowrap">${esc(p.Codigo)}</td>
                    <td><div class="d-flex align-items-center" style="gap:8px;">${miniatura(p).replace('__I__', i)}<div>${esc(p.Nombre)}<div class="text-sm text-muted">${esc(p.Categoria)}</div></div></div></td>
                    <td class="text-end nowrap ${p.EstadoStock === 'Agotado' ? 'text-danger' : ''} fw-bold">${qtyTxt(p.Stock)} <span class="text-sm text-muted">${esc(p.Unidad)}</span></td>
                    <td>${celdaPresentaciones(p)}</td>
                    <td class="text-end">${qtyTxt(p.StockMinimo)}</td>
                    <td class="text-end">${money(p.PrecioCompra)}</td>
                    <td class="text-end">${money(p.ValorCosto)}</td>
                    <td class="nowrap">${celdaVence(p)}</td>
                    <td>${chipEstado(p)}</td>
                    <td class="text-center nowrap">
                        <button class="btn-small waves-effect waves-light btn-kardex" data-i="${i}" title="Ver kardex"><i class="bi bi-journal-text"></i></button>
                        <button class="btn-small orange darken-1 waves-effect waves-light btn-ajustar" data-i="${i}" title="Ajustar stock"><i class="bi bi-sliders"></i></button>
                        <button class="btn-small teal waves-effect waves-light btn-imagen" data-i="${i}" title="Imagen del producto"><i class="bi bi-image"></i></button>
                    </td>
                </tr>`).join(''));
        }

        // ---------- filtros ----------
        $('#txtFiltro').on('input', function() {
            clearTimeout(timer);
            timer = setTimeout(cargarLista, 300);
        });
        $('#cmbCategoria, #cmbEstado').on('change', cargarLista);

        // Las tarjetas del resumen filtran la tabla
        $('[data-estado]').on('click', function() {
            $('#cmbEstado').val($(this).data('estado'));
            cargarLista();
        });

        // ---------- kardex ----------
        $('#dgvDatos tbody').on('click', '.btn-kardex', function() {
            kardexId = lista[$(this).data('i')].IdProducto;
            $('#kDesde, #kHasta').val('');
            cargarKardex(true);
        });
        $('#btnKFiltrar').on('click', () => cargarKardex(false));
        $('#btnKLimpiar').on('click', function() {
            $('#kDesde, #kHasta').val('');
            cargarKardex(false);
        });

        function chipMov(t) {
            const map = {
                Compra: ['chip-success', 'Compra'],
                Venta: ['', 'Venta'],
                Ajuste: ['chip-warning', 'Ajuste'],
                AnulacionCompra: ['chip-danger', 'Anula compra'],
                AnulacionVenta: ['chip-danger', 'Anula venta']
            };
            const [cls, txt] = map[t] || ['', t];
            return `<span class="chip chip-sm ${cls}">${esc(txt)}</span>`;
        }

        function cargarKardex(abrir) {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'kardex',
                    id: kardexId,
                    desde: $('#kDesde').val(),
                    hasta: $('#kHasta').val()
                },
                success: function(r) {
                    if (!r.success) {
                        toast(r.error || 'No se pudo cargar el kardex');
                        return;
                    }
                    const p = r.producto;
                    $('#kTitulo').text('Kardex: ' + p.Nombre);
                    $('#kStock').text(qtyTxt(p.Stock) + ' ' + p.Unidad);
                    $('#kCodigo').text(p.Codigo);
                    $('#kBody').html(r.movimientos.length ? r.movimientos.map(m => {
                        const c = parseFloat(m.Cantidad);
                        return `
                        <tr>
                            <td class="nowrap">${esc(String(m.Fecha).substring(0, 16))}</td>
                            <td>${chipMov(m.TipoMovimiento)}</td>
                            <td>${esc(m.Referencia || '—')}</td>
                            <td class="text-end fw-bold ${c < 0 ? 'text-danger' : 'text-success'}">${c > 0 ? '+' : ''}${qtyTxt(c)}</td>
                            <td class="text-end">${qtyTxt(m.StockResultante)}</td>
                            <td>${esc(m.Usuario)}</td>
                            <td>${esc(m.Observacion || '')}</td>
                        </tr>`;
                    }).join('') : '<tr><td colspan="7" class="empty-row"><i class="bi bi-inbox"></i>Sin movimientos en ese rango.</td></tr>');
                    M.updateTextFields();
                    if (abrir) kardexModal.open();
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar el kardex'));
                }
            });
        }

        // ---------- ajuste ----------
        let stockActual = 0;

        $('#dgvDatos tbody').on('click', '.btn-ajustar', function() {
            const p = lista[$(this).data('i')];
            stockActual = parseFloat(p.Stock);
            $('#ajError').addClass('d-none');
            $('#ajId').val(p.IdProducto);
            $('#ajNombre').text(p.Nombre);
            $('#ajActual').text(qtyTxt(p.Stock));
            $('#ajUnidad').text(p.Unidad);
            $('#ajContado').val('');
            $('#ajMotivo').val('');
            $('#ajDif').text('').removeClass('text-danger text-success');
            M.updateTextFields();
            ajusteModal.open();
        });

        $('#ajContado').on('input', function() {
            const v = parseFloat(this.value);
            const $d = $('#ajDif').removeClass('text-danger text-success');
            if (isNaN(v) || v < 0) {
                $d.text('');
                return;
            }
            const dif = Math.round((v - stockActual) * 1000) / 1000;
            $d.text(dif === 0 ? 'Sin diferencia' : (dif > 0 ? 'Sobran ' : 'Faltan ') + qtyTxt(Math.abs(dif)) + ' unidad(es)')
                .addClass(dif < 0 ? 'text-danger' : 'text-success');
        });
        $('#ajusteModal input').on('keydown', e => {
            if (e.key === 'Enter') guardarAjuste();
        });
        $('#btnAjustar').on('click', guardarAjuste);

        function errorAjuste(msg) {
            $('#ajError').text(msg).removeClass('d-none');
        }

        function guardarAjuste() {
            if (ajustando) return;
            const contado = parseFloat($('#ajContado').val());
            const motivo = $('#ajMotivo').val().trim();
            if (isNaN(contado) || contado < 0) return errorAjuste('Digite el stock contado (0 o mayor).');
            if (!motivo) return errorAjuste('Indique el motivo del ajuste.');

            ajustando = true;
            $('#btnAjustar').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'ajustar',
                    id: $('#ajId').val(),
                    contado: contado,
                    motivo: motivo
                },
                success: function(r) {
                    if (!r.success) {
                        errorAjuste(r.error || 'No se pudo guardar el ajuste.');
                        return;
                    }
                    ajusteModal.close();
                    toast('Stock ajustado: ' + qtyTxt(r.ajuste.StockAnterior) + ' → ' + qtyTxt(r.ajuste.StockNuevo));
                    cargarLista();
                    cargarResumen();
                },
                error: function(xhr) {
                    errorAjuste(errorDe(xhr, 'Error de red al guardar el ajuste.'));
                },
                complete: function() {
                    ajustando = false;
                    $('#btnAjustar').prop('disabled', false);
                }
            });
        }

        // ---------- exportar (Excel / PDF) ----------
        // Se descarga por fetch para poder mostrar el error en un aviso en vez de navegar a un JSON.
        function exportar(accion, $btn) {
            const params = new URLSearchParams({
                action: accion,
                buscar: $('#txtFiltro').val().trim(),
                idCategoria: $('#cmbCategoria').val(),
                estado: $('#cmbEstado').val()
            });
            $btn.prop('disabled', true);
            const aviso = M.toast({
                html: 'Generando el archivo...',
                classes: 'toast-dark',
                displayLength: 60000
            });
            fetch(API + '?' + params.toString(), {
                    credentials: 'same-origin'
                })
                .then(async resp => {
                    const tipo = resp.headers.get('Content-Type') || '';
                    if (!resp.ok || tipo.includes('application/json')) {
                        let msg = 'No se pudo generar el archivo.';
                        try {
                            msg = (await resp.json()).error || msg;
                        } catch (e) {}
                        throw new Error(msg);
                    }
                    const m = /filename="?([^";]+)"?/i.exec(resp.headers.get('Content-Disposition') || '');
                    return resp.blob().then(blob => ({
                        blob,
                        nombre: m ? m[1] : 'inventario' + (accion === 'exportar_pdf' ? '.pdf' : '.xlsx')
                    }));
                })
                .then(({
                    blob,
                    nombre
                }) => {
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = nombre;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(url), 10000);
                })
                .catch(err => toast(err.message || 'Error al exportar'))
                .finally(() => {
                    aviso.dismiss();
                    $btn.prop('disabled', false);
                });
        }
        $('#btnExcel').on('click', function() {
            exportar('exportar_excel', $(this));
        });
        $('#btnPdf').on('click', function() {
            exportar('exportar_pdf', $(this));
        });

        cargarCategorias();
        cargarResumen();
        cargarLista();
    };
</script>