<?php

require_once __DIR__ . '/../models/OrdenModel.php';
require_once __DIR__ . '/../models/CajaModel.php';
class OrdenController
{
    public static function handle()
    {
        header('Content-Type: application/json');
        session_start();

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        if (!$action) {
            echo json_encode(['error' => 'Acción no especificada']);
            return;
        }

        switch ($action) {
            case 'crear':
                self::crear();
                break;
            case 'actualizar':
                self::actualizar();
                break;
            case 'eliminar':
                self::eliminar();
                break;
            case 'listar':
                self::listar();
                break;
            case 'obtener':
                self::obtener();
                break;
            case 'cancelar':
                self::cancelar();
                break;
            case 'comanda':
                self::comanda();
                break;

            default:
                echo json_encode(['error' => 'Acción no válida']);
        }
    }

    private static function crear()
    {
        $usuario = $_SESSION['usuario'] ?? 'test';
        $mesa    = $_POST['mesa']       ?? '';
        $idCaja  = $_POST['idCaja']     ?? null;
        $nota    = $_POST['notas']      ?? 'Ninguna';
        $cliente = $_POST['cliente']    ?? 'Consumidor Final';
        $estado = $_POST['estado'] ?? 'Pendiente';

        $itemsRaw = json_decode($_POST['items'] ?? '[]', true);

        if (empty($itemsRaw)) {
            echo json_encode(['success' => false, 'error' => 'El ticket está vacío']);
            return;
        }

        require_once __DIR__ . '/../models/CajaModel.php';




        $items = array_map(fn($i) => [
            'idProducto' => $i['producto_id'],
            'cantidad'   => $i['cantidad'],
            'precio'     => $i['precio'],
            'isv'          => $i['isv'] ?? 0,
            'comentario' => $i['nota'] ?? ''
        ], $itemsRaw);

        $total = array_reduce($items, fn($sum, $i) => $sum + (($i['precio'] + $i['isv']) * $i['cantidad']), 0);

        $result = OrdenModel::crear([
            'mesa'      => $mesa,
            'idCaja'    => $idCaja,
            'cliente'   => $cliente,
            'total'     => $total,
            'nota'      => $nota,
            'idUsuario' => $_SESSION['IdUsuario'], // ← fallback temporal
            'estado'    => $estado,
            'items'     => $items
        ]);

        echo json_encode($result);
        exit;
    }
    public static function actualizar()
    {
        $id      = $_POST['id']      ?? null;
        $cliente = $_POST['cliente'] ?? '';
        $mesa    = $_POST['mesa']    ?? '';
        $notas   = $_POST['notas']   ?? 'Ninguna';
        $items   = $_POST['items']   ?? '[]';

        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'ID requerido']);
            return;
        }

        $itemsRaw = json_decode($items, true) ?? [];

        $itemsArr = array_map(fn($i) => [
            'idProducto' => $i['producto_id'],  // ← igual que crear()
            'cantidad'   => $i['cantidad'],
            'precio'     => $i['precio'],
            'isv'        => $i['isv'] ?? 0,
            'comentario' => $i['nota'] ?? ''
        ], $itemsRaw);

        $total = array_reduce(
            $itemsArr,
            fn($sum, $i) => $sum + (($i['precio'] + $i['isv']) * $i['cantidad']),
            0
        );

        $result = OrdenModel::actualizar((int)$id, [
            'Cliente' => $cliente,
            'Total'   => $total,
            'Mesa'    => $mesa,
            'Nota'    => $notas,
        ], $itemsArr);

        echo json_encode($result);
        exit;
    }

    private static function listar()
    {
        $id = $_GET['id'] ?? null;

        $ordenes = OrdenModel::listar($id);
        echo json_encode(['success' => true, 'data' => $ordenes]);
        exit;
    }

    private static function obtener()
    {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'ID requerido']);
            return;
        }
        $orden = OrdenModel::obtener((int)$id);
        echo json_encode(['success' => true, 'data' => $orden]);
        exit;
    }
    public static function eliminar()
    {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'ID requerido']);
            return;
        }
        $result = OrdenModel::eliminar((int)$id);
        echo json_encode($result);
        exit;
    }

    private static function cancelar()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $id    = $input['id'] ?? $_POST['id'] ?? null;

        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'ID requerido']);
            return;
        }

        $result = OrdenModel::cambiarEstado((int)$id, 'Cancelada');
        echo json_encode($result);
    }
    private static function comanda()
    {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'error' => 'ID requerido']);
            return;
        }
        $comanda = OrdenModel::comanda((int)$id);
        echo json_encode($comanda); // ← sin volver a envolver
        exit;
    }
}
OrdenController::handle();
