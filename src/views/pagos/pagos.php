<style>
    .pago-monto-input {
        font-size: 2.25rem;
        font-weight: 700;
        height: auto;
        padding: 0.5rem 0.75rem;
    }

    .pago-monto-prefijo {
        font-size: 1.5rem;
        font-weight: 600;
        color: #9ca3af;
    }

    .pago-chip {
        border: 1px solid #d1d5db;
        background: #fff;
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 13px;
        font-weight: 500;
        color: #374151;
        cursor: pointer;
        transition: border-color .15s, color .15s;
    }

    .pago-chip:hover {
        border-color: #7c3aed;
        color: #7c3aed;
    }

    .resumen-item {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        padding: 9px 0;
        border-bottom: 1px solid #eef0f2;
    }

    .resumen-item:last-child {
        border-bottom: none;
    }

    .resumen-item .label {
        font-size: 13px;
        color: #6b7280;
    }

    .resumen-item .valor {
        font-size: 14px;
        font-weight: 600;
        color: #1f2937;
    }

    .desglose-linea {
        display: flex;
        justify-content: space-between;
        padding: 6px 0;
        font-size: 14px;
    }

    .desglose-linea.total {
        border-top: 1px solid #e5e7eb;
        margin-top: 6px;
        padding-top: 10px;
        font-weight: 700;
        font-size: 15px;
    }

    /* .pago-wrapper {
        position: relative;
        overflow: hidden;
        min-height: 480px;
        padding-bottom: 40px;
    } */

    .pago-watermark {
        position: absolute;
        left: 0;
        right: 0;
        bottom: -0.12em;
        text-align: center;
        font-size: clamp(3rem, 10vw, 8rem);
        font-weight: 800;
        letter-spacing: 4px;
        color: #7c3aed;
        opacity: 0.06;
        white-space: nowrap;
        pointer-events: none;
        user-select: none;
        z-index: 0;
        line-height: 1;
    }

    .pago-buscador,
    #fichaPrestamo {
        position: relative;
        z-index: 1;
    }
