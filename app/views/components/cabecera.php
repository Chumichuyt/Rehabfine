<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rehabfine - Equipamiento de Fisioterapia de Calidad</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/tfg/rehabfine/public/css/styles.css">
    <link rel="stylesheet" href="/tfg/rehabfine/public/css/navbar_styles.css">
    <link rel="stylesheet" href="/tfg/rehabfine/public/css/about_styles.css">
    <!-- jQuery primero, luego Bootstrap JS y Popper.js -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="<?php 
                if (isset($_SESSION['admin']) && $_SESSION['admin']) {
                    echo '/tfg/rehabfine/app/views/admin/index.php';
                } elseif (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'fisio') {
                    echo '/tfg/rehabfine/app/views/fisioterapeuta/index.php';
                } else {
                    echo '/tfg/rehabfine/app/views/paciente/inicio.php';
                }
            ?>">
                <img src="/tfg/rehabfine/public/assets/img/icono.webp" alt="Rehabfine Logo" class="navbar-logo me-2">
                Rehabfine
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <div class="ms-auto"><!-- Añadido ms-auto para mover todo a la derecha -->
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item"><a class="nav-link" href="/tfg/rehabfine/app/views/paciente/inicio.php">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="/tfg/rehabfine/app/views/tienda/index.php">Tienda</a></li>
                    <li class="nav-item"><a class="nav-link" href="/tfg/rehabfine/app/views/paciente/fisioterapia_virtual.php">Fisioterapia Virtual</a></li>
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="seguimientoDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-clipboard-check"></i> Seguimiento
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="seguimientoDropdown">
                            <li><a class="dropdown-item" href="../paciente/seguimiento.php">Mi Plan Actual</a></li>
                            <li><a class="dropdown-item" href="../paciente/mis_llamadas.php">Mis Videollamadas</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="/tfg/rehabfine/app/views/paciente/sobre_nosotros.php">Sobre Nosotros</a></li>
                    
                    <?php if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'fisio'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/tfg/rehabfine/app/views/fisioterapeuta/index.php">
                            <i class="fas fa-user-md"></i> Panel Fisio
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['admin']) && $_SESSION['admin'] && isset($_SESSION['email']) && $_SESSION['email'] === 'admin@rehabfine.com'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/tfg/rehabfine/app/views/admin/index.php">
                            <i class="fas fa-users-cog"></i> Administrador
                        </a>
                    </li>
                    <?php endif; ?>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle fa-lg"></i>
                            <?php
                            if (isset($_SESSION['nombre'])) {
                                echo ' ' . htmlspecialchars($_SESSION['nombre']);
                            } elseif (isset($_SESSION['admin']) && isset($_SESSION['email']) && $_SESSION['email'] === 'admin@rehabfine.com') {
                                echo ' Administrador';
                            }
                            ?>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="userDropdown">
                            <?php if (isset($_SESSION['nombre']) || (isset($_SESSION['admin']) && isset($_SESSION['email']) && $_SESSION['email'] === 'admin@rehabfine.com')): ?>
                                <?php if (isset($_SESSION['admin']) && isset($_SESSION['email']) && $_SESSION['email'] === 'admin@rehabfine.com'): ?>
                                    <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/admin/index.php">Panel de Administración</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php elseif (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'fisio'): ?>
                                    <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/fisioterapeuta/index.php">Panel de Fisioterapeuta</a></li>
                                    <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/paciente/perfil.php">Mi Perfil</a></li>
                                    <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/paciente/mis_compras.php">Mis Compras</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/paciente/perfil.php">Mi Perfil</a></li>
                                    <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/paciente/mis_compras.php">Mis Compras</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/auth/logout.php">Cerrar Sesión</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/auth/login.php">Iniciar Sesión</a></li>
                                <li><a class="dropdown-item" href="/tfg/rehabfine/app/views/auth/register.php">Registrarse</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/tfg/rehabfine/app/views/tienda/carrito.php">
                                <i class="fas fa-shopping-cart"></i>
                                <?php 
                                // Obtener la cantidad de elementos en el carrito desde la base de datos
                                require_once dirname(dirname(dirname(__FILE__))) . '/controllers/carrito_Controller.php';
                                $carritoController = new CarritoController();
                                $cantidadCarrito = $carritoController->obtenerCantidadTotal($_SESSION['usuario_id']);
                                if ($cantidadCarrito > 0): 
                                ?>
                                    <span class="badge bg-danger contador-carrito"><?php echo $cantidadCarrito; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                </div><!-- Cierre del div ms-auto -->
            </div>
        </div>
    </nav>
