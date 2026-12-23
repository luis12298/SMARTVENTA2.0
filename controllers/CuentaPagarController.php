<?php
session_start();
require_once __DIR__ . '/../models/CuentaPagarModel.php';
require_once __DIR__ . '/../models/CajaModel.php';

class CuentaPagarController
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
            $idCaja = CajaModel::cajaActiva($idUsuario) ?? 0;

            match ($action) {
                'inicio'      => self::responder([
                    'success' => true,
                    'metodosPago' => CuentaPagarModel::metodosPago(),
                    'proveedores' => CuentaPagarModel::proveedores(),
                    'cajaAbierta' => $idCaja > 0,
                ]),
                'listar'      => self::listar(),
                'resumen'     => self::responder(['success' => true, 'data' => CuentaPagarModel::resumen()]),
                'obtener'     => self::obtener(),
                'pagar'       => self::pagar($idUsuario, $idCaja),
                'anular_pago' => self::anularPago($idUsuario),
                default       => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[CuentaPagarController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function listar(): void
    {
        $estado = $_POST['estado'] ?? $_GET['estado'] ?? '';
        if (!in_array($estado, ['', 'Pendiente', 'Vencida', 'Pagada', 'Anulada'], true)) {
            throw new InvalidArgumentException('Estado no válido.');
        }
        $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
        if (CuentaPagarModel::largo($buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }
        $data = CuentaPagarModel::listar([
            'estado'      => $estado,
            'buscar'      => $buscar,
            'idProveedor' => (int) ($_POST['idProveedor'] ?? $_GET['idProveedor'] ?? 0),
        ]);
        self::responder(['success' => true, 'data' => $data]);
    }

    private static function obtener(): void
    {
        $id   = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $data = $id > 0 ? CuentaPagarModel::obtener($id) : null;
        if (!$data) {
            throw new InvalidArgumentException('Cuenta por pagar no encontrada.');
        }
        self::responder(['success' => true] + $data);
    }

    private static function pagar(int $idUsuario, int $idCaja): void
    {
        if ($idCaja <= 0) {
            throw new InvalidArgumentException('No hay una caja abierta. Ábrala para registrar pagos a proveedores.');
        }
        $idCuenta = (int) ($_POST['idCuentaPagar'] ?? 0);
        $idMetodo = (int) ($_POST['idMetodoPago'] ?? 0);
        $monto    = filter_var($_POST['monto'] ?? null, FILTER_VALIDATE_FLOAT);
        $ref      = trim($_POST['referencia'] ?? '');

        if ($idCuenta <= 0) {
            throw new InvalidArgumentException('Cuenta no válida.');
        }
        if ($idMetodo <= 0) {
            throw new InvalidArgumentException('Seleccione el método de pago.');
        }
        if ($monto === false || $monto <= 0 || $monto > 99999999) {
            throw new InvalidArgumentException('Digite un monto válido mayor a cero.');
        }
        $monto = round($monto, 2);
        if ($monto <= 0) {
            throw new InvalidArgumentException('Digite un monto válido mayor a cero.');
        }
        if (CuentaPagarModel::largo($ref) > 100) {
            throw new InvalidArgumentException('La referencia es muy larga (máx. 100 caracteres).');
        }

        $r = CuentaPagarModel::pagar($idCuenta, $monto, $idMetodo, $ref === '' ? null : $ref, $idCaja, $idUsuario);
        self::responder(['success' => true, 'pago' => $r]);
    }

    private static function anularPago(int $idUsuario): void
    {
        $idPago = (int) ($_POST['idPago'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        if ($idPago <= 0) {
            throw new InvalidArgumentException('Pago no válido.');
        }
        if ($motivo === '' || CuentaPagarModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo de la anulación (máx. 250 caracteres).');
        }
        self::responder(['success' => true] + CuentaPagarModel::anularPago($idPago, $motivo, $idUsuario));
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
CuentaPagarController::handle();
