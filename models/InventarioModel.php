<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Inventario (POS_SMARTVENTA).
 *
 * El stock vive en Producto.Stock (siempre en UNIDAD BASE). Aquí solo se consulta
 * y se hacen ajustes por conteo físico; las entradas y salidas normales las
 * mueven los módulos de compras y ventas (todas quedan en MovimientoInventario).
 */
class InventarioModel
{
    /** Días de anticipación para marcar un producto "por vencer". */
    private const DIAS_VENCER = 30;

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Cantidad de caracteres UTF-8 (no depende de mbstring). */
    public static function largo(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    /* =====================================================================
     *  CONSULTAS
     * ===================================================================== */

    public static function categorias(): array
    {
        return self::pdo()->query(
            'SELECT IdCategoria, Descripcion FROM Categoria WHERE Estado = 1 ORDER BY Descripcion'
        )->fetchAll();
    }

    public static function resumen(): array
    {
        $dias = self::DIAS_VENCER;
        return self::pdo()->query(
            "SELECT COUNT(*)                                        AS Productos,
                    COALESCE(SUM(Stock * PrecioCompra), 0)          AS ValorCosto,
                    COALESCE(SUM(Stock * PrecioVenta), 0)           AS ValorVenta,
                    COALESCE(SUM(Stock <= 0), 0)                    AS Agotados,
                    COALESCE(SUM(Stock > 0 AND Stock <= StockMinimo), 0) AS BajoMinimo,
                    COALESCE(SUM(Stock > 0 AND FechaVencimiento IS NOT NULL
                                 AND FechaVencimiento <= DATE_ADD(CURDATE(), INTERVAL $dias DAY)), 0) AS PorVencer
               FROM Producto WHERE Estado = 1 AND EsServicio = 0"
        )->fetch();
    }

    /**
     * $f: buscar, idCategoria, estado ('' | Agotado | Bajo | Vencimiento | Disponible)
     * Cada fila trae además "Presentaciones": cajas completas + unidades sueltas.
     */
    public static function listar(array $f, int $limite = 1000): array
    {
        $dias   = self::DIAS_VENCER;
        $where  = ['p.Estado = 1', 'p.EsServicio = 0'];
        $params = [];

        if (($f['buscar'] ?? '') !== '') {
            $where[]       = '(p.Codigo LIKE :b1 OR p.Nombre LIKE :b2
                               OR EXISTS (SELECT 1 FROM ProductoPresentacion pp
                                           WHERE pp.IdProducto = p.IdProducto AND pp.Codigo LIKE :b3))';
            $like          = '%' . addcslashes($f['buscar'], '%_\\') . '%';
            $params[':b1'] = $like;
            $params[':b2'] = $like;
            $params[':b3'] = $like;
        }
        if (!empty($f['idCategoria'])) {
            $where[]       = 'p.IdCategoria = :cat';
            $params[':cat'] = (int) $f['idCategoria'];
        }
        switch ($f['estado'] ?? '') {
            case 'Agotado':
                $where[] = 'p.Stock <= 0';
                break;
            case 'Bajo':
                $where[] = 'p.Stock > 0 AND p.Stock <= p.StockMinimo';
                break;
            case 'Vencimiento':
                $where[] = "p.Stock > 0 AND p.FechaVencimiento IS NOT NULL
                            AND p.FechaVencimiento <= DATE_ADD(CURDATE(), INTERVAL $dias DAY)";
                break;
            case 'Disponible':
                $where[] = 'p.Stock > 0';
                break;
        }

        $sql = "SELECT p.IdProducto, p.Codigo, p.Nombre, c.Descripcion AS Categoria, u.Nombre AS Unidad,
                       p.Stock, p.StockMinimo, p.PrecioCompra, p.PrecioVenta,
                       ROUND(p.Stock * p.PrecioCompra, 2) AS ValorCosto,
                       ROUND(p.Stock * p.PrecioVenta, 2) AS ValorVenta,
                       p.FechaVencimiento,
                       p.Imagen,
                       CASE WHEN p.Stock <= 0 THEN 'Agotado'
                            WHEN p.Stock <= p.StockMinimo THEN 'Bajo'
                            ELSE 'Disponible' END AS EstadoStock,
                       CASE WHEN p.FechaVencimiento IS NULL THEN NULL
                            WHEN p.FechaVencimiento < CURDATE() THEN 'Vencido'
                            WHEN p.FechaVencimiento <= DATE_ADD(CURDATE(), INTERVAL $dias DAY) THEN 'PorVencer'
                            ELSE NULL END AS EstadoVencimiento
                  FROM Producto p
                  JOIN Categoria c ON c.IdCategoria = p.IdCategoria
                  JOIN Unidad u    ON u.IdUnidad    = p.IdUnidad
                 WHERE " . implode(' AND ', $where) . '
                 ORDER BY p.Nombre
                 LIMIT ' . max(1, min($limite, 20000));

        $pdo  = self::pdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        if (!$rows) {
            return [];
        }

        // Presentaciones (cajas) de los productos listados, en una sola consulta
        $ids = array_map(fn($r) => (int) $r['IdProducto'], $rows);
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st2 = $pdo->prepare(
            "SELECT IdProducto, Nombre, Factor FROM ProductoPresentacion
              WHERE Estado = 1 AND IdProducto IN ($in) ORDER BY Factor DESC"
        );
        $st2->execute($ids);
        $pres = [];
        foreach ($st2->fetchAll() as $p) {
            $pres[(int) $p['IdProducto']][] = $p;
        }

        foreach ($rows as &$r) {
            $stock = (float) $r['Stock'];
            $r['Presentaciones'] = [];
            foreach ($pres[(int) $r['IdProducto']] ?? [] as $p) {
                $factor = (float) $p['Factor'];
                $cajas  = (int) floor($stock / $factor + 1e-9);
                $r['Presentaciones'][] = [
                    'Nombre'  => $p['Nombre'],
                    'Factor'  => $factor,
                    'Cajas'   => $cajas,
                    'Sueltas' => round($stock - $cajas * $factor, 3),
                ];
            }
        }
        unset($r);
        return $rows;
    }

