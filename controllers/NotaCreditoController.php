<?php
session_start();
require_once __DIR__ . '/../models/NotaCreditoModel.php';
require_once __DIR__ . '/../models/CajaModel.php';

class NotaCreditoController
{
    /** MODO DEPURACIÓN: en producción ponlo en false. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        date_default_timezone_set('America/Tegucigalpa');

        $idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
        if ($idUsuario <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'listar'   => self::listar(),
                'facturas' => self::facturas(),
                'factura'  => self::factura(),
                'detalle'  => self::detalle(),
                'crear'    => self::crear($idUsuario),
                default    => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[NotaCreditoController] ' . $e->getMessage());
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
            'data'    => NotaCreditoModel::listar($f),
            'resumen' => NotaCreditoModel::resumen($f),
            'limite'  => 500,
        ]);
    }

    private static function facturas(): void
    {
        $t = self::recortar(trim($_GET['buscar'] ?? ''), 60);
        if ($t === '') {
            throw new InvalidArgumentException('Escriba el número de factura o el nombre del cliente.');
        }
        self::responder(['success' => true, 'data' => NotaCreditoModel::buscarFacturas($t)]);
    }

    private static function factura(): void
    {
        $id   = (int) ($_GET['id'] ?? 0);
        $data = $id > 0 ? NotaCreditoModel::facturaDevolvible($id) : null;
        if (!$data) {
            throw new InvalidArgumentException('Factura no encontrada.');
        }
        if ($data['factura']['Estado'] !== 'Emitida') {
            throw new InvalidArgumentException('La factura está anulada; no admite devoluciones.');
        }
        self::responder(['success' => true] + $data);
    }

    private static function detalle(): void
    {
        $id   = (int) ($_GET['id'] ?? 0);
        $data = $id > 0 ? NotaCreditoModel::obtener($id) : null;
        if (!$data) {
            throw new InvalidArgumentException('Nota de crédito no encontrada.');
        }
        self::responder(['success' => true, 'data' => $data]);
    }

    private static function crear(int $idUsuario): void
    {
        $idFactura = (int) ($_POST['idFactura'] ?? 0);
        $motivo    = trim($_POST['motivo'] ?? '');
        $reingresa = ($_POST['reingresa'] ?? '1') !== '0';
        $items     = json_decode($_POST['items'] ?? '[]', true);

        if ($idFactura <= 0) {
            throw new InvalidArgumentException('Seleccione una factura.');
        }
        if ($motivo === '' || NotaCreditoModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo de la devolución (máx. 250 caracteres).');
        }
        if (!is_array($items) || !$items || count($items) > 200) {
            throw new InvalidArgumentException('Seleccione al menos un producto a devolver.');
        }

        $limpios = [];
        foreach ($items as $it) {
            $id  = (int) ($it['id'] ?? 0);
            $raw = is_scalar($it['cantidad'] ?? null) ? trim((string) $it['cantidad']) : '';
            if ($id <= 0 || !preg_match('/^\d{1,9}(\.\d{1,3})?$/', $raw) || (float) $raw <= 0) {
                throw new InvalidArgumentException('Hay una cantidad a devolver que no es válida.');
            }
            if (isset($limpios[$id])) {
                throw new InvalidArgumentException('Un producto está repetido en la devolución.');
            }
            $limpios[$id] = ['id' => $id, 'cantidad' => $raw];
        }

        $idCaja = CajaModel::cajaActiva($idUsuario);
        if (!$idCaja) {
            throw new InvalidArgumentException('No hay una caja abierta. Abra caja para procesar devoluciones.');
        }

        $r = NotaCreditoModel::crear($idFactura, $motivo, $reingresa, array_values($limpios), $idCaja, $idUsuario);
        self::responder(['success' => true] + $r);
    }

    /* -------------------------- validación ---------------------------- */

    private static function filtros(): array
    {
        $desde = trim($_GET['desde'] ?? '') ?: date('Y-m-01');
        $hasta = trim($_GET['hasta'] ?? '') ?: date('Y-m-d');
        foreach ([$desde, $hasta] as $fecha) {
            $p = explode('-', $fecha);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !checkdate((int) $p[1], (int) $p[2], (int) $p[0])) {
                throw new InvalidArgumentException('Las fechas no son válidas.');
            }
        }
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha "Desde" no puede ser mayor que "Hasta".');
        }
        $estado = trim($_GET['estado'] ?? '');
        return [
            'desde'  => $desde,
            'hasta'  => $hasta,
            'buscar' => self::recortar(trim($_GET['buscar'] ?? ''), 60),
            'estado' => in_array($estado, ['Emitida', 'Anulada'], true) ? $estado : '',
        ];
    }

    /** Recorta a N caracteres UTF-8 sin depender de mbstring. */
    private static function recortar(string $s, int $n): string
    {
        return preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : '';
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

NotaCreditoController::handle();
