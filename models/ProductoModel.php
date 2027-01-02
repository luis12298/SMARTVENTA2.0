<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Producto + ProductoPresentacion (POS_SMARTVENTA).
 *
 * Reglas del esquema que este modelo respeta:
 *  - Producto.Stock, PrecioCompra y PrecioVenta son por UNIDAD BASE.
 *  - ProductoPresentacion (Caja x12, etc.) guarda su propio precio y su Factor.
 *  - Nunca se borra: la baja es Estado = 0 + user_delete + date_delete.
 *  - Toda escritura registra user_create / user_modify / user_delete.
 *    (date_create y date_modify los llena MySQL.)
 */
class ProductoModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /* ---- Utilidades de texto (no dependen de la extensión mbstring) ---- */

    /** Cantidad de caracteres de un texto UTF-8 ("Lápiz" = 5). */
    public static function largo(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    /** Minúsculas que también cubre las tildes y la ñ del español. */
    public static function minusculas(string $s): string
    {
        return strtr(strtolower($s), [
            'Á' => 'á',
            'É' => 'é',
            'Í' => 'í',
            'Ó' => 'ó',
            'Ú' => 'ú',
            'Ü' => 'ü',
            'Ñ' => 'ñ',
        ]);
    }

    /* =====================================================================
     *  PUNTO DE VENTA
     *  Devuelve cada cosa vendible como una fila: la unidad base y, aparte,
     *  cada presentación (caja). El stock de la caja = cajas completas.
     * ===================================================================== */
    public static function ventas_productos(): array
    {
        $stmt = self::pdo()->query(
            "SELECT p.IdProducto,
                    NULL                  AS IdPresentacion,
                    p.Codigo              AS code,
                    p.Nombre              AS name,
                    c.Descripcion         AS category,
                    IF(p.EsServicio = 1, 'Servicio', u.Nombre) AS unit,
                    p.PrecioVenta         AS price,
                    p.PrecioMayorista     AS priceMay,
                    IF(p.EsServicio = 1, 999999, p.Stock) AS stock,   -- un servicio nunca se agota
                    1                     AS factor,
                    p.AplicaISV           AS aplicaISV,
                    p.Imagen              AS image,
                    p.EsServicio          AS service,
                    (SELECT pr.Cantidad FROM Promocion pr
                      WHERE pr.IdProducto = p.IdProducto AND pr.IdPresentacion IS NULL AND pr.Estado = 1 AND pr.date_delete IS NULL
                        AND (pr.FechaInicio IS NULL OR pr.FechaInicio <= CURDATE()) AND (pr.FechaFin IS NULL OR pr.FechaFin >= CURDATE())
                      ORDER BY pr.PrecioNuevo / pr.Cantidad, pr.IdPromocion LIMIT 1) AS promoQty,
                    (SELECT pr.PrecioNuevo FROM Promocion pr
                      WHERE pr.IdProducto = p.IdProducto AND pr.IdPresentacion IS NULL AND pr.Estado = 1 AND pr.date_delete IS NULL
                        AND (pr.FechaInicio IS NULL OR pr.FechaInicio <= CURDATE()) AND (pr.FechaFin IS NULL OR pr.FechaFin >= CURDATE())
                      ORDER BY pr.PrecioNuevo / pr.Cantidad, pr.IdPromocion LIMIT 1) AS promoPrice,
                    u.PermiteDecimales    AS decimals               -- 1 = se vende por fracción (yardas, libras…)
             FROM Producto p
             JOIN Categoria c ON c.IdCategoria = p.IdCategoria
             JOIN Unidad    u ON u.IdUnidad    = p.IdUnidad
             WHERE p.Estado = 1

             UNION ALL

             SELECT p.IdProducto,
                    pp.IdPresentacion,
                    COALESCE(pp.Codigo, CONCAT(p.Codigo, '-P', pp.IdPresentacion)),
                    CONCAT(p.Nombre, ' - ', pp.Nombre),
                    c.Descripcion,
                    pp.Nombre,
                    pp.PrecioVenta,
                    pp.PrecioMayorista,
                    FLOOR(p.Stock / pp.Factor),
                    pp.Factor,
                    p.AplicaISV,
                    p.Imagen,
                    0,
                    (SELECT pr.Cantidad FROM Promocion pr
                      WHERE pr.IdProducto = p.IdProducto AND pr.IdPresentacion = pp.IdPresentacion AND pr.Estado = 1 AND pr.date_delete IS NULL
                        AND (pr.FechaInicio IS NULL OR pr.FechaInicio <= CURDATE()) AND (pr.FechaFin IS NULL OR pr.FechaFin >= CURDATE())
                      ORDER BY pr.PrecioNuevo / pr.Cantidad, pr.IdPromocion LIMIT 1),
                    (SELECT pr.PrecioNuevo FROM Promocion pr
                      WHERE pr.IdProducto = p.IdProducto AND pr.IdPresentacion = pp.IdPresentacion AND pr.Estado = 1 AND pr.date_delete IS NULL
                        AND (pr.FechaInicio IS NULL OR pr.FechaInicio <= CURDATE()) AND (pr.FechaFin IS NULL OR pr.FechaFin >= CURDATE())
                      ORDER BY pr.PrecioNuevo / pr.Cantidad, pr.IdPromocion LIMIT 1),
                    0                                                -- las presentaciones (caja) siempre van enteras
             FROM ProductoPresentacion pp
             JOIN Producto  p ON p.IdProducto  = pp.IdProducto
             JOIN Categoria c ON c.IdCategoria = p.IdCategoria
             WHERE p.Estado = 1 AND pp.Estado = 1

             ORDER BY category, name"
        );
        return $stmt->fetchAll();
    }

    /* =====================================================================
     *  LISTADO / DETALLE
     * ===================================================================== */
    public static function listar(): array
    {
        $pdo = self::pdo();
        $productos = $pdo->query(
            'SELECT p.IdProducto, p.Codigo, p.Nombre, p.PrecioCompra, p.PrecioVenta, p.PrecioMayorista,
                    p.AplicaISV, p.Stock, p.StockMinimo,
                    c.Descripcion AS Categoria, u.Prefijo AS Unidad,
                    p.Imagen
             FROM Producto p
             JOIN Categoria c ON c.IdCategoria = p.IdCategoria
             JOIN Unidad    u ON u.IdUnidad    = p.IdUnidad
             WHERE p.Estado = 1 AND p.EsServicio = 0
             ORDER BY c.Descripcion, p.Nombre'
        )->fetchAll();

        $pres = self::presentacionesActivas($pdo);
        return array_map(function (array $p) use ($pres) {
            $p['Presentaciones'] = $pres[$p['IdProducto']] ?? [];
            return $p;
        }, $productos);
    }

    public static function obtener(int $id): ?array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            'SELECT IdProducto, IdCategoria, IdUnidad, Codigo, Nombre, PrecioCompra,
                    PrecioVenta, PrecioMayorista, AplicaISV, Stock, StockMinimo, FechaVencimiento, Imagen
             FROM Producto
             WHERE IdProducto = :id AND Estado = 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['presentaciones'] = self::presentacionesActivas($pdo, $id)[$id] ?? [];
        return $row;
    }

    /** @return array<int, array<int, array>> presentaciones activas agrupadas por IdProducto */
    private static function presentacionesActivas(PDO $pdo, ?int $idProducto = null): array
    {
        $sql = 'SELECT IdPresentacion, IdProducto, Nombre, Codigo, Factor, PrecioCompra, PrecioVenta, PrecioMayorista
                FROM ProductoPresentacion
                WHERE Estado = 1' . ($idProducto !== null ? ' AND IdProducto = :id' : '') . '
                ORDER BY Factor';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($idProducto !== null ? [':id' => $idProducto] : []);

        $out = [];
        foreach ($stmt->fetchAll() as $r) {
            $out[(int) $r['IdProducto']][] = $r;
        }
        return $out;
    }

    public static function categorias(): array
    {
        return self::pdo()->query(
            'SELECT IdCategoria, Descripcion AS Categoria
             FROM Categoria WHERE Estado = 1 ORDER BY Descripcion'
        )->fetchAll();
    }

    /** Código libre siguiente para productos creados sin código: PRD-0001, PRD-0002... */
    public static function siguienteCodigo(): string
    {
        $pdo = self::pdo();
        $n = (int) $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(Codigo, 5) AS UNSIGNED)), 0) FROM Producto WHERE Codigo REGEXP '^PRD-[0-9]+$'")->fetchColumn();
        $st = $pdo->prepare('SELECT (SELECT COUNT(*) FROM Producto WHERE Codigo = :c) + (SELECT COUNT(*) FROM ProductoPresentacion WHERE Codigo = :c2)');
        do {
            $codigo = sprintf('PRD-%04d', ++$n);
            $st->execute([':c' => $codigo, ':c2' => $codigo]);
        } while ((int) $st->fetchColumn() > 0);
        return $codigo;
    }

    /** Crea una unidad de medida (prefijo único, p. ej. CJ / Caja). Devuelve su id. */
    public static function crearUnidad(string $prefijo, string $nombre, int $idUsuario, bool $decimales = false): int
    {
        $prefijo = strtr(strtoupper(trim($prefijo)), ['á' => 'Á', 'é' => 'É', 'í' => 'Í', 'ó' => 'Ó', 'ú' => 'Ú', 'ñ' => 'Ñ', 'ü' => 'Ü']); // sin mbstring
        $nombre  = trim(preg_replace('/\s+/u', ' ', $nombre));
        if ($prefijo === '' || self::largo($prefijo) > 10) {
            throw new InvalidArgumentException('El prefijo es obligatorio (máximo 10 caracteres).');
        }
        if ($nombre === '' || self::largo($nombre) > 30) {
            throw new InvalidArgumentException('El nombre de la unidad es obligatorio (máximo 30 caracteres).');
        }
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT COUNT(*) FROM Unidad WHERE Prefijo = :p');
        $st->execute([':p' => $prefijo]);
        if ((int) $st->fetchColumn()) {
            throw new InvalidArgumentException('Ya existe una unidad con ese prefijo.');
        }
        $pdo->prepare('INSERT INTO Unidad (Prefijo, Nombre, PermiteDecimales, Estado, user_create) VALUES (:p, :n, :d, 1, :u)')
            ->execute([':p' => $prefijo, ':n' => $nombre, ':d' => $decimales ? 1 : 0, ':u' => $idUsuario]);
        return (int) $pdo->lastInsertId();
    }

    /** Marca o desmarca si una unidad se vende por fracción (afecta a todos los productos con esa unidad). */
    public static function unidadDecimales(int $idUnidad, bool $valor, int $idUsuario): void
    {
        $st = self::pdo()->prepare('UPDATE Unidad SET PermiteDecimales = :v, user_modify = :u WHERE IdUnidad = :i AND Estado = 1');
        $st->execute([':v' => $valor ? 1 : 0, ':u' => $idUsuario, ':i' => $idUnidad]);
        $ok = self::pdo()->prepare('SELECT COUNT(*) FROM Unidad WHERE IdUnidad = :i AND Estado = 1');
        $ok->execute([':i' => $idUnidad]);
        if (!(int) $ok->fetchColumn()) {
            throw new InvalidArgumentException('La unidad no existe.');
        }
    }

    public static function unidades(): array
    {
        return self::pdo()->query(
            'SELECT IdUnidad, Prefijo, Nombre, PermiteDecimales FROM Unidad WHERE Estado = 1 ORDER BY Nombre'
        )->fetchAll();
    }

    /* =====================================================================
     *  ESCRITURA (todo dentro de una transacción)
     * ===================================================================== */

    /** @return int IdProducto creado */
    public static function guardar(array $d, int $idUsuario): int
    {
        return self::transaccion(function (PDO $pdo) use ($d, $idUsuario) {
            $stmt = $pdo->prepare(
                'INSERT INTO Producto
                    (IdCategoria, IdUnidad, Codigo, Nombre, PrecioCompra, PrecioVenta, PrecioMayorista,
                     AplicaISV, Stock, StockMinimo, FechaVencimiento, user_create)
                 VALUES
                    (:cat, :uni, :cod, :nom, :pc, :pv, :pm, :isv, :stock, :min, :venc, :u)'
            );
            $stmt->execute([
                ':cat'   => $d['categoria'],
                ':uni'   => $d['unidad'],
                ':cod'   => $d['codigo'],
                ':nom'   => $d['nombre'],
                ':pc'    => $d['precioCompra'],
                ':pv'    => $d['precioVenta'],
                ':pm'    => $d['precioMayorista'],
                ':isv'   => $d['aplicaISV'],
                ':stock' => $d['stock'],
                ':min'   => $d['stockMinimo'],
                ':venc'  => $d['fechaVencimiento'],
                ':u'     => $idUsuario,
            ]);
            $id = (int) $pdo->lastInsertId();

            // El stock inicial queda en el kardex
            if ($d['stock'] > 0) {
                // Ojo: con prepares nativos un mismo :parametro no puede repetirse
                $pdo->prepare(
                    "INSERT INTO MovimientoInventario
                        (IdProducto, TipoMovimiento, Cantidad, StockResultante, Observacion, user_create)
                     VALUES (:id, 'Ajuste', :cant, :res, 'Stock inicial', :u)"
                )->execute([
                    ':id'   => $id,
                    ':cant' => $d['stock'],
                    ':res'  => $d['stock'],
                    ':u'    => $idUsuario,
                ]);
            }

            self::sincronizarPresentaciones($pdo, $id, $d['presentaciones'], $idUsuario);
            return $id;
        });
    }

    /** El stock NO se toca aquí: cambia solo por compras, ventas y ajustes. */
    public static function actualizar(int $id, array $d, int $idUsuario): void
    {
        self::transaccion(function (PDO $pdo) use ($id, $d, $idUsuario) {
            self::exigirActivo($pdo, $id);

            $pdo->prepare(
                'UPDATE Producto
                 SET IdCategoria  = :cat,
                     IdUnidad     = :uni,
                     Codigo       = :cod,
                     Nombre       = :nom,
                     PrecioCompra = :pc,
                     PrecioVenta  = :pv,
                     PrecioMayorista = :pm,
                     AplicaISV    = :isv,
                     StockMinimo  = :min,
                     FechaVencimiento = :venc,
                     user_modify  = :u
                 WHERE IdProducto = :id'
            )->execute([
                ':cat' => $d['categoria'],
                ':uni' => $d['unidad'],
                ':cod' => $d['codigo'],
                ':nom' => $d['nombre'],
                ':pc'  => $d['precioCompra'],
                ':pv'  => $d['precioVenta'],
                ':pm'  => $d['precioMayorista'],
                ':isv' => $d['aplicaISV'],
                ':min' => $d['stockMinimo'],
                ':venc' => $d['fechaVencimiento'],
                ':u'   => $idUsuario,
                ':id'  => $id,
            ]);

            self::sincronizarPresentaciones($pdo, $id, $d['presentaciones'], $idUsuario);
            return null;
        });
    }

    /** Baja lógica: el producto y su historial se conservan. */
    public static function eliminar(int $id, int $idUsuario): void
    {
        self::transaccion(function (PDO $pdo) use ($id, $idUsuario) {
            self::exigirActivo($pdo, $id);
            $pdo->prepare(
                'UPDATE Producto
                 SET Estado = 0, user_delete = :u, date_delete = NOW()
                 WHERE IdProducto = :id'
            )->execute([':u' => $idUsuario, ':id' => $id]);
            return null;
        });
    }

    /* =====================================================================
     *  INTERNOS
     * ===================================================================== */

    /**
     * Deja las presentaciones del producto iguales a la lista recibida:
     *  - con IdPresentacion (o mismo nombre de una dada de baja) -> actualiza/reactiva
     *  - sin id y nombre nuevo                                    -> inserta
     *  - activa pero ausente de la lista                          -> baja lógica
     * Se reutiliza por nombre porque (IdProducto, Nombre) es único aunque esté de baja.
     */
    private static function sincronizarPresentaciones(PDO $pdo, int $idProducto, array $lista, int $idUsuario): void
    {
        $stmt = $pdo->prepare('SELECT * FROM ProductoPresentacion WHERE IdProducto = :id');
        $stmt->execute([':id' => $idProducto]);

        $porId = $porNombre = [];
        foreach ($stmt->fetchAll() as $r) {
            $porId[(int) $r['IdPresentacion']]            = $r;
            $porNombre[self::minusculas($r['Nombre'])]       = $r;
        }

        $upd = $pdo->prepare(
            'UPDATE ProductoPresentacion
             SET Nombre = :nom, Codigo = :cod, Factor = :fac, PrecioCompra = :pc, PrecioVenta = :pv, PrecioMayorista = :pm,
                 Estado = 1, user_modify = :u, user_delete = NULL, date_delete = NULL
             WHERE IdPresentacion = :id'
        );
        $ins = $pdo->prepare(
            'INSERT INTO ProductoPresentacion
                (IdProducto, Nombre, Codigo, Factor, PrecioCompra, PrecioVenta, PrecioMayorista, user_create)
             VALUES (:prod, :nom, :cod, :fac, :pc, :pv, :pm, :u)'
        );

        $mantener = [];
        foreach ($lista as $p) {
            $fila = null;
            if (!empty($p['IdPresentacion']) && isset($porId[(int) $p['IdPresentacion']])) {
                $fila = $porId[(int) $p['IdPresentacion']];
            } elseif (isset($porNombre[self::minusculas($p['nombre'])])) {
                $fila = $porNombre[self::minusculas($p['nombre'])];
            }

            $datos = [
                ':nom' => $p['nombre'],
                ':cod' => $p['codigo'],
                ':fac' => $p['factor'],
                ':pc'  => $p['precioCompra'],
                ':pv'  => $p['precioVenta'],
                ':pm'  => $p['precioMayorista'],
                ':u'   => $idUsuario,
            ];

            if ($fila) {
                $upd->execute($datos + [':id' => $fila['IdPresentacion']]);
                $mantener[] = (int) $fila['IdPresentacion'];
            } else {
                $ins->execute($datos + [':prod' => $idProducto]);
                $mantener[] = (int) $pdo->lastInsertId();
            }
        }

        $baja = $pdo->prepare(
            'UPDATE ProductoPresentacion
             SET Estado = 0, user_delete = :u, date_delete = NOW()
             WHERE IdPresentacion = :id'
        );
        foreach ($porId as $id => $r) {
            if ((int) $r['Estado'] === 1 && !in_array($id, $mantener, true)) {
                $baja->execute([':u' => $idUsuario, ':id' => $id]);
            }
        }
    }

    private static function exigirActivo(PDO $pdo, int $id): void
    {
        $stmt = $pdo->prepare('SELECT 1 FROM Producto WHERE IdProducto = :id AND Estado = 1 FOR UPDATE');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('El producto no existe o ya fue dado de baja.');
        }
    }

    /* ------------------------- imágenes del producto ------------------------- */
    /*  Producto.Imagen = imagen PRINCIPAL; ProductoGaleria = todas (con la principal incluida). */

    /** Tamaño máximo (bytes) de cada imagen ya reducida por el navegador. */
    public const IMG_MAX_BYTES = 1572864; // 1.5 MB
    /** Lado mayor máximo (px). 1000 se ve bien al compartirla con un cliente y pesa poco. */
    public const IMG_MAX_PX = 1000;
    /** Máximo de imágenes por producto. */
    public const IMG_MAX_POR_PRODUCTO = 8;
    private const IMG_TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

    /** Carpeta física de las imágenes: <raíz del sitio>/imagenes/productos */
    public static function carpetaImagenes(): string
    {
        return dirname(__DIR__) . '/imagenes/productos';
    }

    /**
     * Valida que sea una imagen de verdad, la reduce si hace falta (con GD) y la escribe como
     * ARCHIVO en imagenes/productos. @return string nombre del archivo
     */
    private static function escribirImagen(int $id, string $binario): string
    {
        if ($binario === '') {
            throw new InvalidArgumentException('No se recibió ninguna imagen.');
        }
        if (strlen($binario) > self::IMG_MAX_BYTES * 4) {
            throw new InvalidArgumentException('La imagen es demasiado grande.');
        }
        $info = @getimagesizefromstring($binario);
        $mime = $info['mime'] ?? '';
        if (!$info || !isset(self::IMG_TIPOS[$mime])) {
            throw new InvalidArgumentException('El archivo no es una imagen válida (use JPG, PNG, WEBP o GIF).');
        }
        if ($info[0] > 6000 || $info[1] > 6000) {
            throw new InvalidArgumentException('Las dimensiones de la imagen son demasiado grandes.');
        }
        if (($info[0] > self::IMG_MAX_PX || $info[1] > self::IMG_MAX_PX || strlen($binario) > self::IMG_MAX_BYTES) && function_exists('imagecreatefromstring')) {
            $binario = self::reducir($binario, $info, $mime) ?? $binario;
            $mime = @getimagesizefromstring($binario)['mime'] ?? $mime;
        }
        if (strlen($binario) > self::IMG_MAX_BYTES) {
            throw new InvalidArgumentException('La imagen pesa más de 1.5 MB. Use una más pequeña.');
        }

        $dir = self::carpetaImagenes();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta de imágenes: ' . $dir);
        }
        // Nombre único (así el navegador nunca muestra una imagen vieja en caché)
        $archivo = 'prod_' . $id . '_' . bin2hex(random_bytes(4)) . '.' . self::IMG_TIPOS[$mime];
        if (@file_put_contents($dir . '/' . $archivo, $binario) === false) {
            throw new RuntimeException('No se pudo escribir en la carpeta de imágenes (revise permisos): ' . $dir);
        }
        return $archivo;
    }

    /** Pasa a la galería la imagen principal que el producto ya tenía (productos anteriores a la galería). */
    private static function sincronizarPrincipal(PDO $pdo, int $id): void
    {
        $pdo->prepare(
            'INSERT INTO ProductoGaleria (IdProducto, Archivo, Orden)
             SELECT p.IdProducto, p.Imagen, 0 FROM Producto p
              WHERE p.IdProducto = :id AND p.Imagen IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM ProductoGaleria g WHERE g.Archivo = p.Imagen)'
        )->execute([':id' => $id]);
    }

    /** Imágenes del producto: la principal primero. */
    public static function imagenes(int $id): array
    {
        $pdo = self::pdo();
        self::sincronizarPrincipal($pdo, $id);
        $q = $pdo->prepare(
            'SELECT g.IdProductoGaleria, g.Archivo, (g.Archivo = p.Imagen) AS Principal
               FROM ProductoGaleria g JOIN Producto p ON p.IdProducto = g.IdProducto
              WHERE g.IdProducto = :id
              ORDER BY (g.Archivo = p.Imagen) DESC, g.Orden, g.IdProductoGaleria'
        );
        $q->execute([':id' => $id]);
        return array_map(fn($r) => ['IdProductoGaleria' => (int) $r['IdProductoGaleria'], 'Archivo' => $r['Archivo'], 'Principal' => (int) $r['Principal'] === 1], $q->fetchAll());
    }

    /** Agrega una imagen a la galería. Si el producto no tenía principal, esta pasa a serlo. */
    public static function agregarImagen(int $id, string $binario, int $idUsuario): array
    {
        $pdo = self::pdo();
        self::sincronizarPrincipal($pdo, $id);
        $q = $pdo->prepare('SELECT COUNT(*) FROM ProductoGaleria WHERE IdProducto = :id');
        $q->execute([':id' => $id]);
        if ((int) $q->fetchColumn() >= self::IMG_MAX_POR_PRODUCTO) {
            throw new InvalidArgumentException('Cada producto admite hasta ' . self::IMG_MAX_POR_PRODUCTO . ' imágenes. Elimine alguna para agregar otra.');
        }
        $archivo = self::escribirImagen($id, $binario);
        try {
            $idImg = self::transaccion(function (PDO $pdo) use ($id, $archivo, $idUsuario) {
                self::exigirActivo($pdo, $id);
                $o = $pdo->prepare('SELECT COALESCE(MAX(Orden), 0) + 1 FROM ProductoGaleria WHERE IdProducto = :id');
                $o->execute([':id' => $id]);
                $pdo->prepare('INSERT INTO ProductoGaleria (IdProducto, Archivo, Orden, user_create) VALUES (:id, :a, :o, :u)')
                    ->execute([':id' => $id, ':a' => $archivo, ':o' => (int) $o->fetchColumn(), ':u' => $idUsuario]);
                $nuevo = (int) $pdo->lastInsertId();
                $pdo->prepare('UPDATE Producto SET Imagen = :a, user_modify = :u WHERE IdProducto = :id AND Imagen IS NULL')
                    ->execute([':a' => $archivo, ':u' => $idUsuario, ':id' => $id]);
                return $nuevo;
            });
        } catch (Throwable $e) {
            self::borrarArchivo($archivo); // no dejar archivos huérfanos
            throw $e;
        }
        return ['IdProductoGaleria' => $idImg, 'Archivo' => $archivo];
    }

    /** Reemplaza la imagen PRINCIPAL por una nueva (formulario de producto nuevo). */
    public static function guardarImagen(int $id, string $binario, int $idUsuario): string
    {
        $pdo = self::pdo();
        self::sincronizarPrincipal($pdo, $id);
        $q = $pdo->prepare('SELECT Imagen FROM Producto WHERE IdProducto = :id');
        $q->execute([':id' => $id]);
        $ant = $q->fetchColumn() ?: null;

        $archivo = self::escribirImagen($id, $binario);
        try {
            self::transaccion(function (PDO $pdo) use ($id, $archivo, $idUsuario, $ant) {
                self::exigirActivo($pdo, $id);
                if ($ant) {
                    $pdo->prepare('DELETE FROM ProductoGaleria WHERE IdProducto = :id AND Archivo = :a')->execute([':id' => $id, ':a' => $ant]);
                }
                $pdo->prepare('INSERT INTO ProductoGaleria (IdProducto, Archivo, Orden, user_create) VALUES (:id, :a, 0, :u)')
                    ->execute([':id' => $id, ':a' => $archivo, ':u' => $idUsuario]);
                $pdo->prepare('UPDATE Producto SET Imagen = :a, user_modify = :u WHERE IdProducto = :id')
                    ->execute([':a' => $archivo, ':u' => $idUsuario, ':id' => $id]);
            });
        } catch (Throwable $e) {
            self::borrarArchivo($archivo);
            throw $e;
        }
        self::borrarArchivo($ant);
        return $archivo;
    }

    /** Quita la imagen PRINCIPAL; la siguiente de la galería (si hay) pasa a ser la principal. */
    public static function quitarImagen(int $id, int $idUsuario): void
    {
        $pdo = self::pdo();
        $q = $pdo->prepare('SELECT g.IdProductoGaleria FROM ProductoGaleria g JOIN Producto p ON p.IdProducto = g.IdProducto AND p.Imagen = g.Archivo WHERE g.IdProducto = :id');
        $q->execute([':id' => $id]);
        $idImg = (int) $q->fetchColumn();
        if ($idImg > 0) {
            self::quitarImagenPorId($idImg, $idUsuario);
            return;
        }
        $pdo->prepare('UPDATE Producto SET Imagen = NULL, user_modify = :u WHERE IdProducto = :id')->execute([':u' => $idUsuario, ':id' => $id]);
    }

    /** Elimina una imagen de la galería (y su archivo). Si era la principal, la siguiente toma su lugar. */
    public static function quitarImagenPorId(int $idImg, int $idUsuario): void
    {
        $archivo = self::transaccion(function (PDO $pdo) use ($idImg, $idUsuario) {
            $q = $pdo->prepare('SELECT IdProducto, Archivo FROM ProductoGaleria WHERE IdProductoGaleria = :i FOR UPDATE');
            $q->execute([':i' => $idImg]);
            $g = $q->fetch();
            if (!$g) {
                throw new InvalidArgumentException('La imagen no existe.');
            }
            $pdo->prepare('DELETE FROM ProductoGaleria WHERE IdProductoGaleria = :i')->execute([':i' => $idImg]);
            $p = $pdo->prepare('SELECT Imagen FROM Producto WHERE IdProducto = :id FOR UPDATE');
            $p->execute([':id' => $g['IdProducto']]);
            if ($p->fetchColumn() === $g['Archivo']) {
                $n = $pdo->prepare('SELECT Archivo FROM ProductoGaleria WHERE IdProducto = :id ORDER BY Orden, IdProductoGaleria LIMIT 1');
                $n->execute([':id' => $g['IdProducto']]);
                $pdo->prepare('UPDATE Producto SET Imagen = :a, user_modify = :u WHERE IdProducto = :id')
                    ->execute([':a' => $n->fetchColumn() ?: null, ':u' => $idUsuario, ':id' => $g['IdProducto']]);
            }
            return $g['Archivo'];
        });
        self::borrarArchivo($archivo);
    }

    /** Marca una imagen de la galería como la principal del producto. */
    public static function ponerPrincipal(int $idImg, int $idUsuario): void
    {
        $pdo = self::pdo();
        $q = $pdo->prepare('SELECT IdProducto, Archivo FROM ProductoGaleria WHERE IdProductoGaleria = :i');
        $q->execute([':i' => $idImg]);
        $g = $q->fetch();
        if (!$g) {
            throw new InvalidArgumentException('La imagen no existe.');
        }
        $pdo->prepare('UPDATE Producto SET Imagen = :a, user_modify = :u WHERE IdProducto = :id AND Estado = 1')
            ->execute([':a' => $g['Archivo'], ':u' => $idUsuario, ':id' => $g['IdProducto']]);
    }

    /** Borra el archivo físico (solo nombres seguros, dentro de la carpeta de imágenes). */
    private static function borrarArchivo(?string $nombre): void
    {
        if ($nombre && preg_match('/^[A-Za-z0-9_.\-]+$/', $nombre)) {
            @unlink(self::carpetaImagenes() . '/' . $nombre);
        }
    }

    /** Reduce al máximo de IMG_MAX_PX conservando proporción; devuelve null si no se pudo. */
    private static function reducir(string $bin, array $info, string $mime): ?string
    {
        $src = @imagecreatefromstring($bin);
        if (!$src) {
            return null;
        }
        [$w, $h] = [$info[0], $info[1]];
        $esc = min(1, self::IMG_MAX_PX / max($w, $h));
        $nw = max(1, (int) round($w * $esc));
        $nh = max(1, (int) round($h * $esc));
        $dst = imagecreatetruecolor($nw, $nh);
        $conAlfa = in_array($mime, ['image/png', 'image/gif', 'image/webp'], true);
        if ($conAlfa) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        $conAlfa ? imagepng($dst, null, 7) : imagejpeg($dst, null, 85);
        $out = ob_get_clean();
        return ($out !== false && $out !== '') ? $out : null;
    }

    private static function transaccion(callable $fn)
    {
        $pdo = self::pdo();
        try {
            $pdo->beginTransaction();
            $r = $fn($pdo);
            $pdo->commit();
            return $r;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new InvalidArgumentException(self::mensajeDuplicado($e->getMessage()));
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function mensajeDuplicado(string $msg): string
    {
        if (str_contains($msg, 'UQ_Producto_Codigo')) {
            return 'Ya existe un producto con ese código.';
        }
        if (str_contains($msg, 'UQ_Presentacion_Codigo')) {
            return 'Ese código de barras de presentación ya está en uso.';
        }
        if (str_contains($msg, 'UQ_Presentacion_Producto_Nombre')) {
            return 'El producto ya tiene una presentación con ese nombre.';
        }
        return 'Ya existe un registro con esos datos.';
    }
}
