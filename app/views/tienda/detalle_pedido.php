<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/../config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/pedido_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    // Guardar la URL actual para redirigir después del login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Verificar si se ha proporcionado un ID de pedido
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: /tfg/rehabfine/app/views/tienda/mis_pedidos.php');
    exit();
}

$pedidoId = $_GET['id'];

// Obtener los detalles del pedido
$pedidoController = new Pedido_Controller();
$resultado = $pedidoController->obtenerPedido($pedidoId);

// Verificar si el pedido existe y pertenece al usuario actual
if (!$resultado['success'] || $resultado['pedido']['usuario_id'] != $_SESSION['usuario_id']) {
    header('Location: /tfg/rehabfine/app/views/tienda/mis_pedidos.php');
    exit();
}

// Verificar si hay datos del pedido
if (!$resultado['success']) {
    echo '<div class="alert alert-danger">No se pudo obtener la información del pedido.</div>';
    include dirname(dirname(__FILE__)) . '/components/footer.php';
    exit();
}

// Código de depuración - solo mostrar si se pasa el parámetro debug=1 en la URL
if (isset($_GET['debug']) && $_GET['debug'] == 1) {
    echo '<div class="container mt-3 mb-3">';
    echo '<h4>Información de depuración</h4>';
    echo '<pre>';
    print_r($resultado);
    echo '</pre>';
    echo '</div>';
}

$pedido = $resultado['pedido'];
$items = isset($pedido['detalles']) ? $pedido['detalles'] : [];
?>

<?php include dirname(dirname(__FILE__)) . '/components/cabecera.php'; ?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Detalles del Pedido #<?php echo $pedido['id']; ?></h1>
        <a href="/tfg/rehabfine/app/views/tienda/mis_pedidos.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Volver a Mis Pedidos
        </a>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Información del Pedido</h5>
                </div>
                <div class="card-body">
                    <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?></p>
                    <p>
                        <strong>Estado:</strong> 
                        <?php 
                        switch ($pedido['estado']) {
                            case 'pagado':
                                echo '<span class="badge bg-success">Pagado</span>';
                                break;
                            case 'enviado':
                                echo '<span class="badge bg-primary">Enviado</span>';
                                break;
                            case 'entregado':
                                echo '<span class="badge bg-info">Entregado</span>';
                                break;
                            case 'cancelado':
                                echo '<span class="badge bg-danger">Cancelado</span>';
                                break;
                            default:
                                echo '<span class="badge bg-secondary">Procesando</span>';
                        }
                        ?>
                    </p>
                    <p><strong>Total:</strong> <?php echo number_format($pedido['total'], 2, ',', '.'); ?> €</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Productos</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio unitario</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="d-flex align-items-center">
                                    <?php if (!empty($item['imagen'])): ?>
                                        <?php if (isset($item['tipo_item']) && $item['tipo_item'] == 'consulta'): ?>
                                            <img src="/tfg/rehabfine/public/img/consulta.jpg" 
                                                 alt="Consulta" 
                                                 class="img-thumbnail me-3" 
                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                        <?php else: ?>
                                            <img src="/tfg/rehabfine/public/uploads/productos/<?php echo $item['imagen']; ?>" 
                                                 alt="<?php echo $item['nombre_producto']; ?>" 
                                                 class="img-thumbnail me-3" 
                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if (isset($item['tipo_item']) && $item['tipo_item'] == 'consulta'): ?>
                                        <span class="badge bg-info me-2">Consulta</span>
                                    <?php endif; ?>
                                    <?php echo $item['nombre_producto']; ?>
                                </td>
                                <td><?php echo $item['cantidad']; ?></td>
                                <td><?php echo number_format($item['precio_unitario'], 2, ',', '.'); ?> €</td>
                                <td><?php echo number_format($item['precio_unitario'] * $item['cantidad'], 2, ',', '.'); ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Total:</strong></td>
                            <td><strong><?php echo number_format($pedido['total'], 2, ',', '.'); ?> €</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/footer.php'; ?>
