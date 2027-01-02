<?php
session_start();
require_once __DIR__ . '/../models/VentaModel.php';
require_once __DIR__ . '/../models/CajaModel.php';

class VentaController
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
            // La caja es la caja ABIERTA del usuario en la base de datos (no se guarda en la sesión:
            // así nunca queda desactualizada si se cierra desde otro lugar).
            $idCaja = CajaModel::cajaActiva($idUsuario) ?? 0;

            match ($action) {
                'inicio'  => self::responder(['success' => true] + VentaModel::inicio()),
                'cobrar'  => self::cobrar($idUsuario, $idCaja),
                'anular'  => self::anular($idUsuario),
                'obtener' => self::obtener(),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            // Validaciones y reglas de negocio: se muestran al usuario
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[VentaController] ' . $e->getMessage());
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

    private static function cobrar(int $idUsuario, int $idCaja): void
    {
        if ($idCaja <= 0) {
            throw new InvalidArgumentException('No hay una caja abierta. Ábrala para poder cobrar.');
        }
        $venta = VentaModel::cobrar(self::datosCobro(), $idCaja, $idUsuario);
        self::responder(['success' => true, 'venta' => $venta]);
    }

    private static function anular(int $idUsuario): void
    {
        $idFactura = (int) ($_POST['idFactura'] ?? 0);
        $motivo    = trim($_POST['motivo'] ?? '');
        if ($idFactura <= 0) {
            throw new InvalidArgumentException('Factura no válida.');
        }
        if ($motivo === '' || VentaModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Indique el motivo de la anulación (máx. 250 caracteres).');
        }
        self::responder(['success' => true] + VentaModel::anular($idFactura, $motivo, $idUsuario));
    }

    private static function obtener(): void
    {
        $id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $data = $id > 0 ? VentaModel::obtener($id) : null;
        if (!$data) {
            self::responder(['success' => false, 'error' => 'Factura no encontrada.']);
        }
        self::responder(['success' => true, 'data' => $data]);
    }

    /* -------------------------- validación ---------------------------- */

    /**
     * Lo único que se acepta del navegador es QUÉ se vende y CUÁNTO.
     * Precios, ISV y totales los calcula la base.
     */
    private static function datosCobro(): array
    {
        $items = json_decode($_POST['items'] ?? '[]', true);
        if (!is_array($items) || !$items) {
            throw new InvalidArgumentException('La venta no tiene productos.');
        }

        // Mismo producto + presentación en dos líneas = una sola línea
        $lineas = [];
        foreach ($items as $it) {
            $idProducto = (int) ($it['idProducto'] ?? 0);
            $idPres     = (int) ($it['idPresentacion'] ?? 0);
            $cantidad   = filter_var($it['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($idProducto <= 0 || $cantidad === false || $cantidad <= 0 || $cantidad > 999999) {
                throw new InvalidArgumentException('Hay un producto con datos no válidos.');
            }
            $key = $idProducto . '-' . $idPres;
            if (isset($lineas[$key])) {
                $lineas[$key]['cantidad'] += $cantidad;
            } else {
                $lineas[$key] = [
                    'idProducto'     => $idProducto,
                    'idPresentacion' => $idPres > 0 ? $idPres : null,
                    'cantidad'       => $cantidad,
                ];
            }
        }
        $lineas = array_values($lineas);
        foreach ($lineas as &$l) {
            $l['cantidad'] = round($l['cantidad'], 3);
        }
        unset($l);
        // Orden fijo: dos cajas vendiendo a la vez bloquean productos en el mismo orden (evita interbloqueos)
        usort($lineas, fn($a, $b) => [$a['idProducto'], $a['idPresentacion'] ?? 0] <=> [$b['idProducto'], $b['idPresentacion'] ?? 0]);

        $idCliente = (int) ($_POST['idCliente'] ?? 0);
        $nombre    = trim($_POST['clienteNombre'] ?? '');
        if (VentaModel::largo($nombre) > 100) {
            throw new InvalidArgumentException('El nombre del cliente es muy largo (máx. 100 caracteres).');
        }

        $idMetodoPago = (int) ($_POST['idMetodoPago'] ?? 0);
        if ($idMetodoPago <= 0) {
            throw new InvalidArgumentException('Seleccione el método de pago.');
        }

        $tipoVenta = $_POST['tipoVenta'] ?? 'Contado';
        if (!in_array($tipoVenta, ['Contado', 'Credito'], true)) {
            throw new InvalidArgumentException('Tipo de venta no válido.');
        }

        $recibido = filter_var($_POST['montoRecibido'] ?? 0, FILTER_VALIDATE_FLOAT);
        if ($recibido === false || $recibido < 0) {
            throw new InvalidArgumentException('El monto recibido no es válido.');
        }

        // Pago mixto: lista [{idMetodoPago, monto}] (la base valida que sumen el total y de dónde sale el cambio)
        $pagos = [];
        $pagosRaw = trim((string) ($_POST['pagos'] ?? ''));
        if ($pagosRaw !== '') {
            $arr = json_decode($pagosRaw, true);
            if (!is_array($arr) || count($arr) < 2 || count($arr) > 6) {
                throw new InvalidArgumentException('El pago mixto requiere entre 2 y 6 formas de pago.');
            }
            foreach ($arr as $x) {
                $m  = (int) ($x['idMetodoPago'] ?? 0);
                $mo = filter_var($x['monto'] ?? 0, FILTER_VALIDATE_FLOAT);
                if ($m <= 0 || $mo === false || $mo <= 0 || $mo > 99999999) {
                    throw new InvalidArgumentException('Una de las formas de pago no es válida.');
                }
                $pagos[] = ['idMetodoPago' => $m, 'monto' => round($mo, 2)];
            }
        }

        // Descuento general (opcional): 'P' = porcentaje, 'M' = monto en L. La base lo valida y lo aplica.
        $descTipo  = strtoupper(trim($_POST['descTipo'] ?? ''));
        $descRaw   = trim((string) ($_POST['descValor'] ?? ''));
        $descValor = $descRaw === '' ? 0.0 : filter_var($descRaw, FILTER_VALIDATE_FLOAT);
        if ($descTipo !== '' && !in_array($descTipo, ['P', 'M'], true)) {
            throw new InvalidArgumentException('Tipo de descuento no válido.');
        }
        if ($descValor === false || $descValor < 0 || $descValor > 99999999) {
            throw new InvalidArgumentException('El descuento no es válido.');
        }
        if ($descTipo === 'P' && $descValor >= 100) {
            throw new InvalidArgumentException('El descuento debe ser menor al 100%.');
        }
        if ($descTipo === '' || $descValor <= 0) {
            $descTipo = '';
            $descValor = 0;
        }

        $vence = trim($_POST['fechaVencimiento'] ?? '');
        if ($vence !== '') {
            $f = DateTime::createFromFormat('Y-m-d', $vence);
            if (!$f || $f->format('Y-m-d') !== $vence) {
                throw new InvalidArgumentException('La fecha de vencimiento no es válida.');
            }
        }

        return [
            'idCliente'        => $idCliente > 0 ? $idCliente : null,
            'usarMayorista'    => !empty($_POST['usarMayorista']) ? 1 : 0,
            'idCotizacion'     => max(0, (int) ($_POST['idCotizacion'] ?? 0)) ?: null,
            'clienteNombre'    => $nombre === '' ? null : $nombre,
            'idMetodoPago'     => $idMetodoPago,
            'tipoVenta'        => $tipoVenta,
            'montoRecibido'    => round($recibido, 2),
            'pagos'            => $pagos,
            'fechaVencimiento' => $vence === '' ? null : $vence,
            'descTipo'         => $descTipo === '' ? null : $descTipo,
            'descValor'        => $descTipo === '' ? null : round($descValor, 2),
            'items'            => $lineas,
        ];
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
VentaController::handle();
