<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Bitácora del sistema. Los cambios en los datos los registran los triggers (ver bitacora.sql);
 * aquí se registran los ingresos/salidas del sistema y se consulta. Solo lectura desde la pantalla.
 */
class BitacoraModel
{
    private const POR_PAGINA = 50;

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /**
     * Anota un evento (ingreso, salida, intento fallido). Nunca interrumpe la operación:
     * si la bitácora no está instalada o falla, simplemente no anota.
     */
    public static function registrar(string $modulo, string $accion, string $resumen, ?int $idUsuario = null, ?string $usuario = null, $idRegistro = null): void
    {
        try {
            self::pdo()->prepare(
                'INSERT INTO Bitacora (IdUsuario, Usuario, Modulo, Accion, IdRegistro, Resumen, IP)
                 VALUES (:u, :n, :m, :a, :r, :s, :ip)'
            )->execute([
                ':u'  => $idUsuario,
                ':n'  => $usuario !== null ? substr($usuario, 0, 50) : null,
                ':m'  => $modulo,
                ':a'  => $accion,
                ':r'  => $idRegistro !== null ? (string) $idRegistro : null,
                ':s'  => substr($resumen, 0, 500),
                ':ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ]);
        } catch (Throwable $e) {
            error_log('[Bitacora] ' . $e->getMessage());
        }
    }

    /** Opciones de los filtros. */
    public static function filtros(): array
    {
        $pdo = self::pdo();
        return [
            'usuarios' => $pdo->query("SELECT DISTINCT COALESCE(IdUsuario, 0) AS IdUsuario,
                    IF(IdUsuario IS NULL, IF(Usuario IS NULL, 'Sistema', 'Intentos sin sesión'), Usuario) AS Usuario
               FROM Bitacora ORDER BY Usuario")->fetchAll(),
            'modulos'  => $pdo->query('SELECT DISTINCT Modulo FROM Bitacora ORDER BY Modulo')->fetchAll(PDO::FETCH_COLUMN),
            'acciones' => $pdo->query('SELECT DISTINCT Accion FROM Bitacora ORDER BY Accion')->fetchAll(PDO::FETCH_COLUMN),
        ];
    }

    /** Lista paginada. $f: desde, hasta (Y-m-d), usuario, modulo, accion, buscar, pagina. */
    public static function listar(array $f): array
    {
        $pdo = self::pdo();
        $w = ['Fecha >= :d', 'Fecha < :h + INTERVAL 1 DAY'];
        $p = [':d' => $f['desde'], ':h' => $f['hasta']];
        if ($f['usuario'] !== '') {
            if ((int) $f['usuario'] === 0) {
                $w[] = 'IdUsuario IS NULL';
            } else {
                $w[] = 'IdUsuario = :u';
                $p[':u'] = (int) $f['usuario'];
            }
        }
        if ($f['modulo'] !== '') {
            $w[] = 'Modulo = :m';
            $p[':m'] = $f['modulo'];
        }
        if ($f['accion'] !== '') {
            $w[] = 'Accion = :a';
            $p[':a'] = $f['accion'];
        }
        if ($f['buscar'] !== '') {
            $w[] = '(Resumen LIKE :b OR IdRegistro = :bx)';
            $p[':b']  = '%' . addcslashes($f['buscar'], '%_\\') . '%';
            $p[':bx'] = $f['buscar'];
        }
        $where = implode(' AND ', $w);

        $st = $pdo->prepare("SELECT COUNT(*) FROM Bitacora WHERE $where");
        $st->execute($p);
        $total = (int) $st->fetchColumn();

        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pag     = min(max(1, (int) $f['pagina']), $paginas);
        $off     = ($pag - 1) * self::POR_PAGINA;

        $st = $pdo->prepare(
            "SELECT IdBitacora, Fecha, COALESCE(Usuario, 'Sistema') AS Usuario, Modulo, Accion, IdRegistro, Resumen, IP,
                    (Cambios IS NOT NULL) AS TieneCambios
               FROM Bitacora WHERE $where
              ORDER BY IdBitacora DESC
              LIMIT " . self::POR_PAGINA . " OFFSET $off"
        );
        $st->execute($p);
        return ['filas' => $st->fetchAll(), 'total' => $total, 'pagina' => $pag, 'paginas' => $paginas, 'por_pagina' => self::POR_PAGINA];
    }

    /** Una fila con sus cambios (campo, antes, después). */
    public static function detalle(int $id): array
    {
        $st = self::pdo()->prepare("SELECT IdBitacora, Fecha, COALESCE(Usuario, 'Sistema') AS Usuario, Modulo, Accion, IdRegistro, Resumen, Cambios, IP FROM Bitacora WHERE IdBitacora = :i");
        $st->execute([':i' => $id]);
        $r = $st->fetch();
        if (!$r) {
            throw new InvalidArgumentException('El registro no existe.');
        }
        $cambios = [];
        $j = $r['Cambios'] !== null ? json_decode($r['Cambios'], true) : null;
        if (is_array($j)) {
            foreach ($j as $campo => $par) {
                $cambios[] = ['campo' => $campo, 'antes' => $par[0] ?? null, 'despues' => $par[1] ?? null];
            }
        }
        unset($r['Cambios']);
        $r['cambios'] = $cambios;
        return $r;
    }
}
