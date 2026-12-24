<?php
session_start();
require_once __DIR__ . '/../models/ReporteModel.php';

class ReporteController
{
    /** MODO DEPURACIÓN: en producción ponlo en false. */
    private const DEBUG = true;
    private const MAX_DIAS = 1100;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        date_default_timezone_set('America/Tegucigalpa');

        if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'inicio'  => self::inicio(),
                'generar' => self::generar(),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ReporteController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function inicio(): void
    {
        $cat = [];
        foreach (ReporteModel::catalogo() as $id => [$nombre, $grupo, $desc, $filtros]) {
            $cat[] = ['id' => $id, 'nombre' => $nombre, 'grupo' => $grupo, 'descripcion' => $desc, 'filtros' => $filtros];
        }
        self::responder(['success' => true, 'catalogo' => $cat, 'opciones' => ReporteModel::opciones(), 'hoy' => date('Y-m-d')]);
    }

    private static function fecha(string $v, string $nombre): string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            throw new InvalidArgumentException($nombre . ' no es una fecha válida.');
        }
        return $v;
    }

    /** Valor de lista blanca: si no es válido queda vacío. */
    private static function enum(string $clave, array $validos): string
    {
        $v = (string) ($_POST[$clave] ?? $_GET[$clave] ?? '');
        return in_array($v, $validos, true) ? $v : '';
    }

    private static function generar(): void
    {
        self::responder(['success' => true, 'reporte' => self::datos()]);
    }

    /** Arma el reporte según los filtros de $_POST/$_GET (lo usa también reports/reporte.php para imprimir). */
    public static function datos(): array
    {
        $tipo = (string) ($_POST['tipo'] ?? $_GET['tipo'] ?? '');
        $cat  = ReporteModel::catalogo();
        if (!isset($cat[$tipo])) {
            throw new InvalidArgumentException('Reporte no válido.');
        }

        $hoy   = date('Y-m-d');
        $desde = self::fecha((string) ($_POST['desde'] ?? $_GET['desde'] ?? date('Y-m-01')), 'La fecha inicial');
        $hasta = self::fecha((string) ($_POST['hasta'] ?? $_GET['hasta'] ?? $hoy), 'La fecha final');
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        $dias = (int) (new DateTimeImmutable($desde))->diff(new DateTimeImmutable($hasta))->days + 1;
        if ($dias > self::MAX_DIAS) {
            throw new InvalidArgumentException('El rango es muy largo (máximo ' . self::MAX_DIAS . ' días).');
        }

        $buscar = trim((string) ($_POST['buscar'] ?? $_GET['buscar'] ?? ''));
        if (preg_match_all('/./us', $buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }

        $f = [
            'desde'         => $desde,
            'hasta'         => $hasta,
            'buscar'        => $buscar,
            'usuario'       => (int) ($_POST['usuario'] ?? $_GET['usuario'] ?? 0),
            'proveedor'     => (int) ($_POST['proveedor'] ?? $_GET['proveedor'] ?? 0),
            'categoria'     => (int) ($_POST['categoria'] ?? $_GET['categoria'] ?? 0),
            'producto'      => (int) ($_POST['producto'] ?? $_GET['producto'] ?? 0),
            'estadoFactura' => self::enum('estadoFactura', ['Emitida', 'Anulada']),
            'tipoVenta'     => self::enum('tipoVenta', ['Contado', 'Credito']),
            'estadoCompra'  => self::enum('estadoCompra', ['Registrada', 'Anulada']),
            'tipoCompra'    => self::enum('tipoCompra', ['Contado', 'Credito']),
            'estadoCuenta'  => self::enum('estadoCuenta', ['Pendiente', 'Vencida', 'Pagado', 'Todas']) ?: 'Pendiente',
            'situacion'     => self::enum('situacion', ['bajo', 'agotado', 'por_vencer']),
            'estadoCaja'    => self::enum('estadoCaja', ['Abierta', 'Cerrada']),
        ];

        $r = ReporteModel::generar($tipo, $f);
        $u = (string) ($_SESSION['Usuario'] ?? $_SESSION['NombreCompleto'] ?? '');
        return $r + [
            'tipo'     => $tipo,
            'titulo'   => $cat[$tipo][0],
            'desde'    => $desde,
            'hasta'    => $hasta,
            'negocio'  => ReporteModel::negocio(),
            'generado' => date('Y-m-d H:i:s'),
            'usuario'  => $u,
        ];
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }
}
if (!defined('REPORTE_LIB')) {
    ReporteController::handle();
}
