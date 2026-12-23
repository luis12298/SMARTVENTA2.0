<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/VentaModel.php';

/**
 * Modelo de Facturas emitidas (POS_SMARTVENTA).
 *
 * Consulta el historial y anula. La anulación vive en sp_venta_anular
 * (devuelve el stock, anula el movimiento de caja o el crédito, deja el kardex
 * y registra usuario, fecha y motivo); aquí solo se llama a VentaModel::anular.
 */
class FacturaModel
{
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
     *  FILTROS
     * ===================================================================== */

    /**
     * Arma el WHERE común. $f: desde, hasta (Y-m-d), buscar, tipo ('' | Contado | Credito),
     * estado ('' | Emitida | Anulada). El resumen ignora el estado para mostrar ambos totales.
     */
    private static function where(array $f, bool $conEstado): array
    {
        $w = ['f.Fecha >= :desde', 'f.Fecha < :hasta + INTERVAL 1 DAY'];
        $p = [':desde' => $f['desde'], ':hasta' => $f['hasta']];

        if ($f['buscar'] !== '') {
            $like = '%' . addcslashes($f['buscar'], '%_\\') . '%';
            $w[] = '(f.NoFactura LIKE :b1 OR f.ClienteNombre LIKE :b2 OR f.ClienteIdentificacion LIKE :b3)';
            $p[':b1'] = $p[':b2'] = $p[':b3'] = $like;
        }
        if ($f['tipo'] !== '') {
            $w[] = 'v.TipoVenta = :tipo';
            $p[':tipo'] = $f['tipo'];
        }
        if ($conEstado && $f['estado'] !== '') {
            $w[] = 'f.Estado = :estado';
            $p[':estado'] = $f['estado'];
        }
        return [implode(' AND ', $w), $p];
    }

    /* =====================================================================
     *  CONSULTAS
     * ===================================================================== */

    /**
     * Facturas del rango (máx. $limite, las más recientes primero).
     * Agrega PuedeAnular / MotivoNoAnular para avisar en pantalla; la regla real la aplica la base.
     */
    public static function listar(array $f, int $limite = 500): array
    {
        [$w, $p] = self::where($f, true);
        $stmt = self::pdo()->prepare(
            "SELECT f.IdFactura, f.NoFactura, f.Fecha, f.Estado, f.ClienteNombre, f.ClienteIdentificacion,
                    f.Subtotal, f.Impuesto, f.Total, f.reason_delete,
                    v.TipoVenta, mp.Nombre AS MetodoPago, u.Usuario AS Cajero,
                    ca.Estado AS EstadoCaja,
                    cr.Estado AS EstadoCredito, cr.Saldo AS SaldoCredito,
                    (SELECT COUNT(*) FROM AbonoCredito ab
                      WHERE ab.IdCredito = cr.IdCredito AND ab.Estado = 'Aplicado') AS Abonos,
                    (SELECT COUNT(*) FROM NotaCredito nc
                      WHERE nc.IdFactura = f.IdFactura AND nc.Estado = 'Emitida') AS Notas
             FROM Factura f
             JOIN Venta      v  ON v.IdFactura     = f.IdFactura
             JOIN MetodoPago mp ON mp.IdMetodoPago = v.IdMetodoPago
             JOIN Usuario    u  ON u.IdUsuario     = f.user_create
             JOIN Caja       ca ON ca.IdCaja       = v.IdCaja
             LEFT JOIN Credito cr ON cr.IdFactura  = f.IdFactura
             WHERE $w
             ORDER BY f.Fecha DESC, f.IdFactura DESC
             LIMIT " . max(1, $limite)
        );
        $stmt->execute($p);
        $filas = $stmt->fetchAll();

        foreach ($filas as &$r) {
            [$r['PuedeAnular'], $r['MotivoNoAnular']] = self::evaluar($r);
        }
        return $filas;
    }

    /** @return array{0:bool,1:?string} */
    private static function evaluar(array $r): array
    {
        if ($r['Estado'] !== 'Emitida') {
            return [false, 'La factura ya está anulada.'];
        }
        if ($r['TipoVenta'] === 'Contado' && $r['EstadoCaja'] === 'Cerrada') {
            return [false, 'La caja de esta venta ya está cerrada.'];
        }
        if ((int) ($r['Notas'] ?? 0) > 0) {
            return [false, 'La factura tiene notas de crédito; no se puede anular.'];
        }
        if ((int) $r['Abonos'] > 0) {
            return [false, 'El crédito tiene abonos aplicados; anule primero los abonos.'];
        }
        return [true, null];
    }

