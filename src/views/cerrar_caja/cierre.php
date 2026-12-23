<!-- reportes-caja.php -->

<div class="container-fluid py-4">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">Cierre de Caja</h4>
            <p class="text-muted small mb-0">Resumen de tu sesión activa</p>
        </div>
        <span class="badge bg-success fs-6 px-3 py-2" id="labelCaja">
            <i class="fas fa-cash-register me-1"></i> Caja #—
        </span>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Total ventas</p>
                    <h3 class="fw-bold mb-0" id="statVentas">—</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Total vendido</p>
                    <h3 class="fw-bold mb-0 text-success" id="statTotal">—</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Efectivo</p>
                    <h3 class="fw-bold mb-0 text-primary" id="statEfectivo">—</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Tarjeta</p>
                    <h3 class="fw-bold mb-0 text-warning" id="statTarjeta">—</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Transferencias</p>
                    <h3 class="fw-bold mb-0 text-warning" id="statTransferencias">—</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Compras</p>
                    <h3 class="fw-bold mb-0 text-warning" id="statCompras">—</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Entradas</p>
                    <h3 class="fw-bold mb-0 text-success" id="statEntradas">—</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 bg-light h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Salidas</p>
                    <h3 class="fw-bold mb-0 text-danger" id="statSalidas">—</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- Columna izquierda -->
        <div class="col-md-7 d-flex flex-column gap-4">

            <!-- Métodos de pago -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <p class="fw-semibold mb-0 text-uppercase small text-muted">Métodos de pago</p>
                </div>
                <div class="card-body" id="metodosResumen">
                    <p class="text-muted small">Cargando...</p>
                </div>
            </div>

            <!-- Top productos -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <p class="fw-semibold mb-0 text-uppercase small text-muted">Top productos y platillos vendidos</p>
                </div>
                <div class="card-body" id="topProductos">
                    <p class="text-muted small">Cargando...</p>
                </div>
            </div>

        </div>

        <!-- Columna derecha: conteo físico -->
        <div class="col-md-5">
            <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                <div class="card-header bg-white border-0 pt-3 pb-0">
                    <p class="fw-semibold mb-0 text-uppercase small text-muted">Conteo físico de caja</p>
                </div>
                <div class="card-body d-flex flex-column gap-3">

                    <div>
                        <label class="form-label small text-muted">Monto contado en caja</label>
                        <div class="input-group">
                            <span class="input-group-text">L</span>
                            <input type="number" step="0.01" min="0"
                                class="form-control form-control-lg fw-bold"
                                id="montoCierre" placeholder="0.00">
                        </div>
                    </div>

                    <div class="rounded p-3 bg-light">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Efectivo apertura</span>
                            <span class="fw-semibold" id="efectivoApertura">—</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Efectivo esperado</span>
                            <span class="fw-semibold" id="efectivoEsperado">—</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted small">Diferencia</span>
                            <span class="fw-bold" id="diferenciaCierre">—</span>
                        </div>
                    </div>

                    <div id="alertCerrarCaja" class="alert alert-danger d-none py-2 small"></div>

                    <button class="btn btn-danger w-100 py-3 fw-semibold" id="btnCierre">
                        <i class="fas fa-lock me-2"></i> Confirmar Cierre de Caja
                    </button>

                    <button class="btn btn-outline-secondary w-100" id="btnCancelar">
                        Cancelar
                    </button>

                </div>
            </div>
        </div>

    </div>
