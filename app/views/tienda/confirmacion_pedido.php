<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/../config/config.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Verificar si hay un pedido recién procesado
if (!isset($_SESSION['pedido_id']) || !isset($_SESSION['pedido_total'])) {
    header('Location: tienda.php');
    exit();
}

$pedidoId = $_SESSION['pedido_id'];
$total = $_SESSION['pedido_total'];

// Limpiar las variables de sesión después de usarlas
unset($_SESSION['pedido_id']);
unset($_SESSION['pedido_total']);

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-success">
                <div class="card-header bg-success text-white">
                    <h3 class="mb-0"><i class="fas fa-check-circle me-2"></i>¡Pedido Confirmado!</h3>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
                        <h4 class="mt-3">Gracias por tu compra</h4>
                        <p class="lead">Tu pedido ha sido procesado correctamente.</p>
                    </div>
                    
                    <div class="alert alert-light border">
                        <h5>Detalles del pedido:</h5>
                        <ul class="list-unstyled">
                            <li><strong>Número de pedido:</strong> #<?php echo $pedidoId; ?></li>
                            <li><strong>Fecha:</strong> <?php echo date('d/m/Y H:i'); ?></li>
                            <li><strong>Total:</strong> <?php echo number_format($total, 2); ?> €</li>
                            <li><strong>Estado:</strong> <span class="badge bg-success">Pagado</span></li>
                        </ul>
                    </div>
                    
                    <p>Hemos enviado un correo electrónico con los detalles de tu compra. Puedes seguir el estado de tu pedido en tu área de cliente.</p>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Nota:</strong> Este es un pago ficticio para fines de demostración. No se ha realizado ningún cargo real a tu tarjeta.
                    </div>
                    
                    <div class="d-grid gap-2 mt-4">
                        <a href="tienda.php" class="btn btn-primary">
                            <i class="fas fa-shopping-bag me-2"></i>Seguir comprando
                        </a>
                        <a href="mis_compras.php" class="btn btn-outline-secondary">
                            <i class="fas fa-list me-2"></i>Ver mis compras
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/footer.php'; ?>
