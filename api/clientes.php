<?php
require_once __DIR__ . '/../app/controllers/SeguimientosController.php';
header('Content-Type: application/json');

$seguimientosController = new SeguimientosController();

// Obtener lista de clientes
$clientes = $seguimientosController->obtenerClientes();
echo json_encode($clientes);
?> 