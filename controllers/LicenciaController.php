<?php
require_once __DIR__ . '/../models/LicenciaModel.php';

/**
 * Se usa ANTES de iniciar sesión (desde el login), por eso no pide sesión.
 *   estado  -> {success, licencia:{estado, permitido, diasRestantes, finPrueba, mensaje}}
 *   activar -> POST clave
 */
class LicenciaController
{
    private const DEBUG = false;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'estado'  => self::responder(['success' => true, 'licencia' => LicenciaModel::estado()]),
                'activar' => self::activar(),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[LicenciaController] ' . $e->getMessage());
            http_response_code(500);
            self::responder(['success' => false, 'error' => self::DEBUG ? $e->getMessage() : 'No se pudo verificar la licencia.']);
        }
    }

    private static function activar(): void
    {
        // La clave solo se acepta por POST (no queda en el historial ni en los logs de acceso)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new InvalidArgumentException('Método no permitido.');
        }
        $e = LicenciaModel::activar((string) ($_POST['clave'] ?? ''));
        self::responder(['success' => true, 'licencia' => $e, 'mensaje' => 'Licencia activada correctamente.']);
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
LicenciaController::handle();