    /** Datos del negocio y del usuario para el encabezado de los reportes. */
    public static function encabezadoReporte(int $idUsuario): array
    {
        $pdo = self::pdo();
        $n   = $pdo->query('SELECT Nombre, RTN FROM Configuracion ORDER BY IdConfiguracion LIMIT 1')->fetch();
        $st  = $pdo->prepare('SELECT Usuario FROM Usuario WHERE IdUsuario = :id');
        $st->execute([':id' => $idUsuario]);
        return [
            'negocio' => (string) ($n['Nombre'] ?? 'Negocio'),
            'rtn'     => (string) ($n['RTN'] ?? ''),
            'usuario' => (string) ($st->fetchColumn() ?: ('#' . $idUsuario)),
        ];
    }

    /** Kardex de un producto (más reciente primero). $desde/$hasta: Y-m-d o ''. */
    public static function kardex(int $idProducto, string $desde, string $hasta): ?array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            'SELECT p.IdProducto, p.Codigo, p.Nombre, p.Stock, u.Nombre AS Unidad
               FROM Producto p JOIN Unidad u ON u.IdUnidad = p.IdUnidad
              WHERE p.IdProducto = :id'
        );
        $stmt->execute([':id' => $idProducto]);
        $producto = $stmt->fetch();
        if (!$producto) {
            return null;
        }

        $where  = ['m.IdProducto = :id'];
        $params = [':id' => $idProducto];
        if ($desde !== '') {
            $where[]          = 'm.date_create >= :desde';
            $params[':desde'] = $desde . ' 00:00:00';
        }
        if ($hasta !== '') {
            $where[]          = 'm.date_create <= :hasta';
            $params[':hasta'] = $hasta . ' 23:59:59';
        }

        $stmt = $pdo->prepare(
            "SELECT m.IdMovimientoInventario, m.date_create AS Fecha, m.TipoMovimiento,
                    m.Cantidad, m.StockResultante, m.Observacion, us.Usuario,
                    CASE m.TipoMovimiento
                        WHEN 'Venta'           THEN CONCAT('Factura ', f.NoFactura)
                        WHEN 'AnulacionVenta'  THEN CONCAT('Anula factura ', f.NoFactura)
                        WHEN 'Compra'          THEN CONCAT('Compra #', m.IdReferencia,
                                                      IF(co.NoDocumento IS NULL, '', CONCAT(' (', co.NoDocumento, ')')))
                        WHEN 'AnulacionCompra' THEN CONCAT('Anula compra #', m.IdReferencia)
                        ELSE NULL
                    END AS Referencia
               FROM MovimientoInventario m
               JOIN Usuario us ON us.IdUsuario = m.user_create
          LEFT JOIN Factura f  ON m.TipoMovimiento IN ('Venta', 'AnulacionVenta') AND f.IdFactura = m.IdReferencia
          LEFT JOIN Compra co  ON m.TipoMovimiento IN ('Compra', 'AnulacionCompra') AND co.IdCompra = m.IdReferencia
              WHERE " . implode(' AND ', $where) . '
              ORDER BY m.IdMovimientoInventario DESC
              LIMIT 300'
        );
        $stmt->execute($params);

        return ['producto' => $producto, 'movimientos' => $stmt->fetchAll()];
    }

    /* =====================================================================
     *  AJUSTE POR CONTEO FÍSICO
     *  Fija el stock en lo contado y deja el movimiento 'Ajuste' en el kardex.
     * ===================================================================== */
    public static function ajustar(int $idProducto, float $contado, string $motivo, int $idUsuario): array
    {
        $pdo = self::pdo();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT Nombre, Stock FROM Producto WHERE IdProducto = :id AND Estado = 1 FOR UPDATE');
            $stmt->execute([':id' => $idProducto]);
            $p = $stmt->fetch();
            if (!$p) {
                throw new InvalidArgumentException('El producto no existe o está inactivo.');
            }

            $anterior = (float) $p['Stock'];
            $contado  = round($contado, 3);
            $dif      = round($contado - $anterior, 3);
            if ($dif == 0.0) {
                throw new InvalidArgumentException('El stock contado es igual al stock actual; no hay nada que ajustar.');
            }

            $stmt = $pdo->prepare('UPDATE Producto SET Stock = :s, user_modify = :u WHERE IdProducto = :id');
            $stmt->execute([':s' => sprintf('%.3f', $contado), ':u' => $idUsuario, ':id' => $idProducto]);

            $stmt = $pdo->prepare(
                "INSERT INTO MovimientoInventario
                    (IdProducto, TipoMovimiento, Cantidad, StockResultante, IdReferencia, Observacion, user_create)
                 VALUES (:id, 'Ajuste', :c, :s, NULL, :obs, :u)"
            );
            $stmt->execute([
                ':id'  => $idProducto,
                ':c'   => sprintf('%.3f', $dif),
                ':s'   => sprintf('%.3f', $contado),
                ':obs' => $motivo,
                ':u'   => $idUsuario,
            ]);

            $pdo->commit();
            return ['StockAnterior' => $anterior, 'StockNuevo' => $contado, 'Diferencia' => $dif];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
