<?php
session_start();
require_once dirname(dirname(__FILE__)) . '/config/config.php';
require_once dirname(dirname(__FILE__)) . '/app/controllers/pedido_Controller.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de pedido no proporcionado']);
    exit();
}

$pedidoController = new Pedido_Controller();
$pedido = $pedidoController->obtenerDetallePedido($_GET['id']);

if (!$pedido) {
    echo json_encode(['success' => false, 'message' => 'Pedido no encontrado']);
    exit();
}

// Generar el HTML para mostrar los detalles
$html = '
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-6">
            <h6>Información del Cliente</h6>
            <p><strong>Nombre:</strong> ' . htmlspecialchars($pedido['nombre_usuario']) . '</p>
            <p><strong>Email:</strong> ' . htmlspecialchars($pedido['email']) . '</p>
        </div>
        <div class="col-md-6">
            <h6>Información del Pedido</h6>
            <p><strong>Fecha:</strong> ' . date('d/m/Y H:i', strtotime($pedido['fecha'])) . '</p>
            <p><strong>Estado:</strong> <span class="badge bg-' . ($pedido['estado'] === 'Pagado' ? 'success' : 'warning') . '">' . 
                ucfirst($pedido['estado']) . '</span></p>
            <p><strong>Dirección de envío:</strong> ' . htmlspecialchars($pedido['direccion_envio']) . '</p>
        </div>
    </div>

    <h6>Productos</h6>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio Unitario</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>';

foreach ($pedido['detalles'] as $detalle) {
    $subtotal = $detalle['cantidad'] * $detalle['precio_unitario'];
    $html .= '
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="' . htmlspecialchars($detalle['imagen']) . '" 
                                 alt="' . htmlspecialchars($detalle['nombre_producto']) . '" 
                                 class="img-thumbnail me-2" style="width: 50px; height: 50px; object-fit: cover;">
                            ' . htmlspecialchars($detalle['nombre_producto']) . '
                        </div>
                    </td>
                    <td>' . $detalle['cantidad'] . '</td>
                    <td>' . number_format($detalle['precio_unitario'], 2) . ' €</td>
                    <td>' . number_format($subtotal, 2) . ' €</td>
                </tr>';
}

$html .= '
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                    <td><strong>' . number_format($pedido['total'], 2) . ' €</strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>';

echo json_encode(['success' => true, 'html' => $html]); 