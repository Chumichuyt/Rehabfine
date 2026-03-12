<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/models/Carrito.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión para realizar esta acción']);
    exit();
}

// Obtener y decodificar los datos JSON del cuerpo de la petición
$datos = json_decode(file_get_contents('php://input'), true);

if (!isset($datos['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID del item no proporcionado']);
    exit();
}

$carritoModel = new Carrito();
$resultado = $carritoModel->eliminarDelCarrito($datos['id']);

echo json_encode([
    'success' => $resultado,
    'message' => $resultado ? 'Item eliminado correctamente' : 'Error al eliminar el item'
]);
?> 