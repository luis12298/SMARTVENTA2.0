<?php

require_once __DIR__ . '/../config/conexion.php';

class OrdenModel
{
    public static function crear(array $data): array
    {
        $conexion = Conexion::conectar();

        try {
            $conexion->beginTransaction();

            // ✅ FIX: Columna Mesa (no IdMesa), binding :Mesa, clave $data['mesa']
            $stmt = $conexion->prepare("
                INSERT INTO Orden ( Mesa, IdCaja, Cliente, FechaPedido, Total, Nota, Estado, IdUsuario)
                VALUES ( :Mesa, :IdCaja, :Cliente, NOW(), :Total, :Nota, :Estado, :IdUsuario)
            ");

            $stmt->execute([
                ':Mesa'      => $data['mesa'],       // ✅ era ':IdMesa' / $data['idMesa']
                ':IdCaja'    => $data['idCaja'],
                ':Cliente'   => $data['cliente'],
                ':Total'     => $data['total'],
                ':Nota'      => $data['nota'],
                ':Estado'    => $data['estado'],
                ':IdUsuario' => $data['idUsuario']
            ]);

            $idOrden = $conexion->lastInsertId();

            // Insertar detalle
            $stmtDetalle = $conexion->prepare("
                INSERT INTO DetalleOrden (IdOrden, IdProducto, Cantidad, PrecioUnitario, Comentario)
                VALUES (:IdOrden, :IdProducto, :Cantidad, :PrecioUnitario, :Comentario)
            ");

            foreach ($data['items'] as $item) {
                $stmtDetalle->execute([
                    ':IdOrden'        => $idOrden,
                    ':IdProducto'     => $item['idProducto'],
                    ':Cantidad'       => $item['cantidad'],
                    ':PrecioUnitario' => $item['precio'],
                    ':Comentario'     => $item['comentario'] ?? ''
                ]);
            }

            $conexion->commit();

            return ['success' => true, 'idOrden' => $idOrden];
        } catch (Exception $e) {
            $conexion->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    public static function actualizar(int $idOrden, array $data, array $items = []): array
    {
        $conexion = Conexion::conectar();

        try {
            $conexion->beginTransaction();

            // 1. Actualizar cabecera
            $fields = [];
            $params = [':IdOrden' => $idOrden];
            foreach ($data as $key => $value) {
                $fields[] = "$key = :$key";
                $params[":$key"] = $value;
            }

            if (!empty($fields)) {
                $sql = "UPDATE Orden SET " . implode(', ', $fields) . " WHERE IdOrden = :IdOrden";
                $conexion->prepare($sql)->execute($params);
            }

            // 2. Reemplazar detalle
            if (!empty($items)) {
                $conexion->prepare("DELETE FROM DetalleOrden WHERE IdOrden = :id")
                    ->execute([':id' => $idOrden]);

                $stmtD = $conexion->prepare("
                INSERT INTO DetalleOrden (IdOrden, IdProducto, Cantidad, PrecioUnitario, Comentario)
                VALUES (:idOrden, :idProducto, :cantidad, :precio, :comentario)
            ");

                foreach ($items as $item) {
                    $stmtD->execute([
                        ':idOrden'    => $idOrden,
                        ':idProducto' => $item['idProducto'],  // ← debe decir idProducto, NO producto_id
                        ':cantidad'   => $item['cantidad'],
                        ':precio'     => $item['precio'],
                        ':comentario' => $item['comentario'],
                    ]);
                }
            }

            $conexion->commit();
            return ['success' => true, 'idOrden' => $idOrden];
        } catch (Exception $e) {
            $conexion->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public static function listar(int $id): array
    {
        $conexion = Conexion::conectar();

        $sql  = "SELECT * FROM Orden WHERE IdCaja = :id AND Estado = 'Pendiente'";

        $sql .= " ORDER BY FechaPedido DESC";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id]);


        return $stmt->fetchAll();
    }

    public static function obtener(int $idOrden): array
    {
        $conexion = Conexion::conectar();

        $stmtOrden = $conexion->prepare("SELECT * FROM Orden WHERE IdOrden = :Id");
        $stmtOrden->execute([':Id' => $idOrden]);
        $orden = $stmtOrden->fetch(PDO::FETCH_ASSOC);

        $stmtDetalle = $conexion->prepare("
        SELECT d.IdProducto      AS producto_id,
               p.Producto        AS nombre,
               d.Cantidad        AS cantidad,
               d.PrecioUnitario  AS precio_unitario,
               p.impuesto as impuesto,
               d.Comentario      AS comentario
        FROM DetalleOrden d
        JOIN Producto p ON p.IdProducto = d.IdProducto
        WHERE d.IdOrden = :IdOrden
    ");
        $stmtDetalle->execute([':IdOrden' => $idOrden]);
        $orden['detalle'] = $stmtDetalle->fetchAll(PDO::FETCH_ASSOC);

        return $orden;
    }

    public static function cambiarEstado(int $idOrden, string $estado): array
    {
        $conexion = Conexion::conectar();

        $stmt = $conexion->prepare(
            "UPDATE Orden SET Estado = :Estado WHERE IdOrden = :Id"
        );
        $stmt->execute([':Estado' => $estado, ':Id' => $idOrden]);

        return ['success' => true, 'rows' => $stmt->rowCount()];
    }

    public static function comanda(int $idOrden, ?PDO $conexion = null): array
    {
        $conexion ??= Conexion::conectar();

        $stmt = $conexion->prepare("
        SELECT
            o.IdOrden,
            o.Cliente,
            o.Mesa,
            o.Nota            AS notaGeneral,
            o.FechaPedido,
            p.Producto        AS producto,
            d.Cantidad,
            d.PrecioUnitario,
            d.Comentario
        FROM Orden o
        INNER JOIN DetalleOrden d ON d.IdOrden = o.IdOrden
        INNER JOIN Producto p     ON p.IdProducto = d.IdProducto
        WHERE o.IdOrden = :IdOrden
        ORDER BY d.IdDetalleOrden ASC
    ");

        $stmt->execute([':IdOrden' => $idOrden]);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($filas)) {
            return ['success' => false, 'error' => 'Orden no encontrada.'];
        }

        $encabezado = [
            'IdOrden'     => $filas[0]['IdOrden'],
            'Mesa'        => $filas[0]['Mesa'],
            'Cliente'     => $filas[0]['Cliente'],
            'notaGeneral' => $filas[0]['notaGeneral'],
            'Fecha'       => $filas[0]['FechaPedido'],
        ];

        $items = [];
        foreach ($filas as $fila) {
            $items[] = [
                'Producto'    => $fila['producto'],
                'Cantidad'    => (int) $fila['Cantidad'],
                'PrecioUnitario' => $fila['PrecioUnitario'] ?? 0.00, // Asegura que siempre haya un precio
                'Comentario'  => $fila['Comentario']
            ];
        }

        return [
            'success' => true,
            'data'    => [
                'encabezado' => $encabezado,
                'detalle'    => $items
            ]
        ];
    }
    public static function eliminar(int $idOrden): array
    {
        $conexion = Conexion::conectar();

        try {
            $conexion->beginTransaction();

            // Eliminar detalle primero por integridad referencial
            $conexion->prepare("DELETE FROM DetalleOrden WHERE IdOrden = :id")
                ->execute([':id' => $idOrden]);

            // Luego eliminar la orden
            $stmt = $conexion->prepare("DELETE FROM Orden WHERE IdOrden = :id");
            $stmt->execute([':id' => $idOrden]);

            $conexion->commit();
            return ['success' => true, 'rows' => $stmt->rowCount()];
        } catch (Exception $e) {
            $conexion->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
