<?php
session_start();
require_once __DIR__ . '/../models/DashboardModel.php';

class DashboardController
{
    /** MODO DEPURACIÓN: en producción ponlo en false. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        date_default_timezone_set('America/Tegucigalpa');

        if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'resumen' => self::resumen(),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[DashboardController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function resumen(): void
    {
        $fecha = trim($_GET['fecha'] ?? '') ?: date('Y-m-d');
        $p     = explode('-', $fecha);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !checkdate((int) $p[1], (int) $p[2], (int) $p[0])) {
            throw new InvalidArgumentException('La fecha no es válida.');
        }
        self::responder(['success' => true, 'hoy' => date('Y-m-d')] + DashboardModel::resumen($fecha));
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

DashboardController::handle();
