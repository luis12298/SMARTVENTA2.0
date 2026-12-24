<?php
session_start();
require_once __DIR__ . '/../models/CategoriaModel.php';

/** Categorías de productos. Administrador y Jefe. */
class CategoriaController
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
        if (!in_array($_SESSION['rol'] ?? '', ['Administrador', 'Jefe'], true)) {
            http_response_code(403);
            self::responder(['success' => false, 'error' => 'No tiene permiso para administrar categorías.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'listar'     => self::responder(['success' => true, 'data' => CategoriaModel::listar()]),
                'crear'      => self::responder(['success' => true, 'id' => CategoriaModel::crear((string) ($_POST['descripcion'] ?? ''), $idUsuario)]),
                'actualizar' => self::actualizar($idUsuario),
                'estado'     => self::estado($idUsuario),
                'eliminar'   => self::eliminar(),
                'mover'      => self::mover($idUsuario),
                default      => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[CategoriaController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function id(string $campo = 'id'): int
    {
        $id = (int) ($_POST[$campo] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Categoría no válida.');
        }
        return $id;
    }

    private static function actualizar(int $u): never
    {
        CategoriaModel::actualizar(self::id(), (string) ($_POST['descripcion'] ?? ''), $u);
        self::responder(['success' => true]);
    }

    private static function estado(int $u): never
    {
        CategoriaModel::cambiarEstado(self::id(), ($_POST['activa'] ?? '') === '1', $u);
        self::responder(['success' => true]);
    }

    private static function eliminar(): never
    {
        CategoriaModel::eliminar(self::id());
        self::responder(['success' => true]);
    }

    private static function mover(int $u): never
    {
        $n = CategoriaModel::mover(self::id('desde'), self::id('hacia'), $u);
        self::responder(['success' => true, 'movidos' => $n]);
    }

    private static function responder(array $data): never
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }
}
CategoriaController::handle();
