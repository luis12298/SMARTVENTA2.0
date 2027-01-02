<?php
session_start();
require_once __DIR__ . '/../models/BitacoraModel.php';

/** Consulta de la bitácora. Solo Administrador y Jefe. */
class BitacoraController
{
    /** Mientras sea true, el error real se muestra en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        date_default_timezone_set('America/Tegucigalpa');

        if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }
        if (!in_array($_SESSION['rol'] ?? '', ['Administrador', 'Jefe'], true)) {
            http_response_code(403);
            self::responder(['success' => false, 'error' => 'Solo el Administrador o el Jefe pueden ver la bitácora.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'filtros' => self::responder(['success' => true, 'data' => BitacoraModel::filtros()]),
                'listar'  => self::listar(),
                'detalle' => self::responder(['success' => true, 'data' => BitacoraModel::detalle((int) ($_POST['id'] ?? $_GET['id'] ?? 0))]),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[BitacoraController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function fecha(string $v, string $nombre): string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            throw new InvalidArgumentException($nombre . ' no es una fecha válida.');
        }
        return $v;
    }

    private static function listar(): void
    {
        $g = fn(string $k, string $def = '') => trim((string) ($_POST[$k] ?? $_GET[$k] ?? $def));
        $desde = self::fecha($g('desde', date('Y-m-d', strtotime('-6 days'))), 'La fecha inicial');
        $hasta = self::fecha($g('hasta', date('Y-m-d')), 'La fecha final');
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        $usuario = $g('usuario');
        if ($usuario !== '' && !ctype_digit($usuario)) {
            $usuario = '';
        }
        self::responder(['success' => true, 'data' => BitacoraModel::listar([
            'desde'   => $desde,
            'hasta'   => $hasta,
            'usuario' => $usuario,
            'modulo'  => substr($g('modulo'), 0, 50),
            'accion'  => substr($g('accion'), 0, 30),
            'buscar'  => substr($g('buscar'), 0, 100),
            'pagina'  => (int) $g('pagina', '1'),
        ])]);
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
BitacoraController::handle();
