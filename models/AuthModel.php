<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/BitacoraModel.php';

class AuthModel
{

    public static function login($usuario, $contrasena)
    {
        $pdo  = Conexion::conectar();
        // Tablas nuevas: Usuario + NivelUsuario (antes usuario + rol).
        // La contraseña se guarda con hash (password_hash). Las cuentas antiguas en texto plano se siguen aceptando
        // y se convierten a hash en su primer ingreso correcto.
        $query = " SELECT
        u.IdUsuario,
        u.Usuario,
        u.NombreCompleto AS Nombre,
        u.Contrasena,
        r.IdNivelUsuario AS IdRol,
        r.Nombre AS Rol
    FROM Usuario u
    INNER JOIN NivelUsuario r ON u.IdNivelUsuario = r.IdNivelUsuario
    WHERE u.Usuario = :Usuario
      AND u.Estado = 1
      AND u.date_delete IS NULL";
        $stmt = $pdo->prepare($query);
        $stmt->execute([':Usuario' => $usuario]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $guardada = (string) $user['Contrasena'];
            $esHash   = (bool) preg_match('/^\$(2y|2a|argon2i|argon2id)\$/', $guardada);
            $valida   = $esHash ? password_verify((string) $contrasena, $guardada) : hash_equals($guardada, (string) $contrasena);
            if (!$valida) {
                $user = false;
            } elseif ($esHash) {
                // Cuenta con hash antiguo: se guarda en texto plano para que Administrador/Jefe puedan verla
                $pdo->prepare('UPDATE Usuario SET Contrasena = :c WHERE IdUsuario = :id')
                    ->execute([':c' => (string) $contrasena, ':id' => $user['IdUsuario']]);
            }
        }

        if ($user) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            session_regenerate_id(true); // evita fijación de sesión

            $pdo->prepare('UPDATE Usuario SET UltimoAcceso = NOW() WHERE IdUsuario = :id')
                ->execute([':id' => $user['IdUsuario']]);

            $_SESSION['IdUsuario'] = (int) $user['IdUsuario'];
            $_SESSION['usuario']   = $user['Usuario'];
            $_SESSION['nombre']    = $user['Nombre'] ?: $user['Usuario'];
            $_SESSION['IdRol']     = (int) $user['IdRol'];
            $_SESSION['rol']       = $user['Rol'];   // 'Administrador', 'Cajero', ...
            BitacoraModel::registrar('Sesión', 'Ingreso', 'Inició sesión', (int) $user['IdUsuario'], $user['Usuario'], $user['IdUsuario']);
            return ['ok' => true];
        }
        BitacoraModel::registrar('Sesión', 'Ingreso fallido', 'Intento fallido de ingreso con el usuario "' . substr((string) $usuario, 0, 50) . '"', null, (string) $usuario);
        usleep(400000); // frena los intentos automáticos
        return ['ok' => false, 'msg' => 'Usuario o contraseña incorrectos.'];
    }

    // Solo para desarrollo: entra sin consultar la base. QUITAR antes de producción.
    public static function logintest($usuario, $contrasena)
    {
        if ($usuario === 'admin' && $contrasena === '1234') {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            $_SESSION['IdUsuario'] = 1;
            $_SESSION['usuario']   = 'Admin';
            $_SESSION['nombre']    = 'Superadministrador';
            $_SESSION['IdRol']     = 1;
            $_SESSION['rol']       = 'Administrador';
            return ['ok' => true];
        }
        return ['ok' => false, 'msg' => 'Usuario o contraseña incorrectos.'];
    }
}
