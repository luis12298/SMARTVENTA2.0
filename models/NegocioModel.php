<?php
require_once __DIR__ . '/../config/conexion.php';
class NegocioModel
{
    public static function obtenerDatos(): ?array
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->query('SELECT * FROM Negocio LIMIT 1');
        return $stmt->fetch();
    }
    public static function actualizar(array $data): bool
    {
        $pdo = Conexion::conectar();
        $sql = 'UPDATE Negocio SET Nombre = :Nombre, Dirrecion = :Dirrecion, Telefono = :Telefono, RTN = :RTN, Correo = :Correo';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':Nombre' => $data['Nombre'],
            ':Dirrecion' => $data['Dirrecion'],
            ':Telefono' => $data['Telefono'],
            ':RTN' => $data['RTN'],
            ':Correo' => $data['Correo'],
        ]);
    }
}
