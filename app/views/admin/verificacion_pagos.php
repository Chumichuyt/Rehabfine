<?php
require_once '../../../config/config.php';
require_once '../../controllers/pedido_Controller.php';
require_once '../../controllers/usuario_Controller.php';

// Verificar si el usuario es administrador
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit;
}

// Verificar si el usuario es realmente un administrador por su email
if (!isset($_SESSION['email']) || $_SESSION['email'] !== 'admin@rehabfine.com') {
    header('Location: /tfg/rehabfine/app/views/paciente/inicio.php');
    exit;
}

$pedidoController = new Pedido_Controller();
$usuarioController = new Usuario_Controller();

// Procesar la acción de aceptar pago
$mensaje = '';
if (isset($_POST['aceptar_pago'])) {
    if (isset($_POST['id_pedido']) && isset($_POST['tipo'])) {
        $id = $_POST['id_pedido'];
        $tipo = $_POST['tipo'];
        
        if ($tipo === 'pedido') {
            // Es un pedido normal
            $resultado = $pedidoController->actualizarEstadoPedido($id, 'pagado');
            
            if ($resultado['success']) {
                // Obtener el ID del usuario que realizó el pedido
                $usuario_id = $pedidoController->obtenerUsuarioPorPedido($id);
                
                if ($usuario_id) {
                    // Actualizar el estado del usuario para permitirle acceder a funcionalidades adicionales
                    $db = Conexion::getInstance()->conectar();
                    $query = "UPDATE usuarios SET servicio_activo = 1 WHERE id_usuario = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$usuario_id]);
                    
                    $mensaje = "El pago del pedido #$id ha sido aceptado correctamente. El usuario ahora tiene acceso a seguimientos y llamadas.";
                } else {
                    $mensaje = "El pago del pedido #$id ha sido aceptado correctamente, pero no se pudo habilitar el acceso a servicios adicionales.";
                }
            } else {
                $mensaje = "Error al aceptar el pago del pedido: " . $resultado['message'];
            }
        } else if ($tipo === 'compra') {
            // Es una compra
            try {
                $db = Conexion::getInstance()->conectar();
                $query = "UPDATE compras_realizadas SET estado = 'pagado' WHERE id_compra = ?";
                $stmt = $db->prepare($query);
                $resultado = $stmt->execute([$id]);
                
                if ($resultado) {
                    // Obtener el ID del usuario que realizó la compra
                    $queryUsuario = "SELECT id_usuario FROM compras_realizadas WHERE id_compra = ?";
                    $stmtUsuario = $db->prepare($queryUsuario);
                    $stmtUsuario->execute([$id]);
                    $usuario_id = $stmtUsuario->fetchColumn();
                    
                    if ($usuario_id) {
                        // Actualizar el estado del usuario para permitirle acceder a funcionalidades adicionales
                        $query = "UPDATE usuarios SET servicio_activo = 1 WHERE id_usuario = ?";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$usuario_id]);
                        
                        $mensaje = "El pago de la compra #$id ha sido aceptado correctamente. El usuario ahora tiene acceso a seguimientos y llamadas.";
                    } else {
                        $mensaje = "El pago de la compra #$id ha sido aceptado correctamente, pero no se pudo habilitar el acceso a servicios adicionales.";
                    }
                } else {
                    $mensaje = "Error al aceptar el pago de la compra #$id.";
                }
            } catch (Exception $e) {
                $mensaje = "Error al aceptar el pago: " . $e->getMessage();
                error_log("Error al actualizar estado de compra: " . $e->getMessage());
            }
        }
    } else {
        $mensaje = "Error: Datos incompletos para procesar el pago.";
    }
}

// Obtener todos los pedidos pendientes de pago
$pedidos = $pedidoController->obtenerPedidosPorEstado('pendiente');

// También verificar si hay compras pendientes en la tabla compras_realizadas
require_once '../../controllers/compra_Controller.php';
$compraController = new Compra_Controller();

