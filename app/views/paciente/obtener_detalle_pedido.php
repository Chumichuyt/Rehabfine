<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/pedido_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'error' => 'No tienes permisos para realizar esta acción']);
    exit();
}

// Verificar que se haya enviado el ID del pedido
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'ID de pedido no especificado']);
    exit();
}

$pedido_id = intval($_GET['id']);

// Verificar que el pedido pertenezca al usuario
$pedidoController = new Pedido_Controller();
try {
    $pedido = $pedidoController->obtenerPedidoPorId($pedido_id);
    
    if (!$pedido || $pedido['usuario_id'] != $_SESSION['usuario_id']) {
        echo json_encode(['success' => false, 'error' => 'No tienes permiso para ver este pedido']);
        exit();
    }
    
    // Obtener los detalles del pedido
    $detalles = $pedidoController->obtenerDetallesPedido($pedido_id);
    
    // Generar HTML para mostrar en el modal
    $html = '<div class="p-3">';
    $html .= '<h5 class="mb-3">Pedido #' . $pedido_id . '</h5>';
    $html .= '<p><strong>Fecha:</strong> ' . date('d/m/Y', strtotime($pedido['fecha'])) . '</p>';
    $html .= '<p><strong>Estado:</strong> ' . $pedido['estado'] . '</p>';
    $html .= '<p><strong>Total:</strong> ' . number_format($pedido['total'], 2) . '€</p>';
    
    $html .= '<h6 class="mt-4 mb-3">Productos</h6>';
    $html .= '<div class="table-responsive">';
    $html .= '<table class="table table-striped">';
    $html .= '<thead><tr><th>Producto</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead>';
    $html .= '<tbody>';
    
    foreach ($detalles as $detalle) {
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($detalle['nombre_producto']) . '</td>';
        $html .= '<td>' . $detalle['cantidad'] . '</td>';
        $html .= '<td>' . number_format($detalle['precio'], 2) . '€</td>';
        $html .= '<td>' . number_format($detalle['precio'] * $detalle['cantidad'], 2) . '€</td>';
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table></div>';
    
    // Verificar si hay citas asociadas al pedido
    if (isset($pedido['citas']) && !empty($pedido['citas'])) {
        $html .= '<h6 class="mt-4 mb-3">Citas Incluidas</h6>';
        $html .= '<div class="table-responsive">';
        $html .= '<table class="table table-striped">';
        $html .= '<thead><tr><th>Fecha</th><th>Hora</th><th>Tipo</th><th>Fisioterapeuta</th></tr></thead>';
        $html .= '<tbody>';
        
        foreach ($pedido['citas'] as $cita) {
            $html .= '<tr>';
            $html .= '<td>' . date('d/m/Y', strtotime($cita['fecha'])) . '</td>';
            $html .= '<td>' . $cita['hora'] . '</td>';
            $html .= '<td>' . $cita['tipo_sesion'] . '</td>';
            $html .= '<td>' . htmlspecialchars($cita['fisioterapeuta_nombre'] ?? 'No asignado') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table></div>';
    }
    
    $html .= '</div>';
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch (Exception $e) {
    error_log("Error al obtener detalles del pedido: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error al obtener los detalles del pedido']);
}
?>
