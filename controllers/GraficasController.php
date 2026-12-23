<?php
session_start();
require_once __DIR__ . '/../models/GraficasModel.php';

class GraficasController
{
    /** MODO DEPURACIÓN: en producción ponlo en false. */
    private const DEBUG = true;
    private const MAX_DIAS = 800;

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
                'datos' => self::datos(),
                default => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[GraficasController] ' . $e->getMessage());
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

    private static function datos(): void
    {
        $hoy   = date('Y-m-d');
        $desde = self::fecha($_POST['desde'] ?? $_GET['desde'] ?? date('Y-m-01'), 'La fecha inicial');
        $hasta = self::fecha($_POST['hasta'] ?? $_GET['hasta'] ?? $hoy, 'La fecha final');
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        $dias = (int) (new DateTimeImmutable($desde))->diff(new DateTimeImmutable($hasta))->days + 1;
        if ($dias > self::MAX_DIAS) {
            throw new InvalidArgumentException('El rango es muy largo (máximo ' . self::MAX_DIAS . ' días).');
        }

        $comparar = ($_POST['comparar'] ?? $_GET['comparar'] ?? '1') === '1';
        $metrica  = ($_POST['metrica'] ?? $_GET['metrica'] ?? 'monto') === 'cantidad' ? 'cantidad' : 'monto';
        $limite   = (int) ($_POST['limite'] ?? $_GET['limite'] ?? 10);
        if (!in_array($limite, [5, 10, 15, 20], true)) {
            $limite = 10;
        }

        self::responder(['success' => true, 'data' => GraficasModel::datos($desde, $hasta, $comparar, $metrica, $limite)]);
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
GraficasController::handle();
