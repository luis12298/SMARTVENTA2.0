<?php
session_start();
require_once __DIR__ . '/../models/InventarioModel.php';
require_once __DIR__ . '/../models/InventarioExport.php';

class InventarioController
{
    /** Mientras sea true, el error real se muestra en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        // TEMPORAL (sin login): usuario fijo. El usuario 1 debe existir.
        // $idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
        $idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
        if ($idUsuario <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'inicio'  => self::responder(['success' => true, 'categorias' => InventarioModel::categorias()]),
                'resumen' => self::responder(['success' => true, 'data' => InventarioModel::resumen()]),
                'listar'  => self::listar(),
                'kardex'  => self::kardex(),
                'ajustar' => self::ajustar($idUsuario),
                'exportar_excel' => self::exportar('xlsx', $idUsuario),
                'exportar_pdf'   => self::exportar('pdf', $idUsuario),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[InventarioController] ' . $e->getMessage());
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

    /** Filtros comunes (listado y exportaciones), ya validados. */
    private static function filtros(): array
    {
        $estado = $_POST['estado'] ?? $_GET['estado'] ?? '';
        if (!in_array($estado, ['', 'Agotado', 'Bajo', 'Vencimiento', 'Disponible'], true)) {
            throw new InvalidArgumentException('Estado no válido.');
        }
        $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
        if (InventarioModel::largo($buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }
        return [
            'buscar'      => $buscar,
            'idCategoria' => (int) ($_POST['idCategoria'] ?? $_GET['idCategoria'] ?? 0),
            'estado'      => $estado,
        ];
    }

    private static function listar(): void
    {
        self::responder(['success' => true, 'data' => InventarioModel::listar(self::filtros())]);
    }

    /** Descarga el inventario filtrado como Excel (.xlsx) o PDF. */
    private static function exportar(string $tipo, int $idUsuario): void
    {
        date_default_timezone_set('America/Tegucigalpa');
        $f     = self::filtros();
        $filas = InventarioExport::filas(InventarioModel::listar($f, 20000));

        $estados = [
            '' => 'Todos',
            'Disponible' => 'Con existencia',
            'Agotado' => 'Agotados',
            'Bajo' => 'Bajo el mínimo',
            'Vencimiento' => 'Por vencer o vencidos'
        ];
        $cat = 'Todas';
        foreach (InventarioModel::categorias() as $c) {
            if ((int) $c['IdCategoria'] === $f['idCategoria']) {
                $cat = $c['Descripcion'];
            }
        }
        $meta = InventarioModel::encabezadoReporte($idUsuario) + [
            'fecha'   => date('d/m/Y H:i'),
            'filtros' => 'Estado: ' . $estados[$f['estado']] . ' · Categoría: ' . $cat
                . ($f['buscar'] !== '' ? ' · Búsqueda: "' . $f['buscar'] . '"' : ''),
        ];

        if ($tipo === 'xlsx') {
            $bytes = InventarioExport::xlsx($meta, $filas);
            $mime  = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } else {
            $bytes = InventarioExport::pdf($meta, $filas);
            $mime  = 'application/pdf';
        }

        // Ya se generó todo: recién ahora se cambian las cabeceras (si algo falló antes, sale el JSON de error)
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="inventario_' . date('Ymd_Hi') . '.' . $tipo . '"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: no-store');
        echo $bytes;
        exit;
    }

    private static function kardex(): void
    {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Producto no válido.');
        }
        $data = InventarioModel::kardex(
            $id,
            self::fechaOpcional($_POST['desde'] ?? $_GET['desde'] ?? '', 'La fecha inicial'),
            self::fechaOpcional($_POST['hasta'] ?? $_GET['hasta'] ?? '', 'La fecha final')
        );
        if (!$data) {
            throw new InvalidArgumentException('Producto no encontrado.');
        }
        self::responder(['success' => true] + $data);
    }

    private static function ajustar(int $idUsuario): void
    {
        $id      = (int) ($_POST['id'] ?? 0);
        $contado = filter_var($_POST['contado'] ?? null, FILTER_VALIDATE_FLOAT);
        $motivo  = trim($_POST['motivo'] ?? '');

        if ($id <= 0) {
            throw new InvalidArgumentException('Producto no válido.');
        }
        if ($contado === false || $contado < 0 || $contado > 99999999) {
            throw new InvalidArgumentException('Digite un stock contado válido (0 o mayor).');
        }
        if ($motivo === '' || InventarioModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo del ajuste (máx. 250 caracteres).');
        }

        $r = InventarioModel::ajustar($id, (float) $contado, $motivo, $idUsuario);
        self::responder(['success' => true, 'ajuste' => $r]);
    }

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

    private static function responder(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header_remove('Content-Disposition');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
InventarioController::handle();
