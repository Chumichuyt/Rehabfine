<?php
include dirname(dirname(__FILE__)) . '/components/cabecera.php';

// Verificar si hay un ID de pedido
$pedidoId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Si no hay ID, redirigir a la página principal
if ($pedidoId <= 0) {
    header('Location: /tfg/rehabfine/app/views/paciente/index.php');
    exit;
}

// Obtener detalles del pedido si es necesario
require_once dirname(dirname(__DIR__)) . '/controllers/pedido_Controller.php';
$pedidoController = new Pedido_Controller();
$resultado = $pedidoController->obtenerPedido($pedidoId);
$pedido = $resultado['success'] ? $resultado['pedido'] : null;
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card shadow border-success">
                <div class="card-header bg-success text-white">
                    <h2 class="h4 mb-0">¡Solicitud Enviada Correctamente!</h2>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                    </div>
                    
                    <div class="alert alert-success">
                        <p class="mb-0">Tu solicitud de servicio ha sido recibida y está siendo procesada. Un administrador revisará tu solicitud y te contactará pronto.</p>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Detalles de la Solicitud</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Número de Referencia:</strong> #<?php echo $pedidoId; ?></p>
                            <?php if ($pedido): ?>
                                <p><strong>Fecha de Solicitud:</strong> <?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'] ?? date('Y-m-d H:i:s'))); ?></p>
                                <p><strong>Estado:</strong> <span class="badge bg-warning text-dark">Pendiente de Aprobación</span></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <h5>¿Qué sigue?</h5>
                        <ol class="mb-0">
                            <li>Un administrador revisará tu solicitud.</li>
                            <li>Recibirás un correo electrónico con la confirmación o información adicional.</li>
                            <li>Una vez aprobada, podrás realizar el pago correspondiente.</li>
                            <li>Después del pago, se te asignará un fisioterapeuta y una cita virtual.</li>
                        </ol>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-center mt-4">
                        <a href="/tfg/rehabfine/app/views/paciente/index.php" class="btn btn-primary">Volver al Inicio</a>
                        <?php if (isset($_SESSION['usuario_id'])): ?>
                            <a href="/tfg/rehabfine/app/views/paciente/mis_pedidos.php" class="btn btn-outline-primary">Ver Mis Pedidos</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include dirname(dirname(__FILE__)) . '/components/footer.php';
?>
