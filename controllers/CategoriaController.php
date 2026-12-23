<?php
require_once __DIR__ . '/../models/CategoriaModel.php';

class CategoriaController
{
    public static function handle(): void
    {
        header('Content-Type: application/json');
        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        match ($action) {
            'listar'   => self::listar(),
            'obtener'  => self::obtener(),
            'guardar'  => self::guardar(),
            'actualizar' => self::actualizar(),
            'eliminar' => self::eliminar(),
            default    => self::responder(['error' => 'Acción no válida.']),
        };
    }

    public static function listar(): void
    {
        self::responder(CategoriaModel::listarCategorias());
    }
    public static function obtener(): void
    {
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

        if (!$id) {
            self::responder(['success' => false, 'error' => 'ID requerido']);
            return;
        }

        $categoria = CategoriaModel::obtener($id);

        if (!$categoria) {
            self::responder(['success' => false, 'error' => 'Categoría no encontrada']);
            return;
        }

        self::responder(['success' => true, 'data' => $categoria]);
    }

    public static function guardar(): void
    {
        $ok = CategoriaModel::guardar([
            'categoria' => trim($_POST['categoria'] ?? ''),
            'activo'    => (int)($_POST['estado'] ?? 0),
        ]);

        if ($ok) {
            self::responder(['success' => true]);
        } else {
            self::responder([
                'success' => false,
                'error' => 'No se pudo guardar la categoría'
            ]);
        }
    }
    public static function actualizar(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            self::responder(['success' => false, 'error' => 'ID requerido']);
            return;
        }

        $ok = CategoriaModel::actualizar($id, [
            'categoria' => trim($_POST['categoria'] ?? ''),
            'activo'    => (int)($_POST['estado'] ?? 0),
        ]);

        if ($ok) {
            self::responder(['success' => true]);
        } else {
            self::responder(['success' => false, 'error' => 'No se pudo actualizar la categoría']);
        }
    }
    private static function eliminar(): void
    {
        $ok = CategoriaModel::eliminar((int)($_POST['id'] ?? 0));
        if ($ok) {
            self::responder(['success' => true]);
        } else {
            self::responder(['success' => false, 'error' => 'No se pudo eliminar la categoría']);
        }
    }



    private static function responder(array $data): void
    {
        echo json_encode($data);
        exit;
    }
}
CategoriaController::handle();
