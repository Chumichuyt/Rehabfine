<?php
session_start();
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/pedido_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/compra_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';

// Función para obtener el color del badge según el estado
function getBadgeColor($estado) {
    switch($estado) {
        case 'Completada':
            return 'success';
        case 'Enviada':
            return 'info';
        case 'Pendiente':
            return 'warning';
        case 'Cancelada':
            return 'danger';
        case 'Entregada':
            return 'primary';
        default:
            return 'secondary';
    }
}

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/public/pages/login.php');
    exit();
}

// Obtener pedidos antiguos (para compatibilidad)
$pedidoController = new Pedido_Controller();
$pedidos = $pedidoController->obtenerPedidosUsuario($_SESSION['usuario_id']);

// Obtener compras realizadas con el nuevo sistema
$compraController = new Compra_Controller();
$compras = $compraController->obtenerComprasUsuario($_SESSION['usuario_id']);

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Mis Compras</h1>
        <?php if (!empty($pedidos) || !empty($compras)): ?>
        <button id="btnBorrarHistorial" class="btn btn-danger">
            <i class="fas fa-trash-alt me-2"></i> Borrar historial
        </button>
        <?php endif; ?>
    </div>

    <?php if (empty($pedidos) && empty($compras)): ?>
        <div class="alert alert-info">
            No tienes compras realizadas. <a href="tienda.php">Ver productos</a>
        </div>
    <?php else: ?>
        <!-- Pestañas para navegar entre compras actuales y antiguas -->
        <ul class="nav nav-tabs mb-4" id="comprasTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="compras-actuales-tab" data-bs-toggle="tab" data-bs-target="#compras-actuales" type="button" role="tab" aria-controls="compras-actuales" aria-selected="true">Compras Actuales</button>
            </li>
            <?php if (!empty($pedidos)): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pedidos-antiguos-tab" data-bs-toggle="tab" data-bs-target="#pedidos-antiguos" type="button" role="tab" aria-controls="pedidos-antiguos" aria-selected="false">Pedidos Antiguos</button>
            </li>
            <?php endif; ?>
        </ul>

        <div class="tab-content" id="comprasTabContent">
            <!-- Compras actuales (nuevo sistema) -->
            <div class="tab-pane fade show active" id="compras-actuales" role="tabpanel" aria-labelledby="compras-actuales-tab">
                <?php if (empty($compras)): ?>
                    <div class="alert alert-info">
                        No tienes compras recientes. <a href="tienda.php">Ver productos</a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($compras as $compra): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">Compra #<?php echo $compra['id_compra']; ?></h5>
                                        <span class="badge bg-<?php echo getBadgeColor($compra['estado']); ?>">
                                            <?php echo ucfirst($compra['estado']); ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <div class="row mb-3">
                                            <div class="col-6">
                                                <strong>Fecha:</strong><br>
                                                <?php echo date('d/m/Y H:i', strtotime($compra['fecha_compra'])); ?>
                                            </div>
                                            <div class="col-6 text-end">
                                                <strong>Total:</strong><br>
                                                <?php echo number_format($compra['total'], 2); ?> €
                                            </div>
                                        </div>
                                        
                                        <h6>Productos y Servicios:</h6>
                                        <ul class="list-group list-group-flush mb-3">
                                            <?php 
                                            // Separar citas y productos
                                            $citas = [];
                                            $productos = [];
                                            
                                            foreach ($compra['detalles'] as $detalle) {
                                                if (isset($detalle['es_cita']) && $detalle['es_cita']) {
                                                    $citas[] = $detalle;
                                                } else {
                                                    $productos[] = $detalle;
                                                }
                                            }
                                            
                                            // Mostrar primero los productos
                                            foreach ($productos as $detalle): 
                                                // Obtener información del producto si no está disponible
                                                if (empty($detalle['nombre_producto'])) {
                                                    $db = Conexion::getInstance()->conectar();
                                                    $query = "SELECT nombre as nombre_producto, imagen_url FROM productos WHERE id_producto = ?";
                                                    $stmt = $db->prepare($query);
                                                    $stmt->execute([$detalle['id_producto']]);
                                                    $productoInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                                                    
                                                    if ($productoInfo) {
                                                        $detalle = array_merge($detalle, $productoInfo);
                                                    } else {
                                                        $detalle['nombre_producto'] = "Producto ID: {$detalle['id_producto']}";
                                                    }
                                                }
                                                
                                                $nombreProducto = !empty($detalle['nombre_producto']) ? $detalle['nombre_producto'] : "Producto ID: {$detalle['id_producto']}";
                                                $imagenUrl = !empty($detalle['imagen_url']) ? $detalle['imagen_url'] : '';
                                            ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <div class="d-flex align-items-center">
                                                        <?php if (!empty($imagenUrl)): ?>
                                                        <div class="me-3">
                                                            <img src="/tfg/rehabfine/public/uploads/productos/<?php echo htmlspecialchars($imagenUrl); ?>" 
                                                                 alt="<?php echo htmlspecialchars($nombreProducto); ?>" 
                                                                 style="width: 40px; height: 40px; object-fit: contain; border-radius: 4px;">
                                                        </div>
                                                        <?php else: ?>
                                                        <div class="me-3" style="width: 40px; height: 40px; background-color: #f8f9fa; display: flex; align-items: center; justify-content: center; border-radius: 4px;">
                                                            <i class="bi bi-box"></i>
                                                        </div>
                                                        <?php endif; ?>
                                                        <div>
                                                            <a href="verProducto.php?id=<?php echo $detalle['id_producto']; ?>" class="text-decoration-none">
                                                                <?php echo htmlspecialchars($nombreProducto); ?>
                                                            </a>
                                                            <small class="text-muted d-block">
                                                                Cantidad: <?php echo $detalle['cantidad']; ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <span><?php echo number_format($detalle['subtotal'], 2); ?> €</span>
                                                </li>
                                            <?php endforeach; ?>
                                            
                                            <!-- Mostrar las citas -->                                            
                                            <?php foreach ($citas as $cita): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-start">
                                                    <div class="ms-2 me-auto">
                                                        <div class="fw-bold">
                                                            <i class="bi bi-calendar-check me-2"></i>
                                                            <?php echo htmlspecialchars($cita['nombre_servicio'] ?? 'Consulta de Fisioterapia'); ?>
                                                        </div>
                                                        <div class="small">
                                                            <strong>Fecha:</strong> <?php echo isset($cita['fecha']) ? date('d/m/Y', strtotime($cita['fecha'])) : ''; ?><br>
                                                            <strong>Hora:</strong> <?php echo isset($cita['hora']) ? date('H:i', strtotime($cita['hora'])) : ''; ?><br>
                                                            <strong>Fisioterapeuta:</strong> <?php echo htmlspecialchars(($cita['nombre_fisioterapeuta'] ?? '') . ' ' . ($cita['apellidos_fisioterapeuta'] ?? '')); ?>
                                                        </div>
                                                        <?php if (isset($cita['id_cita'])): ?>
                                                        <a href="/tfg/rehabfine/app/views/paciente/sesion_virtual.php?id=<?php echo $cita['id_cita']; ?>" class="btn btn-sm btn-primary mt-2">
                                                            <i class="bi bi-camera-video"></i> Unirse a la sesión
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                    <span class="badge bg-primary rounded-pill"><?php echo number_format($cita['precio'] ?? $cita['precio_unitario'], 2); ?> €</span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>

                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <?php if (!empty($compra['direccion_envio'])): ?>
                                                    Dirección: <?php echo htmlspecialchars($compra['direccion_envio']); ?>
                                                <?php endif; ?>
                                                <?php if (!empty($compra['numero_seguimiento'])): ?>
                                                    <br>Seguimiento: <?php echo htmlspecialchars($compra['numero_seguimiento']); ?>
                                                <?php endif; ?>
                                            </small>
                                            <button class="btn btn-sm btn-outline-primary ver-compra" 
                                                    data-compra-id="<?php echo $compra['id_compra']; ?>">
                                                Ver detalles
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pedidos antiguos (sistema anterior) -->
            <?php if (!empty($pedidos)): ?>
            <div class="tab-pane fade" id="pedidos-antiguos" role="tabpanel" aria-labelledby="pedidos-antiguos-tab">
                <div class="row">
                    <?php foreach ($pedidos as $pedido): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Pedido #<?php echo $pedido['id_pedido']; ?></h5>
                                    <span class="badge bg-<?php echo $pedido['estado'] === 'Pagado' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($pedido['estado']); ?>
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <strong>Fecha:</strong><br>
                                            <?php echo date('d/m/Y H:i', strtotime($pedido['fecha'])); ?>
                                        </div>
                                        <div class="col-6 text-end">
                                            <strong>Total:</strong><br>
                                            <?php echo number_format($pedido['total'], 2); ?> €
                                        </div>
                                    </div>
                                    
                                    <h6>Productos y Servicios:</h6>
                                    <ul class="list-group list-group-flush mb-3">
                                        <?php 
                                        // Separar citas y productos
                                        $citas = [];
                                        $productos = [];
                                        
                                        foreach ($pedido['detalles'] as $detalle) {
                                            if (isset($detalle['es_cita']) && $detalle['es_cita']) {
                                                $citas[] = $detalle;
                                            } else {
                                                $productos[] = $detalle;
                                            }
                                        }
                                        
                                        // Mostrar primero los productos
                                        foreach ($productos as $detalle): 
                                        ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <?php echo htmlspecialchars($detalle['nombre_producto']); ?>
                                                    <small class="text-muted d-block">
                                                        Cantidad: <?php echo $detalle['cantidad']; ?>
                                                    </small>
                                                </div>
                                                <span><?php echo number_format($detalle['precio_unitario'] * $detalle['cantidad'], 2); ?> €</span>
                                            </li>
                                        <?php endforeach; ?>
                                        
                                        <!-- Mostrar las citas -->
                                        <?php foreach ($citas as $cita): ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                                <div class="ms-2 me-auto">
                                                    <div class="fw-bold">
                                                        <i class="bi bi-calendar-check me-2"></i>
                                                        <?php echo htmlspecialchars($cita['nombre_servicio'] ?? 'Consulta de Fisioterapia'); ?>
                                                    </div>
                                                    <div class="small">
                                                        <strong>Fecha:</strong> <?php echo isset($cita['fecha']) ? date('d/m/Y', strtotime($cita['fecha'])) : ''; ?><br>
                                                        <strong>Hora:</strong> <?php echo isset($cita['hora']) ? date('H:i', strtotime($cita['hora'])) : ''; ?><br>
                                                        <strong>Fisioterapeuta:</strong> <?php echo htmlspecialchars(($cita['nombre_fisioterapeuta'] ?? '') . ' ' . ($cita['apellidos_fisioterapeuta'] ?? '')); ?>
                                                    </div>
                                                    <?php if (isset($cita['id_cita'])): ?>
                                                    <a href="/tfg/rehabfine/app/views/paciente/sesion_virtual.php?id=<?php echo $cita['id_cita']; ?>" class="btn btn-sm btn-primary mt-2">
                                                        <i class="bi bi-camera-video"></i> Unirse a la sesión
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="badge bg-primary rounded-pill"><?php echo number_format($cita['precio'] ?? $cita['precio_unitario'], 2); ?> €</span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            Dirección: <?php echo htmlspecialchars($pedido['direccion_envio']); ?>
                                        </small>
                                        <button class="btn btn-sm btn-outline-primary ver-detalles" 
                                                data-pedido-id="<?php echo $pedido['id_pedido']; ?>">
                                            Ver detalles
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal para ver detalles del pedido -->
<div class="modal fade" id="detallesPedidoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles del Pedido</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detallesPedidoContenido">
                <!-- El contenido se cargará dinámicamente -->
            </div>
        </div>
    </div>
