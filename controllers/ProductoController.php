<?php
session_start();
require_once __DIR__ . '/../models/ProductoModel.php';

class ProductoController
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

        // Crear, editar o eliminar productos: solo Administrador y Jefe (el cajero solo consulta/vende)
        if (
            in_array($action, ['imagen_guardar', 'imagen_agregar', 'imagen_eliminar', 'imagen_principal', 'guardar', 'actualizar', 'eliminar', 'unidad_crear', 'unidad_decimales'], true)
            && !in_array($_SESSION['rol'] ?? '', ['Administrador', 'Jefe'], true)
        ) {
            http_response_code(403);
            self::responder(['success' => false, 'error' => 'No tiene permiso para modificar productos.']);
        }

        try {
            match ($action) {
                'imagen_guardar'  => self::imagen_guardar($idUsuario),
                'imagenes'        => self::responder(['success' => true, 'data' => ProductoModel::imagenes(self::idProducto())]),
                'imagen_agregar'  => self::imagen_agregar($idUsuario),
                'imagen_eliminar' => self::imagen_eliminar($idUsuario),
                'imagen_principal' => self::imagen_principal($idUsuario),
                'ventas_producto' => self::ventas_productos(),
                'listar'          => self::listar(),
                'obtener'         => self::obtener(),
                'guardar'         => self::guardar($idUsuario),
                'actualizar'      => self::actualizar($idUsuario),
                'eliminar'        => self::eliminar($idUsuario),
                'categorias'      => self::responder(ProductoModel::categorias()),
                'unidades'        => self::responder(ProductoModel::unidades()),
                'unidad_crear'    => self::responder(['success' => true, 'id' => ProductoModel::crearUnidad((string) ($_POST['prefijo'] ?? ''), (string) ($_POST['nombre'] ?? ''), $idUsuario, ($_POST['decimales'] ?? '0') === '1')]),
                'unidad_decimales' => self::unidad_decimales($idUsuario),
                default           => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            // Errores de validación o reglas de negocio: se muestran al usuario
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ProductoController] ' . $e->getMessage());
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

    private static function ventas_productos(): void
    {
        self::responder(ProductoModel::ventas_productos());
    }

    private static function listar(): void
    {
        self::responder(ProductoModel::listar());
    }

    private static function obtener(): void
    {
        $id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $data = $id > 0 ? ProductoModel::obtener($id) : null;
        if (!$data) {
            self::responder(['success' => false, 'error' => 'Producto no encontrado.']);
        }
        self::responder(['success' => true, 'data' => $data]);
    }

    private static function guardar(int $idUsuario): void
    {
        $d = self::datos(true);
        $id = ProductoModel::guardar($d, $idUsuario);
        self::responder(['success' => true, 'id' => $id]);
    }

    private static function actualizar(int $idUsuario): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Producto no válido.');
        }
        ProductoModel::actualizar($id, self::datos(false), $idUsuario);
        self::responder(['success' => true]);
    }

    private static function idProducto(): int
    {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Producto no válido.');
        }
        return $id;
    }

    private static function idImagen(): int
    {
        $id = (int) ($_POST['idImagen'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Imagen no válida.');
        }
        return $id;
    }

    /** Agrega una imagen a la galería: POST id + archivo "imagen". */
    private static function imagen_agregar(int $idUsuario): void
    {
        $id = self::idProducto();
        $f = $_FILES['imagen'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $e = $f['error'] ?? UPLOAD_ERR_NO_FILE;
            throw new InvalidArgumentException(
                in_array($e, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'La imagen es demasiado grande.'
                    : 'No se recibió ninguna imagen.'
            );
        }
        $r = ProductoModel::agregarImagen($id, (string) file_get_contents($f['tmp_name']), $idUsuario);
        self::responder(['success' => true] + $r);
    }

    private static function imagen_eliminar(int $idUsuario): void
    {
        ProductoModel::quitarImagenPorId(self::idImagen(), $idUsuario);
        self::responder(['success' => true]);
    }

    private static function imagen_principal(int $idUsuario): void
    {
        ProductoModel::ponerPrincipal(self::idImagen(), $idUsuario);
        self::responder(['success' => true]);
    }

    /** Sube o quita la imagen: POST id + archivo "imagen", o quitar=1. */
    private static function imagen_guardar(int $idUsuario): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Producto no válido.');
        }
        if (!empty($_POST['quitar'])) {
            ProductoModel::quitarImagen($id, $idUsuario);
            self::responder(['success' => true, 'Imagen' => null]);
        }
        $f = $_FILES['imagen'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $e = $f['error'] ?? UPLOAD_ERR_NO_FILE;
            throw new InvalidArgumentException(
                in_array($e, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'La imagen es demasiado grande.'
                    : 'No se recibió ninguna imagen.'
            );
        }
        $archivo = ProductoModel::guardarImagen($id, (string) file_get_contents($f['tmp_name']), $idUsuario);
        self::responder(['success' => true, 'Imagen' => $archivo]);
    }

    private static function eliminar(int $idUsuario): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Producto no válido.');
        }
        ProductoModel::eliminar($id, $idUsuario);
        self::responder(['success' => true]);
    }

    /* -------------------------- validación ---------------------------- */

    /** Valida y normaliza lo que llega del formulario. */
    private static function datos(bool $esNuevo): array
    {
        $nombre = trim($_POST['nombre'] ?? '');
        $codigo = trim($_POST['codigo'] ?? '');
        if ($nombre === '' || ProductoModel::largo($nombre) > 150) {
            throw new InvalidArgumentException('El nombre es obligatorio (máx. 150 caracteres).');
        }
        if ($codigo === '' && $esNuevo) {
            $codigo = ProductoModel::siguienteCodigo(); // sin código: se genera PRD-0001...
        }
        if ($codigo === '' || ProductoModel::largo($codigo) > 50) {
            throw new InvalidArgumentException('El código es obligatorio (máx. 50 caracteres).');
        }

        $categoria = (int) ($_POST['categoria'] ?? 0);
        $unidad    = (int) ($_POST['unidad'] ?? 0);
        if ($categoria <= 0) {
            throw new InvalidArgumentException('Seleccione una categoría.');
        }
        if ($unidad <= 0) {
            throw new InvalidArgumentException('Seleccione una unidad.');
        }

        $d = [
            'codigo'       => $codigo,
            'nombre'       => $nombre,
            'categoria'    => $categoria,
            'unidad'       => $unidad,
            'precioCompra' => self::numero('precioCompra', 'El precio de compra', 0),
            'precioVenta'  => self::numero('precioVenta', 'El precio de venta', 0),
            'precioMayorista' => self::mayorista($_POST['precioMayorista'] ?? '', self::numero('precioVenta', 'El precio de venta', 0), 'El precio mayorista'),
            'aplicaISV'    => !empty($_POST['aplicaISV']) ? 1 : 0,
            'stockMinimo'  => self::numero('stockMinimo', 'El stock mínimo', 0),
            'fechaVencimiento' => self::fecha('fechaVencimiento', 'La fecha de vencimiento'),
            'stock'        => $esNuevo ? self::numero('stock', 'El stock inicial', 0) : 0,
        ];
        $d['presentaciones'] = self::presentaciones();
        return $d;
    }

    private static function presentaciones(): array
    {
        $lista = json_decode($_POST['presentaciones'] ?? '[]', true);
        if (!is_array($lista)) {
            throw new InvalidArgumentException('Presentaciones no válidas.');
        }

        $out = $nombres = [];
        foreach ($lista as $i => $p) {
            $n = $i + 1;
            $nombre = trim((string) ($p['nombre'] ?? ''));
            if ($nombre === '' || ProductoModel::largo($nombre) > 50) {
                throw new InvalidArgumentException("Presentación $n: el nombre es obligatorio (máx. 50).");
            }
            $clave = ProductoModel::minusculas($nombre);
            if (isset($nombres[$clave])) {
                throw new InvalidArgumentException("La presentación \"$nombre\" está repetida.");
            }
            $nombres[$clave] = true;

            $factor = filter_var($p['factor'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($factor === false || $factor <= 1) {
                throw new InvalidArgumentException("Presentación \"$nombre\": las unidades que contiene deben ser mayores a 1.");
            }
            $pc = filter_var($p['precioCompra'] ?? 0, FILTER_VALIDATE_FLOAT);
            $pv = filter_var($p['precioVenta'] ?? 0, FILTER_VALIDATE_FLOAT);
            if ($pc === false || $pv === false || $pc < 0 || $pv < 0) {
                throw new InvalidArgumentException("Presentación \"$nombre\": los precios no son válidos.");
            }
            $pm = self::mayorista($p['precioMayorista'] ?? '', $pv, "Presentación \"$nombre\": el precio mayorista");
            $codigo = trim((string) ($p['codigo'] ?? ''));
            if (ProductoModel::largo($codigo) > 50) {
                throw new InvalidArgumentException("Presentación \"$nombre\": el código es muy largo (máx. 50).");
            }

            $out[] = [
                'IdPresentacion' => (int) ($p['IdPresentacion'] ?? 0),
                'nombre'         => $nombre,
                'codigo'         => $codigo === '' ? null : $codigo,
                'factor'         => $factor,
                'precioCompra'   => $pc,
                'precioVenta'    => $pv,
                'precioMayorista' => $pm,
            ];
        }
        return $out;
    }

    /** Precio mayorista opcional: vacío o 0 = sin precio mayorista; no puede superar el precio normal. */
    private static function mayorista($raw, float $precioVenta, string $etiqueta): ?float
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        $v = filter_var($raw, FILTER_VALIDATE_FLOAT);
        if ($v === false || $v < 0) {
            throw new InvalidArgumentException("$etiqueta no es válido.");
        }
        if ($v == 0) {
            return null;
        }
        if ($v > $precioVenta) {
            throw new InvalidArgumentException("$etiqueta no puede ser mayor al precio de venta normal.");
        }
        return round($v, 2);
    }

    /** Fecha Y-m-d opcional: vacío = NULL (el producto no vence). */
    private static function fecha(string $campo, string $etiqueta): ?string
    {
        $v = trim((string) ($_POST[$campo] ?? ''));
        if ($v === '') {
            return null;
        }
        $f = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if (!$f || $f->format('Y-m-d') !== $v) {
            throw new InvalidArgumentException("$etiqueta no es válida.");
        }
        return $v;
    }

    private static function numero(string $campo, string $etiqueta, float $min): float
    {
        $v = filter_var($_POST[$campo] ?? 0, FILTER_VALIDATE_FLOAT);
        if ($v === false || $v < $min) {
            throw new InvalidArgumentException("$etiqueta no es válido.");
        }
        return $v;
    }

    private static function unidad_decimales(int $idUsuario): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Seleccione una unidad.');
        }
        ProductoModel::unidadDecimales($id, ($_POST['valor'] ?? '0') === '1', $idUsuario);
        self::responder(['success' => true]);
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
ProductoController::handle();
