<?php
session_start();
require_once __DIR__ . '/../models/CajaModel.php';

class CajaController
{
    /**
     * MODO DEPURACIÓN: mientras sea true, el error real de PHP/MySQL se muestra
     * en el mensaje. Ponlo en false en producción.
     */
    private const DEBUG = true;

    /**
     * Roles que NO trabajan con caja (no se les pide abrirla). Para que otro rol tampoco la use,
     * agréguelo aquí, por ejemplo ['Administrador', 'Jefe'].
     */
    private const ROLES_SIN_CAJA = ['Administrador'];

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
            // Estas acciones no necesitan una caja abierta
            if ($action === 'historial') {
                self::responder(['success' => true, 'data' => CajaModel::historial($idUsuario)]);
            }
            if ($action === 'reporte') {
                self::reporte($idUsuario);
            }
            if ($action === 'abrir') {
                self::abrir($idUsuario);
            }

            // La caja activa es la caja abierta del usuario
            $idCaja = CajaModel::cajaActiva($idUsuario);
            if (
                $idCaja === null && in_array($_SESSION['rol'] ?? '', self::ROLES_SIN_CAJA, true)
                && in_array($action, ['estado', ''], true)
            ) {
                // Este rol no usa caja: no se le obliga a abrirla
                self::responder(['success' => true, 'abierta' => false, 'requiereCaja' => false]);
            }
            if ($idCaja === null) {
                // Sin caja abierta: se devuelven los turnos para que la pantalla muestre la apertura
                $turnos = CajaModel::turnos();
                self::responder([
                    'success'        => true,
                    'abierta'        => false,
                    'turnos'         => $turnos,
                    'turnoSugerido'  => CajaModel::turnoSugerido($turnos),
                ]);
            }

            match ($action) {
                'estado'      => self::estado($idCaja),
                'movimientos' => self::movimientos($idCaja),
                'registrar'   => self::registrar($idCaja, $idUsuario),
                'anular'      => self::anular($idUsuario),
                'cerrar'      => self::cerrar($idCaja, $idUsuario),
                default       => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            // Validaciones y reglas de negocio: se muestran al usuario
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[CajaController] ' . $e->getMessage());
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

    private static function estado(int $idCaja): void
    {
        self::responder(['success' => true, 'abierta' => true, 'caja' => CajaModel::resumen($idCaja)]);
    }

    private static function movimientos(int $idCaja): void
    {
        $tipo   = trim($_GET['tipo'] ?? '');
        $origen = trim($_GET['origen'] ?? '');
        $estado = trim($_GET['estado'] ?? '');
        $f = [
            'tipo'   => in_array($tipo, ['Entrada', 'Salida'], true) ? $tipo : '',
            'origen' => in_array($origen, ['Manual', 'Venta', 'Compra', 'Abono', 'Devolucion', 'PagoProveedor'], true) ? $origen : '',
            'estado' => in_array($estado, ['Activo', 'Anulado'], true) ? $estado : '',
        ];
        self::responder([
            'success' => true,
            'abierta' => true,
            'caja'    => CajaModel::resumen($idCaja),
            'data'    => CajaModel::movimientos($idCaja, $f),
        ]);
    }

    private static function registrar(int $idCaja, int $idUsuario): void
    {
        $tipo = $_POST['tipo'] ?? '';
        if (!in_array($tipo, ['Entrada', 'Salida'], true)) {
            throw new InvalidArgumentException('Indique si es un ingreso o un gasto.');
        }

        $monto = filter_var($_POST['monto'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($monto === false || $monto <= 0 || $monto > 9999999999.99) {
            throw new InvalidArgumentException('El monto debe ser mayor a cero.');
        }
        $monto = round($monto, 2);
        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto debe ser mayor a cero.');
        }

        $detalle = trim($_POST['detalle'] ?? '');
        if ($detalle === '' || CajaModel::largo($detalle) > 250) {
            throw new InvalidArgumentException('Indique el concepto del movimiento (máx. 250 caracteres).');
        }

        $r = CajaModel::registrar($idCaja, $tipo, $monto, $detalle, $idUsuario);
        self::responder(['success' => true] + ($r ?? []));
    }

    private static function reporte(int $idUsuario): void
    {
        $id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $data = $id > 0 ? CajaModel::reporte($id, $idUsuario) : null;
        if (!$data) {
            throw new InvalidArgumentException('Caja no encontrada.');
        }
        self::responder(['success' => true] + $data);
    }

    private static function abrir(int $idUsuario): void
    {
        $monto = filter_var($_POST['monto'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($monto === false || $monto < 0 || $monto > 9999999999.99) {
            throw new InvalidArgumentException('Ingrese un monto inicial válido (0 o mayor).');
        }

        // El turno es opcional: si no se envía, se usa el que corresponde a la hora actual
        $idTurno = (int) ($_POST['idTurno'] ?? 0);
        if ($idTurno <= 0) {
            $idTurno = (int) CajaModel::turnoSugerido(CajaModel::turnos());
        }
        if ($idTurno <= 0) {
            throw new InvalidArgumentException('No hay turnos activos configurados.');
        }

        $r = CajaModel::abrir($idUsuario, $idTurno, round($monto, 2));
        self::responder(['success' => true] + ($r ?? []));
    }

    private static function cerrar(int $idCaja, int $idUsuario): void
    {
        $contado = filter_var($_POST['contado'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($contado === false || $contado < 0 || $contado > 9999999999.99) {
            throw new InvalidArgumentException('Digite el efectivo contado (0 o mayor).');
        }
        $r = CajaModel::cerrar($idCaja, round($contado, 2), $idUsuario);
        self::responder(['success' => true] + ($r ?? []));
    }

    private static function anular(int $idUsuario): void
    {
        $id     = (int) ($_POST['id'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        if ($id <= 0) {
            throw new InvalidArgumentException('Movimiento no válido.');
        }
        if ($motivo === '' || CajaModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo de la anulación (máx. 250 caracteres).');
        }
        self::responder(['success' => true] + (CajaModel::anular($id, $motivo, $idUsuario) ?? []));
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
CajaController::handle();
