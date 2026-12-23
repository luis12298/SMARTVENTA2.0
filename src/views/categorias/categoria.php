<div class="row g-3">
    <div class="col-12">
        <div class="card border-0 border-top border-primary border-3">

            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="bi bi-list me-2"></i>Listado de Categorias
                </h3>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#categoriaModal">
                    <i class="bi bi-plus-circle me-1"></i> Nueva Categoria
                </button>
            </div>
            <div class="modal fade" id="categoriaModal" tabindex="-1" aria-labelledby="categoriaModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="categoriaModalLabel">Agregar una categoria</h5>
                        </div>
                        <div class="modal-body">
                            <!-- Formulario para agregar producto -->
                            <form id="productForm">
                                <input type="hidden" name="" id="idCategoria">
                                <div class="mb-3">
                                    <label for="categoria" class="form-label">Categoria</label>
                                    <input type="text" class="form-control" id="txtCategoria" required autocomplete="off">
                                </div>


                                <div class="mb-3">
                                    <label for="chkActivo">Estado</label>

                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="chkActivo" checked>
                                        <label class="form-check-label" for="chkActivo">
                                            ¿Activo?
                                        </label>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary cancel-btn" onclick="limpiar();" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-primary" id="btnGuardar">Guardar</button>
                        </div>
                    </div>
                </div>
            </div>



            <div class="card-body">

                <!-- Filtros -->
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" placeholder="Buscar categoria..." id="txtFiltro">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                        </div>
                    </div>

                </div>

                <!-- Tabla -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm align-middle" id="dgvDatos">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Categoria</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                    No hay categorias registradas aún.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div><!-- /card-body -->


        </div><!-- /card -->
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CategoriaController.php';

        function cargarCategorias() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'listar'
                },
                dataType: 'json',
                success: function(data) {
                    const tbody = $('#dgvDatos tbody');

                    // console.log('Categorias cargadas:', data);
                    if (data.length === 0) {
                        tbody.html(`
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                        No hay categorias registradas aún.
                                    </td>
                                </tr>
                            `);
                        return;
                    }
                    tbody.html(data.map(c => `
                        <tr>
                            <td>${c.IdCategoria}</td>
                            <td>${c.Categoria}</td>
                          
                            <td><span class="badge bg-${c.Estado == 1 ? 'success' : 'secondary'}">${c.Estado == 1 ? 'Activo' : 'Inactivo'}</span></td>

                            <td class="text-center">
                                <button class="btn btn-sm btn-primary" onclick="cargarCategoria(${c.IdCategoria})"><i class="bi bi-pencil"></i></button>
                                <button class="btn btn-sm btn-danger" onclick="eliminarCategoria(${c.IdCategoria})"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>`).join(''));
                },
                error: function(xhr, status, error) {
                    console.error('Error clientes:', status, error);
                    alert('Error al cargar clientes');
                }
            });
        }
        $('#btnGuardar').click(function() {
            const id = $('#idCategoria').val();
            const categoria = $('#txtCategoria').val().trim();
            const estado = $('#chkActivo').prop('checked') ? 1 : 0;

            if (categoria === '') {
                alert('Por favor, ingrese el nombre de la categoria');
                return;
            }

            $.ajax({
                url: API,
                method: 'POST',
                data: {
                    action: id ? 'actualizar' : 'guardar',
                    id,
                    categoria,
                    estado
                },
                dataType: 'json',
                success: function(response) {
                    // alert(response.success);
                    if (response.success) {
                        $('#categoriaModal').modal('hide');
                        cargarCategorias();
                    } else {
                        alert(response.message || 'Error al guardar categoria');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error guardar categoria:', status, error);
                    alert('Error al guardar categoria');
                }
            });
        });

        window.cargarCategoria = function(id) {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'obtener',
                    id
                },
                dataType: 'json',
                success: function(response) {
                    let categoria = response.data[0];

                    $('#idCategoria').val(categoria.IdCategoria);
                    $('#txtCategoria').val(categoria.Categoria);
                    $('#categoriaModalLabel').text('Editar Categoria');
                    $('#chkActivo').prop('checked', categoria.Estado == 1);
                    $('#categoriaModal').modal('show');
                },
                error: function(xhr, status, error) {
                    console.error('Error categoria:', status, error);
                    alert('Error al cargar categoria');
                }
            });
        }
        window.eliminarCategoria = function(id) {
            if (!confirm('¿Confirma que desea eliminar esta categoria?')) {
                return;
            }
            $.ajax({
                url: API,
                method: 'POST',
                data: {
                    action: 'eliminar',
                    id
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Categoria eliminada correctamente');
                        cargarCategorias();
                    } else {
                        alert(response.message || 'Error al eliminar categoria');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error eliminar categoria:', status, error);
                    alert('Error al eliminar categoria');
                }
            });
        }
        $('#txtFiltro').on('input', function() {

            const t = $(this).val().toLowerCase();

            $('#dgvDatos tbody tr').each(function() {
                $(this).toggle(
                    $(this).text().toLowerCase().includes(t)
                );
            });

        });
        window.limpiar = function() {
            // recorrer todos los inputs del formulario y limpiarlos
            $('#categoriaForm').find('input[type="text"], input[type="hidden"]').val('');
            $('#chkActivo').prop('checked', true);
            $('#categoriaModalLabel').text('Agregar Categoria');
        };
        cargarCategorias();
    }
</script>