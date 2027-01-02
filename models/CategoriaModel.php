<?php
require_once __DIR__ . '/../config/conexion.php';

/** Categorías de productos: listar, crear, renombrar, activar/desactivar y eliminar (si no tienen productos). */
class CategoriaModel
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
            'SELECT c.IdCategoria, c.Descripcion, c.Estado,
                    (SELECT COUNT(*) FROM Producto p WHERE p.IdCategoria = c.IdCategoria AND p.date_delete IS NULL) AS Productos
               FROM Categoria c
              ORDER BY c.Estado DESC, c.Descripcion'
        )->fetchAll();
    }

    private static function nombre(string $d, int $excluir = 0): string
    {
        $d = trim(preg_replace('/\s+/u', ' ', $d));
        if ($d === '' || self::largo($d) > 100) {
            throw new InvalidArgumentException('El nombre de la categoría es obligatorio (máximo 100 caracteres).');
        }
        $st = self::pdo()->prepare('SELECT COUNT(*) FROM Categoria WHERE Descripcion = :d AND IdCategoria <> :id');
        $st->execute([':d' => $d, ':id' => $excluir]);
        if ((int) $st->fetchColumn()) {
            throw new InvalidArgumentException('Ya existe una categoría con ese nombre.');
        }
        return $d;
    }

    public static function crear(string $descripcion, int $idUsuario): int
    {
        $d = self::nombre($descripcion);
        $pdo = self::pdo();
        $pdo->prepare('INSERT INTO Categoria (Descripcion, Estado, user_create) VALUES (:d, 1, :u)')
            ->execute([':d' => $d, ':u' => $idUsuario]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, string $descripcion, int $idUsuario): void
    {
        $d = self::nombre($descripcion, $id);
        $st = self::pdo()->prepare('UPDATE Categoria SET Descripcion = :d, user_modify = :u WHERE IdCategoria = :id');
        $st->execute([':d' => $d, ':u' => $idUsuario, ':id' => $id]);
    }

    public static function cambiarEstado(int $id, bool $activa, int $idUsuario): void
    {
        $st = self::pdo()->prepare('UPDATE Categoria SET Estado = :e, user_modify = :u WHERE IdCategoria = :id');
        $st->execute([':e' => $activa ? 1 : 0, ':u' => $idUsuario, ':id' => $id]);
    }

    /** Solo si ningún producto (ni borrado) la usa; si tiene productos hay que desactivarla. */
    public static function eliminar(int $id): void
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT COUNT(*) FROM Producto WHERE IdCategoria = :id');
        $st->execute([':id' => $id]);
        if ((int) $st->fetchColumn()) {
            throw new InvalidArgumentException('La categoría tiene productos. Cámbieles la categoría o desactívela.');
        }
        $pdo->prepare('DELETE FROM Categoria WHERE IdCategoria = :id')->execute([':id' => $id]);
    }

    /** Cambia de categoría a todos los productos de una (útil para vaciar "General" a mano o fusionar categorías). */
    public static function mover(int $desde, int $hacia, int $idUsuario): int
    {
        if ($desde === $hacia) {
            throw new InvalidArgumentException('Elija una categoría de destino distinta.');
        }
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT COUNT(*) FROM Categoria WHERE IdCategoria = :id AND Estado = 1');
        $st->execute([':id' => $hacia]);
        if (!(int) $st->fetchColumn()) {
            throw new InvalidArgumentException('La categoría de destino no existe o está inactiva.');
        }
        $st = $pdo->prepare('UPDATE Producto SET IdCategoria = :h, user_modify = :u WHERE IdCategoria = :d AND date_delete IS NULL');
        $st->execute([':h' => $hacia, ':u' => $idUsuario, ':d' => $desde]);
        return $st->rowCount();
    }
}
