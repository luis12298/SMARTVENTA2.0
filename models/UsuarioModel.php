<?php
require_once __DIR__ . '/../config/conexion.php';

/** Administración de usuarios. Las contraseñas se guardan en texto plano a propósito (sistema local): Administrador y Jefe pueden verlas. */
class UsuarioModel
{
    private const MIN_CLAVE = 6;

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    private static function largo(string $s): int
    {
        return preg_match_all('/./us', $s);
    }

    public static function listar(): array
    {
        return self::pdo()->query(
            "SELECT u.IdUsuario, u.Usuario, u.NombreCompleto, u.IdNivelUsuario, n.Nombre AS Rol, u.Estado, u.UltimoAcceso,
                    EXISTS (SELECT 1 FROM Caja c WHERE c.IdUsuario = u.IdUsuario AND c.Estado = 'Abierta') AS CajaAbierta
               FROM Usuario u JOIN NivelUsuario n ON n.IdNivelUsuario = u.IdNivelUsuario
              WHERE u.date_delete IS NULL
              ORDER BY u.Estado DESC, u.Usuario"
        )->fetchAll();
    }

    public static function roles(): array
    {
        return self::pdo()->query('SELECT IdNivelUsuario, Nombre FROM NivelUsuario WHERE Estado = 1 AND date_delete IS NULL ORDER BY IdNivelUsuario')->fetchAll();
    }

