<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/carrito_Controller.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['cantidad' => 0]);
    exit();
}

$carritoController = new CarritoController();
$cantidad = $carritoController->obtenerCantidadTotal($_SESSION['usuario_id']);

echo json_encode(['cantidad' => $cantidad]);
?> 