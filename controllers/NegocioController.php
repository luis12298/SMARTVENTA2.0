<?php
require_once __DIR__ . '/../models/NegocioModel.php';

class NegocioController
{
    public static function handle(): void
    {
        header('Content-Type: application/json');
        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        match ($action) {
            'listar'   => self::listar(),
            'obtener'  => self::obtener(),
            // 'guardar'  => self::guardar(),
            'actualizar' => self::actualizar(),
            // 'eliminar' => self::eliminar(),
            default    => self::responder(['error' => 'Acción no válida.']),
        };
    }

    public static function listar(): void
    {
        self::responder(NegocioModel::obtenerDatos());
    }
    public static function obtener(): void
    {
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

        if (!$id) {
            self::responder(['success' => false, 'error' => 'ID requerido']);
            return;
        }

        $negocio = NegocioModel::obtenerDatos();

        if (!$negocio) {
            self::responder(['success' => false, 'error' => 'Negocio no encontrado']);
            return;
        }

        self::responder(['success' => true, 'data' => $negocio]);
    }


    public static function actualizar(): void
    {


        $ok = NegocioModel::actualizar([
            'Nombre' => trim($_POST['Nombre'] ?? ''),
            'Dirrecion' => trim($_POST['Dirrecion'] ?? ''),
            'Telefono' => trim($_POST['Telefono'] ?? ''),
            'RTN' => trim($_POST['RTN'] ?? ''),
            'Correo' => trim($_POST['Correo'] ?? ''),
        ]);

        if ($ok) {
            self::responder(['success' => true]);
        } else {
            self::responder(['success' => false, 'error' => 'No se pudo actualizar el negocio']);
        }
    }




    private static function responder(array $data): void
    {
        echo json_encode($data);
        exit;
    }
}
NegocioController::handle();
