<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/carrito_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Debes iniciar sesión para modificar el carrito']);
    exit();
}

// Verificar que se recibió el ID del producto
if (!isset($_POST['producto_id'])) {
    echo json_encode(['error' => 'ID de producto no proporcionado']);
    exit();
}

$producto_id = (int)$_POST['producto_id'];

$carritoController = new Carrito_Controller();
$resultado = $carritoController->eliminarProducto($_SESSION['usuario_id'], $producto_id);

echo json_encode($resultado);
?> 