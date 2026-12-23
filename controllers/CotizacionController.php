<?php
session_start();
require_once __DIR__ . '/../models/CotizacionModel.php';

class CotizacionController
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
                'obtener'  => self::obtener(),
                'crear'    => self::crear($idUsuario),
                'anular'   => self::anular($idUsuario),
                default    => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[CotizacionController] ' . $e->getMessage());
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

    private static function filtros(): array
    {
        $desde = trim((string) ($_POST['desde'] ?? $_GET['desde'] ?? ''));
        $hasta = trim((string) ($_POST['hasta'] ?? $_GET['hasta'] ?? ''));
        if ($desde !== '' || $hasta !== '') {
            $desde = self::fecha($desde, 'La fecha inicial');
            $hasta = self::fecha($hasta, 'La fecha final');
            if ($desde > $hasta) {
                throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
            }
        }
        $estado = (string) ($_POST['estado'] ?? $_GET['estado'] ?? '');
        if (!in_array($estado, ['', 'Vigente', 'Vencida', 'Facturada', 'Anulada'], true)) {
            throw new InvalidArgumentException('Estado no válido.');
        }
        $buscar = trim((string) ($_POST['buscar'] ?? $_GET['buscar'] ?? ''));
        if (CotizacionModel::largo($buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }
        return ['desde' => $desde, 'hasta' => $hasta, 'estado' => $estado, 'buscar' => $buscar];
    }

    private static function listar(): void
    {
        $f = self::filtros();
        self::responder(['success' => true, 'data' => CotizacionModel::listar($f), 'resumen' => CotizacionModel::resumen($f), 'limite' => 500]);
    }

    private static function obtener(): void
    {
        $id   = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $data = $id > 0 ? CotizacionModel::obtener($id) : null;
        if (!$data) {
            throw new InvalidArgumentException('Cotización no encontrada.');
        }
        self::responder(['success' => true] + $data);
    }

    /** Solo se acepta QUÉ se cotiza y CUÁNTO: precios, ISV y totales los calcula la base. */
    private static function crear(int $idUsuario): void
    {
        $items = json_decode((string) ($_POST['items'] ?? '[]'), true);
        if (!is_array($items) || !$items) {
            throw new InvalidArgumentException('La cotización no tiene productos.');
        }
        if (count($items) > 300) {
            throw new InvalidArgumentException('Demasiadas líneas (máximo 300).');
        }

        $lineas = [];
        foreach ($items as $it) {
            $idProducto = (int) ($it['idProducto'] ?? 0);
            $idPres     = (int) ($it['idPresentacion'] ?? 0);
            $cantidad   = filter_var($it['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($idProducto <= 0 || $cantidad === false || $cantidad <= 0 || $cantidad > 999999) {
                throw new InvalidArgumentException('Hay un producto con datos no válidos.');
            }
            $key = $idProducto . '-' . $idPres;
            if (isset($lineas[$key])) {
                $lineas[$key]['cantidad'] += $cantidad;
            } else {
                $lineas[$key] = ['idProducto' => $idProducto, 'idPresentacion' => $idPres > 0 ? $idPres : null, 'cantidad' => $cantidad];
            }
        }
        $lineas = array_values($lineas);
        foreach ($lineas as &$l) {
            $l['cantidad'] = round($l['cantidad'], 3);
        }
        unset($l);

        $idCliente = (int) ($_POST['idCliente'] ?? 0);
        $nombre    = trim((string) ($_POST['clienteNombre'] ?? ''));
        if (CotizacionModel::largo($nombre) > 100) {
            throw new InvalidArgumentException('El nombre del cliente es muy largo (máx. 100 caracteres).');
        }
        $obs = trim((string) ($_POST['observacion'] ?? ''));
        if (CotizacionModel::largo($obs) > 250) {
            throw new InvalidArgumentException('La observación es muy larga (máx. 250 caracteres).');
        }
        $dias = (int) ($_POST['diasValidez'] ?? 15);
        if ($dias < 1 || $dias > 365) {
            throw new InvalidArgumentException('La validez debe estar entre 1 y 365 días.');
        }

        $r = CotizacionModel::crear([
            'idCliente'     => $idCliente > 0 ? $idCliente : null,
            'clienteNombre' => $nombre === '' ? null : $nombre,
            'usarMayorista' => !empty($_POST['usarMayorista']) ? 1 : 0,
            'diasValidez'   => $dias,
            'observacion'   => $obs === '' ? null : $obs,
            'items'         => $lineas,
        ], $idUsuario);
        self::responder(['success' => true, 'cotizacion' => $r]);
    }

    private static function anular(int $idUsuario): void
    {
        $id     = (int) ($_POST['id'] ?? 0);
        $motivo = trim((string) ($_POST['motivo'] ?? ''));
        if ($id <= 0) {
            throw new InvalidArgumentException('Cotización no válida.');
        }
        if ($motivo === '' || CotizacionModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo de la anulación (máx. 250 caracteres).');
        }
        self::responder(['success' => true] + CotizacionModel::anular($id, $motivo, $idUsuario));
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
CotizacionController::handle();
