<?php
session_start();
require_once '../../controllers/cita_Controller.php';

// Configurar encabezados para JSON
header('Content-Type: application/json');

try {
    // Verificar si el usuario está logueado
    if (!isset($_SESSION['usuario_id'])) {
        echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión para realizar esta acción']);
        exit();
    }
    
    // Obtener y decodificar los datos JSON del cuerpo de la petición
    $jsonInput = file_get_contents('php://input');
    error_log("JSON recibido: " . $jsonInput);
    
    $datos = json_decode($jsonInput, true);
    
    // Verificar si el JSON se decodificó correctamente
    if ($datos === null && json_last_error() !== JSON_ERROR_NONE) {
        error_log("Error al decodificar JSON: " . json_last_error_msg());
        echo json_encode(['success' => false, 'message' => 'Error al procesar la solicitud: JSON inválido']);
        exit();
    }
    
    if (!isset($datos['cita_id']) || !isset($datos['estado'])) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit();
    }
    
    $citaController = new Cita_Controller();
    $resultado = $citaController->actualizarEstadoCita($datos['cita_id'], $datos['estado']);
    
    echo json_encode($resultado);
} catch (Exception $e) {
    error_log("Error en actualizar_cita.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al procesar la solicitud: ' . $e->getMessage()]);
}
?>