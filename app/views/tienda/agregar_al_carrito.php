<?php
// Asegurar que no haya salida antes de session_start
ob_start();
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/carrito_Controller.php';

// Limpiar cualquier salida previa
ob_clean();

// Configurar encabezados para evitar problemas de CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Si es una solicitud OPTIONS, terminar aquí (pre-flight request)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    echo json_encode(['status' => 'ok']);
    exit(0);
}

// Registrar la solicitud para depuración
error_log("Solicitud recibida en agregar_al_carrito.php: " . json_encode($_POST, JSON_UNESCAPED_UNICODE));

try {
    // Verificar si el usuario está logueado
    if (!isset($_SESSION['usuario_id'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Debes iniciar sesión para añadir productos al carrito'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Verificar que se recibieron los datos necesarios
    if (!isset($_POST['producto_id']) || !isset($_POST['cantidad'])) {
        error_log("Datos incompletos: producto_id o cantidad no proporcionados");
        echo json_encode([
            'success' => false,
            'error' => 'Datos incompletos'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $producto_id = (int)$_POST['producto_id'];
    $cantidad = (int)$_POST['cantidad'];
    
    error_log("Procesando: producto_id=$producto_id, cantidad=$cantidad");

    // Validar cantidad
    if ($cantidad < 1) {
        echo json_encode([
            'success' => false,
            'error' => 'La cantidad debe ser mayor a 0'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $carritoController = new CarritoController();
    $resultado = $carritoController->agregarProducto($_SESSION['usuario_id'], $producto_id, $cantidad);
    
    error_log("Resultado de agregarProducto: " . json_encode($resultado, JSON_UNESCAPED_UNICODE));

    if (isset($resultado['error'])) {
        echo json_encode([
            'success' => false,
            'error' => $resultado['error']
        ], JSON_UNESCAPED_UNICODE);
    } else {
        // Obtener la cantidad total actualizada del carrito
        $cantidadTotal = $carritoController->obtenerCantidadTotal($_SESSION['usuario_id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Producto agregado al carrito correctamente',
            'total_items' => $cantidadTotal
        ], JSON_UNESCAPED_UNICODE);
    }

} catch (Exception $e) {
    error_log("Error en agregar_al_carrito.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error al procesar la solicitud: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

// Asegurar que no haya salida adicional después del JSON
ob_end_flush();
exit();
?>