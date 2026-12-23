<?php
require_once __DIR__ . '/../models/MovimientoModel.php';

class MovimientoController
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
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        self::responder(MovimientoModel::listarMovimientos($id));
    }
    public static function obtener(): void
    {
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

        if (!$id) {
            self::responder(['success' => false, 'error' => 'ID requerido']);
            return;
        }

        $movimiento = MovimientoModel::obtener($id);

        if (!$movimiento) {
            self::responder(['success' => false, 'error' => 'Movimiento no encontrado']);
            return;
        }

        self::responder(['success' => true, 'data' => $movimiento]);
    }

    public static function guardar(): void
    {

        $ok = MovimientoModel::guardar([
            'idCaja'   => trim($_POST['idCaja'] ?? ''),
            'tipo'     => trim($_POST['tipo'] ?? ''),
            'monto'    => trim($_POST['monto'] ?? ''),
            'detalle'  => trim($_POST['detalle'] ?? ''),
        ]);
        if ($ok) {
            self::responder(['success' => true, 'message' => 'Movimiento guardado correctamente']);
        } else {
            self::responder(['success' => false, 'error' => 'No se pudo guardar el movimiento']);
        }
    }
    public static function actualizar(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            self::responder(['success' => false, 'error' => 'ID requerido']);
            return;
        }

        $ok = MovimientoModel::actualizar($id, [
            'idCaja'   => trim($_POST['idCaja'] ?? ''),
            'tipo'     => trim($_POST['tipo'] ?? ''),
            'monto'    => trim($_POST['monto'] ?? ''),
            'detalle'  => trim($_POST['detalle'] ?? ''),
        ]);

        if ($ok) {
            self::responder(['success' => true, 'message' => 'Movimiento actualizado correctamente']);
        } else {
            self::responder(['success' => false, 'error' => 'No se pudo actualizar el movimiento']);
        }
    }
    private static function eliminar(): void
    {
        $ok = MovimientoModel::eliminar((int)($_POST['id'] ?? 0));
        if ($ok) {
            self::responder(['success' => true, 'message' => 'Movimiento eliminado correctamente']);
        } else {
            self::responder(['success' => false, 'error' => 'No se pudo eliminar el movimiento']);
        }
    }



    private static function responder(array $data): void
    {
        echo json_encode($data);
        exit;
    }
}
MovimientoController::handle();
