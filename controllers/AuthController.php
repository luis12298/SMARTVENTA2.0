<?php
require_once __DIR__ . '/../models/AuthModel.php';
require_once __DIR__ . '/../models/LicenciaModel.php';
class AuthController
{
    public static function procesarPeticion()
    {
        header('Content-Type: application/json');

        // POST (recomendado) o GET, como estaba antes
        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            // Licencia: sin prueba vigente ni clave activa no se inicia sesión
            $lic = LicenciaModel::estado();
            if (!$lic['permitido']) {
                echo json_encode(['ok' => false, 'msg' => $lic['mensaje'], 'licencia' => $lic['estado']]);
                exit;
            }

            switch ($action) {
                case 'auth':
                    $usuario    = trim($_POST['usuario'] ?? $_GET['usuario'] ?? '');
                    $contrasena = $_POST['contrasena'] ?? $_GET['contrasena'] ?? '';

                    if ($usuario === '' || $contrasena === '') {
                        echo json_encode(['ok' => false, 'msg' => 'Campos requeridos.']);
                        exit;
                    }

                    echo json_encode(AuthModel::login($usuario, $contrasena));
                    exit;
                case 'prueba':
                    $usuario    = $_POST['usuario'] ?? $_GET['usuario'] ?? '';
                    $contrasena = $_POST['contrasena'] ?? $_GET['contrasena'] ?? '';

                    if ($usuario === '' || $contrasena === '') {
                        echo json_encode(['ok' => false, 'msg' => 'Campos requeridos.']);
                        exit;
                    }

                    echo json_encode(AuthModel::logintest($usuario, $contrasena));
                    exit;
                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no válida.']);
                    break;
            }
        } catch (Throwable $e) {
            error_log('[AuthController] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Error interno del servidor.']);
        }
    }
}
AuthController::procesarPeticion();
