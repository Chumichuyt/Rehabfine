<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/pedido_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    // Guardar la URL actual para redirigir después del login
    $_SESSION['redirect_after_login'] = $_SERVER['PHP_SELF'];
    header('Location: login.php');
    exit();
}

// Obtener los pedidos del usuario
$pedidoController = new Pedido_Controller();
$pedidos = $pedidoController->obtenerPedidosPorUsuario($_SESSION['usuario_id']);

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <h1 class="mb-4">Mis Pedidos</h1>
    
    <?php if (empty($pedidos)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            No tienes pedidos realizados. <a href="tienda.php">Ir a la tienda</a> para comenzar a comprar.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Nº Pedido</th>
                        <th>Fecha</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $pedido): ?>
                        <tr>
                            <td>#<?php echo $pedido['id_pedido']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($pedido['fecha'])); ?></td>
                            <td><?php echo number_format($pedido['total'], 2); ?> €</td>
                            <td>
                                <?php 
                                $badgeClass = 'bg-secondary';
                                switch ($pedido['estado']) {
                                    case 'Pagado':
                                        $badgeClass = 'bg-success';
                                        break;
                                    case 'En proceso':
                                        $badgeClass = 'bg-primary';
                                        break;
                                    case 'Enviado':
                                        $badgeClass = 'bg-info';
                                        break;
                                    case 'Entregado':
                                        $badgeClass = 'bg-success';
                                        break;
                                    case 'Cancelado':
                                        $badgeClass = 'bg-danger';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $badgeClass; ?>"><?php echo $pedido['estado']; ?></span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary ver-detalles" 
                                        data-pedido-id="<?php echo $pedido['id_pedido']; ?>"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#modalDetallesPedido">
                                    <i class="fas fa-eye"></i> Ver detalles
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Modal para mostrar detalles del pedido -->
        <div class="modal fade" id="modalDetallesPedido" tabindex="-1" aria-labelledby="modalDetallesPedidoLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalDetallesPedidoLabel">Detalles del Pedido</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                            <p>Cargando detalles...</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Manejar clic en botón de ver detalles
    const botonesVerDetalles = document.querySelectorAll('.ver-detalles');
    const modalBody = document.querySelector('#modalDetallesPedido .modal-body');
    
    botonesVerDetalles.forEach(boton => {
        boton.addEventListener('click', function() {
            const pedidoId = this.dataset.pedidoId;
            
            // Mostrar spinner de carga
            modalBody.innerHTML = `
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p>Cargando detalles...</p>
                </div>
            `;
            
            // Cargar los detalles del pedido
            fetch('obtener_detalle_pedido.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `pedido_id=${pedidoId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let html = `
                        <div class="mb-3">
                            <h6>Información del Pedido</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Número de Pedido:</strong> #${data.pedido.id_pedido}</p>
                                    <p><strong>Fecha:</strong> ${new Date(data.pedido.fecha).toLocaleString()}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Estado:</strong> <span class="badge bg-success">${data.pedido.estado}</span></p>
                                    <p><strong>Total:</strong> ${parseFloat(data.pedido.total).toFixed(2)} €</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <h6>Dirección de Envío</h6>
                            <p>${data.pedido.direccion_envio}</p>
                            <p><strong>Teléfono:</strong> ${data.pedido.telefono_contacto}</p>
                        </div>
                        
                        <div class="mb-3">
                            <h6>Productos</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>Precio</th>
                                            <th>Cantidad</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                    `;
                    
                    data.detalles.forEach(item => {
                        const subtotal = item.precio_unitario * item.cantidad;
                        html += `
                            <tr>
                                <td>${item.nombre_producto}</td>
                                <td>${parseFloat(item.precio_unitario).toFixed(2)} €</td>
                                <td>${item.cantidad}</td>
                                <td>${subtotal.toFixed(2)} €</td>
                            </tr>
                        `;
                    });
                    
                    html += `
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3" class="text-end">Total:</th>
                                            <th>${parseFloat(data.pedido.total).toFixed(2)} €</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    `;
                    
                    modalBody.innerHTML = html;
                } else {
                    modalBody.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            ${data.error || 'Error al cargar los detalles del pedido'}
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                modalBody.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        Error de conexión. Por favor, inténtalo de nuevo.
                    </div>
                `;
            });
        });
    });
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
