<?php
session_start();
require_once __DIR__ . '/../models/CreditoModel.php';
require_once __DIR__ . '/../models/CajaModel.php';

class CreditoController
{
    /** Mientras sea true, el error real se muestra en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        // TEMPORAL (sin login ni módulo de caja): usuario y caja fijos.
        // $idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
        // $idCaja    = (int) ($_SESSION['IdCaja'] ?? 0);
        $idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
        if ($idUsuario <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }
        $idCaja    = $idCaja = CajaModel::cajaActiva($idUsuario) ?? 0;

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'inicio'      => self::responder(['success' => true, 'metodosPago' => CreditoModel::metodosPago()]),
                'listar'      => self::listar(),
                'resumen'     => self::responder(['success' => true, 'data' => CreditoModel::resumen()]),
                'obtener'     => self::obtener(),
                'abonar'      => self::abonar($idUsuario, $idCaja),
                'anular_abono' => self::anularAbono($idUsuario),
                default       => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[CreditoController] ' . $e->getMessage());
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
        if (!in_array($estado, ['', 'Pendiente', 'Vencido', 'Pagado', 'Anulado'], true)) {
            throw new InvalidArgumentException('Estado no válido.');
        }
        $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
        if (CreditoModel::largo($buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }
        $data = CreditoModel::listar([
            'estado'    => $estado,
            'buscar'    => $buscar,
            'idCliente' => (int) ($_POST['idCliente'] ?? $_GET['idCliente'] ?? 0),
        ]);
        self::responder(['success' => true, 'data' => $data]);
    }

    private static function obtener(): void
    {
        $id   = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $data = $id > 0 ? CreditoModel::obtener($id) : null;
        if (!$data) {
            throw new InvalidArgumentException('Crédito no encontrado.');
        }
        self::responder(['success' => true] + $data);
    }

    private static function abonar(int $idUsuario, int $idCaja): void
    {
        $idCredito = (int) ($_POST['idCredito'] ?? 0);
        $idMetodo  = (int) ($_POST['idMetodoPago'] ?? 0);
        $monto     = filter_var($_POST['monto'] ?? null, FILTER_VALIDATE_FLOAT);
        $obs       = trim($_POST['observacion'] ?? '');

        if ($idCredito <= 0) {
            throw new InvalidArgumentException('Crédito no válido.');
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
        if (CreditoModel::largo($obs) > 150) {
            throw new InvalidArgumentException('La observación es muy larga (máx. 150 caracteres).');
        }

        $r = CreditoModel::abonar($idCredito, $monto, $idMetodo, $obs === '' ? null : $obs, $idCaja, $idUsuario);
        self::responder(['success' => true, 'abono' => $r]);
    }

    private static function anularAbono(int $idUsuario): void
    {
        $idAbono = (int) ($_POST['idAbono'] ?? 0);
        $motivo  = trim($_POST['motivo'] ?? '');
        if ($idAbono <= 0) {
            throw new InvalidArgumentException('Abono no válido.');
        }
        if ($motivo === '' || CreditoModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo de la anulación (máx. 250 caracteres).');
        }
        self::responder(['success' => true] + CreditoModel::anularAbono($idAbono, $motivo, $idUsuario));
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
CreditoController::handle();
