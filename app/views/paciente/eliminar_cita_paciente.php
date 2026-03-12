<?php
// Establecer el tipo de contenido como JSON
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/cita_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'No has iniciado sesión']);
    exit();
}

// Obtener datos del cuerpo de la solicitud
$datos = json_decode(file_get_contents('php://input'), true);

// Verificar que se haya enviado el ID de la cita
if (!isset($datos['cita_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de cita no proporcionado']);
    exit();
}

// Verificar que la cita pertenezca al usuario actual
$citaController = new Cita_Controller();
$citas = $citaController->obtenerCitasUsuario($_SESSION['usuario_id']);
$citaPertenece = false;

foreach ($citas as $cita) {
    if (isset($cita['id_cita']) && $cita['id_cita'] == $datos['cita_id']) {
        $citaPertenece = true;
        break;
    }
    // Compatibilidad con ambos formatos de ID
    if (isset($cita['id']) && $cita['id'] == $datos['cita_id']) {
        $citaPertenece = true;
        break;
    }
}

if (!$citaPertenece) {
    echo json_encode(['success' => false, 'message' => 'Esta cita no te pertenece o no existe']);
    exit();
}

// Eliminar la cita
$resultado = $citaController->eliminarCita($datos['cita_id']);

echo json_encode($resultado);
?>
