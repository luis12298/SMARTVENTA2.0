<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de la Caja activa: movimientos de dinero (ingresos y gastos manuales).
 *
 * Saldo = Apertura + todas las entradas activas - todas las salidas activas (todas las formas de pago).
 * Efectivo = lo que debe haber físicamente: solo cuenta lo cobrado en efectivo (fn_caja_efectivo).
 * Los procedimientos de caja_procedimientos.sql hacen el trabajo;
 * este modelo los llama dentro de UNA transacción.
 */
class CajaModel
{
    private const REINTENTOS = 3;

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

    /** Caja abierta del usuario (la base garantiza máximo una por usuario). */
    public static function cajaActiva(int $idUsuario): ?int
    {
        $stmt = self::pdo()->prepare("SELECT IdCaja FROM Caja WHERE IdUsuario = :u AND Estado = 'Abierta' LIMIT 1");
        $stmt->execute([':u' => $idUsuario]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Turnos activos (para el modal de apertura). */
    public static function turnos(): array
    {
        return self::pdo()->query(
            'SELECT IdTurno, Nombre, HoraInicio, HoraFin FROM Turno WHERE Estado = 1 ORDER BY IdTurno'
        )->fetchAll();
    }

    /**
     * Turno que corresponde a la hora actual según HoraInicio/HoraFin (admite turnos que cruzan
     * la medianoche). Si ninguno tiene horario, sugiere el primero.
     */
    public static function turnoSugerido(array $turnos, ?string $ahora = null): ?int
    {
        $ahora = $ahora ?? date('H:i:s');
        foreach ($turnos as $t) {
            if ($t['HoraInicio'] === null || $t['HoraFin'] === null) {
                continue;
            }
            $ini = $t['HoraInicio'];
            $fin = $t['HoraFin'];
            $dentro = $ini <= $fin ? ($ahora >= $ini && $ahora < $fin) : ($ahora >= $ini || $ahora < $fin);
            if ($dentro) {
                return (int) $t['IdTurno'];
            }
        }
        return $turnos ? (int) $turnos[0]['IdTurno'] : null;
    }

    public static function resumen(int $idCaja): ?array
    {
        $stmt = self::pdo()->prepare(
            "SELECT c.IdCaja, c.Estado, c.Apertura, c.FechaApertura, c.Cierre, c.FechaCierre,
                    u.Usuario AS Cajero, t.Nombre AS Turno,
                    COALESCE(SUM(CASE WHEN m.Origen = 'Venta'  AND m.TipoMovimiento = 'Entrada' THEN m.Monto END), 0) AS Ventas,
                    COALESCE(SUM(CASE WHEN m.Origen = 'Abono'  AND m.TipoMovimiento = 'Entrada' THEN m.Monto END), 0) AS Abonos,
                    COALESCE(SUM(CASE WHEN m.Origen = 'Manual' AND m.TipoMovimiento = 'Entrada' THEN m.Monto END), 0) AS Ingresos,
                    COALESCE(SUM(CASE WHEN m.Origen = 'Compra' AND m.TipoMovimiento = 'Salida'  THEN m.Monto END), 0) AS Compras,
                    COALESCE(SUM(CASE WHEN m.Origen = 'Manual' AND m.TipoMovimiento = 'Salida'  THEN m.Monto END), 0) AS Gastos,
                    COALESCE(SUM(CASE WHEN m.Origen = 'Devolucion' AND mn.Nombre = 'Efectivo' THEN m.Monto END), 0) AS Devoluciones,
                    COALESCE(SUM(CASE WHEN m.Origen = 'PagoProveedor' AND mq.Nombre = 'Efectivo' THEN m.Monto END), 0) AS PagosProveedor,
                    c.Apertura + COALESCE(SUM(IF(m.TipoMovimiento = 'Entrada', m.Monto, -m.Monto)), 0) AS Saldo,
                    fn_caja_efectivo(c.IdCaja) AS Efectivo
             FROM Caja c
             JOIN Usuario u ON u.IdUsuario = c.IdUsuario
             JOIN Turno   t ON t.IdTurno   = c.IdTurno
             LEFT JOIN CajaMovimientos m ON m.IdCaja = c.IdCaja AND m.Estado = 'Activo'
             LEFT JOIN NotaCredito  nc ON m.Origen = 'Devolucion' AND nc.IdNotaCredito = m.IdReferencia
             LEFT JOIN MetodoPago   mn ON mn.IdMetodoPago = nc.IdMetodoPago
             LEFT JOIN PagoProveedor pg ON m.Origen = 'PagoProveedor' AND pg.IdPago = m.IdReferencia
             LEFT JOIN MetodoPago   mq ON mq.IdMetodoPago = pg.IdMetodoPago
             WHERE c.IdCaja = :id
             GROUP BY c.IdCaja, c.Estado, c.Apertura, c.FechaApertura, c.Cierre, c.FechaCierre, u.Usuario, t.Nombre"
        );
        $stmt->execute([':id' => $idCaja]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Movimientos de la caja, los más recientes primero.
     * $f: tipo ('' | Entrada | Salida), origen ('' | Manual | Venta | Compra | Abono), estado ('' | Activo | Anulado)
     */
    public static function movimientos(int $idCaja, array $f, int $limite = 500): array
    {
        $w = ['m.IdCaja = :caja'];
        $p = [':caja' => $idCaja];
        foreach (['tipo' => 'TipoMovimiento', 'origen' => 'Origen', 'estado' => 'Estado'] as $k => $col) {
            if ($f[$k] !== '') {
                $w[] = "m.$col = :$k";
                $p[":$k"] = $f[$k];
            }
        }
        $stmt = self::pdo()->prepare(
            'SELECT m.IdMovimiento, m.TipoMovimiento, m.Origen, m.Detalle, m.Monto, m.Estado,
                    m.date_create AS Fecha, u.Usuario, m.reason_delete, m.date_delete
             FROM CajaMovimientos m
             JOIN Usuario u ON u.IdUsuario = m.user_create
             WHERE ' . implode(' AND ', $w) . '
             ORDER BY m.date_create DESC, m.IdMovimiento DESC
             LIMIT ' . max(1, $limite)
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }


    /** Ventas y abonos cobrados, por forma de pago (solo movimientos activos). */
    public static function desglose(int $idCaja): array
    {
        $stmt = self::pdo()->prepare(
            "SELECT Origen, Metodo, SUM(Monto) AS Total, COUNT(*) AS Cantidad
             FROM (
                 -- Todo lo que se cobró/pagó en UNA sola forma (las ventas mixtas se separan abajo)
                 SELECT m.Origen, COALESCE(mp.Nombre, '—') AS Metodo, m.Monto AS Monto
                 FROM CajaMovimientos m
                 LEFT JOIN Venta        v  ON m.Origen = 'Venta' AND v.IdVenta        = m.IdReferencia
                 LEFT JOIN AbonoCredito a  ON m.Origen = 'Abono' AND a.IdAbonoCredito = m.IdReferencia
                 LEFT JOIN NotaCredito  nc ON m.Origen = 'Devolucion' AND nc.IdNotaCredito = m.IdReferencia
                 LEFT JOIN PagoProveedor pg ON m.Origen = 'PagoProveedor' AND pg.IdPago = m.IdReferencia
                 LEFT JOIN MetodoPago   mp ON mp.IdMetodoPago = COALESCE(v.IdMetodoPago, a.IdMetodoPago, nc.IdMetodoPago, pg.IdMetodoPago)
                 WHERE m.IdCaja = :id1 AND m.Estado = 'Activo' AND m.Origen IN ('Venta', 'Abono', 'Devolucion', 'PagoProveedor')
                   AND NOT (m.Origen = 'Venta' AND mp.Nombre = 'Mixto')
                 UNION ALL
                 -- Ventas pagadas en varias formas: cada parte cuenta en su forma de pago
                 SELECT 'Venta', mx.Nombre, vp.Monto
                 FROM CajaMovimientos m
                 JOIN Venta     v  ON m.Origen = 'Venta' AND v.IdVenta = m.IdReferencia
                 JOIN VentaPago vp ON vp.IdVenta = v.IdVenta
                 JOIN MetodoPago mx ON mx.IdMetodoPago = vp.IdMetodoPago
                 WHERE m.IdCaja = :id2 AND m.Estado = 'Activo'
             ) t
             GROUP BY Origen, Metodo
             ORDER BY Origen, Metodo"
        );
        $stmt->execute([':id1' => $idCaja, ':id2' => $idCaja]);
        return $stmt->fetchAll();
    }

    /** Cajas cerradas del usuario, las más recientes primero (para reimprimir el reporte). */
    public static function historial(int $idUsuario, int $limite = 30): array
    {
        $stmt = self::pdo()->prepare(
            "SELECT c.IdCaja, c.FechaApertura, c.FechaCierre, c.Apertura, c.Cierre AS Contado,
                    fn_caja_efectivo(c.IdCaja) AS Esperado,
                    c.Cierre - fn_caja_efectivo(c.IdCaja) AS Diferencia,
                    t.Nombre AS Turno
             FROM Caja c
             JOIN Turno t ON t.IdTurno = c.IdTurno
             WHERE c.IdUsuario = :u AND c.Estado = 'Cerrada'
             ORDER BY c.FechaCierre DESC, c.IdCaja DESC
             LIMIT " . max(1, $limite)
        );
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll();
    }

    /**
     * Datos del reporte de cierre (arqueo) de una caja del usuario.
     * Sirve para la caja abierta (vista previa) y para las cerradas (reimpresión).
     */
    public static function reporte(int $idCaja, int $idUsuario): ?array
    {
        $caja = self::resumen($idCaja);
        if (!$caja) {
            return null;
        }
        $dueno = self::pdo()->prepare('SELECT 1 FROM Caja WHERE IdCaja = :id AND IdUsuario = :u');
        $dueno->execute([':id' => $idCaja, ':u' => $idUsuario]);
        if (!$dueno->fetchColumn()) {
            return null;
        }
        $negocio = self::pdo()->query(
            'SELECT Nombre, RTN, Direccion, Telefono FROM Configuracion ORDER BY IdConfiguracion LIMIT 1'
        )->fetch();

        return ['caja' => $caja, 'desglose' => self::desglose($idCaja), 'negocio' => $negocio ?: null];
    }

    /* =====================================================================
     *  ESCRITURA
     * ===================================================================== */

    /** @return array{IdMovimiento:int,TipoMovimiento:string,Monto:string,Saldo:string} */
    public static function registrar(int $idCaja, string $tipo, float $monto, string $detalle, int $idUsuario): array
    {
        return self::transaccional(fn(PDO $pdo) => self::llamar(
            $pdo,
            'CALL sp_caja_movimiento(?, ?, ?, ?, ?)',
            [$idCaja, $tipo, $monto, $detalle, $idUsuario]
        ));
    }

    /** @return array{IdMovimiento:int,Saldo:string} */
    public static function anular(int $idMovimiento, string $motivo, int $idUsuario): array
    {
        return self::transaccional(fn(PDO $pdo) => self::llamar(
            $pdo,
            'CALL sp_caja_anular_movimiento(?, ?, ?)',
            [$idMovimiento, $motivo, $idUsuario]
        ));
    }


    /** @return array{IdCaja:int,IdTurno:int,Apertura:string,FechaApertura:string} */
    public static function abrir(int $idUsuario, int $idTurno, float $apertura): array
    {
        return self::transaccional(fn(PDO $pdo) => self::llamar(
            $pdo,
            'CALL sp_caja_abrir(?, ?, ?)',
            [$idUsuario, $idTurno, $apertura]
        ));
    }

    /** @return array{IdCaja:int,Esperado:string,Contado:string,Diferencia:string} */
    public static function cerrar(int $idCaja, float $contado, int $idUsuario): array
    {
        return self::transaccional(fn(PDO $pdo) => self::llamar(
            $pdo,
            'CALL sp_caja_cerrar(?, ?, ?)',
            [$idCaja, $contado, $idUsuario]
        ));
    }

    /* =====================================================================
     *  INTERNOS
     * ===================================================================== */

    private static function llamar(PDO $pdo, string $sql, array $params): ?array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: null;
        $stmt->closeCursor();
        return $row;
    }

    /**
     * Una transacción (todo o nada). Reglas de negocio (SQLSTATE 45000) -> InvalidArgumentException;
     * deadlock (1213) o espera de bloqueo (1205) -> reintenta.
     */
    private static function transaccional(callable $fn): ?array
    {
        $pdo = self::pdo();
        for ($intento = 1;; $intento++) {
            try {
                $pdo->beginTransaction();
                $r = $fn($pdo);
                $pdo->commit();
                return $r;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e instanceof PDOException) {
                    if (($e->errorInfo[0] ?? '') === '45000') {
                        throw new InvalidArgumentException((string) ($e->errorInfo[2] ?? 'No se pudo completar la operación.'));
                    }
                    if (in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true) && $intento < self::REINTENTOS) {
                        usleep(random_int(50, 150) * 1000);
                        continue;
                    }
                }
                throw $e;
            }
        }
    }
}
