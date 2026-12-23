<?php
// API para la app móvil. NO usa sesión ni cookies: cada petición lleva el token del dispositivo.
//   Authorization: Bearer smv_xxx...   (o cabecera X-Api-Token, o campo POST "token")
require_once __DIR__ . '/../models/ApiModel.php';
require_once __DIR__ . '/../models/CompraModel.php';
require_once __DIR__ . '/../models/InventarioModel.php';
require_once __DIR__ . '/../models/LicenciaModel.php';
require_once __DIR__ . '/../models/ReporteModel.php';

class ApiController
{
    /** Mientras sea true, el error real se muestra en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;
    private const VERSION_API = 1;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        date_default_timezone_set('America/Tegucigalpa');

        $action = $_POST['action'] ?? $_GET['action'] ?? '';
        $ip     = $_SERVER['REMOTE_ADDR'] ?? '';

        try {
            if (!LicenciaModel::vigente()) {
                throw new ApiError(403, 'La licencia del sistema no está vigente.');
            }
            if (!ApiModel::habilitada()) {
                throw new ApiError(403, 'El acceso de la app móvil está desactivado en el sistema.');
            }
            $dev = ApiModel::dispositivo(self::token(), $ip);
            if (!$dev) {
                usleep(400000); // frena los intentos de adivinar
                throw new ApiError(401, 'Dispositivo no autorizado o revocado.');
            }
            $idUsuario = (int) $dev['IdUsuario'];

            match ($action) {
                'ping'            => self::responder([
                    'success' => true,
                    'api' => self::VERSION_API,
                    'hora' => date('Y-m-d H:i:s'),
                    'negocio' => ApiModel::negocio(),
                    'dispositivo' => [
                        'nombre' => $dev['Nombre'],
                        'usuario' => $dev['Usuario'],
                        'nombreCompleto' => trim((string) ($dev['NombreCompleto'] ?? '')) ?: $dev['Usuario'],
                        'puedeComprar' => (bool) $dev['PuedeComprar'],
                        'puedeAjustar' => (bool) $dev['PuedeAjustar'],
                        'puedeReportes' => (bool) ($dev['PuedeReportes'] ?? 0)
                    ]
                ]),
                'categorias'      => self::responder(['success' => true, 'data' => InventarioModel::categorias()]),
                'resumen'         => self::responder(['success' => true, 'data' => InventarioModel::resumen()]),
                'inventario'      => self::responder(['success' => true, 'data' => InventarioModel::listar(self::filtrosInventario(), 500)]),
                'kardex'          => self::kardex(),
                'proveedores'     => self::responder(['success' => true, 'data' => CompraModel::proveedores()]),
                'productos_compra' => self::responder(['success' => true, 'data' => CompraModel::productos()]),
                'compras'         => self::compras(),
                'compra'          => self::compra(),
                'compra_crear'    => self::compraCrear($dev, $idUsuario, $ip),
                'ajustar_stock'   => self::ajustarStock($dev, $idUsuario, $ip),
                'reporte'         => self::reporte($dev),
                default           => throw new ApiError(404, 'Acción no válida.'),
            };
        } catch (ApiError $e) {
            http_response_code($e->http);
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ApiController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    /* ---------------------------- token ---------------------------- */

