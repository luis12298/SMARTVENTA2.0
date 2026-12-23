<?php
session_start();
require_once __DIR__ . '/../models/ImportarProductoModel.php';

class ImportarProductoController
{
    /**
     * MODO DEPURACIÓN: mientras sea true, el error real de PHP/MySQL se muestra
     * en el mensaje (y en la consola del navegador). Ponlo en false en producción.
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
                'plantilla' => self::plantilla(),
                'validar'   => self::validar(),
                'importar'  => self::importar($idUsuario),
                default     => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ImportarProductoController] ' . $e->getMessage());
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

    /** Categorías y unidades actuales, para las listas desplegables de la plantilla. */
    private static function plantilla(): void
    {
        self::responder(['success' => true] + ImportarProductoModel::plantilla());
    }

    /** Revisa el archivo completo SIN guardar nada. */
    private static function validar(): void
    {
        $filas = self::filas(ImportarProductoModel::MAX_VALIDAR);
        self::responder(['success' => true] + ImportarProductoModel::validar($filas, self::crearCategorias()));
    }

    /** Guarda un grupo de filas (el navegador manda de a 200). */
    private static function importar(int $idUsuario): void
    {
        $filas = self::filas(ImportarProductoModel::MAX_IMPORTAR);
        self::responder(['success' => true] + ImportarProductoModel::importar($filas, self::crearCategorias(), $idUsuario));
    }

    /* -------------------------- validación ---------------------------- */

    private static function crearCategorias(): bool
    {
        return !empty($_POST['crearCategorias']) && $_POST['crearCategorias'] !== '0';
    }

    /** Lee el JSON de filas y deja SOLO los campos conocidos, todos como texto. */
    private static function filas(int $max): array
    {
        $lista = json_decode((string) ($_POST['filas'] ?? ''), true);
        if (!is_array($lista) || !$lista) {
            throw new InvalidArgumentException('No hay filas para procesar.');
        }
        if (count($lista) > $max) {
            throw new InvalidArgumentException('Demasiadas filas: el máximo por envío es ' . number_format($max) . '.');
        }

        $campos = ['codigo', 'nombre', 'categoria', 'unidad', 'precioCompra', 'precioVenta', 'precioMayorista', 'aplicaISV', 'stock', 'stockMinimo'];
        $out = [];
        foreach ($lista as $i => $f) {
            if (!is_array($f)) {
                continue;
            }
            $fila = ['fila' => max(0, (int) ($f['fila'] ?? ($i + 2)))];
            foreach ($campos as $c) {
                $v = $f[$c] ?? '';
                $fila[$c] = is_scalar($v) ? (string) $v : '';
            }
            $out[] = $fila;
        }
        if (!$out) {
            throw new InvalidArgumentException('No hay filas para procesar.');
        }
        return $out;
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
ImportarProductoController::handle();
