<div class="row g-3">
    <div class="col-12">
        <div class="card border-0 border-top border-primary border-3">

            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="bi bi-receipt me-2"></i>Listado de reporte de cajas
                </h3>

            </div>




            <div class="card-body">

                <div style="display:flex; align-items:flex-end; gap:8px; flex-wrap:wrap; margin-bottom:12px;">

                    <div style="display:flex; flex-direction:column; gap:2px;">
                        <label style="font-size:11px; color:#6c757d; font-weight:500;">Fecha Inicio</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                            <input type="date" id="txtFechaInicio" class="form-control form-control-sm" style="width:130px;">
                        </div>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:2px;">
                        <label style="font-size:11px; color:#6c757d; font-weight:500;">Fecha Final</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                            <input type="date" id="txtFechaFin" class="form-control form-control-sm" style="width:130px;">
                        </div>
                    </div>

                    <button class="btn btn-primary btn-sm" id="btnGenerar" style="height:31px;">
                        <i class="fas fa-search me-1"></i> Generar
                    </button>

                    <div class="col-md-4 ms-auto" style="max-width:300px; display:flex; align-items:center; gap:4px;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="txtFiltrar" class="form-control"
                                placeholder="Buscar dato…" autocomplete="off">
                        </div>
                    </div>

                </div>

                <!-- Tabla -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm align-middle" id="dgvDatos">
                        <thead class="table-light">
                            <tr>
                                <th>#Caja</th>
                                <th>Fecha Apertura</th>
                                <th>Fecha Cierre</th>
                                <th>Monto Inicial</th>
                                <th>Monto Final</th>
                                <th>Usuario</th>
                                <th>Estado</th>

                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>

                        </tbody>
                    </table>
                </div>

            </div><!-- /card-body -->


        </div><!-- /card -->
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CajaController.php';
        $('#txtFechaInicio').val('<?php echo date('Y-m-01'); ?>');
        $('#txtFechaFin').val('<?php echo date('Y-m-t'); ?>');

        function cargarFacturas() {
            const fechaInicio = $('#txtFechaInicio').val();
            const fechaFin = $('#txtFechaFin').val();

            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'listar',
                    FechaInicio: fechaInicio,
                    FechaFinal: fechaFin
                },
                dataType: 'json',

                success: function(response) {
                    const tbody = $('#dgvDatos tbody');
                    console.log('Respuesta del servidor:', response);

                    if (!response.success) {
                        alert(response.error || 'No se pudo cargar el reporte');
                        return;
                    }

                    tbody.html(response.data.map(c => `
                <tr>
                    <td>${c.IdCaja}</td>
                    <td>${c.FechaApertura}</td>
                    <td>${c.FechaCierre}</td>
                    <td>${c.MontoInicial}</td>
                    <td>${c.MontoFinal}</td>
                    <td>${c.Usuario}</td>
                    <td>
                        <span class="badge ${c.Estado === 'Abierta' ? 'bg-warning' : 'bg-danger'}">
                            ${c.Estado}
                        </span>
                    </td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-dark" title="Ver Detalles" onclick="verDetalle('${c.IdCaja}')">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </td>
                </tr>
            `).join(''));
                },

                error: function(xhr, status, error) {
                    console.error('Error facturas:', xhr.responseText);
                    alert('Error al cargar facturas');
                }
            });
        }

        $('#btnGenerar').on('click', cargarFacturas);

        window.verDetalle = function(idCaja) {
            idCaja = parseInt(idCaja);

            window.open(`../../reports/cierre.php?id=${idCaja}`, '_blank');
        }
    }
</script>