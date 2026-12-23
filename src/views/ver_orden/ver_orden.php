<h1>Detalle de Orden</h1>
<!-- boton de regresar -->
<div class="row g-2 mb-3">
    <div class="col-md-4">
        <button class="btn btn-secondary" onclick="window.history.back()"><i class="fas fa-arrow-left me-2"></i> Regresar</button>

    </div>
    <div class="col-md-8 d-flex justify-content-end">
        <button class="btn btn-warning" id="btnImprimir">
            <i class="bi bi-printer"></i> Imprimir
        </button>
    </div>
</div>

<div class="card mb-4 mt-3">
    <div class="card-body">
        <div class="mb-3">
            <label for="cliente" class="form-label">Cliente</label>
            <input type="text" id="cliente" class="form-control" placeholder="Nombre del cliente" readonly>
        </div>
        <div class="mb-3">
            <label for="mesa" class="form-label">Mesa</label>
            <input type="text" id="mesa" class="form-control" placeholder="Número de mesa" readonly>
        </div>
        <div class="mb-3">
            <label for="notas" class="form-label">Notas</label>
            <textarea id="notas" class="form-control" rows="3" placeholder="Notas adicionales" readonly></textarea>
        </div>
    </div>
</div>
<!-- tabla de items -->
<div class="card">
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Precio</th>
                    <th>Cantidad</th>
                    <th>Impuesto</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody id="itemsTableBody">
                <!-- Los elementos se llenarán dinámicamente -->
            </tbody>
        </table>
    </div>
</div>

<script>
    window.__moduleInit = function() {

        const params = window.__routeParams ?? {};
        const id = parseInt(params.action); // ventas/5 → action='5'
        const idOrdenUrl = id;

        if (!idOrdenUrl) {
            alert('No se especificó una orden');
            return;
        }

        // ── State local — aislado en esta función ──────────────
        const state = {
            idOrden: null,
            cliente: '',
            mesa: '',
            notas: '',
            items: []
        };

        function renderItems() {
            const tbody = document.getElementById('itemsTableBody');
            tbody.innerHTML = '';

            if (!state.items.length) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">Sin productos</td>
                    </tr>`;
                return;
            }

            let total = 0;
            state.items.forEach(item => {
                const subtotal = item.precio * item.cantidad;
                total += subtotal + (item.impuesto * item.cantidad || 0);

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${item.nombre} 
                    <br>
                    <span class="text-muted"> ${item.comentario}</span>
                    </td>
                    <td>L ${item.precio.toFixed(2)}</td>
                    <td>${item.cantidad}</td>
                    <td>L ${(item.impuesto || 0).toFixed(2)}</td>
                    <td>L ${subtotal.toFixed(2)}</td>
                `;
                tbody.appendChild(tr);
            });

            const trTotal = document.createElement('tr');
            trTotal.className = 'table-dark fw-bold';
            trTotal.innerHTML = `
                <td colspan="4" class="text-end">Total</td>
                <td>L ${total.toFixed(2)}</td>
            `;
            tbody.appendChild(trTotal);
        }
        const API = '../../controllers/OrdenController.php';

        function cargarOrdenExistente(idOrden) {
            $.ajax({
                url: API,
                method: 'GET',
                dataType: 'json',
                data: {
                    controller: 'orden',
                    action: 'obtener',
                    id: idOrden
                },
                success: function(res) {
                    if (!res.success) {
                        alert('No se encontró la orden');
                        return;
                    }

                    const orden = res.data;
                    // console.log(orden);
                    state.idOrden = orden.IdOrden;
                    state.cliente = orden.Cliente ?? '';
                    state.mesa = orden.Mesa ?? '';
                    state.notas = orden.Nota ?? '';

                    $('#cliente').val(state.cliente);
                    $('#mesa').val(state.mesa);
                    $('#notas').val(state.notas);

                    state.items = orden.detalle.map(d => ({
                        id: d.IdProducto,
                        nombre: d.nombre ?? '',
                        precio: parseFloat(d.precio_unitario),
                        cantidad: parseInt(d.cantidad),
                        comentario: d.comentario ?? '',
                        impuesto: parseFloat(d.impuesto) || 0

                    }));

                    renderItems();
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                    alert('Error al cargar la orden');
                }
            });
        }
        document.getElementById('btnImprimir').onclick = () => {
            window.open(`/reports/comanda.php?id=${idOrdenUrl}`, '_blank');
        };
        cargarOrdenExistente(idOrdenUrl);
    };
</script>