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

// Verificar que se hayan enviado todos los campos requeridos
if (!isset($_POST['nombre']) || !isset($_POST['email']) || !isset($_POST['password']) || !isset($_POST['tipo_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan campos requeridos']);
    exit();
}

$usuarioController = new Usuario_Controller();
$resultado = $usuarioController->crearUsuario(
    $_POST['nombre'],
    $_POST['email'],
    $_POST['password'],
    $_POST['tipo_usuario']
);

echo json_encode($resultado);
?> 