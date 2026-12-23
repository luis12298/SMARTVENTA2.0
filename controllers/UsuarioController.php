<?php
session_start();
require_once __DIR__ . '/../models/UsuarioModel.php';

/** Usuarios y roles. Administrador y Jefe. */
class UsuarioController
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
            self::responder(['success' => false, 'error' => 'Solo el Administrador o el Jefe pueden administrar usuarios.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'listar'     => self::responder(['success' => true, 'data' => UsuarioModel::listar(), 'roles' => UsuarioModel::roles(), 'yo' => $idUsuario]),
                'crear'      => self::responder(['success' => true, 'id' => UsuarioModel::crear($_POST, $idUsuario)]),
                'actualizar' => self::actualizar($idUsuario),
                'ver_clave'  => self::responder(['success' => true, 'clave' => UsuarioModel::verClave(self::id())]),
                'clave'      => self::clave($idUsuario),
                'estado'     => self::estado($idUsuario),
                default      => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[UsuarioController] ' . $e->getMessage());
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
            throw new InvalidArgumentException('Usuario no válido.');
        }
        return $id;
    }

    private static function actualizar(int $idAdmin): never
    {
        UsuarioModel::actualizar(self::id(), $_POST, $idAdmin);
        self::responder(['success' => true]);
    }

    private static function clave(int $idAdmin): never
    {
        UsuarioModel::cambiarClave(self::id(), (string) ($_POST['clave'] ?? ''), $idAdmin);
        self::responder(['success' => true]);
    }

    private static function estado(int $idAdmin): never
    {
        UsuarioModel::cambiarEstado(self::id(), ($_POST['activo'] ?? '') === '1', $idAdmin);
        self::responder(['success' => true]);
    }

    private static function responder(array $data): never
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
UsuarioController::handle();