</div>
<script>
    window.__moduleInit = function() {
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
        const cajaId = getIdCaja();
        document.getElementById('labelCaja').textContent = `Caja #${cajaId}`;
        $.get('/controllers/ReportesCajaController.php', {
            action: 'contarVentasPorCaja',
            idCaja: cajaId
        }, function(response) {
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('statVentas').textContent = response.total;
        });
        $.get('/controllers/ReportesCajaController.php', {
            action: 'totalVendidoPorCaja',
            idCaja: cajaId
        }, function(response) {
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('statTotal').textContent = `L ${response.totalVendido.toFixed(2)}`;
        });
        $.get('/controllers/ReportesCajaController.php', {
            action: 'totalEfectivoPorCaja',
            idCaja: cajaId
        }, function(response) {
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('statEfectivo').textContent = `L ${response.totalEfectivo.toFixed(2)}`;
        });
        $.get('/controllers/ReportesCajaController.php', {
            action: 'totalTarjetaPorCaja',
            idCaja: cajaId
        }, function(response) {
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('statTarjeta').textContent = `L ${response.totalTarjeta.toFixed(2)}`;
        });
        $.get('/controllers/ReportesCajaController.php', {
            action: 'totalTransferenciaPorCaja',
            idCaja: cajaId
        }, function(response) {
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('statTransferencias').textContent = `L ${response.totalTransferencia.toFixed(2)}`;
        });
        // productos más vendidos
        $.get('/controllers/ReportesCajaController.php', {
            action: 'productosMasVendidosPorCaja',
            idCaja: cajaId
        }, function(response) {
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            const contenedor = document.getElementById('topProductos');
            contenedor.innerHTML = '';
            if (response.productos.length === 0) {
                contenedor.innerHTML = '<p class="text-muted small">No se vendieron productos.</p>';
                return;
            }
            const listGroup = document.createElement('div');
            listGroup.className = 'list-group';
            response.productos.forEach((item, index) => {
                const producto = document.createElement('div');
                producto.className = 'list-group-item d-flex justify-content-between align-items-center';
                producto.innerHTML = `
                    <div>
                        <strong>${index + 1}. ${item.Producto}</strong>
                    </div>
                    <span class="badge bg-primary rounded-pill">${item.totalVendido}</span>
                `;
                listGroup.appendChild(producto);
            });
            contenedor.appendChild(listGroup);
        });
        // metodos de pagos
        $.get('/controllers/ReportesCajaController.php', {
            action: 'metodosPagoPorCaja',
            idCaja: cajaId
        }, function(response) {
            // console.log(response);
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            const contenedor = document.getElementById('metodosResumen');
            contenedor.innerHTML = '';
            if (response.metodosPago.length === 0) {
                contenedor.innerHTML = '<p class="text-muted small">No se registraron métodos de pago.</p>';
                return;
            }
            const listGroup = document.createElement('div');
            listGroup.className = 'list-group';
            response.metodosPago.forEach(item => {
                const metodo = document.createElement('div');
                metodo.className = 'list-group-item d-flex justify-content-between align-items-center';
                metodo.innerHTML = `
                    <div>
                        <strong>${item.MetodoPago}</strong>
                    </div>
                    <span class="badge bg-secondary rounded-pill">L ${parseFloat(item.totalPorMetodo).toFixed(2)}</span>
                `;
                listGroup.appendChild(metodo);
            });
            contenedor.appendChild(listGroup);
        });
        // efectivo esperado

        function efectivoEsperado() {
            const montoApertura = parseFloat(document.getElementById('efectivoApertura').textContent.replace('L ', '')) || 0;
            const efectivo = parseFloat(document.getElementById('statEfectivo').textContent.replace('L ', '')) || 0;
            const entradas = parseFloat(document.getElementById('statEntradas').textContent.replace('L ', '')) || 0;
            const salidas = parseFloat(document.getElementById('statSalidas').textContent.replace('L ', '')) || 0;
            const compras = parseFloat(document.getElementById('statCompras').textContent.replace('L ', '')) || 0;
            return montoApertura + efectivo + entradas - (salidas + compras);
        }
        document.getElementById('montoCierre').addEventListener('input', function() {
            const contado = parseFloat(this.value) || 0;
            const esperado = efectivoEsperado();
            document.getElementById('efectivoEsperado').textContent = `L ${esperado.toFixed(2)}`;
            const diferencia = contado - esperado;
            const diferenciaElem = document.getElementById('diferenciaCierre');
            diferenciaElem.textContent = `L ${diferencia.toFixed(2)}`;
            if (diferencia < 0) {
                diferenciaElem.classList.remove('text-success');
                diferenciaElem.classList.add('text-danger');
            } else if (diferencia > 0) {
                diferenciaElem.classList.remove('text-danger');
                diferenciaElem.classList.add('text-success');
            } else {
                diferenciaElem.classList.remove('text-danger', 'text-success');
            }
        });
        // total compras por caja
        $.get('/controllers/ReportesCajaController.php', {
            action: 'totalComprasPorCaja',
            idCaja: cajaId
        }, function(response) {
            // console.log(response);
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('statCompras').textContent = `L ${parseFloat(response.totalCompras).toFixed(2)}`;
        });
        // total gastos por caja
        $.get('/controllers/ReportesCajaController.php', {
            action: 'totalGastosPorCaja',
            idCaja: cajaId
        }, function(response) {
            // console.log(response);
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('statSalidas').textContent = `L ${parseFloat(response.totalGastos).toFixed(2)}`;
        });
        // total ingresos por caja
        $.get('/controllers/ReportesCajaController.php', {
            action: 'totalIngresosPorCaja',
            idCaja: cajaId
        }, function(response) {
            // console.log(response);
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('statEntradas').textContent = `L ${parseFloat(response.totalIngresos).toFixed(2)}`;
        });
        // monto apertura 
        $.get('/controllers/ReportesCajaController.php', {
            action: 'montoApertura',
            idCaja: cajaId
        }, function(response) {
            // console.log(response);
            if (response.error) {
                console.error('Error al obtener datos de caja:', response.error);
                return;
            }
            document.getElementById('efectivoApertura').textContent = `L ${parseFloat(response.montoApertura).toFixed(2)}`;
        });
        $("#btnCierre").click(function() {

            const monto = document.getElementById("montoCierre").value;
            console.log("monto:", monto);

            if (!monto) {
                alert("Ingrese su monto de cierre");
                return;
            }

            cerrarCaja(cajaId, monto);
        });


        function cerrarCaja(idCaja, monto) {
            if (!idCaja) return alert('No se pudo obtener el ID de la caja');

            $.ajax({
                url: '../../controllers/CajaController.php',
                method: 'POST',
                data: {
                    action: 'cerrar',
                    idCaja,
                    monto
                },
                dataType: 'json',
                success: function(response) {
                    alert(response.success ? 'Caja cerrada correctamente' : response.error || 'No se pudo cerrar la caja');
                    window.location.href = '../../logout.php';

                    imprimirTicket(idCaja);
                    // logout.php
                },
                error: function() {
                    alert('Error del servidor');
                }
            });
        }

        function imprimirTicket(idcaja) {
            window.open(`/reports/cierre.php?id=${idcaja}`, '_blank');
        }


    };
</script>