</style>
<div class="row g-3">
    <div class="col-12">
        <div class="card border-0 border-top border-primary border-3">
            <div class="pago-wrapper">

                <!-- Buscador de préstamo -->
                <div class="pago-buscador mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">
                            <i class="bi bi-cash me-2"></i>Aplicar Pago a Préstamo
                        </h3>

                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label small text-muted">Buscar préstamo</label>
                            <input type="text" class="form-control" id="buscarPrestamo" placeholder="Nombre del cliente o N° de préstamo...">
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-primary w-100" id="btnBuscar">
                                <i class="fas fa-search me-1"></i> Buscar
                            </button>
                        </div>
                    </div>
                    <div class="alert alert-secondary py-2 px-3 small mt-3 mb-0" id="msgSinResultado" style="display:none;">
                        No se encontró ningún préstamo con ese criterio.
                    </div>
                </div>

                <div id="fichaPrestamo" style="display:none;">

                    <!-- Encabezado -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fs-5 fw-semibold" id="resCliente">—</span>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis" id="resPrestamoId">—</span>
                                <span class="badge bg-danger-subtle text-danger-emphasis" id="badgeAtrasos" style="display:none;"></span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">

                        <!-- Columna izquierda: resumen del préstamo -->
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="text-uppercase text-muted small fw-semibold mb-3" style="letter-spacing:.5px;">
                                        Resumen del Préstamo
                                    </h6>

                                    <div class="resumen-item">
                                        <span class="label">Saldo pendiente</span>
                                        <span class="valor text-primary fs-6" id="resSaldo">—</span>
                                    </div>
                                    <div class="resumen-item">
                                        <span class="label">Cuota actual</span>
                                        <span class="valor" id="resCuotaActual">—</span>
                                    </div>
                                    <div class="resumen-item">
                                        <span class="label">Cuotas pagadas</span>
                                        <span class="valor" id="resCuotasPagadas">—</span>
                                    </div>
                                    <div class="resumen-item">
                                        <span class="label">Cuotas atrasadas</span>
                                        <span class="valor" id="resAtrasos">—</span>
                                    </div>
                                    <div class="resumen-item">
                                        <span class="label">Mora acumulada</span>
                                        <span class="valor text-danger" id="resMora">—</span>
                                    </div>
                                    <div class="resumen-item">
                                        <span class="label">Monto esperado</span>
                                        <span class="valor" id="resMontoEsperado">—</span>
                                    </div>
                                    <div class="resumen-item">
                                        <span class="label">Próximo pago</span>
                                        <span class="valor" id="resProximaFecha">—</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Columna derecha: formulario de pago -->
                        <div class="col-lg-8">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">

                                    <form id="formPago">

                                        <!-- Monto: campo protagónico -->
                                        <label class="form-label">Monto Recibido</label>
                                        <div class="input-group input-group-lg mb-2">
                                            <span class="input-group-text pago-monto-prefijo">L</span>
                                            <input type="number" min="0.01" step="0.01" class="form-control pago-monto-input"
                                                id="montoRecibido" placeholder="0.00" required autofocus>
                                        </div>

                                        <!-- Accesos rápidos -->
                                        <div class="d-flex flex-wrap gap-2 mb-4">
                                            <span class="pago-chip" id="chipCuota">Cuota exacta</span>
                                            <span class="pago-chip" id="chipAtrasos">Cubrir atrasos + mora</span>
                                            <span class="pago-chip" id="chipSaldo">Saldar préstamo completo</span>
                                        </div>

                                        <!-- Datos secundarios del pago -->
                                        <div class="row g-3 mb-4">
                                            <div class="col-sm-4">
                                                <label class="form-label small text-muted">Fecha de Pago</label>
                                                <input type="date" class="form-control" id="fechaPago" required>
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="form-label small text-muted">Método de Pago</label>
                                                <select class="form-select" id="metodoPago">
                                                    <option value="efectivo">Efectivo</option>
                                                    <option value="transferencia">Transferencia</option>
                                                    <option value="deposito">Depósito</option>
                                                    <option value="otro">Otro</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="form-label small text-muted">Notas (opcional)</label>
                                                <input type="text" class="form-control" id="notasPago" placeholder="Referencia...">
                                            </div>
                                        </div>

                                        <!-- Desglose -->
                                        <div class="bg-light rounded-3 p-3 mb-3">
                                            <h6 class="text-uppercase text-muted small fw-semibold mb-2" style="letter-spacing:.5px;">
                                                Desglose del Pago
                                            </h6>
                                            <div class="desglose-linea">
                                                <span class="text-muted">Aplicado a mora</span>
                                                <span id="dMora">L 0.00</span>
                                            </div>
                                            <div class="desglose-linea">
                                                <span class="text-muted">Aplicado a cuotas atrasadas</span>
                                                <span id="dAtrasos">L 0.00</span>
                                            </div>
                                            <div class="desglose-linea">
                                                <span class="text-muted">Aplicado a cuota actual</span>
                                                <span id="dCuotaActual">L 0.00</span>
                                            </div>
                                            <div class="desglose-linea total">
                                                <span>Excedente</span>
                                                <span class="text-success" id="dExcedente">L 0.00</span>
                                            </div>
                                        </div>

                                        <!-- Aviso de pago parcial -->
                                        <div class="alert alert-warning py-2 px-3 small mb-3" id="avisoParcial" style="display:none;">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Pago parcial: quedará pendiente <strong id="montoFaltante">L 0.00</strong> de la cuota actual.
                                        </div>

                                        <!-- Qué hacer con el excedente -->
                                        <div class="mb-3" id="opcionesExcedente" style="display:none;">
                                            <label class="form-label mb-2 small text-muted">Hay excedente. ¿Qué hacer con él?</label>
                                            <div class="d-flex flex-wrap gap-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="destinoExcedente" id="optCapital" value="capital" checked>
                                                    <label class="form-check-label" for="optCapital">
                                                        Abonar a capital
                                                    </label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="destinoExcedente" id="optAdelanto" value="adelanto">
                                                    <label class="form-check-label" for="optAdelanto">
                                                        Adelantar próximas cuotas
                                                    </label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="destinoExcedente" id="optFavor" value="favor">
                                                    <label class="form-check-label" for="optFavor">
                                                        Dejar como saldo a favor
                                                    </label>
                                                </div>
                                            </div>

                                            <div class="mt-2 ps-1" id="subOpcionCapital">
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="modoCapital" id="modoReducirCuota" value="reducir_cuota" checked>
                                                    <label class="form-check-label small" for="modoReducirCuota">Reducir valor de cuotas restantes</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="modoCapital" id="modoReducirPlazo" value="reducir_plazo">
                                                    <label class="form-check-label small" for="modoReducirPlazo">Reducir número de cuotas</label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="alert alert-danger py-2 px-3 small" id="msgErrorPago" style="display:none;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                            <span id="msgErrorPagoTexto">Completa todos los campos correctamente.</span>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary px-4">
                                                <i class="fas fa-check me-1"></i> Registrar Pago
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" id="btnCancelarPago">Cancelar</button>
                                        </div>
                                    </form>

                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div><!-- /card -->
        </div>
    </div>
    <div class="pago-watermark">APLICAR PAGO</div>
