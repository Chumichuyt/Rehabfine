<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/carrito_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Debes iniciar sesión para modificar el carrito']);
    exit();
}

// Verificar que se recibieron los datos necesarios
if (!isset($_POST['producto_id']) || !isset($_POST['cantidad'])) {
    echo json_encode(['error' => 'Datos incompletos']);
    exit();
}

$producto_id = (int)$_POST['producto_id'];
$cantidad = (int)$_POST['cantidad'];

// Validar cantidad
if ($cantidad < 1) {
    echo json_encode(['error' => 'La cantidad debe ser mayor a 0']);
    exit();
}

$carritoController = new Carrito_Controller();
$resultado = $carritoController->actualizarCantidad($_SESSION['usuario_id'], $producto_id, $cantidad);

echo json_encode($resultado);
?> 