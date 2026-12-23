<?php
session_start();
require_once __DIR__ . '/../config/conexion.php';

class MovimientoModel
{
    public static function listarMovimientos($idcaja): array
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare(
            'SELECT 
    m.IdMovimiento,
    m.IdCaja,
    m.Tipo,
    m.Monto,
    m.Detalle,
    m.Fecha,
    u.IdUsuario,
    u.nombre AS NombreUsuario
FROM movimientocaja m
INNER JOIN usuario u 
    ON m.IdUsuario = u.IdUsuario
WHERE m.IdCaja = :IdCaja
ORDER BY m.Fecha DESC'
        );
        $stmt->bindValue(':IdCaja', $idcaja, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public static function obtener(int $id): ?array
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare(
            'SELECT 
    m.IdMovimiento,
    m.IdCaja,
    m.Tipo,
    m.Monto,
    m.Detalle,
    m.Fecha,
    u.IdUsuario,
    u.Nombre AS NombreUsuario
FROM movimientocaja m
INNER JOIN usuario u 
    ON m.IdUsuario = u.IdUsuario
WHERE m.IdMovimiento = :IdMovimiento'
        );
        $stmt->bindValue(':IdMovimiento', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
    public static function guardar(array $data): bool
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare(
            'INSERT INTO movimientocaja (IdCaja, Tipo, Monto, Detalle, Fecha, IdUsuario)
             VALUES (:IdCaja, :Tipo, :Monto, :Detalle, NOW(), :IdUsuario)'
        );
        return $stmt->execute([
            ':IdCaja'   => $data['idCaja'],
            ':Tipo'     => $data['tipo'],
            ':Monto'    => $data['monto'],
            ':Detalle'  => $data['detalle'],
            ':IdUsuario' => $_SESSION['IdUsuario'] ?? 0,
        ]);
    }


    public static function actualizar(int $id, array $data): bool
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare(
            'UPDATE movimientocaja
             SET IdCaja = :IdCaja,
                 Tipo = :Tipo,
                 Monto = :Monto,
                 Detalle = :Detalle,
                 Fecha = :Fecha,
                 IdUsuario = :IdUsuario
             WHERE IdMovimiento = :IdMovimiento'
        );
        return $stmt->execute([
            ':IdCaja'   => $data['idCaja'],
            ':Tipo'     => $data['tipo'],
            ':Monto'    => $data['monto'],
            ':Detalle'  => $data['detalle'],
            ':Fecha'    => date('Y-m-d H:i:s'),
            ':IdUsuario' => $_SESSION['IdUsuario'] ?? 0,
            ':IdMovimiento' => $id,
        ]);
    }

    public static function eliminar(int $id): bool
    {
        $pdo  = Conexion::conectar();
        $stmt = $pdo->prepare('DELETE FROM movimientocaja WHERE IdMovimiento = :IdMovimiento');
        $stmt->bindValue(':IdMovimiento', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