</div>

<script>
    (function() {
        // ---------------------------------------------------------------
        // CONECTAR AJAX: reemplaza esta función para traer el préstamo real
        // desde tu backend, usando el idPrestamo que llega por PHP/URL
        // (igual patrón que usas en editarUsuario con idUsuario).
        // Debe devolver: saldoPendiente, cuotaActual, cuotasPagadas,
        // cuotasAtrasadas (cantidad), moraAcumulada, proximaFecha, totalCuotas.
        // ---------------------------------------------------------------
        function buscarPrestamoEjemplo(termino) {
            return {
                idPrestamo: 'PR-000123',
                cliente: 'María Fernández',
                saldoPendiente: 6400.00,
                cuotaActual: 400.00,
                cuotasPagadas: 8,
                totalCuotas: 24,
                cuotasAtrasadas: 2,
                moraAcumulada: 80.00,
                proximaFecha: '2026-09-22'
            };
        }

        let prestamoActual = null;

        const fichaPrestamo = document.getElementById('fichaPrestamo');
        const formPago = document.getElementById('formPago');
        const montoRecibido = document.getElementById('montoRecibido');
        const opcionesExcedente = document.getElementById('opcionesExcedente');
        const subOpcionCapital = document.getElementById('subOpcionCapital');
        const avisoParcial = document.getElementById('avisoParcial');
        const msgErrorPago = document.getElementById('msgErrorPago');

        function formatoL(valor) {
            return 'L ' + valor.toLocaleString('es-HN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function formatoFecha(fechaStr) {
            const [y, m, d] = fechaStr.split('-').map(Number);
            return new Date(y, m - 1, d).toLocaleDateString('es-HN', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        }

        function deudaAtrasosDe(p) {
            return p.cuotasAtrasadas * p.cuotaActual;
        }

        function cargarFicha(p) {
            prestamoActual = p;
            document.getElementById('resCliente').textContent = p.cliente;
            document.getElementById('resPrestamoId').textContent = p.idPrestamo;
            document.getElementById('resCuotaActual').textContent = formatoL(p.cuotaActual);
            document.getElementById('resProximaFecha').textContent = formatoFecha(p.proximaFecha);
            document.getElementById('resSaldo').textContent = formatoL(p.saldoPendiente);
            document.getElementById('resCuotasPagadas').textContent = p.cuotasPagadas + ' / ' + p.totalCuotas;
            document.getElementById('resAtrasos').textContent = p.cuotasAtrasadas;
            document.getElementById('resMora').textContent = formatoL(p.moraAcumulada);
            document.getElementById('resMontoEsperado').textContent = formatoL(p.cuotaActual + p.moraAcumulada + deudaAtrasosDe(p));

            const badgeAtrasos = document.getElementById('badgeAtrasos');
            if (p.cuotasAtrasadas > 0) {
                badgeAtrasos.textContent = p.cuotasAtrasadas + ' cuota(s) atrasada(s)';
                badgeAtrasos.style.display = 'inline-block';
            } else {
                badgeAtrasos.style.display = 'none';
            }

            // Accesos rápidos con montos ya calculados para este préstamo
            document.getElementById('chipCuota').textContent = 'Cuota exacta (' + formatoL(p.cuotaActual + p.moraAcumulada) + ')';
            document.getElementById('chipAtrasos').textContent = 'Cubrir atrasos + mora (' + formatoL(deudaAtrasosDe(p) + p.cuotaActual + p.moraAcumulada) + ')';
            document.getElementById('chipSaldo').textContent = 'Saldar préstamo completo (' + formatoL(p.saldoPendiente) + ')';

            fichaPrestamo.style.display = 'block';
            formPago.reset();
            document.getElementById('fechaPago').value = new Date().toISOString().split('T')[0];
            calcularDesglose();
        }

        function calcularDesglose() {
            if (!prestamoActual) return;

            let disponible = parseFloat(montoRecibido.value) || 0;

            const aMora = Math.min(disponible, prestamoActual.moraAcumulada);
            disponible -= aMora;

            const valorCuota = prestamoActual.cuotaActual;
            const deudaAtrasos = deudaAtrasosDe(prestamoActual);
            const aAtrasos = Math.min(disponible, deudaAtrasos);
            disponible -= aAtrasos;

            const aCuotaActual = Math.min(disponible, valorCuota);
            disponible -= aCuotaActual;

            const excedente = Math.max(0, disponible);

            document.getElementById('dMora').textContent = formatoL(aMora);
            document.getElementById('dAtrasos').textContent = formatoL(aAtrasos);
            document.getElementById('dCuotaActual').textContent = formatoL(aCuotaActual);
            document.getElementById('dExcedente').textContent = formatoL(excedente);

            const totalCubrir = prestamoActual.moraAcumulada + deudaAtrasos + valorCuota;
            const montoIngresado = parseFloat(montoRecibido.value) || 0;

            if (montoIngresado > 0 && montoIngresado < totalCubrir) {
                const faltante = totalCubrir - montoIngresado;
                document.getElementById('montoFaltante').textContent = formatoL(faltante);
                avisoParcial.style.display = 'block';
            } else {
                avisoParcial.style.display = 'none';
            }

            opcionesExcedente.style.display = excedente > 0 ? 'block' : 'none';
        }

        document.getElementById('btnBuscar').addEventListener('click', function() {
            const termino = document.getElementById('buscarPrestamo').value.trim();
            const msgSinResultado = document.getElementById('msgSinResultado');

            if (!termino) {
                document.getElementById('buscarPrestamo').focus();
                return;
            }

            // AJAX real iría aquí; usamos datos de ejemplo mientras tanto
            const resultado = buscarPrestamoEjemplo(termino);

            if (!resultado) {
                fichaPrestamo.style.display = 'none';
                msgSinResultado.style.display = 'block';
                return;
            }

            msgSinResultado.style.display = 'none';
            cargarFicha(resultado);
        });

        document.getElementById('buscarPrestamo').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('btnBuscar').click();
            }
        });

        montoRecibido.addEventListener('input', calcularDesglose);

        document.getElementById('chipCuota').addEventListener('click', function() {
            montoRecibido.value = (prestamoActual.cuotaActual + prestamoActual.moraAcumulada).toFixed(2);
            calcularDesglose();
        });
        document.getElementById('chipAtrasos').addEventListener('click', function() {
            montoRecibido.value = (deudaAtrasosDe(prestamoActual) + prestamoActual.cuotaActual + prestamoActual.moraAcumulada).toFixed(2);
            calcularDesglose();
        });
        document.getElementById('chipSaldo').addEventListener('click', function() {
            montoRecibido.value = prestamoActual.saldoPendiente.toFixed(2);
            calcularDesglose();
        });

        document.querySelectorAll('input[name="destinoExcedente"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                subOpcionCapital.style.display = this.value === 'capital' ? 'block' : 'none';
            });
        });

        document.getElementById('btnCancelarPago').addEventListener('click', function() {
            formPago.reset();
            document.getElementById('fechaPago').value = new Date().toISOString().split('T')[0];
            calcularDesglose();
        });

        formPago.addEventListener('submit', function(e) {
            e.preventDefault();

            const monto = parseFloat(montoRecibido.value);
            if (!prestamoActual || !monto || monto <= 0) {
                document.getElementById('msgErrorPagoTexto').textContent = 'Ingresa un monto de pago válido.';
                msgErrorPago.style.display = 'block';
                return;
            }
            msgErrorPago.style.display = 'none';

            const destinoExcedente = document.querySelector('input[name="destinoExcedente"]:checked');
            const modoCapital = document.querySelector('input[name="modoCapital"]:checked');

            const payload = {
                idPrestamo: prestamoActual.idPrestamo,
                fechaPago: document.getElementById('fechaPago').value,
                montoRecibido: monto,
                metodoPago: document.getElementById('metodoPago').value,
                notas: document.getElementById('notasPago').value,
                destinoExcedente: destinoExcedente ? destinoExcedente.value : null,
                modoCapital: (destinoExcedente && destinoExcedente.value === 'capital' && modoCapital) ? modoCapital.value : null
            };

            // -----------------------------------------------------------
            // CONECTAR AJAX: enviar `payload` a tu endpoint PHP que:
            // 1) inserta el registro en la tabla `pagos`
            // 2) aplica mora/atrasos/cuota actual en ese orden
            // 3) si hay excedente, aplica según destinoExcedente
            // -----------------------------------------------------------
            console.log('Payload a enviar al backend:', payload);
            alert('Pago registrado (demo). Conectar con el backend.');
        });
    })();
</script>