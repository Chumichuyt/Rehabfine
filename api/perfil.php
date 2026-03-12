<?php
require_once '../app/controllers/PerfilController.php';
header('Content-Type: application/json');

$perfilController = new PerfilController();

// Obtener el método de la petición
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Obtener datos del perfil
        $datos = $perfilController->obtenerDatos();
        echo json_encode($datos);
        break;
        
    case 'POST':
        // Actualizar datos del perfil
        $datos = [
            'nombre' => $_POST['nombre'],
            'email' => $_POST['email']
        ];
        
        $resultado = $perfilController->actualizarDatos($datos);
        echo json_encode(['success' => $resultado]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
?> 