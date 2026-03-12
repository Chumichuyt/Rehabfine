<?php
require_once '../../../config/config.php';
require_once '../../controllers/pedido_Controller.php';
require_once '../../controllers/usuario_Controller.php';

// Verificar si el usuario es administrador
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: /tfg/rehabfine/login.php');
    exit;
}

$pedidoController = new Pedido_Controller();
$usuarioController = new Usuario_Controller();

// Obtener estadísticas para el dashboard
$estadisticas = $pedidoController->obtenerEstadisticasPedidos();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - RehabFine</title>
    <link rel="stylesheet" href="/tfg/rehabfine/public/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/tfg/rehabfine/public/assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <?php include '../templates/header_admin.php'; ?>
    
    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-md-8">
                <h1 class="mb-3">Panel de Administración</h1>
                <p class="text-muted">Bienvenido al panel de administración de RehabFine.</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="/tfg/rehabfine/index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-home me-2"></i>Ir a Inicio
                </a>
            </div>
        </div>
        
        <!-- Tarjetas de acceso rápido -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body text-center">
                        <i class="fas fa-credit-card fa-3x text-primary mb-3"></i>
                        <h5 class="card-title">Verificación de Pagos</h5>
                        <p class="card-text">Gestione los pagos pendientes de verificación y vea el historial de pagos.</p>
                        <a href="/tfg/rehabfine/app/views/admin/verificacion_pagos.php" class="btn btn-primary">
                            <i class="fas fa-arrow-right me-2"></i>Acceder
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-3x text-success mb-3"></i>
                        <h5 class="card-title">Gestión de Usuarios</h5>
                        <p class="card-text">Administre los usuarios, fisioterapeutas y clientes registrados.</p>
                        <a href="/tfg/rehabfine/app/views/admin/gestion_usuarios.php" class="btn btn-success">
                            <i class="fas fa-arrow-right me-2"></i>Acceder
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body text-center">
                        <i class="fas fa-shopping-cart fa-3x text-info mb-3"></i>
                        <h5 class="card-title">Gestión de Productos</h5>
                        <p class="card-text">Administre el catálogo de productos y servicios disponibles.</p>
                        <a href="/tfg/rehabfine/app/views/admin/gestion_productos.php" class="btn btn-info">
                            <i class="fas fa-arrow-right me-2"></i>Acceder
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Estadísticas y gráficos -->
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Resumen de Pedidos</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <?php 
                            $totalPendientes = 0;
                            $totalPagados = 0;
                            $totalCancelados = 0;
                            
                            if (!empty($estadisticas['por_estado'])) {
                                foreach ($estadisticas['por_estado'] as $estado) {
                                    if ($estado['estado'] === 'pendiente') {
                                        $totalPendientes = $estado['total'];
                                    } elseif ($estado['estado'] === 'pagado') {
                                        $totalPagados = $estado['total'];
                                    } elseif ($estado['estado'] === 'cancelado') {
                                        $totalCancelados = $estado['total'];
                                    }
                                }
                            }
                            ?>
                            <div class="col-4">
                                <div class="border rounded p-3 mb-3">
                                    <h3 class="text-warning"><?php echo $totalPendientes; ?></h3>
                                    <p class="mb-0">Pendientes</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-3 mb-3">
                                    <h3 class="text-success"><?php echo $totalPagados; ?></h3>
                                    <p class="mb-0">Pagados</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-3 mb-3">
                                    <h3 class="text-danger"><?php echo $totalCancelados; ?></h3>
                                    <p class="mb-0">Cancelados</p>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($estadisticas['ventas_por_mes'])): ?>
                        <div class="mt-4">
                            <h6>Ventas de los últimos 6 meses</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Mes</th>
                                            <th>Pedidos</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($estadisticas['ventas_por_mes'] as $venta): ?>
                                        <tr>
                                            <td><?php echo date('M Y', strtotime($venta['mes'] . '-01')); ?></td>
                                            <td><?php echo $venta['num_pedidos']; ?></td>
                                            <td><?php echo number_format($venta['total_ventas'], 2); ?> €</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Pedidos Recientes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($estadisticas['recientes'])): ?>
                        <div class="alert alert-info mb-0">
                            No hay pedidos recientes.
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Cliente</th>
                                        <th>Fecha</th>
                                        <th>Total</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($estadisticas['recientes'] as $pedido): ?>
                                    <tr>
                                        <td>#<?php echo $pedido['id_pedido']; ?></td>
                                        <td><?php echo htmlspecialchars($pedido['nombre'] . ' ' . $pedido['apellidos']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($pedido['fecha_pedido'])); ?></td>
                                        <td><?php echo number_format($pedido['total'], 2); ?> €</td>
                                        <td>
                                            <?php 
                                            $badgeClass = 'bg-secondary';
                                            if ($pedido['estado'] === 'pendiente') {
                                                $badgeClass = 'bg-warning';
                                            } elseif ($pedido['estado'] === 'pagado') {
                                                $badgeClass = 'bg-success';
                                            } elseif ($pedido['estado'] === 'cancelado') {
                                                $badgeClass = 'bg-danger';
                                            }
                                            ?>
                                            <span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst($pedido['estado']); ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script src="/tfg/rehabfine/public/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
