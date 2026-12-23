<?php
session_start();
require_once __DIR__ . '/../models/UsuarioModel.php';

/** Perfil: cada usuario edita sus propios datos. Siempre trabaja sobre el usuario de la sesión. */
class PerfilController
{
    /** Mientras sea true, el error real se muestra en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = (int) ($_SESSION['IdUsuario'] ?? 0);
        if ($id <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'obtener'         => self::responder(['success' => true, 'data' => UsuarioModel::perfil($id)]),
                'validar_usuario' => self::responder(['success' => true, 'valid' => UsuarioModel::usuarioDisponible((string) ($_GET['usuario'] ?? ''), $id)]),
                'actualizar'      => self::actualizar($id),
                default           => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[PerfilController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function actualizar(int $id): never
    {
        UsuarioModel::actualizarPerfil($id, $_POST);
        $p = UsuarioModel::perfil($id);
        $_SESSION['usuario'] = $p['Usuario'];
        $_SESSION['nombre']  = $p['Nombre'] !== '' ? $p['Nombre'] : $p['Usuario'];
        self::responder(['success' => true, 'data' => $p]);
    }

    private static function responder(array $data): never
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
PerfilController::handle();
