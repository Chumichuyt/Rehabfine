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

// Obtener los pedidos del usuario
$pedidoController = new Pedido_Controller();
$resultado = $pedidoController->obtenerPedidosUsuario($_SESSION['usuario_id']);

$pedidos = [];
if ($resultado['success']) {
    $pedidos = $resultado['pedidos'];
}
?>

<?php include dirname(dirname(__FILE__)) . '/components/cabecera.php'; ?>

<div class="container py-5">
    <h1 class="mb-4">Mis Pedidos</h1>
    
    <?php if (empty($pedidos)): ?>
        <div class="alert alert-info">
            No tienes pedidos realizados. <a href="/tfg/rehabfine/app/views/tienda/index.php">Ver productos</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-12">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Pedido #</th>
                                <th>Fecha</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidos as $pedido): ?>
                                <tr>
                                    <td><?php echo $pedido['id']; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($pedido['fecha'])); ?></td>
                                    <td><?php echo number_format($pedido['total'], 2, ',', '.'); ?> €</td>
                                    <td>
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
                                    </td>
                                    <td>
                                        <a href="/tfg/rehabfine/app/views/tienda/detalle_pedido.php?id=<?php echo $pedido['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            Ver detalles
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/footer.php'; ?>
