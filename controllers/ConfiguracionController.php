<?php
session_start();
require_once __DIR__ . '/../models/ConfiguracionModel.php';

/** Configuración del negocio. Solo el Administrador. */
class ConfiguracionController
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
        if (($_SESSION['rol'] ?? '') !== 'Administrador') {
            http_response_code(403);
            self::responder(['success' => false, 'error' => 'Solo el Administrador puede cambiar la configuración.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'obtener' => self::responder(['success' => true, 'data' => ConfiguracionModel::obtener()]),
                'guardar' => self::guardar($idUsuario),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ConfiguracionController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function guardar(int $idUsuario): void
    {
        $logo = ConfiguracionModel::leerLogo($_FILES['logo'] ?? null);
        ConfiguracionModel::guardar($_POST, $logo, ($_POST['quitarLogo'] ?? '') === '1', $idUsuario);
        self::responder(['success' => true, 'data' => ConfiguracionModel::obtener()]);
    }

    private static function responder(array $data): never
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
ConfiguracionController::handle();
