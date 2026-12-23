<div class="row g-3">
    <div class="col-12">
        <div class="card border-0 border-top border-primary border-3">

            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="fas fa-building me-2"></i>Datos de mi negocio
                </h3>

            </div>

            <div class="card-body">

                <!-- Filtros -->
                <div class="row g-2 mb-3">

                    <form action="">
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-building">
                                <label>Nombre del negocio</label>
                                <input class="floating-input" type="text" id="txtNombre" required autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-location-dot">
                                <label>Direccion</label>
                                <input class="floating-input" type="text" id="txtDireccion" required autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-phone">
                                <label>Telefono</label>
                                <input class="floating-input" type="text" id="txtTelefono" required autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-id-card">
                                <label>RTN</label>
                                <input class="floating-input" type="text" id="txtRTN" required autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="floating-control" data-icon="fa-solid fa-envelope">
                                <label>Correo</label>
                                <input class="floating-input" type="text" id="txtCorreo" required autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <button class="btn btn-primary" id="btnGuardar">Guardar cambios</button>
                        </div>
                    </form>
                </div>



            </div><!-- /card-body -->


        </div><!-- /card -->
    </div>
</div>
<script>
    window.__moduleInit = function() {
        const API = '../../controllers/NegocioController.php';
        $.ajax({
            url: API,
            method: 'GET',
            data: {
                action: 'listar'
            },
            success: function(response) {

                const data = response.data;
                $('#txtNombre').val(response.Nombre);
                $('#txtDireccion').val(response.Dirrecion);
                $('#txtTelefono').val(response.Telefono);
                $('#txtRTN').val(response.RTN);
                $('#txtCorreo').val(response.Correo);

            },
            error: function() {
                alert('Error al conectar con el servidor.');
            }
        });
        $('#btnGuardar').click(function(e) {
            const data = {
                action: 'actualizar',
                Nombre: $('#txtNombre').val(),
                Dirrecion: $('#txtDireccion').val(),
                Telefono: $('#txtTelefono').val(),
                RTN: $('#txtRTN').val(),
                Correo: $('#txtCorreo').val(),
            };
            $.ajax({
                url: API,
                method: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        alert('Datos guardados correctamente.');
                    } else {
                        alert('Error al guardar los datos.');
                    }
                },
                error: function() {
                    alert('Error al conectar con el servidor.');
                }
            });
        });
    };
</script>