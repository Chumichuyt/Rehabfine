<?php
session_start();
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/carrito_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Usuario no autenticado'
    ]);
    exit();
}

// Verificar si se ha enviado el ID del servicio
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || empty($_POST['id'])) {
    echo json_encode([
        'success' => false,
        'error' => 'ID de servicio no proporcionado'
    ]);
    exit();
}

$id = $_POST['id'];
$usuarioId = $_SESSION['usuario_id'];

// Eliminar el servicio del carrito
$carritoController = new CarritoController();
$resultado = $carritoController->eliminarItem($usuarioId, $id);

// Devolver respuesta JSON
echo json_encode($resultado);
?>
