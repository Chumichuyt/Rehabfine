<?php
session_start();
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/carrito_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    // Guardar la URL actual para redirigir después del login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Verificar si hay un mensaje de éxito
$mensajeExito = '';
if (isset($_SESSION['pago_exitoso'])) {
    $mensajeExito = $_SESSION['pago_exitoso'];
    unset($_SESSION['pago_exitoso']);
}

$items = [];
$total = 0;

$carritoController = new CarritoController();
$resultado = $carritoController->obtenerCarrito($_SESSION['usuario_id']);

if ($resultado['success']) {
    $items = $resultado['items'];
    $total = $resultado['total'];
    
    // Si el carrito está vacío y no hay mensaje de éxito, redirigir a la página del carrito
    if (empty($items) && empty($mensajeExito)) {
        header('Location: carrito.php');
        exit();
    }
} else {
    $_SESSION['error'] = $resultado['error'] ?? 'Error al obtener el carrito';
    header('Location: carrito.php');
    exit();
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <h1 class="mb-4">Finalizar Compra</h1>
    
    <?php if (!empty($mensajeExito)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo $mensajeExito; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Datos de Pago</h5>
                </div>
                <div class="card-body">
                    <form id="formPago" action="procesar_pago.php" method="POST">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre del titular</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="numeroTarjeta" class="form-label">Número de tarjeta</label>
                            <input type="text" class="form-control" id="numeroTarjeta" name="numeroTarjeta" 
                                   placeholder="XXXX XXXX XXXX XXXX" maxlength="19" required>
                            <div class="form-text">Este es un pago ficticio, puedes usar cualquier número.</div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="fechaExpiracion" class="form-label">Fecha de expiración</label>
                                <input type="text" class="form-control" id="fechaExpiracion" name="fechaExpiracion" 
                                       placeholder="MM/AA" maxlength="5" required>
                            </div>
                            <div class="col-md-6">
                                <label for="cvv" class="form-label">CVV</label>
                                <input type="text" class="form-control" id="cvv" name="cvv" 
                                       placeholder="123" maxlength="3" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="direccion" class="form-label">Dirección de envío</label>
                            <textarea class="form-control" id="direccion" name="direccion" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono de contacto</label>
                            <input type="tel" class="form-control" id="telefono" name="telefono" required>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary" id="btnPagar">
                                <i class="fas fa-credit-card me-2"></i>Pagar <?php echo number_format($total, 2); ?> €
                            </button>
                            <a href="carrito.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Volver al carrito
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Resumen del Pedido</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6>Productos (<?php echo count($items); ?>)</h6>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($items as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <span><?php echo htmlspecialchars($item['nombre']); ?></span>
                                        <small class="d-block text-muted">Cantidad: <?php echo $item['cantidad']; ?></small>
                                    </div>
                                    <span><?php echo number_format($item['precio'] * $item['cantidad'], 2); ?> €</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span><?php echo number_format($total, 2); ?> €</span>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Envío:</span>
                        <span>Gratis</span>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between mb-0">
                        <span class="h5">Total:</span>
                        <span class="h5"><?php echo number_format($total, 2); ?> €</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Formatear número de tarjeta con espacios cada 4 dígitos
    document.getElementById('numeroTarjeta').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
        let formattedValue = '';
        
        for (let i = 0; i < value.length; i++) {
            if (i > 0 && i % 4 === 0) {
                formattedValue += ' ';
            }
            formattedValue += value[i];
        }
        
        e.target.value = formattedValue;
    });
    
    // Formatear fecha de expiración como MM/AA
    document.getElementById('fechaExpiracion').addEventListener('input', function(e) {
        let value = e.target.value.replace(/[^0-9]/gi, '');
        
        if (value.length > 2) {
            value = value.substring(0, 2) + '/' + value.substring(2, 4);
        }
        
        e.target.value = value;
    });
    
    // Validar que el CVV solo contenga números
    document.getElementById('cvv').addEventListener('input', function(e) {
        e.target.value = e.target.value.replace(/[^0-9]/gi, '');
    });
    
    // Validar el formulario antes de enviar
    document.getElementById('formPago').addEventListener('submit', function(e) {
        const numeroTarjeta = document.getElementById('numeroTarjeta').value.replace(/\s+/g, '');
        const fechaExpiracion = document.getElementById('fechaExpiracion').value;
        const cvv = document.getElementById('cvv').value;
        
        if (numeroTarjeta.length < 16) {
            alert('Por favor, introduce un número de tarjeta válido de 16 dígitos.');
            e.preventDefault();
            return;
        }
        
        if (!fechaExpiracion.match(/^\d{2}\/\d{2}$/)) {
            alert('Por favor, introduce una fecha de expiración válida en formato MM/AA.');
            e.preventDefault();
            return;
        }
        
        if (cvv.length < 3) {
            alert('Por favor, introduce un CVV válido de 3 dígitos.');
            e.preventDefault();
            return;
        }
    });
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
