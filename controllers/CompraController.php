<?php
session_start();
require_once __DIR__ . '/../models/CompraModel.php';
require_once __DIR__ . '/../models/CajaModel.php';

class CompraController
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

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            // La caja es la caja ABIERTA del usuario en la base de datos (no se guarda en la sesión:
            // así nunca queda desactualizada si se cierra desde otro lugar).
            $idCaja = CajaModel::cajaActiva($idUsuario) ?? 0;

            match ($action) {
                'inicio'    => self::responder(['success' => true, 'proveedores' => CompraModel::proveedores()]),
                'productos' => self::responder(CompraModel::productos()),
                'guardar'   => self::guardar($idUsuario, $idCaja),
                'listar'    => self::listar(),
                'obtener'   => self::obtener(),
                'anular'    => self::anular($idUsuario),
                default     => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[CompraController] ' . $e->getMessage());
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

    private static function guardar(int $idUsuario, int $idCaja): void
    {
        $d      = self::datosCompra();
        // A crédito nunca se paga desde caja: el pago se hace después en Cuentas por pagar
        $pagada = $d['tipo'] === 'Contado' && ($_POST['pagarCaja'] ?? '0') === '1';
        if ($pagada && $idCaja <= 0) {
            throw new InvalidArgumentException('No hay una caja abierta. Ábrala para pagar la compra desde caja.');
        }
        $r      = CompraModel::guardar($d, $pagada ? $idCaja : null, $idUsuario);
        self::responder(['success' => true, 'compra' => $r]);
    }

    private static function listar(): void
    {
        $estado = $_POST['estado'] ?? $_GET['estado'] ?? '';
        if (!in_array($estado, ['', 'Registrada', 'Anulada'], true)) {
            throw new InvalidArgumentException('Estado no válido.');
        }
        $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
        if (CompraModel::largo($buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }
        $tipo = $_POST['tipo'] ?? $_GET['tipo'] ?? '';
        if (!in_array($tipo, ['', 'Contado', 'Credito'], true)) {
            throw new InvalidArgumentException('Tipo de compra no válido.');
        }
        $data = CompraModel::listar([
            'tipo'        => $tipo,
            'desde'       => self::fechaOpcional($_POST['desde'] ?? $_GET['desde'] ?? '', 'Fecha inicial'),
            'hasta'       => self::fechaOpcional($_POST['hasta'] ?? $_GET['hasta'] ?? '', 'Fecha final'),
            'idProveedor' => (int) ($_POST['idProveedor'] ?? $_GET['idProveedor'] ?? 0),
            'estado'      => $estado,
            'buscar'      => $buscar,
        ]);
        self::responder(['success' => true, 'data' => $data]);
    }

    private static function obtener(): void
    {
        $id   = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $data = $id > 0 ? CompraModel::obtener($id) : null;
        if (!$data) {
            throw new InvalidArgumentException('Compra no encontrada.');
        }
        self::responder(['success' => true] + $data);
    }

    private static function anular(int $idUsuario): void
    {
        $id     = (int) ($_POST['idCompra'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        if ($id <= 0) {
            throw new InvalidArgumentException('Compra no válida.');
        }
        if ($motivo === '' || CompraModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo de la anulación (máx. 250 caracteres).');
        }
        self::responder(['success' => true] + CompraModel::anular($id, $motivo, $idUsuario));
    }

    /* -------------------------- validación ---------------------------- */

    private static function fechaOpcional(string $v, string $nombre): string
    {
        $v = trim($v);
        if ($v === '') {
            return '';
        }
        $f = DateTime::createFromFormat('Y-m-d', $v);
        if (!$f || $f->format('Y-m-d') !== $v) {
            throw new InvalidArgumentException($nombre . ' no es válida.');
        }
        return $v;
    }

    private static function datosCompra(): array
    {
        $items = json_decode($_POST['items'] ?? '[]', true);
        if (!is_array($items) || !$items) {
            throw new InvalidArgumentException('La compra no tiene productos.');
        }

        $lineas = [];
        foreach ($items as $it) {
            $idProducto = (int) ($it['idProducto'] ?? 0);
            $idPres     = (int) ($it['idPresentacion'] ?? 0);
            $cantidad   = filter_var($it['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
            $costo      = filter_var($it['precioCompra'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($idProducto <= 0 || $cantidad === false || $cantidad <= 0 || $cantidad > 999999) {
                throw new InvalidArgumentException('Hay un producto con cantidad no válida.');
            }
            if ($costo === false || $costo < 0 || $costo > 99999999) {
                throw new InvalidArgumentException('Hay un producto con costo no válido.');
            }
            $lineas[] = [
                'idProducto'     => $idProducto,
                'idPresentacion' => $idPres > 0 ? $idPres : null,
                'cantidad'       => round($cantidad, 3),
                'precioCompra'   => round($costo, 2),
            ];
        }
        if (count($lineas) > 300) {
            throw new InvalidArgumentException('Demasiadas líneas en una sola compra (máx. 300).');
        }
        // Orden fijo: evita interbloqueos cuando dos usuarios tocan los mismos productos
        usort($lineas, fn($a, $b) => [$a['idProducto'], $a['idPresentacion'] ?? 0] <=> [$b['idProducto'], $b['idPresentacion'] ?? 0]);

        $idProveedor = (int) ($_POST['idProveedor'] ?? 0);
        if ($idProveedor <= 0) {
            throw new InvalidArgumentException('Seleccione el proveedor.');
        }

        $doc = trim($_POST['noDocumento'] ?? '');
        if (CompraModel::largo($doc) > 50) {
            throw new InvalidArgumentException('El número de documento es muy largo (máx. 50 caracteres).');
        }

        $fecha = self::fechaOpcional($_POST['fecha'] ?? '', 'La fecha del documento');
        if ($fecha !== '') {
            if ($fecha > date('Y-m-d')) {
                throw new InvalidArgumentException('La fecha del documento no puede ser futura.');
            }
            $fecha .= ' ' . date('H:i:s');
        }

        $tipo = $_POST['tipo'] ?? 'Contado';
        if (!in_array($tipo, ['Contado', 'Credito'], true)) {
            throw new InvalidArgumentException('Tipo de compra no válido.');
        }
        $vence = $tipo === 'Credito' ? self::fechaOpcional($_POST['vence'] ?? '', 'La fecha de vencimiento') : '';
        if ($vence !== '' && $fecha !== '' && $vence < substr($fecha, 0, 10)) {
            throw new InvalidArgumentException('La fecha de vencimiento no puede ser anterior a la fecha de la compra.');
        }

        return [
            'tipo'        => $tipo,
            'vence'       => $vence === '' ? null : $vence,
            'idProveedor' => $idProveedor,
            'noDocumento' => $doc === '' ? null : $doc,
            'fecha'       => $fecha === '' ? null : $fecha,
            'items'       => $lineas,
        ];
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
CompraController::handle();
