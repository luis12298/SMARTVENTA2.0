<?php
session_start();
require_once __DIR__ . '/../models/PromocionModel.php';

/** Promociones de paquete. Administrador y Jefe. */
class PromocionController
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
            self::responder(['success' => false, 'error' => 'No tiene permiso para administrar promociones.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'listar'    => self::responder(['success' => true, 'data' => PromocionModel::listar()]),
                'productos' => self::responder(['success' => true, 'data' => PromocionModel::productos()]),
                'crear'     => self::responder(['success' => true, 'id' => PromocionModel::crear($_POST, $idUsuario)]),
                'actualizar' => self::actualizar($idUsuario),
                'estado'    => self::estado($idUsuario),
                'eliminar'  => self::eliminar($idUsuario),
                default     => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[PromocionController] ' . $e->getMessage());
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
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Promoción no válida.');
        }
        return $id;
    }

    private static function actualizar(int $idUsuario): never
    {
        PromocionModel::actualizar(self::id(), $_POST, $idUsuario);
        self::responder(['success' => true]);
    }

    private static function estado(int $idUsuario): never
    {
        PromocionModel::cambiarEstado(self::id(), ($_POST['activa'] ?? '') === '1', $idUsuario);
        self::responder(['success' => true]);
    }

    private static function eliminar(int $idUsuario): never
    {
        PromocionModel::eliminar(self::id(), $idUsuario);
        self::responder(['success' => true]);
    }

    private static function responder(array $data): never
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
PromocionController::handle();
