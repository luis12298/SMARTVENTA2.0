<?php
session_start();
// Bitácora: anota la salida del sistema
require_once __DIR__ . '/models/BitacoraModel.php';
if (!empty($_SESSION['IdUsuario'])) {
    BitacoraModel::registrar('Sesión', 'Salida', 'Cerró sesión', (int) $_SESSION['IdUsuario'], $_SESSION['usuario'] ?? null, $_SESSION['IdUsuario']);
}
session_destroy();
header('Location: index.php');
exit;
