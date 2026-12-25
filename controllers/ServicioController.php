<?php
session_start();
require_once __DIR__ . '/../models/ServicioModel.php';

/** Servicios (artículos sin inventario). Administrador y Jefe. */
class ServicioController
{
    /** Mientras sea true, el error real se muestra en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
        if ($idUsuario <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }
        if (!in_array($_SESSION['rol'] ?? '', ['Administrador', 'Jefe'], true)) {
            http_response_code(403);
            self::responder(['success' => false, 'error' => 'No tiene permiso para administrar servicios.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'listar'     => self::responder(['success' => true, 'data' => ServicioModel::listar()]),
                'obtener'    => self::obtener(),
                'guardar'    => self::responder(['success' => true, 'id' => ServicioModel::guardar($_POST, $idUsuario)]),
                'actualizar' => self::actualizar($idUsuario),
                'eliminar'   => self::eliminar($idUsuario),
                default      => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ServicioController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function id(): int
    {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Servicio no válido.');
        }
        return $id;
    }

    private static function obtener(): never
    {
        $s = ServicioModel::obtener(self::id());
        if (!$s) {
            throw new InvalidArgumentException('El servicio no existe.');
        }
        self::responder(['success' => true, 'data' => $s]);
    }

    private static function actualizar(int $u): never
    {
        ServicioModel::actualizar(self::id(), $_POST, $u);
        self::responder(['success' => true]);
    }

    private static function eliminar(int $u): never
    {
        ServicioModel::eliminar(self::id(), $u);
        self::responder(['success' => true]);
    }

    private static function responder(array $data): never
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }
}
ServicioController::handle();
