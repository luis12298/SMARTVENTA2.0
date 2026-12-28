<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Servicios: artículos que se facturan pero NO llevan inventario (mano de obra, reparaciones,
 * instalaciones...). Viven en la tabla Producto con EsServicio = 1, así factura, cotización,
 * promociones y reportes de ventas los tratan como cualquier artículo.
 */
class ServicioModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    private static function largo(string $s): int
    {
        return preg_match_all('/./us', $s);
    }

    public static function listar(): array
    {
        return self::pdo()->query(
            'SELECT p.IdProducto, p.Codigo, p.Nombre, p.PrecioVenta, p.PrecioMayorista, p.AplicaISV,
                    p.IdCategoria, p.Imagen, c.Descripcion AS Categoria
               FROM Producto p
               JOIN Categoria c ON c.IdCategoria = p.IdCategoria
              WHERE p.EsServicio = 1 AND p.Estado = 1
              ORDER BY p.Nombre'
        )->fetchAll();
    }

    public static function obtener(int $id): ?array
    {
        $st = self::pdo()->prepare(
            'SELECT IdProducto, Codigo, Nombre, PrecioVenta, PrecioMayorista, AplicaISV, IdCategoria
               FROM Producto WHERE IdProducto = :id AND EsServicio = 1 AND Estado = 1'
        );
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    /** Valida y normaliza los datos del formulario. */
    private static function datos(PDO $pdo, array $d, int $excluir): array
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', (string) ($d['nombre'] ?? '')));
        if ($nombre === '' || self::largo($nombre) > 150) {
            throw new InvalidArgumentException('El nombre del servicio es obligatorio (máximo 150 caracteres).');
        }
        $idCat = (int) ($d['idCategoria'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM Categoria WHERE IdCategoria = :c AND Estado = 1');
        $st->execute([':c' => $idCat]);
        if (!(int) $st->fetchColumn()) {
            throw new InvalidArgumentException('Seleccione una categoría válida.');
        }
        $precio = round((float) ($d['precioVenta'] ?? 0), 2);
        if ($precio <= 0) {
            throw new InvalidArgumentException('El precio del servicio debe ser mayor a cero.');
        }
        $may = ($d['precioMayorista'] ?? '') === '' ? null : round((float) $d['precioMayorista'], 2);
        if ($may !== null && ($may <= 0 || $may > $precio)) {
            throw new InvalidArgumentException('El precio mayorista debe ser mayor a cero y no superar el precio normal.');
        }

        $codigo = trim((string) ($d['codigo'] ?? ''));
        if ($codigo === '') {
            // SRV-0001, SRV-0002... (siguiente libre)
            $n = (int) $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(Codigo, 5) AS UNSIGNED)), 0) FROM Producto WHERE Codigo REGEXP '^SRV-[0-9]+$'")->fetchColumn();
            $codigo = sprintf('SRV-%04d', $n + 1);
        }
        if (self::largo($codigo) > 50) {
            throw new InvalidArgumentException('El código es demasiado largo (máximo 50 caracteres).');
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM Producto WHERE Codigo = :c AND IdProducto <> :id');
        $st->execute([':c' => $codigo, ':id' => $excluir]);
        $st2 = $pdo->prepare('SELECT COUNT(*) FROM ProductoPresentacion WHERE Codigo = :c');
        $st2->execute([':c' => $codigo]);
        if ((int) $st->fetchColumn() || (int) $st2->fetchColumn()) {
            throw new InvalidArgumentException('Ya existe un producto o servicio con ese código.');
        }
        return [$codigo, $nombre, $idCat, $precio, $may, ((int) ($d['aplicaISV'] ?? 1)) === 1 ? 1 : 0];
    }

    public static function guardar(array $d, int $idUsuario): int
    {
        $pdo = self::pdo();
        [$codigo, $nombre, $idCat, $precio, $may, $isv] = self::datos($pdo, $d, 0);
        // La unidad es obligatoria en Producto; los servicios usan la primera (UND) sin mostrarla.
        $uni = (int) $pdo->query("SELECT IdUnidad FROM Unidad WHERE Estado = 1 ORDER BY (Prefijo = 'UND') DESC, IdUnidad LIMIT 1")->fetchColumn();
        if ($uni <= 0) {
            throw new InvalidArgumentException('No hay unidades de medida registradas.');
        }
        $pdo->prepare(
            'INSERT INTO Producto
                (IdCategoria, IdUnidad, Codigo, Nombre, PrecioCompra, PrecioVenta, PrecioMayorista,
                 AplicaISV, Stock, StockMinimo, EsServicio, user_create)
             VALUES (:cat, :uni, :cod, :nom, 0, :pv, :pm, :isv, 0, 0, 1, :u)'
        )->execute([
            ':cat' => $idCat,
            ':uni' => $uni,
            ':cod' => $codigo,
            ':nom' => $nombre,
            ':pv' => $precio,
            ':pm' => $may,
            ':isv' => $isv,
            ':u' => $idUsuario
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $d, int $idUsuario): void
    {
        $pdo = self::pdo();
        if (!self::obtener($id)) {
            throw new InvalidArgumentException('El servicio no existe.');
        }
        [$codigo, $nombre, $idCat, $precio, $may, $isv] = self::datos($pdo, $d, $id);
        $pdo->prepare(
            'UPDATE Producto SET IdCategoria = :cat, Codigo = :cod, Nombre = :nom, PrecioVenta = :pv,
                    PrecioMayorista = :pm, AplicaISV = :isv, user_modify = :u
              WHERE IdProducto = :id AND EsServicio = 1'
        )->execute([
            ':cat' => $idCat,
            ':cod' => $codigo,
            ':nom' => $nombre,
            ':pv' => $precio,
            ':pm' => $may,
            ':isv' => $isv,
            ':u' => $idUsuario,
            ':id' => $id
        ]);
    }

    /** Baja lógica: las facturas ya emitidas conservan su historial. */
    public static function eliminar(int $id, int $idUsuario): void
    {
        $st = self::pdo()->prepare(
            'UPDATE Producto SET Estado = 0, user_delete = :u, date_delete = NOW()
              WHERE IdProducto = :id AND EsServicio = 1 AND Estado = 1'
        );
        $st->execute([':u' => $idUsuario, ':id' => $id]);
        if (!$st->rowCount()) {
            throw new InvalidArgumentException('El servicio no existe.');
        }
    }
}
