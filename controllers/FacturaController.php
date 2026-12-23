<?php
session_start();
require_once __DIR__ . '/../models/FacturaModel.php';

class FacturaController
{
    /**
     * MODO DEPURACIÓN: mientras sea true, el error real de PHP/MySQL se muestra
     * en el mensaje. Ponlo en false en producción.
     */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        date_default_timezone_set('America/Tegucigalpa');

        // TEMPORAL (sin login): usuario fijo. Debe existir en la tabla Usuario.
        // $idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
        $idUsuario = 1;
        if ($idUsuario <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'listar'  => self::listar(),
                'detalle' => self::detalle(),
                'anular'  => self::anular($idUsuario),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            // Validaciones y reglas de negocio: se muestran al usuario
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[FacturaController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    /* ---------------------------- acciones ---------------------------- */

    private static function listar(): void
    {
        $f = self::filtros();
        self::responder([
            'success' => true,
            'data'    => FacturaModel::listar($f),
            'resumen' => FacturaModel::resumen($f),
            'limite'  => 500,
        ]);
    }

    private static function detalle(): void
    {
        $id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $data = $id > 0 ? FacturaModel::detalle($id) : null;
        if (!$data) {
            throw new InvalidArgumentException('Factura no encontrada.');
        }
        self::responder(['success' => true, 'data' => $data]);
    }

    private static function anular(int $idUsuario): void
    {
        $id     = (int) ($_POST['id'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        if ($id <= 0) {
            throw new InvalidArgumentException('Factura no válida.');
        }
        if ($motivo === '' || FacturaModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo de la anulación (máx. 250 caracteres).');
        }
        self::responder(['success' => true] + FacturaModel::anular($id, $motivo, $idUsuario));
    }

    /* -------------------------- validación ---------------------------- */

    private static function filtros(): array
    {
        $hoy   = date('Y-m-d');
        $desde = trim($_GET['desde'] ?? '') ?: date('Y-m-01');
        $hasta = trim($_GET['hasta'] ?? '') ?: $hoy;
        foreach ([$desde, $hasta] as $fecha) {
            $p = explode('-', $fecha);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !checkdate((int) $p[1], (int) $p[2], (int) $p[0])) {
                throw new InvalidArgumentException('Las fechas no son válidas.');
            }
        }
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha "Desde" no puede ser mayor que "Hasta".');
        }

        $tipo   = trim($_GET['tipo'] ?? '');
        $estado = trim($_GET['estado'] ?? '');
        return [
            'desde'  => $desde,
            'hasta'  => $hasta,
            'buscar' => mb_substr_safe(trim($_GET['buscar'] ?? ''), 60),
            'tipo'   => in_array($tipo, ['Contado', 'Credito'], true) ? $tipo : '',
            'estado' => in_array($estado, ['Emitida', 'Anulada'], true) ? $estado : '',
        ];
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/** Recorta a N caracteres UTF-8 sin depender de mbstring. */
function mb_substr_safe(string $s, int $n): string
{
    return preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : '';
}

FacturaController::handle();
