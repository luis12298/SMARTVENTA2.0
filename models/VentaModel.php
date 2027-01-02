<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Venta (POS_SMARTVENTA).
 *
 * La lógica crítica vive en los procedimientos de ventas_procedimientos.sql
 * (precio e ISV desde la base, baja de stock, kardex, caja y crédito).
 * Este modelo solo los llama dentro de UNA transacción: o se guarda todo
 * o no se guarda nada.
 */
class VentaModel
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
     *  DATOS PARA ARMAR LA PANTALLA
     * ===================================================================== */
    public static function inicio(): array
    {
        $pdo = self::pdo();
        $isv = $pdo->query('SELECT PorcentajeISV FROM Configuracion ORDER BY IdConfiguracion LIMIT 1')->fetchColumn();
        $metodos = $pdo->query(
            'SELECT IdMetodoPago, Nombre FROM MetodoPago WHERE Estado = 1 ORDER BY IdMetodoPago'
        )->fetchAll();

        return [
            'porcentajeISV' => (float) ($isv === false ? 0 : $isv),
            'metodosPago'   => $metodos,
        ];
    }

    /* =====================================================================
     *  COBRAR
     *  $d: idCliente(?int), clienteNombre(?string), idMetodoPago, tipoVenta,
     *      montoRecibido, fechaVencimiento(?string), items[{idProducto, idPresentacion?, cantidad}]
     * ===================================================================== */
    public static function cobrar(array $d, int $idCaja, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($d, $idCaja, $idUsuario) {
            $fac = self::llamar($pdo, 'CALL sp_venta_iniciar(?, ?, ?, ?, ?)', [
                $d['idCliente'],
                $d['clienteNombre'],
                $idCaja,
                $idUsuario,
                $d['usarMayorista'] ?? 0,
            ]);
            $idFactura = (int) $fac['IdFactura'];

            foreach ($d['items'] as $it) {
                self::llamar($pdo, 'CALL sp_venta_agregar_item(?, ?, ?, ?, ?)', [
                    $idFactura,
                    $it['idProducto'],
                    $it['idPresentacion'],
                    $it['cantidad'],
                    $idUsuario,
                ]);
            }

            // Pago mixto: las partes se guardan aquí (misma transacción) y sp_venta_finalizar las valida
            if (!empty($d['pagos'])) {
                $esMixto = $pdo->prepare('SELECT COUNT(*) FROM MetodoPago WHERE IdMetodoPago = ? AND Nombre = \'Mixto\'');
                $esMixto->execute([$d['idMetodoPago']]);
                if ((int) $esMixto->fetchColumn() !== 1) {
                    throw new InvalidArgumentException('Las formas de pago no corresponden al método Mixto.');
                }
                $ins = $pdo->prepare('INSERT INTO VentaPago (IdFactura, IdMetodoPago, Monto, user_create) VALUES (?, ?, ?, ?)');
                foreach ($d['pagos'] as $pg) {
                    $ins->execute([$idFactura, $pg['idMetodoPago'], $pg['monto'], $idUsuario]);
                }
            }

            $venta = self::llamar($pdo, 'CALL sp_venta_finalizar(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $idFactura,
                $idCaja,
                $d['idMetodoPago'],
                $d['tipoVenta'],
                $d['montoRecibido'],
                $d['fechaVencimiento'],
                $idUsuario,
                $d['descTipo'] ?? null,
                $d['descValor'] ?? null,
            ]);

            // Venta que viene de una cotización: queda Facturada y ligada a esta factura (misma transacción)
            if (!empty($d['idCotizacion'])) {
                require_once __DIR__ . '/CotizacionModel.php';
                CotizacionModel::facturarEn($pdo, (int) $d['idCotizacion'], $idFactura, $idUsuario);
            }
            return $venta;
        });
    }

    public static function anular(int $idFactura, string $motivo, int $idUsuario): array
    {
        return self::transaccional(function (PDO $pdo) use ($idFactura, $motivo, $idUsuario) {
            return self::llamar($pdo, 'CALL sp_venta_anular(?, ?, ?)', [$idFactura, $motivo, $idUsuario]);
        });
    }

    /* =====================================================================
     *  FACTURA COMPLETA (para imprimir el ticket)
     * ===================================================================== */
    public static function obtener(int $idFactura): ?array
    {
        $pdo = self::pdo();

        $stmt = $pdo->prepare(
            'SELECT f.IdFactura, f.NoFactura, f.Fecha, f.Estado, f.ClienteIdentificacion, f.ClienteNombre,
                    f.Subtotal, f.Descuento, f.Impuesto, f.Total,
                    v.TipoVenta, v.MontoRecibido, v.Cambio,
                    mp.Nombre AS MetodoPago, u.Usuario AS Cajero
             FROM Factura f
             JOIN Venta      v  ON v.IdFactura     = f.IdFactura
             JOIN MetodoPago mp ON mp.IdMetodoPago = v.IdMetodoPago
             JOIN Usuario    u  ON u.IdUsuario     = v.user_create
             WHERE f.IdFactura = :id'
        );
        $stmt->execute([':id' => $idFactura]);
        $factura = $stmt->fetch();
        if (!$factura) {
            return null;
        }

        $stmt = $pdo->prepare(
            'SELECT d.Cantidad, d.Factor, d.CantidadBase, d.PrecioUnitario, d.Descuento, d.Impuesto, d.Subtotal,
                    p.Codigo, p.Nombre AS Producto, pp.Nombre AS Presentacion
             FROM DetalleFactura d
             JOIN Producto p ON p.IdProducto = d.IdProducto
             LEFT JOIN ProductoPresentacion pp ON pp.IdPresentacion = d.IdPresentacion
             WHERE d.IdFactura = :id
             ORDER BY d.IdDetalleFactura'
        );
        $stmt->execute([':id' => $idFactura]);

        $negocio = $pdo->query(
            'SELECT Nombre, Telefono, Direccion, Correo, RTN, CAI, PrefijoFactura,
                    RangoInicial, RangoFinal, FechaLimiteEmision
             FROM Configuracion ORDER BY IdConfiguracion LIMIT 1'
        )->fetch();

        // Pago mixto: las formas de pago usadas (lo aplicado a la venta, sin el cambio)
        $pagos = [];
        if (($factura['MetodoPago'] ?? '') === 'Mixto') {
            $q = $pdo->prepare(
                'SELECT mp.Nombre AS Metodo, vp.Monto
                 FROM VentaPago vp JOIN MetodoPago mp ON mp.IdMetodoPago = vp.IdMetodoPago
                 WHERE vp.IdFactura = :id ORDER BY vp.IdVentaPago'
            );
            $q->execute([':id' => $idFactura]);
            $pagos = $q->fetchAll();
        }

        return ['negocio' => $negocio ?: null, 'factura' => $factura, 'detalle' => $stmt->fetchAll(), 'pagos' => $pagos];
    }

    /* =====================================================================
     *  INTERNOS
     * ===================================================================== */

    /** Ejecuta un CALL. Todos los procedimientos terminan con un SELECT de resultado. */
    private static function llamar(PDO $pdo, string $sql, array $params): ?array
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: null;
        $stmt->closeCursor();
        return $row;
    }

    private const REINTENTOS = 3;

    /**
     * Ejecuta $fn dentro de UNA transacción (todo o nada).
     *  - Reglas de negocio de los procedimientos (SQLSTATE 45000: stock insuficiente,
     *    caja cerrada, etc.) salen como mensaje para el usuario.
     *  - Interbloqueo (1213) o espera de bloqueo agotada (1205): se reintenta, es seguro
     *    porque nada se guardó. Cualquier otro error sigue como error interno.
     */
    private static function transaccional(callable $fn): array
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
                        throw new InvalidArgumentException((string) ($e->errorInfo[2] ?? 'No se pudo completar la venta.'));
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