</div>

<script>
// Función JavaScript para obtener el color del badge según el estado (para uso en eventos del DOM)
function getBadgeColorJS(estado) {
    switch(estado) {
        case 'Completada':
            return 'success';
        case 'Enviada':
            return 'info';
        case 'Pendiente':
            return 'warning';
        case 'Cancelada':
            return 'danger';
        case 'Entregada':
            return 'primary';
        default:
            return 'secondary';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('detallesPedidoModal'));
    
    // Manejar el borrado del historial de compras
    const btnBorrarHistorial = document.getElementById('btnBorrarHistorial');
    if (btnBorrarHistorial) {
        btnBorrarHistorial.addEventListener('click', function() {
            if (confirm('¿Estás seguro de que deseas borrar todo tu historial de compras? Esta acción no se puede deshacer.')) {
                // Mostrar indicador de carga
                this.disabled = true;
                this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Borrando...';
                
                fetch('borrar_historial_compras.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        usuario_id: <?php echo $_SESSION['usuario_id']; ?>
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error de red o servidor: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        alert('Historial de compras borrado correctamente');
                        // Recargar la página para mostrar los cambios
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'No se pudo borrar el historial'));
                        this.disabled = false;
                        this.innerHTML = '<i class="fas fa-trash-alt me-2"></i> Borrar historial';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al borrar el historial: ' + error.message);
                    this.disabled = false;
                    this.innerHTML = '<i class="fas fa-trash-alt me-2"></i> Borrar historial';
                });
            }
        });
    }
    
    // Manejar click en botones de ver detalles de pedidos antiguos
    document.querySelectorAll('.ver-detalles').forEach(button => {
        button.addEventListener('click', function() {
            const pedidoId = this.dataset.pedidoId;
            
            // Mostrar loading
            document.getElementById('detallesPedidoContenido').innerHTML = 
                '<div class="text-center"><div class="spinner-border" role="status"></div></div>';
            
            modal.show();
            
            // Cargar detalles del pedido
            fetch('obtener_detalle_pedido.php?id=' + pedidoId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('detallesPedidoContenido').innerHTML = data.html;
                    } else {
                        document.getElementById('detallesPedidoContenido').innerHTML = 
                            '<div class="alert alert-danger">Error al cargar los detalles del pedido</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('detallesPedidoContenido').innerHTML = 
                        '<div class="alert alert-danger">Error al cargar los detalles del pedido</div>';
                });
        });
    });
    
    // Manejar click en botones de ver detalles de compras actuales
    document.querySelectorAll('.ver-compra').forEach(button => {
        button.addEventListener('click', function() {
            const compraId = this.dataset.compraId;
            
            // Mostrar loading
            document.getElementById('detallesPedidoContenido').innerHTML = 
                '<div class="text-center"><div class="spinner-border" role="status"></div></div>';
            
            modal.show();
            
            // Cargar detalles de la compra
            fetch('/tfg/rehabfine/app/views/paciente/obtener_detalle_compra.php?id=' + compraId, {
                credentials: 'same-origin' // Incluir cookies en la solicitud
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('detallesPedidoContenido').innerHTML = data.html;
                    } else {
                        document.getElementById('detallesPedidoContenido').innerHTML = 
                            '<div class="alert alert-danger">Error al cargar los detalles de la compra</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('detallesPedidoContenido').innerHTML = 
                        '<div class="alert alert-danger">Error al cargar los detalles de la compra</div>';
                });
        });
    });
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>