    private static function token(): string
    {
        $t = '';
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($h === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0) {
                    $h = $v;
                }
            }
        }
        if (preg_match('/^Bearer\s+(\S+)$/i', trim($h), $m)) {
            $t = $m[1];
        } elseif (!empty($_SERVER['HTTP_X_API_TOKEN'])) {
            $t = trim($_SERVER['HTTP_X_API_TOKEN']);
        } elseif (!empty($_POST['token'])) {          // nunca por GET: las URL quedan en bitácoras del servidor
            $t = trim($_POST['token']);
        }
        if (!preg_match('/^smv_[0-9a-f]{64}$/', $t)) {
            usleep(400000);
            throw new ApiError(401, 'Falta el token del dispositivo.');
        }
        return $t;
    }

    /* ---------------------------- consultas ---------------------------- */

    private static function filtrosInventario(): array
    {
        $estado = $_POST['estado'] ?? $_GET['estado'] ?? '';
        if (!in_array($estado, ['', 'Agotado', 'Bajo', 'Vencimiento', 'Disponible'], true)) {
            throw new InvalidArgumentException('Estado no válido.');
        }
        $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
        if (ApiModel::largo($buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }
        return ['buscar' => $buscar, 'idCategoria' => (int) ($_POST['idCategoria'] ?? $_GET['idCategoria'] ?? 0), 'estado' => $estado];
    }

    private static function kardex(): void
    {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Producto no válido.');
        }
        $data = InventarioModel::kardex(
            $id,
            self::fecha($_POST['desde'] ?? $_GET['desde'] ?? '', 'La fecha inicial'),
            self::fecha($_POST['hasta'] ?? $_GET['hasta'] ?? '', 'La fecha final')
        );
        if (!$data) {
            throw new ApiError(404, 'Producto no encontrado.');
        }
        self::responder(['success' => true] + $data);
    }

    private static function compras(): void
    {
        $estado = $_POST['estado'] ?? $_GET['estado'] ?? '';
        if (!in_array($estado, ['', 'Registrada', 'Anulada'], true)) {
            throw new InvalidArgumentException('Estado no válido.');
        }
        $tipo = $_POST['tipo'] ?? $_GET['tipo'] ?? '';
        if (!in_array($tipo, ['', 'Contado', 'Credito'], true)) {
            throw new InvalidArgumentException('Tipo de compra no válido.');
        }
        $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
        if (ApiModel::largo($buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }
        self::responder(['success' => true, 'data' => CompraModel::listar([
            'tipo' => $tipo,
            'estado' => $estado,
            'buscar' => $buscar,
            'desde' => self::fecha($_POST['desde'] ?? $_GET['desde'] ?? '', 'Fecha inicial'),
            'hasta' => self::fecha($_POST['hasta'] ?? $_GET['hasta'] ?? '', 'Fecha final'),
            'idProveedor' => (int) ($_POST['idProveedor'] ?? $_GET['idProveedor'] ?? 0),
        ])]);
    }

    private static function compra(): void
    {
        $id   = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $data = $id > 0 ? CompraModel::obtener($id) : null;
        if (!$data) {
            throw new ApiError(404, 'Compra no encontrada.');
        }
        self::responder(['success' => true] + $data);
    }

    /* ---------------------------- escritura ---------------------------- */

    /** Reportes que puede ver el celular: tipo => columnas que se envían (null = todas). Solo lectura. */
    private const REPORTES = [
        'resumen'         => null,
        'ventas_dia'      => null,
        'ventas_producto' => ['Nombre', 'Unidades', 'Venta', 'Utilidad'],
        'inventario'      => ['Producto', 'Codigo', 'Stock', 'Minimo', 'ValorCosto', 'ValorVenta', 'Vence', 'Situacion'],
    ];
    private const MAX_FILAS_REPORTE = 300;

    private static function reporte(array $dev): void
    {
        self::permiso($dev, 'PuedeReportes', 'ver reportes');
        $tipo = (string) ($_POST['tipo'] ?? '');
        if (!array_key_exists($tipo, self::REPORTES)) {
            throw new InvalidArgumentException('Reporte no válido.');
        }
        $fecha = function (string $campo, string $defecto, string $nombre): string {
            $v = (string) ($_POST[$campo] ?? $defecto);
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v) {
                throw new InvalidArgumentException($nombre . ' no es una fecha válida.');
            }
            return $v;
        };
        $hoy   = date('Y-m-d');
        $desde = $fecha('desde', $hoy, 'La fecha inicial');
        $hasta = $fecha('hasta', $hoy, 'La fecha final');
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        if ((new DateTimeImmutable($desde))->diff(new DateTimeImmutable($hasta))->days + 1 > 366) {
            throw new InvalidArgumentException('El rango es muy largo (máximo 366 días).');
        }
        $sit    = (string) ($_POST['situacion'] ?? '');
        $buscar = trim((string) ($_POST['buscar'] ?? ''));
        if (ApiModel::largo($buscar) > 100) {
            throw new InvalidArgumentException('La búsqueda es muy larga.');
        }
        $f = [
            'desde' => $desde,
            'hasta' => $hasta,
            'buscar' => $buscar,
            'usuario' => 0,
            'proveedor' => 0,
            'categoria' => 0,
            'producto' => 0,
            'estadoFactura' => '',
            'tipoVenta' => '',
            'estadoCompra' => '',
            'tipoCompra' => '',
            'estadoCuenta' => 'Pendiente',
            'estadoCaja' => '',
            'situacion' => in_array($sit, ['bajo', 'agotado', 'por_vencer'], true) ? $sit : '',
        ];
        $r = ReporteModel::generar($tipo, $f);

        $quedan = self::REPORTES[$tipo];
        if ($quedan !== null) {   // el celular recibe solo las columnas que muestra
            $r['columnas'] = array_values(array_filter($r['columnas'], fn($c) => in_array($c['k'], $quedan, true)));
            $claves = array_column($r['columnas'], 'k');
            $r['filas'] = array_map(fn($fila) => array_intersect_key($fila, array_flip($claves)), $r['filas']);
            $r['totales'] = array_intersect_key($r['totales'] ?? [], array_flip($claves));
        }
        $total = count($r['filas']);
        $r['filas'] = array_slice($r['filas'], 0, self::MAX_FILAS_REPORTE);
        self::responder(['success' => true, 'reporte' => $r + [
            'tipo' => $tipo,
            'desde' => $desde,
            'hasta' => $hasta,
            'totalFilas' => $total,
            'recortado' => $total > self::MAX_FILAS_REPORTE,
            'generado' => date('Y-m-d H:i:s'),
        ]]);
    }

    private static function permiso(array $dev, string $campo, string $que): void
    {
        if (!(int) $dev[$campo]) {
            throw new ApiError(403, 'Este dispositivo no tiene permiso para ' . $que . '.');
        }
    }

    /** Clave opcional que el celular genera por operación (p. ej. un UUID) para no duplicar si reintenta. */
    private static function clave(): ?string
    {
        $c = trim($_POST['clave'] ?? '');
        if ($c === '') {
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/', $c)) {
            throw new InvalidArgumentException('La clave de operación no es válida (8 a 64 letras, números, - o _).');
        }
        return $c;
    }

    private static function compraCrear(array $dev, int $idUsuario, string $ip): void
    {
        self::permiso($dev, 'PuedeComprar', 'registrar compras');
        $d     = self::datosCompra();
        $clave = self::clave();
        $op    = ApiModel::abrirOperacion((int) $dev['IdDispositivo'], $clave, 'compra_crear', $ip);
        if ($op['repetida']) {
            self::responder(['success' => true, 'repetida' => true] + (CompraModel::obtener($op['ref']) ?? []));
        }
        try {
            // Desde la app nunca se paga con dinero de caja: contado queda registrado, crédito va a Cuentas por pagar
            $r = CompraModel::guardar($d, null, $idUsuario);
        } catch (Throwable $e) {
            ApiModel::liberarOperacion($op['idBit']);
            throw $e;
        }
        $idCompra = (int) ($r['IdCompra'] ?? 0);
        ApiModel::cerrarOperacion(
            $op['idBit'],
            (int) $dev['IdDispositivo'],
            'compra_crear',
            $idCompra,
            'Compra #' . $idCompra . ' · ' . $d['tipo'] . ' · ' . count($d['items']) . ' línea(s) · total ' . ($r['Total'] ?? '?'),
            $ip
        );
        self::responder(['success' => true, 'compra' => $r]);
    }

    private static function ajustarStock(array $dev, int $idUsuario, string $ip): void
    {
        self::permiso($dev, 'PuedeAjustar', 'ajustar el inventario');
        $id      = (int) ($_POST['idProducto'] ?? 0);
        $contado = filter_var($_POST['contado'] ?? null, FILTER_VALIDATE_FLOAT);
        $motivo  = trim($_POST['motivo'] ?? '');
        if ($id <= 0) {
            throw new InvalidArgumentException('Producto no válido.');
        }
        if ($contado === false || $contado < 0 || $contado > 99999999) {
            throw new InvalidArgumentException('El stock contado no es válido.');
        }
        if ($motivo === '' || ApiModel::largo($motivo) > 120) {
            throw new InvalidArgumentException('Indique el motivo del ajuste (máx. 120 caracteres).');
        }
        $clave = self::clave();
        $op    = ApiModel::abrirOperacion((int) $dev['IdDispositivo'], $clave, 'ajustar_stock', $ip);
        if ($op['repetida']) {
            self::responder(['success' => true, 'repetida' => true, 'idProducto' => $op['ref']]);
        }
        try {
            $r = InventarioModel::ajustar($id, (float) $contado, 'App · ' . $dev['Nombre'] . ' · ' . $motivo, $idUsuario);
        } catch (Throwable $e) {
            ApiModel::liberarOperacion($op['idBit']);
            throw $e;
        }
        ApiModel::cerrarOperacion(
            $op['idBit'],
            (int) $dev['IdDispositivo'],
            'ajustar_stock',
            $id,
            'Producto #' . $id . ': ' . $r['StockAnterior'] . ' → ' . $r['StockNuevo'] . ' · ' . $motivo,
            $ip
        );
        self::responder(['success' => true, 'ajuste' => $r]);
    }

    /* ---------------------------- validación ---------------------------- */

    private static function fecha(string $v, string $nombre): string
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

    /** Misma validación que CompraController (la app no puede mandar nada que el sistema no aceptaría). */
    private static function datosCompra(): array
    {
        $items = json_decode($_POST['items'] ?? '[]', true);
        if (!is_array($items) || !$items) {
            throw new InvalidArgumentException('La compra no tiene productos.');
        }
        $lineas = [];
        foreach ($items as $it) {
            $idProducto = (int) ($it['idProducto'] ?? 0);
            $idPres     = (int) ($it['idPresentacion'] ?? 0);
            $cantidad   = filter_var($it['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
            $costo      = filter_var($it['precioCompra'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($idProducto <= 0 || $cantidad === false || $cantidad <= 0 || $cantidad > 999999) {
                throw new InvalidArgumentException('Hay un producto con cantidad no válida.');
            }
            if ($costo === false || $costo < 0 || $costo > 99999999) {
                throw new InvalidArgumentException('Hay un producto con costo no válido.');
            }
            $lineas[] = [
                'idProducto' => $idProducto,
                'idPresentacion' => $idPres > 0 ? $idPres : null,
                'cantidad' => round($cantidad, 3),
                'precioCompra' => round($costo, 2)
            ];
        }
        if (count($lineas) > 300) {
            throw new InvalidArgumentException('Demasiadas líneas en una sola compra (máx. 300).');
        }
        usort($lineas, fn($a, $b) => [$a['idProducto'], $a['idPresentacion'] ?? 0] <=> [$b['idProducto'], $b['idPresentacion'] ?? 0]);

        $idProveedor = (int) ($_POST['idProveedor'] ?? 0);
        if ($idProveedor <= 0) {
            throw new InvalidArgumentException('Seleccione el proveedor.');
        }
        $doc = trim($_POST['noDocumento'] ?? '');
        if (ApiModel::largo($doc) > 50) {
            throw new InvalidArgumentException('El número de documento es muy largo (máx. 50 caracteres).');
        }
        $fecha = self::fecha($_POST['fecha'] ?? '', 'La fecha del documento');
        if ($fecha !== '') {
            if ($fecha > date('Y-m-d')) {
                throw new InvalidArgumentException('La fecha del documento no puede ser futura.');
            }
            $fecha .= ' ' . date('H:i:s');
        }
        $tipo = $_POST['tipo'] ?? 'Contado';
        if (!in_array($tipo, ['Contado', 'Credito'], true)) {
            throw new InvalidArgumentException('Tipo de compra no válido.');
        }
        $vence = $tipo === 'Credito' ? self::fecha($_POST['vence'] ?? '', 'La fecha de vencimiento') : '';
        if ($vence !== '' && $fecha !== '' && $vence < substr($fecha, 0, 10)) {
            throw new InvalidArgumentException('La fecha de vencimiento no puede ser anterior a la fecha de la compra.');
        }
        return [
            'tipo' => $tipo,
            'vence' => $vence === '' ? null : $vence,
            'idProveedor' => $idProveedor,
            'noDocumento' => $doc === '' ? null : $doc,
            'fecha' => $fecha === '' ? null : $fecha,
            'items' => $lineas
        ];
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
ApiController::handle();
