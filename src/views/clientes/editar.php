<?php
// src/views/clientes/editar.php

$id = $routeParams['id'] ?? null;

if (!$id) {
    echo "<p class='text-danger'>ID no válido.</p>";
    return;
}

// Aquí tu query real:
// $cliente = $db->fetch("SELECT * FROM clientes WHERE id = ?", [$id]);

// Ejemplo hardcodeado:
$cliente = ['id' => $id, 'nombre' => 'Juan Pérez', 'telefono' => '9999-1111'];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Editar Cliente #<?= $id ?></h5>
    <button class="btn btn-sm btn-outline-secondary" onclick="irA('clientes')">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </button>
</div>

<div class="card" style="max-width:520px">
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label fw-semibold">Nombre</label>
            <input type="text" id="inp-nombre" class="form-control"
                value="<?= e($cliente['nombre']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Teléfono</label>
            <input type="text" id="inp-telefono" class="form-control"
                value="<?= e($cliente['telefono']) ?>">
        </div>
        <button class="btn-accent" onclick="guardarFormulario()">
            <i class="fas fa-save me-1"></i> Guardar
        </button>
    </div>
</div>

<script>
    window.__moduleInit = function() {

        window.guardarFormulario = async function() {
            const payload = {
                id: <?= (int)$id ?>,
                nombre: document.getElementById('inp-nombre').value.trim(),
                telefono: document.getElementById('inp-telefono').value.trim(),
            };

            try {
                const res = await fetch('/api/clientes/' + payload.id, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                if (!res.ok) throw new Error('Error al guardar');

                Swal.fire({
                        icon: 'success',
                        title: '¡Guardado!',
                        timer: 1500,
                        showConfirmButton: false
                    })
                    .then(() => irA('clientes')); // regresa al listado

            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: err.message
                });
            }
        };

    };
</script>