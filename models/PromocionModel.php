<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/ProductoModel.php';

/**
 * Promociones de paquete: "llevando Cantidad unidades se pagan PrecioNuevo en total".
 * Ej.: jabón a L 10 → Cantidad 3, PrecioNuevo 20 ; confite a L 1 → Cantidad 5, PrecioNuevo 3.
 * El cobro las aplica en sp_venta_agregar_item (la base decide, no el navegador).
 */
class PromocionModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    public static function listar(): array
    {
        return self::pdo()->query(
            "SELECT pr.IdPromocion, pr.IdProducto, pr.IdPresentacion, pr.Cantidad, pr.PrecioAnterior, pr.PrecioNuevo,
                    pr.FechaInicio, pr.FechaFin, pr.Estado, p.Codigo,
                    CONCAT(p.Nombre, IF(pp.IdPresentacion IS NULL, '', CONCAT(' - ', pp.Nombre))) AS Producto,
                    CASE WHEN pr.Estado = 0 THEN 'Inactiva'
                         WHEN pr.FechaInicio IS NOT NULL AND pr.FechaInicio > CURDATE() THEN 'Programada'
                         WHEN pr.FechaFin IS NOT NULL AND pr.FechaFin < CURDATE() THEN 'Vencida'
                         ELSE 'Vigente' END AS Situacion
               FROM Promocion pr
               JOIN Producto p ON p.IdProducto = pr.IdProducto
               LEFT JOIN ProductoPresentacion pp ON pp.IdPresentacion = pr.IdPresentacion
              WHERE pr.date_delete IS NULL
              ORDER BY pr.Estado DESC, p.Nombre, pr.IdPromocion DESC"
        )->fetchAll();
    }

    /** Lo que se puede poner en promoción: unidad base y presentaciones, con su precio actual. */
    public static function productos(): array
    {
        $out = [];
        foreach (ProductoModel::ventas_productos() as $r) {
            $out[] = [
                'IdProducto' => (int) $r['IdProducto'],
                'IdPresentacion' => $r['IdPresentacion'] === null ? null : (int) $r['IdPresentacion'],
                'Codigo' => $r['code'],
                'Nombre' => $r['name'],
                'Precio' => $r['price']
            ];
        }
        return $out;
    }

    private static function fecha(?string $v, string $nombre): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            throw new InvalidArgumentException($nombre . ' no es una fecha válida.');
        }
        return $v;
    }

    /** Valida y devuelve los datos listos para guardar (el precio anterior se toma de la base). */
    private static function validar(array $d, ?int $idExcluir): array
    {
        $pdo = self::pdo();
        $idProd = (int) ($d['IdProducto'] ?? 0);
        $idPres = (int) ($d['IdPresentacion'] ?? 0);
        $idPres = $idPres > 0 ? $idPres : null;

        if ($idPres === null) {
            $st = $pdo->prepare('SELECT PrecioVenta FROM Producto WHERE IdProducto = :p AND Estado = 1');
            $st->execute([':p' => $idProd]);
        } else {
            $st = $pdo->prepare('SELECT PrecioVenta FROM ProductoPresentacion WHERE IdPresentacion = :pr AND IdProducto = :p AND Estado = 1');
            $st->execute([':pr' => $idPres, ':p' => $idProd]);
        }
        $precio = $st->fetchColumn();
        if ($precio === false) {
            throw new InvalidArgumentException('El producto o la presentación no existe o está dado de baja.');
        }
        $precio = (float) $precio;
        if ($precio <= 0) {
            throw new InvalidArgumentException('Ese producto no tiene precio de venta.');
        }

        $cant = trim((string) ($d['Cantidad'] ?? ''));
        if (!preg_match('/^\d{1,4}$/', $cant) || (int) $cant < 1) {
            throw new InvalidArgumentException('La cantidad del paquete debe ser un entero de 1 en adelante.');
        }
        $cant = (int) $cant;
        $nuevo = trim((string) ($d['PrecioNuevo'] ?? ''));
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $nuevo) || (float) $nuevo <= 0) {
            throw new InvalidArgumentException('El precio del paquete debe ser mayor a cero (máximo 2 decimales).');
        }
        $nuevo = (float) $nuevo;
        if ($nuevo >= round($cant * $precio, 2)) {
            throw new InvalidArgumentException(sprintf(
                'El paquete debe costar menos que comprar las %d unidades al precio normal (L %.2f).',
                $cant,
                $cant * $precio
            ));
        }

        $ini = self::fecha($d['FechaInicio'] ?? '', 'La fecha de inicio');
        $fin = self::fecha($d['FechaFin'] ?? '', 'La fecha de fin');
        if ($ini !== null && $fin !== null && $fin < $ini) {
            throw new InvalidArgumentException('La fecha de fin no puede ser anterior a la de inicio.');
        }
        $estado = (!isset($d['Estado']) || (string) $d['Estado'] !== '0') ? 1 : 0;

        return [
            'IdProducto' => $idProd,
            'IdPresentacion' => $idPres,
            'Cantidad' => $cant,
            'PrecioAnterior' => $precio,
            'PrecioNuevo' => $nuevo,
            'FechaInicio' => $ini,
            'FechaFin' => $fin,
            'Estado' => $estado
        ];
    }

    /** Dos promociones activas del mismo artículo no pueden coincidir en fechas (NULL = sin límite). */
    private static function sinTraslape(array $x, ?int $idExcluir): void
    {
        if ($x['Estado'] !== 1) {
            return;
        }
        $st = self::pdo()->prepare(
            'SELECT COUNT(*) FROM Promocion
              WHERE IdProducto = :p AND IdPresentacion <=> :pr AND Estado = 1 AND date_delete IS NULL
                AND IdPromocion <> :x
                AND (FechaFin IS NULL OR :i1 IS NULL OR FechaFin >= :i2)
                AND (FechaInicio IS NULL OR :f1 IS NULL OR FechaInicio <= :f2)'
        );
        $st->execute([
            ':p' => $x['IdProducto'],
            ':pr' => $x['IdPresentacion'],
            ':x' => $idExcluir ?? 0,
            ':i1' => $x['FechaInicio'],
            ':i2' => $x['FechaInicio'],
            ':f1' => $x['FechaFin'],
            ':f2' => $x['FechaFin']
        ]);
        if ((int) $st->fetchColumn() > 0) {
            throw new InvalidArgumentException('Ya hay otra promoción activa para ese producto en esas fechas. Desactívela o cambie las fechas.');
        }
    }

    public static function crear(array $d, int $idUsuario): int
    {
        $x = self::validar($d, null);
        self::sinTraslape($x, null);
        $pdo = self::pdo();
        $pdo->prepare(
            'INSERT INTO Promocion (IdProducto, IdPresentacion, Cantidad, PrecioAnterior, PrecioNuevo, FechaInicio, FechaFin, Estado, user_create)
             VALUES (:p, :pr, :c, :pa, :pn, :fi, :ff, :e, :u)'
        )->execute([
            ':p' => $x['IdProducto'],
            ':pr' => $x['IdPresentacion'],
            ':c' => $x['Cantidad'],
            ':pa' => $x['PrecioAnterior'],
            ':pn' => $x['PrecioNuevo'],
            ':fi' => $x['FechaInicio'],
            ':ff' => $x['FechaFin'],
            ':e' => $x['Estado'],
            ':u' => $idUsuario
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $d, int $idUsuario): void
    {
        self::existe($id);
        $x = self::validar($d, $id);
        self::sinTraslape($x, $id);
        self::pdo()->prepare(
            'UPDATE Promocion SET IdProducto = :p, IdPresentacion = :pr, Cantidad = :c, PrecioAnterior = :pa, PrecioNuevo = :pn,
                    FechaInicio = :fi, FechaFin = :ff, Estado = :e, user_modify = :u
              WHERE IdPromocion = :id AND date_delete IS NULL'
        )->execute([
            ':p' => $x['IdProducto'],
            ':pr' => $x['IdPresentacion'],
            ':c' => $x['Cantidad'],
            ':pa' => $x['PrecioAnterior'],
            ':pn' => $x['PrecioNuevo'],
            ':fi' => $x['FechaInicio'],
            ':ff' => $x['FechaFin'],
            ':e' => $x['Estado'],
            ':u' => $idUsuario,
            ':id' => $id
        ]);
    }

    private static function existe(int $id): array
    {
        $st = self::pdo()->prepare('SELECT * FROM Promocion WHERE IdPromocion = :id AND date_delete IS NULL');
        $st->execute([':id' => $id]);
        $r = $st->fetch();
        if (!$r) {
            throw new InvalidArgumentException('La promoción no existe.');
        }
        return $r;
    }

    public static function cambiarEstado(int $id, bool $activa, int $idUsuario): void
    {
        $r = self::existe($id);
        if ($activa) {
            self::sinTraslape([
                'Estado' => 1,
                'IdProducto' => (int) $r['IdProducto'],
                'IdPresentacion' => $r['IdPresentacion'] === null ? null : (int) $r['IdPresentacion'],
                'FechaInicio' => $r['FechaInicio'],
                'FechaFin' => $r['FechaFin']
            ], $id);
        }
        self::pdo()->prepare('UPDATE Promocion SET Estado = :e, user_modify = :u WHERE IdPromocion = :id')
            ->execute([':e' => $activa ? 1 : 0, ':u' => $idUsuario, ':id' => $id]);
    }

    /** Baja lógica: deja de verse y de aplicarse; las facturas ya hechas no cambian. */
    public static function eliminar(int $id, int $idUsuario): void
    {
        self::existe($id);
        self::pdo()->prepare('UPDATE Promocion SET Estado = 0, user_delete = :u, date_delete = NOW() WHERE IdPromocion = :id')
            ->execute([':u' => $idUsuario, ':id' => $id]);
    }
}
