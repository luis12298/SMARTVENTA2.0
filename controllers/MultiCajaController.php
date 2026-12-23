<?php
session_start();
require_once __DIR__ . '/../models/MultiCajaModel.php';

/** Multicaja (pantalla del sistema). Solo el Administrador. */
class MultiCajaController
{
    /** Mientras sea true, el error real se muestra en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }
        if (($_SESSION['rol'] ?? '') !== 'Administrador') {
            http_response_code(403);
            self::responder(['success' => false, 'error' => 'Solo el Administrador puede configurar la multicaja.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'inicio'       => self::responder(['success' => true] + MultiCajaModel::estado()),
                'habilitar',
                'regenerar'    => self::responder(['success' => true, 'datos' => MultiCajaModel::habilitar()]),
                'deshabilitar' => self::deshabilitar(),
                default        => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[MultiCajaController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function deshabilitar(): void
    {
        MultiCajaModel::deshabilitar();
        self::responder(['success' => true]);
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }
}

MultiCajaController::handle();
