<div class="container-fluid mt-3">
    <div class="d-flex align-items-center gap-2 mb-3">

        <button class="btn btn-secondary" onclick="window.history.back()"><i class="fas fa-arrow-left me-2"></i> Regresar</button>
        <h6 class="mb-0"> Orden de Compra</h6>
    </div>

    <!-- ════════════════════════════════════════════════════════
         PANEL NUEVA / EDITAR ORDEN
    ═════════════════════════════════════════════════════════════ -->
    <div id="panelOrden">
        <div class="d-flex gap-2 mb-2 align-items-center flex-wrap">
            <select id="cmbProveedor" class="form-select form-select-sm" style="width:320px">
                <option value="">-- Seleccionar proveedor --</option>
            </select>
            <div class="ms-auto d-flex gap-2">

                <button class="btn btn-sm btn-outline-primary" onclick="buscarProducto()"><i class="fas fa-search"></i> Buscar</button>
                <button class="btn btn-sm btn-outline-danger" onclick="quitarProducto()"><i class="fas fa-trash"></i>Quitar</button>
                <button class="btn btn-sm btn-success" onclick="terminarCompra()"><i class="fas fa-check-circle"></i> Terminar compra</button>
                <button class="btn btn-secondary" onclick="window.history.back()"><i class="fas fa-xmark me-2"></i> Cancelar</button>
            </div>
        </div>

        <table class="table table-bordered table-sm table-hover">
            <thead class="table-light">
                <tr>
                    <th style="width:30px"></th>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Ordenado</th>
                    <th>Precio Compra</th>
                    <th>Precio Venta</th>
                    <th>ISV</th>
                    <th>Importe</th>
                </tr>
            </thead>
            <tbody id="tablaDetalle"></tbody>
        </table>

        <div class="text-end fw-bold fs-5">
            Total: L. <span id="lblTotal">0.00</span>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════
     MODAL: CANTIDAD Y PRECIO
═════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalProducto" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">

            <div class="modal-header py-2">
                <h6 class="modal-title" id="modalTitulo"></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <!-- Info del producto (código + existencia) -->
                <p id="infoProducto" class="text-muted small mb-3"></p>

                <!-- Cantidad -->
                <label class="form-label mb-1">Cantidad</label>
                <input type="number" id="txtCantidad" class="form-control form-control-sm mb-2"
                    min="1" value="1">

                <!-- Precio Compra -->
                <label class="form-label mb-1">Precio Compra</label>
                <div class="input-group input-group-sm mb-2">
                    <span class="input-group-text">L.</span>
                    <input type="number" id="txtPrecioCompra" class="form-control" step="0.01"
                        oninput="calcularPrecioVenta()">
                </div>

                <!-- Impuesto -->
                <label class="form-label mb-2" for="">Seleccione el impuesto aplicar</label>
                <select class="form-select" id="impuesto" required>
                    <option value="">Seleccione un impuesto</option>
                    <option value="0" selected>0% (Exento)</option>
                    <option value="18">18% (ISV)</option>
                    <option value="15">15% (ISV)</option>
                    <option value="12">12% (ISV)</option>
                </select>

                <!-- Precio Venta (calculado automáticamente) -->
                <label class="form-label mb-1">Precio Venta</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">L.</span>
                    <input type="number" id="txtPrecioVenta" class="form-control" step="0.01">
                </div>

            </div>

            <div class="modal-footer py-2">
                <button class="btn btn-sm btn-primary" onclick="confirmarProducto()">
                    <i class="bi bi-plus-lg"></i> Agregar
                </button>
                <button class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    Cancelar
                </button>
            </div>

        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════
     MODAL: LISTA DE PRODUCTOS
═════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalListaProductos" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title">Seleccionar producto</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="txtFiltroProducto" class="form-control form-control-sm mb-2"
                    placeholder="Filtrar...">
                <table class="table table-bordered table-sm table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nombre</th>
                            <th>Descripcion</th>
                            <th>Precio</th>
                            <th>Impuesto</th>
                            <th>Stock</th>
                            <th>Categoria</th>
                        </tr>
                    </thead>
                    <tbody id="tablaListaProductos"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>


