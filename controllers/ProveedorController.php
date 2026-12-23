<?php
session_start();
require_once __DIR__ . '/../models/ProveedorModel.php';

class ProveedorController
{
    /**
     * MODO DEPURACIÓN: mientras sea true, el error real de PHP/MySQL se muestra
     * en el mensaje. Ponlo en false en producción.
     */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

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
                'listar'     => self::listar(),
                'resumen'    => self::responder(['success' => true, 'data' => ProveedorModel::resumen()]),
                'obtener'    => self::obtener(),
                'compras'    => self::compras(),
                'guardar'    => self::guardar($idUsuario),
                'actualizar' => self::actualizar($idUsuario),
                'eliminar'   => self::eliminar($idUsuario),
                'reactivar'  => self::reactivar($idUsuario),
                default      => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            // Validaciones y reglas de negocio: se muestran al usuario
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ProveedorController] ' . $e->getMessage());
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
        $bajas = ($_GET['bajas'] ?? $_POST['bajas'] ?? '0') === '1';
        self::responder(['success' => true, 'data' => ProveedorModel::listar($bajas)]);
    }

    private static function id(): int
    {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Proveedor no válido.');
        }
        return $id;
    }

    private static function obtener(): void
    {
        $data = ProveedorModel::obtener(self::id());
        if (!$data) {
            throw new InvalidArgumentException('Proveedor no encontrado.');
        }
        self::responder(['success' => true, 'data' => $data]);
    }

    private static function compras(): void
    {
        $id   = self::id();
        $data = ProveedorModel::obtener($id);
        if (!$data) {
            throw new InvalidArgumentException('Proveedor no encontrado.');
        }
        self::responder(['success' => true, 'proveedor' => $data, 'compras' => ProveedorModel::compras($id)]);
    }

    private static function guardar(int $idUsuario): void
    {
        $id = ProveedorModel::guardar(self::datos(), $idUsuario);
        self::responder(['success' => true, 'id' => $id]);
    }

    private static function actualizar(int $idUsuario): void
    {
        ProveedorModel::actualizar(self::id(), self::datos(), $idUsuario);
        self::responder(['success' => true]);
    }

    private static function eliminar(int $idUsuario): void
    {
        ProveedorModel::eliminar(self::id(), $idUsuario);
        self::responder(['success' => true]);
    }

    private static function reactivar(int $idUsuario): void
    {
        ProveedorModel::reactivar(self::id(), $idUsuario);
        self::responder(['success' => true]);
    }

    /* -------------------------- validación ---------------------------- */

    private static function datos(): array
    {
        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '' || ProveedorModel::largo($nombre) > 100) {
            throw new InvalidArgumentException('El nombre es obligatorio (máx. 100 caracteres).');
        }

        // RTN: se aceptan guiones y espacios al digitar, se guarda solo con dígitos
        $rtn = self::opcional('rtn', 'El RTN', 30);
        if ($rtn !== null) {
            if (!preg_match('/^[0-9\-\s]+$/', $rtn)) {
                throw new InvalidArgumentException('El RTN solo puede llevar números (y guiones).');
            }
            $rtn = preg_replace('/\D/', '', $rtn);
            if (strlen($rtn) > 20) {
                throw new InvalidArgumentException('El RTN es muy largo (máx. 20 dígitos).');
            }
            if (strlen($rtn) !== 14) {
                throw new InvalidArgumentException('El RTN debe tener 14 dígitos.');
            }
        }

        $correo = self::opcional('correo', 'El correo', 100);
        if ($correo !== null && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El correo no tiene un formato válido.');
        }

        $telefono = self::opcional('telefono', 'El teléfono', 20);
        if ($telefono !== null && !preg_match('/^[0-9+()\-\s]+$/', $telefono)) {
            throw new InvalidArgumentException('El teléfono solo puede llevar números, espacios, + ( ) y -.');
        }

        return [
            'nombre'    => $nombre,
            'rtn'       => $rtn,
            'telefono'  => $telefono,
            'correo'    => $correo,
            'direccion' => self::opcional('direccion', 'La dirección', 255),
        ];
    }

    /** Campo de texto opcional: vacío = NULL; valida el largo máximo. */
    private static function opcional(string $campo, string $etiqueta, int $max): ?string
    {
        $v = trim((string) ($_POST[$campo] ?? ''));
        if ($v === '') {
            return null;
        }
        if (ProveedorModel::largo($v) > $max) {
            throw new InvalidArgumentException("$etiqueta es muy largo (máx. $max caracteres).");
        }
        return $v;
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
ProveedorController::handle();