// Obtener compras pendientes
try {
    $db = Conexion::getInstance()->conectar();
    $query = "SELECT * FROM compras_realizadas WHERE estado = 'Pendiente'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $comprasPendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convertir el formato de compras al formato de pedidos para mostrarlos en la misma tabla
    foreach ($comprasPendientes as $compra) {
        $pedidos[] = [
            'id_pedido' => $compra['id_compra'],
            'usuario_id' => $compra['id_usuario'],
            'fecha_pedido' => $compra['fecha_compra'],
            'total' => $compra['total'],
            'estado' => $compra['estado'],
            'metodo_pago' => $compra['metodo_pago'] ?? 'Tarjeta',
            'es_compra' => true // Para identificar que es una compra y no un pedido
        ];
    }
} catch (Exception $e) {
    error_log("Error al obtener compras pendientes: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación de Pagos - RehabFine</title>
    <link rel="stylesheet" href="/tfg/rehabfine/public/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/tfg/rehabfine/public/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php include '../components/cabecera.php'; ?>
    
    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-md-8">
                <h1 class="mb-3">Verificación de Pagos</h1>
                <p class="text-muted">Gestione los pagos pendientes de verificación.</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="/tfg/rehabfine/app/views/admin/dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Volver al Dashboard
                </a>
            </div>
        </div>
        
        <?php if (!empty($mensaje)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $mensaje; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Pagos Pendientes de Verificación</h5>
            </div>
            <div class="card-body">
                <?php if (empty($pedidos)): ?>
                <div class="alert alert-info mb-0">
                    No hay pagos pendientes de verificación en este momento.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Tipo</th>
                                <th>Cliente</th>
                                <th>Fecha</th>
                                <th>Total</th>
                                <th>Método de Pago</th>
                                <th>Detalles</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidos as $pedido): ?>
                            <?php 
                                // Obtener información del cliente
                                $cliente = $usuarioController->obtenerUsuarioPorId($pedido['usuario_id']);
                                $nombreCliente = 'Cliente #' . $pedido['usuario_id'];
                                
                                if ($cliente) {
                                    $nombre = $cliente['nombre'] ?? '';
                                    $apellidos = $cliente['apellidos'] ?? '';
                                    $nombreCliente = trim("$nombre $apellidos");
                                    
                                    // Si después de todo no hay nombre, usar el ID
                                    if (empty($nombreCliente)) {
                                        $nombreCliente = 'Cliente #' . $pedido['usuario_id'];
                                    }
                                }
                            ?>
                            <tr>
                                <td>#<?php echo $pedido['id_pedido']; ?></td>
                                <td>
                                    <?php if (isset($pedido['es_compra']) && $pedido['es_compra']): ?>
                                        <span class="badge bg-info">Compra</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Pedido</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($nombreCliente); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?></td>
                                <td><?php echo number_format($pedido['total'], 2); ?> €</td>
                                <td><?php echo htmlspecialchars($pedido['metodo_pago']); ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detalleModal<?php echo $pedido['id_pedido']; ?>">
                                        <i class="fas fa-eye me-1"></i>Ver
                                    </button>
                                </td>
                                <td>
                                    <form method="post" action="" class="d-inline" onsubmit="return confirm('¿Está seguro de aceptar este pago?');">
                                        <input type="hidden" name="id_pedido" value="<?php echo $pedido['id_pedido']; ?>">
                                        <input type="hidden" name="tipo" value="<?php echo isset($pedido['es_compra']) && $pedido['es_compra'] ? 'compra' : 'pedido'; ?>">
                                        <button type="submit" name="aceptar_pago" class="btn btn-sm btn-success">
                                            <i class="fas fa-check me-1"></i>Aceptar Pago
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Modales de detalles para cada pedido -->
                <?php foreach ($pedidos as $pedido): ?>
                <div class="modal fade" id="detalleModal<?php echo $pedido['id_pedido']; ?>" tabindex="-1" aria-labelledby="detalleModalLabel<?php echo $pedido['id_pedido']; ?>" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title" id="detalleModalLabel<?php echo $pedido['id_pedido']; ?>">Detalles del Pedido #<?php echo $pedido['id_pedido']; ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php 
                                    // Obtener detalles del pedido (productos, servicios, etc.)
                                    $esCompra = isset($pedido['es_compra']) && $pedido['es_compra'];
                                    $detalles = $pedidoController->obtenerDetallesPedido($pedido['id_pedido'], $esCompra);
                                ?>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <h6>Información del Cliente</h6>
                                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($nombreCliente); ?></p>
                                        <p><strong>Email:</strong> <?php echo htmlspecialchars($cliente['email']); ?></p>
                                        <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($cliente['telefono'] ?? 'No disponible'); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Información del Pago</h6>
                                        <p><strong>Método:</strong> <?php echo htmlspecialchars($pedido['metodo_pago']); ?></p>
                                        <p><strong>Estado:</strong> <span class="badge bg-warning">Pendiente</span></p>
                                        <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?></p>
                                    </div>
                                </div>
                                
                                <h6>Detalles del Pedido</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Producto/Servicio</th>
                                                <th>Cantidad</th>
                                                <th>Precio</th>
                                                <th>Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($detalles)): ?>
                                            <tr>
                                                <td colspan="4" class="text-center">No hay detalles disponibles para este pedido.</td>
                                            </tr>
                                            <?php else: ?>
                                                <?php foreach ($detalles as $detalle): ?>
                                                <tr>
                                                    <td>
                                                        <?php if (isset($detalle['es_cita']) && $detalle['es_cita']): ?>
                                                            <strong><?php echo htmlspecialchars($detalle['nombre_servicio'] ?? 'Consulta de Fisioterapia'); ?></strong><br>
                                                            <small>Fecha: <?php echo isset($detalle['fecha']) ? date('d/m/Y', strtotime($detalle['fecha'])) : ''; ?></small><br>
                                                            <small>Hora: <?php echo isset($detalle['hora']) ? date('H:i', strtotime($detalle['hora'])) : ''; ?></small><br>
                                                            <small>Fisioterapeuta: <?php echo htmlspecialchars(($detalle['nombre_fisioterapeuta'] ?? '') . ' ' . ($detalle['apellidos_fisioterapeuta'] ?? '')); ?></small>
                                                        <?php else: ?>
                                                            <?php echo htmlspecialchars($detalle['nombre_producto'] ?? 'Producto'); ?>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $detalle['cantidad']; ?></td>
                                                    <td><?php echo number_format($detalle['precio_unitario'], 2); ?> €</td>
                                                    <td><?php echo number_format($detalle['precio_unitario'] * $detalle['cantidad'], 2); ?> €</td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="3" class="text-end">Total:</th>
                                                <th><?php echo number_format($pedido['total'], 2); ?> €</th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                
                                <?php if (!empty($pedido['notas'])): ?>
                                <div class="mt-3">
                                    <h6>Notas</h6>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($pedido['notas'])); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                <form method="post" action="" class="d-inline">
                                    <input type="hidden" name="id_pedido" value="<?php echo $pedido['id_pedido']; ?>">
                                    <input type="hidden" name="tipo" value="<?php echo isset($pedido['es_compra']) && $pedido['es_compra'] ? 'compra' : 'pedido'; ?>">
                                    <button type="submit" name="aceptar_pago" class="btn btn-success btn-sm">
                                        <i class="fas fa-check me-1"></i>Aceptar Pago
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Pagos Verificados (Historial) -->
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Pagos Verificados (Últimos 10)</h5>
            </div>
            <div class="card-body">
                <?php 
                // Obtener pagos ya verificados
                $pagosVerificados = $pedidoController->obtenerPedidosPorEstado('pagado', 10);
                
                if (empty($pagosVerificados)): 
                ?>
                <div class="alert alert-info mb-0">
                    No hay pagos verificados en el historial.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID Pedido</th>
                                <th>Cliente</th>
                                <th>Fecha</th>
                                <th>Total</th>
                                <th>Método de Pago</th>
                                <th>Fecha Verificación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pagosVerificados as $pago): ?>
                            <?php 
                                // Obtener información del cliente
                                $cliente = $usuarioController->obtenerUsuarioPorId($pago['usuario_id']);
                                $nombreCliente = $cliente ? $cliente['nombre'] . ' ' . $cliente['apellidos'] : 'Cliente #' . $pago['usuario_id'];
                            ?>
                            <tr>
                                <td>#<?php echo $pago['id_pedido']; ?></td>
                                <td><?php echo htmlspecialchars($nombreCliente); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($pago['fecha_pedido'])); ?></td>
                                <td><?php echo number_format($pago['total'], 2); ?> €</td>
                                <td><?php echo htmlspecialchars($pago['metodo_pago']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($pago['fecha_pedido'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../components/pie.php'; ?>
    
    <script src="/tfg/rehabfine/public/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script para filtrar la tabla si es necesario
        document.addEventListener('DOMContentLoaded', function() {
            // Código JavaScript adicional si es necesario
        });
    </script>
</body>
</html>
