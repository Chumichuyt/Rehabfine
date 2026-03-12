<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/Cita_Controller.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'fisio') {
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para realizar esta acción']);
    exit();
}

// Verificar que se hayan enviado todos los campos requeridos
if (!isset($_POST['usuario_id']) || !isset($_POST['fecha']) || !isset($_POST['hora']) || !isset($_POST['tipo_sesion'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan campos requeridos']);
    exit();
}

$citaController = new Cita_Controller();
$resultado = $citaController->crearCita(
    $_POST['usuario_id'],
    $_POST['fecha'],
    $_POST['hora'],
    $_POST['tipo_sesion'],
    $_POST['notas'] ?? ''
);

echo json_encode($resultado);
?>
