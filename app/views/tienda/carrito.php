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

$items = [];
$total = 0;

if (isset($_SESSION['usuario_id'])) {
    $carritoController = new CarritoController();
    $resultado = $carritoController->obtenerCarrito($_SESSION['usuario_id']);

    if ($resultado['success']) {
        $items = $resultado['items'];
        $total = $resultado['total'];
    } else {
        // Manejar el error si la obtención del carrito falla para un usuario logueado
        $_SESSION['error'] = $resultado['error'];
        // Considerar redirigir o mostrar un mensaje de error apropiado
    }
}

?>

<?php include dirname(dirname(__FILE__)) . '/components/cabecera.php'; ?>

    <div class="container py-5">
        <h1 class="mb-4">Mi Carrito</h1>
        
        <?php if (isset($_SESSION['pago_exitoso'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $_SESSION['pago_exitoso']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['pago_exitoso']); endif; ?>
        
        <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="alert alert-<?php echo $_SESSION['tipo_mensaje']; ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-<?php echo $_SESSION['tipo_mensaje'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i> <?php echo $_SESSION['mensaje']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['mensaje']); unset($_SESSION['tipo_mensaje']); endif; ?>


        <?php if (empty($items)): ?>
            <div class="alert alert-info">
                Tu carrito está vacío. <a href="tienda.php">Ver productos</a> o <a href="fisioterapia-virtual.php">solicitar una consulta</a>.
            </div>
        <?php else: ?>
            <div class="row">
                <div class="col-md-8">
                    <?php 
                    error_log("Items en la vista del carrito: " . print_r($items, true));
                    foreach ($items as $item): 
                        error_log("Procesando item: " . print_r($item, true));
                    ?>
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <?php if ($item['tipo'] === 'cita'): ?>
                                        <!-- Información de la cita -->
                                        <div class="me-3">
                                            <div style="width: 60px; height: 60px; background-color: #e6f7ff; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-calendar-check text-primary"></i>
                                            </div>
                                            <?php if (isset($item['estado']) && $item['estado'] == 'pendiente'): ?>
                                            <span class="badge bg-warning mt-1 d-block">Pendiente</span>
                                            <?php elseif (isset($item['estado']) && $item['estado'] == 'confirmada'): ?>
                                            <span class="badge bg-success mt-1 d-block">Confirmada</span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h5 class="card-title"><?php echo htmlspecialchars($item['nombre'] ?? 'Cita Virtual'); ?></h5>
                                            <p class="card-text">
                                                <?php if (isset($item['fecha'])): ?>
                                                <strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($item['fecha'])); ?><br>
                                                <?php endif; ?>
                                                <?php if (isset($item['hora'])): ?>
                                                <strong>Hora:</strong> <?php echo $item['hora']; ?><br>
                                                <?php endif; ?>
                                                <strong>Tipo:</strong> <?php echo htmlspecialchars($item['tipo_sesion'] ?? 'Virtual'); ?>
                                                <?php if (isset($item['notas']) && !empty($item['notas'])): ?><br>
                                                <strong>Notas:</strong> <?php echo htmlspecialchars($item['notas']); ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <?php elseif ($item['tipo'] === 'servicio'): ?>
                                        <!-- Información del servicio -->
                                        <?php 
                                        // Verificar si es un servicio recién agregado
                                        $esServicioNuevo = isset($_SESSION['servicio_agregado']) && $_SESSION['servicio_agregado'] === true;
                                        // Eliminar la marca de servicio nuevo para futuras cargas
                                        if ($esServicioNuevo) {
                                            unset($_SESSION['servicio_agregado']);
                                        }
                                        ?>
                                        <div class="me-3">
                                            <div style="width: 60px; height: 60px; background-color: <?php echo $esServicioNuevo ? '#d1f8d1' : '#e6f7ff'; ?>; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-hand-holding-medical text-<?php echo $esServicioNuevo ? 'success' : 'primary'; ?>"></i>
                                            </div>
                                            <?php if ($esServicioNuevo): ?>
                                            <span class="badge bg-success mt-1 d-block">Nuevo</span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h5 class="card-title">
                                                <?php echo htmlspecialchars($item['nombre_servicio'] ?? 'Servicio de Fisioterapia'); ?>
                                                <?php if ($esServicioNuevo): ?>
                                                <span class="badge bg-success ms-2">¡Agregado!</span>
                                                <?php endif; ?>
                                            </h5>
                                            <p class="card-text">
                                                <?php if (!empty($item['fecha_servicio'])): ?>
                                                <strong>Fecha preferida:</strong> <?php echo date('d/m/Y', strtotime($item['fecha_servicio'])); ?><br>
                                                <?php endif; ?>
                                                <?php if (!empty($item['hora_servicio'])): ?>
                                                <strong>Hora preferida:</strong> <?php echo $item['hora_servicio']; ?><br>
                                                <?php endif; ?>
                                                <strong>Tipo:</strong> <?php echo htmlspecialchars($item['tipo_servicio'] ?? 'Servicio de fisioterapia'); ?><br>
                                                <?php if (!empty($item['descripcion_servicio'])): ?>
                                                <strong>Detalles:</strong> <?php echo htmlspecialchars($item['descripcion_servicio']); ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <?php elseif ($item['tipo'] === 'producto'): ?>
                                        <!-- Imagen del producto -->
                                        <div class="me-3">
                                            <?php if (!empty($item['imagen_url'])): ?>
                                                <img src="/tfg/rehabfine/public/uploads/productos/<?php echo htmlspecialchars($item['imagen_url']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['nombre']); ?>" 
                                                     style="width: 60px; height: 60px; object-fit: contain; border-radius: 4px;">
                                            <?php else: ?>
                                                <div style="width: 60px; height: 60px; background-color: #f8f9fa; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-box text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h5 class="card-title">
                                                <a href="verProducto.php?id=<?php echo $item['producto_id']; ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($item['nombre']); ?>
                                                </a>
                                            </h5>
                                            <p class="card-text">
                                                Precio unitario: <?php echo number_format($item['precio'], 2); ?> €<br>
                                                Cantidad: <?php echo $item['cantidad']; ?>
                                            </p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <?php if ($item['tipo'] === 'producto'): ?>
                                            <p class="h5"><?php echo number_format($item['precio'] * $item['cantidad'], 2); ?> €</p>
                                            <button class="btn btn-sm btn-outline-danger eliminar-item" 
                                                    data-producto-id="<?php echo $item['producto_id']; ?>">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Resumen del Pedido</h5>
                            
                            <?php 
                            // Contar tipos de items
                            $numProductos = 0;
                            $numServicios = 0;
                            $numCitas = 0;
                            $subtotalProductos = 0;
                            $subtotalServicios = 0;
                            $subtotalCitas = 0;
                            
                            foreach ($items as $item) {
                                if ($item['tipo'] === 'producto') {
                                    $numProductos++;
                                    $subtotalProductos += $item['precio'] * $item['cantidad'];
                                } elseif ($item['tipo'] === 'servicio') {
                                    $numServicios++;
                                    $subtotalServicios += $item['precio'];
                                } elseif ($item['tipo'] === 'cita') {
                                    $numCitas++;
                                    $subtotalCitas += $item['precio'];
                                }
                            }
                            ?>
                            
                            <div class="mb-3">
                                <small class="text-muted">Detalles del carrito:</small>
                                <ul class="list-group list-group-flush mt-2">
                                    <?php if ($numProductos > 0): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center p-2">
                                        <span>Productos (<?php echo $numProductos; ?>)</span>
                                        <span><?php echo number_format($subtotalProductos, 2); ?> €</span>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php if ($numServicios > 0): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center p-2 bg-light">
                                        <span>Servicios (<?php echo $numServicios; ?>)</span>
                                        <span><?php echo number_format($subtotalServicios, 2); ?> €</span>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php if ($numCitas > 0): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center p-2">
                                        <span>Citas (<?php echo $numCitas; ?>)</span>
                                        <span><?php echo number_format($subtotalCitas, 2); ?> €</span>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-3">
                                <span>Subtotal:</span>
                                <span><?php echo number_format($total, 2); ?> €</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <span class="h5">Total:</span>
                                <span class="h5"><?php echo number_format($total, 2); ?> €</span>
                            </div>
                            <form action="/tfg/rehabfine/app/views/tienda/pago.php" method="POST">
                                <input type="hidden" name="total" value="<?php echo $total; ?>">
                                <button type="submit" class="btn btn-primary w-100" id="procederPago">
                                    Proceder al Pago
                                </button>
                            </form>
                            
                            <?php if ($numServicios > 0 || $numCitas > 0): ?>
                            <div class="mt-3">
                                <a href="/tfg/rehabfine/app/views/paciente/mis_citas_virtuales.php" class="btn btn-outline-info w-100">
                                    <i class="fas fa-calendar-check me-2"></i> Ver mis citas programadas
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
    
    <!-- Bootstrap ya se carga en el header.php -->
    <script>
    const isLoggedIn = <?php echo isset($_SESSION['usuario_id']) ? 'true' : 'false'; ?>;

    document.addEventListener('DOMContentLoaded', function() {
        // Manejar eliminación de productos
        const botonesEliminar = document.querySelectorAll('.eliminar-item');
        botonesEliminar.forEach(boton => {
            boton.addEventListener('click', function() {
                const productoId = this.dataset.productoId;
                if (confirm('¿Estás seguro de que deseas eliminar este producto del carrito?')) {
                    console.log('Intentando eliminar producto ID:', productoId);
                    fetch('eliminar_del_carrito.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'producto_id=' + productoId
                    })
                    .then(response => {
                        console.log('Respuesta recibida:', response);
                        if (!response.ok) {
                            throw new Error('Error en la respuesta del servidor: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('Datos recibidos:', data);
                        if (data.success) {
                            // Actualizar contador del carrito sin recargar la página
                            const contadorCarrito = document.querySelector('.contador-carrito');
                            if (contadorCarrito && data.total_items > 0) {
                                contadorCarrito.textContent = data.total_items;
                            } else if (contadorCarrito && data.total_items === 0) {
                                contadorCarrito.style.display = 'none';
                            }
                            
                            // Eliminar el elemento del DOM
                            const cardElement = boton.closest('.card');
                            if (cardElement) {
                                cardElement.remove();
                                
                                // Verificar si hay más productos en el carrito
                                const remainingCards = document.querySelectorAll('.card');
                                if (remainingCards.length === 0) {
                                    // Si no hay más productos, mostrar mensaje de carrito vacío
                                    const carritoContainer = document.querySelector('.col-md-8');
                                    const totalContainer = document.querySelector('.col-md-4');
                                    
                                    if (carritoContainer) {
                                        carritoContainer.innerHTML = '<div class="alert alert-info">Tu carrito está vacío. <a href="tienda.php">Ver productos</a> o <a href="../paciente/fisioterapia_virtual.php">solicitar una consulta</a>.</div>';
                                    }
                                    
                                    if (totalContainer) {
                                        totalContainer.style.display = 'none';
                                    }
                                } else {
                                    // Recalcular el total si aún hay productos
                                    let nuevoTotal = 0;
                                    document.querySelectorAll('.subtotal').forEach(elem => {
                                        nuevoTotal += parseFloat(elem.dataset.valor || 0);
                                    });
                                    document.getElementById('total').textContent = nuevoTotal.toFixed(2) + ' €';
                                }
                            }
                        } else {
                            alert(data.error || 'Error al eliminar el producto');
                        }
                    })
                    .catch(error => {
                        console.error('Error detallado:', error);
                        alert('Error al eliminar el producto: ' + error.message);
                    });
                }
            });
        });
        
        // Manejar eliminación de citas
        const botonesEliminarCita = document.querySelectorAll('.eliminar-cita');
        botonesEliminarCita.forEach(boton => {
            boton.addEventListener('click', function() {
                const citaId = this.dataset.citaId;
                if (confirm('¿Estás seguro de que deseas eliminar esta cita del carrito?')) {
                    console.log('Intentando eliminar cita ID:', citaId);
                    fetch('eliminar_cita_del_carrito.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'cita_id=' + citaId
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Error en la respuesta del servidor: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.error || 'Error al eliminar la cita');
                        }
                    })
                    .catch(error => {
                        console.error('Error detallado:', error);
                        alert('Error al eliminar la cita: ' + error.message);
                    });
                }
            });
        });
        
        // Manejar eliminación de servicios
        const botonesEliminarServicio = document.querySelectorAll('.eliminar-servicio');
        botonesEliminarServicio.forEach(boton => {
            boton.addEventListener('click', function() {
                const servicioId = this.dataset.id;
                if (confirm('¿Estás seguro de que deseas eliminar este servicio del carrito?')) {
                    console.log('Intentando eliminar servicio ID:', servicioId);
                    fetch('eliminar_servicio_del_carrito.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + servicioId
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Error en la respuesta del servidor: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.error || 'Error al eliminar el servicio');
                        }
                    })
                    .catch(error => {
                        console.error('Error detallado:', error);
                        alert('Error al eliminar el servicio: ' + error.message);
                    });
                }
            });
        });

        // Manejar proceder al pago
        document.getElementById('procederPago').addEventListener('click', function() {
            if (isLoggedIn) {
                // Redirigir a la página de pago
                window.location.href = 'pago.php';
            } else {
                // Redirigir al login si no está logueado
                window.location.href = 'login.php'; // O la URL de tu página de login
            }
        });
    });
    </script>