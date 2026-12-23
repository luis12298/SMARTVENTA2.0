<?php
session_start();
require_once __DIR__ . '/../models/AppMovilModel.php';

/** Administración de la app móvil (pantalla del sistema). Solo el Administrador. */
class AppMovilController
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
        if (($_SESSION['rol'] ?? '') !== 'Administrador') {
            http_response_code(403);
            self::responder(['success' => false, 'error' => 'Solo el Administrador puede configurar la app móvil.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'inicio'     => self::responder(['success' => true] + AppMovilModel::estado()
                    + ['dispositivos' => AppMovilModel::dispositivos(), 'usuarios' => AppMovilModel::usuarios()]),
                'habilitar'  => self::habilitar($idUsuario),
                'crear'      => self::crear($idUsuario),
                'actualizar' => self::actualizar($idUsuario),
                'regenerar'  => self::regenerar($idUsuario),
                'revocar'    => self::revocar($idUsuario),
                'bitacora'   => self::responder([
                    'success' => true,
                    'data' => AppMovilModel::bitacora((int) ($_POST['id'] ?? $_GET['id'] ?? 0))
                ]),
                default      => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[AppMovilController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function id(): int
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Dispositivo no válido.');
        }
        return $id;
    }

    private static function flag(string $k): bool
    {
        return ($_POST[$k] ?? '0') === '1';
    }

    private static function habilitar(int $idUsuario): void
    {
        AppMovilModel::habilitar(self::flag('habilitada'), $idUsuario);
        self::responder(['success' => true] + AppMovilModel::estado());
    }

    private static function crear(int $idUsuario): void
    {
        $r = AppMovilModel::crear(
            trim($_POST['nombre'] ?? ''),
            (int) ($_POST['idUsuario'] ?? 0),
            self::flag('puedeComprar'),
            self::flag('puedeAjustar'),
            self::flag('puedeReportes'),
            $idUsuario
        );
        self::responder(['success' => true, 'dispositivo' => $r]);
    }

    private static function actualizar(int $idUsuario): void
    {
        AppMovilModel::actualizar(
            self::id(),
            trim($_POST['nombre'] ?? ''),
            (int) ($_POST['idUsuario'] ?? 0),
            self::flag('puedeComprar'),
            self::flag('puedeAjustar'),
            self::flag('puedeReportes'),
            $idUsuario
        );
        self::responder(['success' => true]);
    }

    private static function regenerar(int $idUsuario): void
    {
        self::responder(['success' => true, 'dispositivo' => AppMovilModel::regenerar(self::id(), $idUsuario)]);
    }

    private static function revocar(int $idUsuario): void
    {
        AppMovilModel::revocar(self::id(), trim($_POST['motivo'] ?? ''), $idUsuario);
        self::responder(['success' => true]);
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
AppMovilController::handle();
