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

// Obtener datos del cuerpo de la solicitud
$datos = json_decode(file_get_contents('php://input'), true);

// Verificar que se hayan enviado todos los campos requeridos
if (!isset($datos['cita_id']) || !isset($datos['estado'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan campos requeridos']);
    exit();
}

$citaController = new Cita_Controller();
$resultado = $citaController->actualizarEstadoCita(
    $datos['cita_id'],
    $datos['estado']
);

echo json_encode($resultado);
?>
