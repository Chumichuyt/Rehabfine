<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/Usuario_Controller.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin'])) {
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para realizar esta acción']);
    exit();
}

// Verificar que se recibió el ID del usuario
if (!isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario no proporcionado']);
    exit();
}

$id = $_POST['id'];

// Verificar que el ID es un número válido
if (!is_numeric($id)) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario inválido']);
    exit();
}

$usuarioController = new Usuario_Controller();
$resultado = $usuarioController->eliminarUsuario($id);

echo json_encode($resultado);
?> 