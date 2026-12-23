<?php
// Router del servidor "para el celular" que levanta el módulo App móvil (models/AppMovilModel.php).
// Este servidor escucha en la red local (0.0.0.0), por eso expone SOLO la API de la app móvil:
// cualquier otra ruta (pantallas del sistema, login, etc.) responde 404. Cada petición exige token de dispositivo.
$ruta = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if ($ruta === '/controllers/ApiController.php') {
    chdir(__DIR__ . '/controllers');
    require __DIR__ . '/controllers/ApiController.php';
    return true;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => false, 'error' => 'No encontrado.'], JSON_UNESCAPED_UNICODE);
return true;