<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ProductoController.php';
        const params = window.__routeParams ?? {};
        const id = parseInt(params.action); // ventas/5 → action='5'
        $("h6").text(id ? 'Editar Orden de Compra' : 'Nueva Orden de Compra');
        let modoEdicion = Boolean(id);
        let idCompraEditar = id;
        let productoSel = null;
        let filaEditar = null;

        // ════════════════════════════════════════════════════════
        // INICIO
        // ════════════════════════════════════════════════════════
        $(document).ready(function() {
            cargarProveedores();

            // ── Iniciar cache con un solo bloque de configuración ──

            $('#txtFiltroProducto').on('input', function() {
                const t = $(this).val().toLowerCase();
                $('#tablaListaProductos tr').each(function() {
                    $(this).toggle($(this).text().toLowerCase().includes(t));
                });
            });

            // si hay id, cargar la orden para editar
            if (modoEdicion) {
                cargarDetalleCompra();
            }
        });


        // ════════════════════════════════════════════════════════
        // CARGAR PROVEEDORES
        // ════════════════════════════════════════════════════════
        function cargarProveedores() {
            $.ajax({
                url: '../../controllers/ProveedorController.php',
                type: 'GET',
                data: {
                    action: 'dropdown'
                },
                success: function(data) {
                    $('#cmbProveedor').find('option:not(:first)').remove();
                    $.each(data, function(i, p) {
                        $('#cmbProveedor').append($('<option>').val(p.IdProveedor).text(p.Proveedor));
                    });

                },
                error: function() {
                    alert('Error al cargar proveedores');
                }
            });
        }

        // ════════════════════════════════════════════════════════
        // CARGAR DETALLE COMPRA (modo edición)
        // ════════════════════════════════════════════════════════
        function cargarDetalleCompra() {
            $.ajax({
                url: '../../controllers/CompraController.php',
                type: 'GET',
                data: {
                    action: 'detalle',
                    id: id
                },
                success: function(data) {
                    // console.log('Detalle de compra recibido:', data);
                    if (!data.length) return;
                    $('#cmbProveedor').val(data[0].IdProveedor);
                    // agregar al tbody de detalle
                    $.each(data, function(i, d) {
                        agregarFila({
                            IdProducto: d.IdProducto,
                            Codigo: d.IdProducto,
                            Producto: d.Producto,
                            Ordenado: d.Cantidad,
                            PrecioCompra: d.PrecioCompra,
                            PrecioVenta: d.PrecioVenta,
                            ISV: d.ISV,
                            Importe: d.PrecioCompra * d.Cantidad, // recalcular importe por seguridad
                            Impuesto: d.Impuesto
                        });
                    });
                    recalcularTotal();
                },
                error: function() {
                    alert('Error al cargar detalle de la compra');
                }
            });
        }

        // ════════════════════════════════════════════════════════
        // CALCULAR PRECIO VENTA
        // ════════════════════════════════════════════════════════
        function calcularPrecioVenta() {
            const costo = parseFloat($('#txtPrecioCompra').val()) || 0;
            const impuesto = parseFloat($('#txtImpuesto').val()) || 0;
            // Precio venta = Precio compra + (Precio compra * impuesto / 100)
            const pventa = costo + (costo * impuesto / 100);
            $('#txtPrecioVenta').val(pventa.toFixed(2));
        }

        // ════════════════════════════════════════════════════════
        // BUSCAR PRODUCTO POR CÓDIGO
        // ════════════════════════════════════════════════════════
        window.buscarProducto = function() {
            abrirListaProductos();
        }

        // ════════════════════════════════════════════════════════
        // ════════════════════════════════════════════════════════
        // ABRIR LISTA DE PRODUCTOS
        // ════════════════════════════════════════════════════════
        window.abrirListaProductos = function() {
            $.ajax({
                url: API,
                type: 'GET',
                data: {
                    action: 'listar2'
                },
                success: function(data) {
                    let html = '';
                    $.each(data, function(i, p) {
                        html += `<tr style="cursor:pointer" onclick="seleccionarProducto('${p.IdProducto}')">
          <td>${p.IdProducto}</td>
          <td>${p.Producto}</td>
          <td>${p.Descripcion}</td>
          <td>L. ${parseFloat(p.precio).toFixed(2)}</td>
          <td>L. ${parseFloat(p.impuesto).toFixed(2)}</td>
          <td>${p.Stock}</td>
          <td>${p.categoria}</td>
        </tr>`;
                    });
                    $('#tablaListaProductos').html(html);
                    $('#txtFiltroProducto').val('');

                    // Guardar los datos para buscarlos después
                    window._listaProductos = data;

                    new bootstrap.Modal(document.getElementById('modalListaProductos')).show();
                },
                error: function() {
                    alert('Error al cargar productos');
                }
            });
        }

        // ════════════════════════════════════════════════════════
        // SELECCIONAR DESDE LISTA
        // ════════════════════════════════════════════════════════
        window.seleccionarProducto = function(idProducto) {
            // Cerrar el modal de lista
            bootstrap.Modal.getInstance(document.getElementById('modalListaProductos')).hide();

            // Buscar el producto en los datos guardados
            const producto = (window._listaProductos || []).find(
                p => String(p.IdProducto) === String(idProducto)
            );

            if (!producto) {
                alert('Producto no encontrado');
                return;
            }

            // Mapear campos del API al formato que espera abrirModalCantidad
            abrirModalCantidad({
                Nombre: producto.Producto,
                Codigo: producto.IdProducto,
                Existencia: producto.Stock,
                PrecioVenta: parseFloat(producto.precio ?? 0),
                Impuesto: parseFloat(producto.impuesto ?? 0),
                // Conservar objeto original por si se necesita después
                _raw: producto
            });
        }

        // ════════════════════════════════════════════════════════
        // ABRIR MODAL CANTIDAD
        // ════════════════════════════════════════════════════════
        function abrirModalCantidad(producto) {
            productoSel = producto;
            console.log('Producto seleccionado:', producto);
            filaEditar = null;

            $('#modalTitulo').text(producto.Nombre);
            $('#infoProducto').text(
                `Código: ${producto.Codigo} | Existencia: ${producto.Existencia ?? 0}`
            );
            $('#txtCantidad').val(1);
            $('#txtPrecioCompra').val(parseFloat(producto.PrecioVenta).toFixed(2));
            $('#txtImpuesto').val(parseFloat(producto.Impuesto).toFixed(2)); // % del impuesto
            $('#txtPrecioVenta').val(
                (producto.PrecioVenta + (producto.PrecioVenta * producto.Impuesto / 100)).toFixed(2)
            );

            new bootstrap.Modal(document.getElementById('modalProducto')).show();
        }

        // ════════════════════════════════════════════════════════
        // CONFIRMAR PRODUCTO
        // ════════════════════════════════════════════════════════
        window.confirmarProducto = function() {
            const cantidad = parseFloat($('#txtCantidad').val()) || 0;
            const precioC = parseFloat($('#txtPrecioCompra').val()) || 0;
            const precioV = parseFloat($('#txtPrecioVenta').val()) || 0;
            const impuesto = parseFloat($('#impuesto').val()) || 0; // ← lee del dropdown

            const isv = (precioC * (impuesto / 100) * cantidad).toFixed(2);
            const importe = (cantidad * precioC).toFixed(2);

            if (cantidad <= 0) return alert('Ingresa una cantidad válida.');

            if (filaEditar) {
                filaEditar.find('td:eq(3)').text(cantidad.toFixed(2));
                filaEditar.find('td:eq(4)').text(precioC.toFixed(2));
                filaEditar.find('td:eq(5)').text(precioV.toFixed(2));
                filaEditar.find('td:eq(6)').text('L. ' + isv);
                filaEditar.find('td:eq(7)').text('L. ' + importe);
                filaEditar.data('importe', parseFloat(importe));
                filaEditar.data('isv', parseFloat(isv));
                filaEditar.data('impuesto', impuesto); // ← guarda el % en la fila
            } else {
                agregarFila({
                    IdProducto: productoSel.IdProducto,
                    Codigo: productoSel.Codigo,
                    Producto: productoSel.Nombre,
                    Ordenado: cantidad,
                    PrecioCompra: precioC,
                    PrecioVenta: precioV,
                    ISV: isv,
                    Importe: importe,
                    Impuesto: impuesto // ← guarda el % en la fila
                });
            }

            recalcularTotal();
            bootstrap.Modal.getInstance(document.getElementById('modalProducto')).hide();
        }

        // ════════════════════════════════════════════════════════
        // AGREGAR FILA
        // ════════════════════════════════════════════════════════
        function agregarFila(d) {
            const importe = parseFloat(d.Importe).toFixed(2);
            const isv = parseFloat(d.ISV ?? 0).toFixed(2);
            const impuesto = parseFloat(d.Impuesto ?? 0); // ← %

            const tr = $('<tr></tr>')
                .data('idProducto', d.IdProducto)
                .data('importe', parseFloat(importe))
                .data('isv', parseFloat(isv))
                .data('impuesto', impuesto); // ← guarda el %

            tr.html(`
        <td><input type="radio" name="selDetalle"></td>
        <td>${d.Codigo}</td>
        <td>${d.Producto}</td>
        <td>${parseFloat(d.Ordenado).toFixed(2)}</td>
        <td>${parseFloat(d.PrecioCompra).toFixed(2)}</td>
        <td>${parseFloat(d.PrecioVenta).toFixed(2)}</td>
        <td>L. ${isv}</td>
        <td>L. ${importe}</td>`);

            tr.on('dblclick', function() {
                filaEditar = $(this);
                const precioCompra = parseFloat($(this).find('td:eq(4)').text());
                const precioVenta = parseFloat($(this).find('td:eq(5)').text());
                const impuestoGuardado = $(this).data('impuesto') ?? 0; // ← recupera el %

                $('#modalTitulo').text($(this).find('td:eq(2)').text());
                $('#infoProducto').text(`Código: ${$(this).find('td:eq(1)').text()}`);
                $('#txtCantidad').val(parseFloat($(this).find('td:eq(3)').text()));
                $('#txtPrecioCompra').val(precioCompra.toFixed(2));
                $('#txtPrecioVenta').val(precioVenta.toFixed(2));
                $('#impuesto').val(impuestoGuardado.toString()); // ← selecciona en el dropdown

                new bootstrap.Modal(document.getElementById('modalProducto')).show();
            });

            $('#tablaDetalle').append(tr);
        }
        $('#impuesto').on('change', function() {
            const precio = parseFloat($('#txtPrecioCompra').val());
            const impuesto = parseFloat($(this).val()) || 0;
            const precioVenta = precio + (precio * impuesto / 100);
            $('#txtPrecioVenta').val(precioVenta.toFixed(2));
        });

        $('#txtPrecioCompra').on('input', function() {
            $('#impuesto').trigger('change'); // recalcular impuesto al cambiar precio
        });
        // ════════════════════════════════════════════════════════
        // QUITAR FILA
        // ════════════════════════════════════════════════════════
        function quitarProducto() {
            const sel = $('input[name="selDetalle"]:checked');
            if (!sel.length) return alert('Selecciona un producto.');
            sel.closest('tr').remove();
            recalcularTotal();
        }

        // ════════════════════════════════════════════════════════
        // RECALCULAR TOTAL
        // ════════════════════════════════════════════════════════
        function recalcularTotal() {
            let total = 0;
            $('#tablaDetalle tr').each(function() {
                total += parseFloat($(this).data('importe') || 0);
            });
            $('#lblTotal').text(total.toFixed(2));
        }

        function getIdCaja() {
            let idCaja = null;
            $.ajax({
                url: '../../controllers/CajaController.php?action=estado',
                method: 'GET',
                dataType: 'json',
                async: false, // ← espera la respuesta antes de continuar
                success: function(response) {
                    if (response.success) idCaja = response.data.IdCaja;
                }
            });
            return idCaja;
        }

        // ════════════════════════════════════════════════════════
        // TERMINAR COMPRA
        // ════════════════════════════════════════════════════════
        window.terminarCompra = function() {
            const idProveedorVal = $('#cmbProveedor').val();
            const idProveedor = parseInt(idProveedorVal);

            if (!idProveedorVal || isNaN(idProveedor) || idProveedor <= 0)
                return alert('Selecciona un proveedor.');

            const filas = $('#tablaDetalle tr');
            if (!filas.length) return alert('Agrega al menos un producto.');

            const total = parseFloat($('#lblTotal').text());
            const detalles = [];

            filas.each(function() {
                const tr = $(this);
                detalles.push({
                    IdProveedor: idProveedor,
                    Total: total,
                    IdProducto: parseInt(tr.find('td:eq(1)').text()),
                    IdCaja: getIdCaja(),
                    Cantidad: parseFloat(tr.find('td:eq(3)').text()),
                    PrecioCompra: parseFloat(tr.find('td:eq(4)').text()),
                    PrecioVenta: parseFloat(tr.find('td:eq(5)').text()),
                    ISV: parseFloat(tr.find('td:eq(6)').text().replace('L. ', '')), // ← nuevo
                    Importe: parseFloat(tr.find('td:eq(7)').text().replace('L. ', '')), // ← nuevo
                    Impuesto: parseFloat(tr.data('impuesto') ?? 0), // ← % guardado
                    IdCompra: idCompraEditar
                });
            });
            console.log('Detalles a enviar:', detalles);
            $.ajax({
                url: '../../controllers/CompraController.php',
                type: modoEdicion ? 'PUT' : 'POST',
                contentType: 'application/json',
                data: JSON.stringify(detalles),
                success: function(d) {
                    if (d.ok) {

                        console.log(d.mensaje);
                        window.history.back();
                    } else {
                        alert(d.mensaje);
                    }
                },
                error: function(xhr) {
                    alert('Error al guardar: ' + xhr.responseText);
                }
            });
        }
    }
</script>