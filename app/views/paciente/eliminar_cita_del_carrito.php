<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/app/controllers/carrito_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Debes iniciar sesión para realizar esta acción']);
    exit();
}

// Verificar que se haya enviado el ID de la cita
if (!isset($_POST['cita_id']) || empty($_POST['cita_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'ID de cita no proporcionado']);
    exit();
}

$citaId = $_POST['cita_id'];
$usuarioId = $_SESSION['usuario_id'];

$carritoController = new CarritoController();
$resultado = $carritoController->eliminarCita($usuarioId, $citaId);

header('Content-Type: application/json');
echo json_encode($resultado);
exit();
?>
