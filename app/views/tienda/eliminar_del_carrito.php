<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/carrito_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Debes iniciar sesión para modificar el carrito']);
    exit();
}

// Verificar que se recibió el ID del producto
if (!isset($_POST['producto_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'ID de producto no proporcionado']);
    exit();
}

$producto_id = (int)$_POST['producto_id'];
$usuario_id = $_SESSION['usuario_id'];

// Registrar información para depuración
error_log("Eliminando producto ID: $producto_id para usuario ID: $usuario_id");

try {
    $carritoController = new CarritoController();
    $resultado = $carritoController->eliminarProducto($usuario_id, $producto_id);
    
    // Obtener la cantidad total actualizada del carrito
    if ($resultado['success']) {
        $cantidadTotal = $carritoController->obtenerCantidadTotal($usuario_id);
        $resultado['total_items'] = $cantidadTotal;
    }
    
    header('Content-Type: application/json');
    echo json_encode($resultado);
} catch (Exception $e) {
    error_log("Error al eliminar producto del carrito: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Error interno del servidor: ' . $e->getMessage()]);
}
?>
