<?php
require_once __DIR__ . '/../config/conexion.php';
class CategoriaModel
{
    public static function listarCategorias(): array
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->query(
            'SELECT * FROM categoria WHERE Estado = 1 ORDER BY Categoria ASC'
        );
        return $stmt->fetchAll();
    }
    public static function obtener(int $id): ?array
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare(
            'SELECT * FROM categoria WHERE IdCategoria = :IdCategoria AND Estado = 1'
        );
        $stmt->bindValue(':IdCategoria', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
    public static function guardar(array $data): bool
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare(
            'INSERT INTO categoria (Categoria, Estado) VALUES (:Categoria, :Estado)'
        );
        $stmt->bindValue(':Categoria', $data['categoria'], PDO::PARAM_STR);
        $stmt->bindValue(':Estado', $data['activo'], PDO::PARAM_INT);

        return $stmt->execute();
    }
    public static function actualizar(int $id, array $data): bool
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare(
            'UPDATE categoria SET Categoria = :Categoria, Estado = :Estado WHERE IdCategoria = :IdCategoria'
        );
        $stmt->bindValue(':Categoria', $data['categoria'], PDO::PARAM_STR);
        $stmt->bindValue(':Estado', $data['activo'], PDO::PARAM_INT);
        $stmt->bindValue(':IdCategoria', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }
    public static function eliminar(int $id): bool
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare(
            'DELETE FROM categoria WHERE IdCategoria = :IdCategoria'
        );
        $stmt->bindValue(':IdCategoria', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
