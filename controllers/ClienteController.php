<?php
session_start();
require_once __DIR__ . '/../models/ClienteModel.php';

class ClienteController
{
    /**
     * MODO DEPURACIÓN: mientras sea true, el error real de PHP/MySQL se muestra
     * en el mensaje. Ponlo en false en producción.
     */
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
            match ($action) {
                'listar'     => self::responder(ClienteModel::listar()),
                'buscar'     => self::buscar(),
                'obtener'    => self::obtener(),
                'guardar'    => self::guardar($idUsuario),
                'actualizar' => self::actualizar($idUsuario),
                'eliminar'   => self::eliminar($idUsuario),
                default      => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            // Validaciones y reglas de negocio: se muestran al usuario
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ClienteController] ' . $e->getMessage());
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

    private static function buscar(): void
    {
        $t = trim($_GET['term'] ?? $_POST['term'] ?? '');
        self::responder($t === '' ? [] : ClienteModel::buscar($t));
    }

    private static function obtener(): void
    {
        $id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $data = $id > 0 ? ClienteModel::obtener($id) : null;
        if (!$data) {
            self::responder(['success' => false, 'error' => 'Cliente no encontrado.']);
        }
        self::responder(['success' => true, 'data' => $data]);
    }

    private static function guardar(int $idUsuario): void
    {
        $id = ClienteModel::guardar(self::datos(), $idUsuario);
        self::responder(['success' => true, 'id' => $id]);
    }

    private static function actualizar(int $idUsuario): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Cliente no válido.');
        }
        ClienteModel::actualizar($id, self::datos(), $idUsuario);
        self::responder(['success' => true]);
    }

    private static function eliminar(int $idUsuario): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Cliente no válido.');
        }
        ClienteModel::eliminar($id, $idUsuario);
        self::responder(['success' => true]);
    }

    /* -------------------------- validación ---------------------------- */

    private static function datos(): array
    {
        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '' || ClienteModel::largo($nombre) > 100) {
            throw new InvalidArgumentException('El nombre es obligatorio (máx. 100 caracteres).');
        }

        $correo = self::opcional('correo', 'El correo', 100);
        if ($correo !== null && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El correo no tiene un formato válido.');
        }

        $telefono = self::opcional('telefono', 'El teléfono', 20);
        if ($telefono !== null && !preg_match('/^[0-9+()\-\s]+$/', $telefono)) {
            throw new InvalidArgumentException('El teléfono solo puede llevar números, espacios, + ( ) y -.');
        }

        $limite = filter_var($_POST['limiteCredito'] ?? 0, FILTER_VALIDATE_FLOAT);
        if ($limite === false || $limite < 0) {
            throw new InvalidArgumentException('El límite de crédito no es válido.');
        }

        return [
            'identificacion' => self::opcional('identificacion', 'La identificación', 20),
            'nombre'         => $nombre,
            'apellido'       => self::opcional('apellido', 'El apellido', 100),
            'telefono'       => $telefono,
            'correo'         => $correo,
            'direccion'      => self::opcional('direccion', 'La dirección', 255),
            'limiteCredito'  => $limite,
            'esMayorista'    => !empty($_POST['esMayorista']) ? 1 : 0,
        ];
    }

    /** Campo de texto opcional: vacío = NULL; valida el largo máximo. */
    private static function opcional(string $campo, string $etiqueta, int $max): ?string
    {
        $v = trim((string) ($_POST[$campo] ?? ''));
        if ($v === '') {
            return null;
        }
        if (ClienteModel::largo($v) > $max) {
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
ClienteController::handle();
