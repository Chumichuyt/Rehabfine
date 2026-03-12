<?php
// Habilitar la visualización de errores para depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar sesión y cargar configuración
session_start();
require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../app/controllers/producto_Controller.php';

// Función para registrar errores en un archivo de log personalizado
function logError($message) {
    $logFile = __DIR__ . '/../../../../logs/error.log';
    $dir = dirname($logFile);
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

// Establecer cabeceras para JSON y CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Manejar solicitudes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Verificar método de solicitud
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido', 'debug' => 'Se esperaba POST pero se recibió ' . $_SERVER['REQUEST_METHOD']]);
    exit();
}

// Registrar datos recibidos para depuración
logError("Datos recibidos: " . json_encode($_POST));
logError("Cabeceras recibidas: " . json_encode(getallheaders()));

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id'])) {
    logError("Error: Usuario no logueado");
    echo json_encode(['success' => false, 'message' => 'No has iniciado sesión', 'debug' => 'usuario_id no está en la sesión']);
    exit();
}

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    logError("Error: Usuario no es administrador");
    echo json_encode(['success' => false, 'message' => 'No tienes permisos de administrador', 'debug' => 'admin no está en la sesión o no es true']);
    exit();
}

// Verificar que se recibió el ID del producto
if (!isset($_POST['id_producto'])) {
    logError("Error: ID de producto no proporcionado");
    echo json_encode(['success' => false, 'message' => 'ID de producto no proporcionado', 'debug' => 'POST no contiene id_producto']);
    exit();
}

$id = $_POST['id_producto'];

// Verificar que el ID es un número válido
if (!is_numeric($id)) {
    logError("Error: ID de producto inválido: $id");
    echo json_encode(['success' => false, 'message' => 'ID de producto inválido', 'debug' => "El ID $id no es numérico"]);
    exit();
}

try {
    logError("Intentando eliminar producto con ID: $id");
    $productoController = new producto_Controller();
    
    // Verificar si el producto existe antes de intentar eliminarlo
    $producto = $productoController->obtenerProductoPorId($id);
    if (!$producto) {
        logError("Error: Producto con ID $id no encontrado");
        echo json_encode(['success' => false, 'message' => 'Producto no encontrado', 'debug' => "No se encontró un producto con ID $id"]);
        exit();
    }
    
    // Intentar eliminar el producto
    $resultado = $productoController->eliminarProducto($id);
    logError("Resultado de eliminación: " . json_encode($resultado));
    
    if ($resultado['success']) {
        echo json_encode(['success' => true, 'message' => $resultado['message']]);
    } else {
        echo json_encode(['success' => false, 'message' => $resultado['error'] ?? 'Error al eliminar el producto', 'debug' => json_encode($resultado)]);
    }
} catch (Exception $e) {
    $errorMsg = "Error al eliminar producto: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString();
    logError($errorMsg);
    echo json_encode([
        'success' => false, 
        'message' => 'Error al eliminar el producto: ' . $e->getMessage(),
        'debug' => $errorMsg
    ]);
}
?>