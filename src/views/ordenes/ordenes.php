<div class="col-12">
    <div class="card border-0 border-top border-primary border-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fa-regular fa-clipboard me-2"></i>Listado de Ordenes
            </h3>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3 align-items-end">

                <!-- Buscar orden -->
                <div class="col-md-6 col-lg-4">
                    <label class="form-label">Buscar orden</label>
                    <div class="input-group input-group-sm">
                        <input type="search"
                            class="form-control"
                            id="buscarOrden"
                            placeholder="Buscar orden...">
                        <span class="input-group-text">
                            <i class="bi bi-search"></i>
                        </span>
                    </div>
                </div>

                <!-- Filtrar por mesa -->
                <div class="col-md-6 col-lg-4">
                    <label class="form-label">Filtrar por mesa</label>
                    <select class="form-select form-select-sm" id="filtroMesa">
                        <option value="">Todas las mesas</option>
                        <!-- Opciones de mesas -->
                    </select>
                </div>

            </div>

            <div id="contenedor-ordenes" class="row g-4"></div>
        </div>
    </div>
</div>

<!-- Modal Cobrar Venta -->
<div class="modal fade" id="modalCobrar" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 560px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-cash-register me-2"></i>Cobrar Venta</h5>
            </div>
            <div class="modal-body">
                <div class="row g-0">
                    <div class="col-7 pe-4 border-end">
                        <div class="mb-4">
                            <small class="text-muted">Monto a pagar</small>
                            <h2 class="fw-bold mb-0" id="cobroMonto">L 0.00</h2>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tipo de pago</label>
                            <select class="form-select" id="cobroTipoPago">
                                <option value="">Seleccionar...</option>
                                <option value="Efectivo">Efectivo</option>
                                <option value="Tarjeta">Tarjeta</option>
                                <option value="Transferencia">Transferencia</option>
                            </select>
                        </div>
                        <div class="mb-3" id="campoPagoEfectivo" style="display:none;">
                            <label class="form-label">Ingrese monto</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="cobroIngresado" placeholder="0.00">
                        </div>
                        <div class="mb-3" id="campoCambio" style="display:none;">
                            <label class="form-label">Cambio</label>
                            <input type="text" class="form-control bg-light" id="cobroCambio" placeholder="0.00" readonly>
                        </div>
                        <div id="infoTarjeta" class="alert alert-info py-2" style="display:none;">
                            <i class="fas fa-credit-card me-1"></i> Se cobrará el monto exacto: <strong id="infoTarjetaMonto"></strong>
                        </div>
                        <div id="infoTransferencia" class="alert alert-info py-2" style="display:none;">
                            <i class="fas fa-exchange-alt me-1"></i> Verifique el comprobante de transferencia por: <strong id="infoTransferenciaMonto"></strong>
                        </div>
                        <div id="alertCobro" class="alert alert-danger py-2" style="display:none;"></div>
                        <div class="mt-2 text-muted" style="font-size:13px;">
                            Cobro de: <strong id="cobroCliente">Cliente</strong>
                        </div>
                    </div>
                    <div class="col-5 ps-4 d-flex flex-column gap-2 justify-content-center">
                        <button class="btn btn-success" id="btnCobrarImprimir">
                            <i class="fas fa-print me-1"></i> F10 Cobrar e Imprimir
                        </button>
                        <button class="btn btn-primary" id="btnCobrarSinImprimir">
                            <i class="fas fa-check me-1"></i> F11 Cobrar sin imprimir
                        </button>
                        <button class="btn btn-danger" id="btnCancelarCobro">
                            <i class="fas fa-times me-1"></i> F4 Cancelar operación
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {

        const API = '../../controllers/OrdenController.php';
        let ordenActual = null;

        const modalCobrarEl = document.getElementById('modalCobrar');
        const modalCobrar = new bootstrap.Modal(modalCobrarEl);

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
        // ─── Cargar órdenes ───────────────────────────────────────────
        function cargarOrdenes() {
            const idCaja = getIdCaja();
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    id: idCaja,
                    action: 'listar'
                },
                dataType: 'json',
                success: function(data) {
                    renderizarTarjetas(data);
                },
                error: function(xhr, status, error) {
                    console.error('Error órdenes:', status, error);
                    alert('Error al cargar órdenes');
                }
            });
        }

        // ─── Renderizar tarjetas ──────────────────────────────────────
        function renderizarTarjetas(response) {
            const contenedor = $('#contenedor-ordenes');
            contenedor.empty();

            const ordenes = response.data;
            llenarFiltroMesas(ordenes);
            if (!ordenes || ordenes.length === 0) {
                contenedor.html('<p class="text-muted text-center">No hay órdenes registradas.</p>');
                return;
            }

            ordenes.forEach(function(orden) {
                const nota = orden.Nota ? orden.Nota : '<em class="text-muted">Sin nota</em>';

                const card = `
                <div class="col-12 col-sm-6 col-xl-4" style="border: 1px solid #0a0a0a; border-radius: 8px;">
                    <div class="order-card h-100" id="card-orden-${orden.IdOrden}">
                        <div class="card-header">
                            <div class="header-left">
                                <span class="order-id">#${String(orden.IdOrden).padStart(4, '0')}</span>
                                <p class="client-name">${orden.Cliente}</p>
                            </div>
                            <div class="header-right">
                                <span class="badge bg-warning text-dark">${orden.Estado}</span>
                                <p class="text-bold text-dark p-2"><i class="fa-solid fa-utensils"></i> ${orden.Mesa}</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="field-row">
                                <span class="field-label">Fecha pedido</span>
                                <span class="field-value">${orden.FechaPedido}</span>
                            </div>
                            <div class="field-row">
                                <span class="field-label">Total</span>
                                <span class="field-value total-value">L. ${parseFloat(orden.Total).toFixed(2)}</span>
                            </div>
                            <div class="mb-3">${nota}</div>
                            <button class="btn btn-success btn-cobrar" data-id="${orden.IdOrden}">
                                <i class="fas fa-money-bill-wave me-2"></i>Cobrar
                            </button>
                            <button class="btn btn-primary" onclick="irA('ver_orden/${orden.IdOrden}')" title="Ver detalles"><i class="fas fa-eye"></i></button>
                            <button class="btn btn-secondary" onclick="irA('ventas/${orden.IdOrden}')" title="Editar"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-danger" onclick="eliminarOrden(${orden.IdOrden})" title="Eliminar"><i class="fas fa-trash"></i></button>
                            <button class="btn btn-primary" onclick="window.open('/reports/comanda.php?id=${orden.IdOrden}', '_blank')" title="Imprimir"><i class="fas fa-print"></i></button>
                        </div>
                    </div>
                </div>`;
                const cardEl = $(card);

                // Guardar objeto orden en el botón cobrar para recuperarlo luego
                cardEl.find('.btn-cobrar').data('orden', orden).on('click', function() {
                    abrirModalCobrar($(this).data('orden'));
                });

                contenedor.append(cardEl);
            });
        }

        // ─── Abrir modal de cobro ─────────────────────────────────────
        function abrirModalCobrar(orden) {
            ordenActual = orden;

            // Resetear campos
            document.getElementById('cobroMonto').textContent = `L ${parseFloat(orden.Total).toFixed(2)}`;
            document.getElementById('cobroCliente').textContent = orden.Cliente;
            document.getElementById('cobroTipoPago').value = '';
            document.getElementById('cobroIngresado').value = '';
            document.getElementById('cobroCambio').value = '';
            document.getElementById('alertCobro').style.display = 'none';
            document.getElementById('campoPagoEfectivo').style.display = 'none';
            document.getElementById('campoCambio').style.display = 'none';
            document.getElementById('infoTarjeta').style.display = 'none';
            document.getElementById('infoTransferencia').style.display = 'none';

            modalCobrar.show();
        }

        // ─── Cambio de tipo de pago ───────────────────────────────────
        document.getElementById('cobroTipoPago').addEventListener('change', function() {
            const tipo = this.value;

            document.getElementById('campoPagoEfectivo').style.display = 'none';
            document.getElementById('campoCambio').style.display = 'none';
            document.getElementById('infoTarjeta').style.display = 'none';
            document.getElementById('infoTransferencia').style.display = 'none';
            document.getElementById('alertCobro').style.display = 'none';
            document.getElementById('cobroIngresado').value = '';
            document.getElementById('cobroCambio').value = '';

            if (tipo === 'Efectivo') {
                document.getElementById('campoPagoEfectivo').style.display = 'block';
                document.getElementById('campoCambio').style.display = 'block';
            } else if (tipo === 'Tarjeta') {
                document.getElementById('infoTarjetaMonto').textContent = `L ${parseFloat(ordenActual.Total).toFixed(2)}`;
                document.getElementById('infoTarjeta').style.display = 'block';
            } else if (tipo === 'Transferencia') {
                document.getElementById('infoTransferenciaMonto').textContent = `L ${parseFloat(ordenActual.Total).toFixed(2)}`;
                document.getElementById('infoTransferencia').style.display = 'block';
            }
        });

        // ─── Calcular cambio en tiempo real ──────────────────────────
        document.getElementById('cobroIngresado').addEventListener('input', function() {
            if (!ordenActual) return;
            const ingresado = parseFloat(this.value) || 0;
            const total = parseFloat(ordenActual.Total);
            const cambio = ingresado - total;
            document.getElementById('cobroCambio').value = cambio >= 0 ?
                `L ${cambio.toFixed(2)}` :
                'Monto insuficiente';
        });

        // ─── Validar cobro ────────────────────────────────────────────
        function validarCobro() {
            const tipo = document.getElementById('cobroTipoPago').value;
            const alerta = document.getElementById('alertCobro');

            if (!tipo) {
                alerta.textContent = 'Selecciona un tipo de pago.';
                alerta.style.display = 'block';
                return false;
            }

            if (tipo === 'Efectivo') {
                const ingresado = parseFloat(document.getElementById('cobroIngresado').value) || 0;
                const total = parseFloat(ordenActual.Total);
                if (ingresado <= 0) {
                    alerta.textContent = 'Ingresa el monto recibido.';
                    alerta.style.display = 'block';
                    return false;
                }
                if (ingresado < total) {
                    alerta.textContent = 'El monto ingresado es menor al total.';
                    alerta.style.display = 'block';
                    return false;
                }
            }

            alerta.style.display = 'none';
            return true;
        }

        // ─── Ejecutar cobro ───────────────────────────────────────────
        function ejecutarCobro(imprimir) {
            if (!validarCobro()) return;

            const tipo = document.getElementById('cobroTipoPago').value;
            const montoIngresado = tipo === 'Efectivo' ?
                document.getElementById('cobroIngresado').value :
                ordenActual.Total;
            data = {
                action: 'guardar',
                id_orden: ordenActual.IdOrden,
                metodo_pago: tipo,
                total: montoIngresado,
                cambio: tipo === 'Efectivo' ? document.getElementById('cobroCambio').value : '0.00',
            };
            console.log('Datos a enviar para cobro:', data);
            $.ajax({
                url: '../../controllers/FacturaController.php',
                method: 'POST',
                data: data,
                dataType: 'json',
                success: function(resp) {
                    if (resp.success) {
                        modalCobrar.hide();
                        if (imprimir) {
                            window.open(`../../reports/factura.php?id=${ordenActual.IdOrden}`, '_blank');
                        }
                        $(`#card-orden-${ordenActual.IdOrden}`).fadeOut(300, function() {
                            $(this).closest('.col-12').remove();
                        });
                        ordenActual = null;
                    } else {
                        const alerta = document.getElementById('alertCobro');
                        alerta.textContent = (resp.message || 'Error al cobrar.') + (resp.error ? ` Detalles: ${resp.error}` : '');
                        alerta.style.display = 'block';
                        console.error('Error al cobrar:', resp.error || resp.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.log("XHR:", xhr);
                    console.log("Status:", status);
                    console.log("Error:", error);
                    console.log("Response:", xhr.responseText);

                    const alerta = document.getElementById('alertCobro');
                    alerta.textContent = 'Error: ' + error;
                    alerta.style.display = 'block';
                }
            });
        }

        // ─── Botones del modal ────────────────────────────────────────
        document.getElementById('btnCobrarImprimir').addEventListener('click', function() {
            ejecutarCobro(true);
        });

        document.getElementById('btnCobrarSinImprimir').addEventListener('click', function() {
            ejecutarCobro(false);
        });

        document.getElementById('btnCancelarCobro').addEventListener('click', function() {
            modalCobrar.hide();
            ordenActual = null;
        });

        // ─── Teclas rápidas F4 / F10 / F11 ───────────────────────────
        document.addEventListener('keydown', function(e) {
            if (!modalCobrarEl.classList.contains('show')) return;
            if (e.key === 'F10') {
                e.preventDefault();
                ejecutarCobro(true);
            }
            if (e.key === 'F11') {
                e.preventDefault();
                ejecutarCobro(false);
            }
            if (e.key === 'F4') {
                e.preventDefault();
                modalCobrar.hide();
                ordenActual = null;
            }
        });

        // ─── Filtro búsqueda ──────────────────────────────────────────
        $('#buscarOrden').on('keyup', function() {
            const valor = $(this).val().toLowerCase();
            $('#contenedor-ordenes .order-card').each(function() {
                const texto = $(this).text().toLowerCase();
                $(this).closest('.col-12').toggle(texto.includes(valor));
            });
        });
        // llenar las opciones de mesa en el filtro
        let mesas = [];

        // ─── Llenar filtro de mesas ─────────────────────────────
        function llenarFiltroMesas(ordenes) {
            const filtroMesa = $('#filtroMesa');

            // limpiar opciones
            filtroMesa.empty();

            // opción por defecto
            filtroMesa.append(`<option value="">Todas las mesas</option>`);

            // obtener mesas únicas
            const mesasUnicas = [...new Set(
                ordenes
                .map(o => o.Mesa)
                .filter(m => m && m.trim() !== '')
            )];

            // ordenar mesas
            mesasUnicas.sort();

            // agregar opciones
            mesasUnicas.forEach(mesa => {
                filtroMesa.append(`
            <option value="${mesa.toLowerCase()}">
                ${mesa}
            </option>
        `);
            });
        }
        $('#filtroMesa').on('change', function() {
            const valor = $(this).val().toLowerCase();

            $('#contenedor-ordenes .order-card').each(function() {

                const mesa = $(this)
                    .find('.header-right p')
                    .text()
                    .toLowerCase();

                if (valor === '') {
                    $(this).closest('.col-12').show();
                } else {
                    $(this).closest('.col-12').toggle(
                        mesa.includes(valor)
                    );
                }
            });
        });
        // ─── Eliminar orden ───────────────────────────────────────────
        window.eliminarOrden = function(id) {
            if (!confirm('¿Seguro que deseas eliminar esta orden?')) return;

            $.ajax({
                url: API,
                method: 'POST',
                data: {
                    action: 'eliminar',
                    id: id
                },
                dataType: 'json',
                success: function(resp) {
                    if (resp.success) {
                        $(`#card-orden-${id}`).closest('.col-12').fadeOut(300, function() {
                            $(this).remove();
                        });
                    } else {
                        console.error('Error al eliminar la orden:', resp.error || resp.message);
                    }
                },
                error: function() {
                    console.error('Error al eliminar la orden.');
                }
            });
        }

        // ─── Init ─────────────────────────────────────────────────────
        $(function() {
            cargarOrdenes();
        });
    }
</script>