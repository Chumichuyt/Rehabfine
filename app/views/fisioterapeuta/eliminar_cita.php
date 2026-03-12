<?php
// Establecer el tipo de contenido como JSON
header('Content-Type: application/json');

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

// Verificar que se haya enviado el ID de la cita
if (!isset($datos['cita_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de cita no proporcionado']);
    exit();
}

$citaController = new Cita_Controller();
$resultado = $citaController->eliminarCita($datos['cita_id']);

echo json_encode($resultado);
?>