    /** Totales del rango y filtros (sin importar el estado, para ver emitidas y anuladas). */
    public static function resumen(array $f): array
    {
        [$w, $p] = self::where($f, false);
        $stmt = self::pdo()->prepare(
            "SELECT
                COALESCE(SUM(f.Estado = 'Emitida'), 0)                                   AS Emitidas,
                COALESCE(SUM(CASE WHEN f.Estado = 'Emitida' THEN f.Total END), 0)        AS TotalEmitidas,
                COALESCE(SUM(CASE WHEN f.Estado = 'Emitida' AND v.TipoVenta = 'Contado' THEN f.Total END), 0) AS TotalContado,
                COALESCE(SUM(CASE WHEN f.Estado = 'Emitida' AND v.TipoVenta = 'Credito' THEN f.Total END), 0) AS TotalCredito,
                COALESCE(SUM(CASE WHEN f.Estado = 'Emitida' THEN f.Impuesto END), 0)     AS Impuesto,
                COALESCE(SUM(f.Estado = 'Anulada'), 0)                                   AS Anuladas,
                COALESCE(SUM(CASE WHEN f.Estado = 'Anulada' THEN f.Total END), 0)        AS TotalAnuladas
             FROM Factura f
             JOIN Venta v ON v.IdFactura = f.IdFactura
             WHERE $w"
        );
        $stmt->execute($p);
        return $stmt->fetch();
    }

    /**
     * Factura completa (negocio, cabecera, líneas) + datos de anulación y crédito.
     */
    public static function detalle(int $idFactura): ?array
    {
        $d = VentaModel::obtener($idFactura);
        if (!$d) {
            return null;
        }
        $pdo = self::pdo();

        $stmt = $pdo->prepare(
            'SELECT f.reason_delete AS Motivo, f.date_delete AS FechaAnulacion, ua.Usuario AS UsuarioAnulo,
                    v.IdCaja, ca.Estado AS EstadoCaja
             FROM Factura f
             JOIN Venta v  ON v.IdFactura = f.IdFactura
             JOIN Caja  ca ON ca.IdCaja   = v.IdCaja
             LEFT JOIN Usuario ua ON ua.IdUsuario = f.user_delete
             WHERE f.IdFactura = :id'
        );
        $stmt->execute([':id' => $idFactura]);
        $d['anulacion'] = $stmt->fetch() ?: null;

        $stmt = $pdo->prepare(
            "SELECT cr.IdCredito, cr.Estado, cr.MontoTotal, cr.Saldo, cr.FechaVencimiento,
                    (SELECT COUNT(*) FROM AbonoCredito ab
                      WHERE ab.IdCredito = cr.IdCredito AND ab.Estado = 'Aplicado') AS Abonos
             FROM Credito cr WHERE cr.IdFactura = :id"
        );
        $stmt->execute([':id' => $idFactura]);
        $d['credito'] = $stmt->fetch() ?: null;

        $f  = $d['factura'];
        $fila = [
            'Estado'      => $f['Estado'],
            'TipoVenta'   => $f['TipoVenta'],
            'EstadoCaja'  => $d['anulacion']['EstadoCaja'] ?? null,
            'Abonos'      => $d['credito']['Abonos'] ?? 0,
            'Notas'       => (int) $pdo->query("SELECT COUNT(*) FROM NotaCredito WHERE IdFactura = " . (int) $idFactura . " AND Estado = 'Emitida'")->fetchColumn(),
        ];
        [$d['puedeAnular'], $d['motivoNoAnular']] = self::evaluar($fila);
        return $d;
    }

    /* =====================================================================
     *  ESCRITURA
     * ===================================================================== */

    /** @return array{IdFactura:int,NoFactura:string} */
    public static function anular(int $idFactura, string $motivo, int $idUsuario): array
    {
        return VentaModel::anular($idFactura, $motivo, $idUsuario);
    }
}