    private static function validarDatos(array $d, bool $esNuevo): array
    {
        $usuario = trim((string) ($d['usuario'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario)) {
            throw new InvalidArgumentException('El usuario debe tener de 3 a 50 caracteres: letras, números, punto, guion o guion bajo.');
        }
        $nombre = trim((string) ($d['nombreCompleto'] ?? ''));
        if ($nombre === '' || self::largo($nombre) > 100) {
            throw new InvalidArgumentException('El nombre completo es obligatorio (máximo 100 caracteres).');
        }
        $rol = (int) ($d['idNivelUsuario'] ?? 0);
        $st = self::pdo()->prepare('SELECT COUNT(*) FROM NivelUsuario WHERE IdNivelUsuario = :r AND Estado = 1 AND date_delete IS NULL');
        $st->execute([':r' => $rol]);
        if (!(int) $st->fetchColumn()) {
            throw new InvalidArgumentException('Seleccione un rol válido.');
        }
        return [$usuario, $nombre, $rol];
    }

    private static function validarClave(string $clave): string
    {
        if (self::largo($clave) < self::MIN_CLAVE) {
            throw new InvalidArgumentException('La contraseña debe tener al menos ' . self::MIN_CLAVE . ' caracteres.');
        }
        if (strlen($clave) > 72) {
            throw new InvalidArgumentException('La contraseña es muy larga (máximo 72 caracteres).');
        }
        return $clave;
    }

    /**
     * Contraseña para mostrar a Administrador/Jefe. Devuelve null si la cuenta todavía tiene un hash antiguo
     * (no se puede leer: se corrige sola en el próximo ingreso del usuario o asignándole una nueva).
     */
    public static function verClave(int $id): ?string
    {
        $g = (string) self::obtener($id)['Contrasena'];
        return preg_match('/^\$(2y|2a|argon2i|argon2id)\$/', $g) ? null : $g;
    }

    private static function usuarioRepetido(string $usuario, int $idExcluir): void
    {
        $st = self::pdo()->prepare('SELECT COUNT(*) FROM Usuario WHERE Usuario = :u AND IdUsuario <> :id');
        $st->execute([':u' => $usuario, ':id' => $idExcluir]);
        if ((int) $st->fetchColumn() > 0) {
            throw new InvalidArgumentException('Ya existe un usuario con ese nombre de acceso.');
        }
    }

    private static function obtener(int $id): array
    {
        $st = self::pdo()->prepare(
            'SELECT u.*, n.Nombre AS Rol FROM Usuario u JOIN NivelUsuario n ON n.IdNivelUsuario = u.IdNivelUsuario
              WHERE u.IdUsuario = :id AND u.date_delete IS NULL'
        );
        $st->execute([':id' => $id]);
        $r = $st->fetch();
        if (!$r) {
            throw new InvalidArgumentException('El usuario no existe.');
        }
        return $r;
    }

    /** Cuántos administradores activos hay (sin contar $excluir). */
    private static function otrosAdministradores(int $excluir): int
    {
        $st = self::pdo()->prepare(
            "SELECT COUNT(*) FROM Usuario u JOIN NivelUsuario n ON n.IdNivelUsuario = u.IdNivelUsuario
              WHERE n.Nombre = 'Administrador' AND u.Estado = 1 AND u.date_delete IS NULL AND u.IdUsuario <> :x"
        );
        $st->execute([':x' => $excluir]);
        return (int) $st->fetchColumn();
    }

    // ───────────── Perfil (cada usuario sobre sí mismo) ─────────────

    public static function perfil(int $id): array
    {
        $u = self::obtener($id);
        return ['IdUsuario' => (int) $u['IdUsuario'], 'Usuario' => $u['Usuario'], 'Nombre' => $u['NombreCompleto'] ?? '', 'Rol' => $u['Rol']];
    }

    public static function usuarioDisponible(string $usuario, int $idExcluir): bool
    {
        $st = self::pdo()->prepare('SELECT COUNT(*) FROM Usuario WHERE Usuario = :u AND IdUsuario <> :id');
        $st->execute([':u' => trim($usuario), ':id' => $idExcluir]);
        return (int) $st->fetchColumn() === 0;
    }

    /** Acepta hash (password_hash) y cuentas antiguas todavía en texto plano. */
    private static function claveCorrecta(string $ingresada, string $guardada): bool
    {
        if (preg_match('/^\$(2y|2a|argon2i|argon2id)\$/', $guardada)) {
            return password_verify($ingresada, $guardada);
        }
        return hash_equals($guardada, $ingresada);
    }

    /** $claveNueva vacía = no cambia la contraseña. Para cambiarla se exige la actual. */
    public static function actualizarPerfil(int $id, array $d): void
    {
        $actual = self::obtener($id);
        $usuario = trim((string) ($d['usuario'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario)) {
            throw new InvalidArgumentException('El usuario debe tener de 3 a 50 caracteres: letras, números, punto, guion o guion bajo.');
        }
        $nombre = trim((string) ($d['nombre'] ?? ''));
        if ($nombre === '' || self::largo($nombre) > 100) {
            throw new InvalidArgumentException('El nombre completo es obligatorio (máximo 100 caracteres).');
        }
        self::usuarioRepetido($usuario, $id);

        $nueva = (string) ($d['claveNueva'] ?? '');
        $hash  = null;
        if ($nueva !== '') {
            if (!self::claveCorrecta((string) ($d['claveActual'] ?? ''), (string) $actual['Contrasena'])) {
                throw new InvalidArgumentException('La contraseña actual no es correcta.');
            }
            if ($nueva !== (string) ($d['claveNueva2'] ?? '')) {
                throw new InvalidArgumentException('Las contraseñas nuevas no coinciden.');
            }
            $hash = self::validarClave($nueva);
        }
        $sql = 'UPDATE Usuario SET Usuario = :u, NombreCompleto = :n, user_modify = :id2' . ($hash !== null ? ', Contrasena = :c' : '') . ' WHERE IdUsuario = :id';
        $par = [':u' => $usuario, ':n' => $nombre, ':id2' => $id, ':id' => $id];
        if ($hash !== null) {
            $par[':c'] = $hash;
        }
        self::pdo()->prepare($sql)->execute($par);
    }

    public static function crear(array $d, int $idAdmin): int
    {
        [$usuario, $nombre, $rol] = self::validarDatos($d, true);
        $hash = self::validarClave((string) ($d['clave'] ?? ''));
        self::usuarioRepetido($usuario, 0);
        $pdo = self::pdo();
        $pdo->prepare('INSERT INTO Usuario (IdNivelUsuario, Usuario, NombreCompleto, Contrasena, user_create) VALUES (:r, :u, :n, :c, :adm)')
            ->execute([':r' => $rol, ':u' => $usuario, ':n' => $nombre, ':c' => $hash, ':adm' => $idAdmin]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $d, int $idAdmin): void
    {
        $actual = self::obtener($id);
        [$usuario, $nombre, $rol] = self::validarDatos($d, false);
        self::usuarioRepetido($usuario, $id);

        if (
            $rol !== (int) $actual['IdNivelUsuario'] && $actual['Rol'] === 'Administrador' && (int) $actual['Estado'] === 1
            && self::otrosAdministradores($id) === 0
        ) {
            throw new InvalidArgumentException('No puede quitar el rol al único Administrador activo.');
        }
        self::pdo()->prepare('UPDATE Usuario SET IdNivelUsuario = :r, Usuario = :u, NombreCompleto = :n, user_modify = :adm WHERE IdUsuario = :id')
            ->execute([':r' => $rol, ':u' => $usuario, ':n' => $nombre, ':adm' => $idAdmin, ':id' => $id]);
    }

    public static function cambiarClave(int $id, string $clave, int $idAdmin): void
    {
        self::obtener($id);
        $hash = self::validarClave($clave);
        self::pdo()->prepare('UPDATE Usuario SET Contrasena = :c, user_modify = :adm WHERE IdUsuario = :id')
            ->execute([':c' => $hash, ':adm' => $idAdmin, ':id' => $id]);
    }

    public static function cambiarEstado(int $id, bool $activo, int $idAdmin): void
    {
        $u = self::obtener($id);
        if (!$activo) {
            if ($id === $idAdmin) {
                throw new InvalidArgumentException('No puede desactivar su propio usuario.');
            }
            if ($u['Rol'] === 'Administrador' && self::otrosAdministradores($id) === 0) {
                throw new InvalidArgumentException('No puede desactivar al único Administrador activo.');
            }
            $st = self::pdo()->prepare("SELECT COUNT(*) FROM Caja WHERE IdUsuario = :id AND Estado = 'Abierta'");
            $st->execute([':id' => $id]);
            if ((int) $st->fetchColumn() > 0) {
                throw new InvalidArgumentException('Ese usuario tiene una caja abierta. Ciérrela antes de desactivarlo.');
            }
        }
        self::pdo()->prepare('UPDATE Usuario SET Estado = :e, user_modify = :adm WHERE IdUsuario = :id')
            ->execute([':e' => $activo ? 1 : 0, ':adm' => $idAdmin, ':id' => $id]);
    }
}
