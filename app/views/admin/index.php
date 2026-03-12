<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Debug para verificar la sesión
error_log("Admin-index: Estado de la sesión: " . print_r($_SESSION, true));

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin'])) {
    error_log("Admin-index: Acceso denegado - Variables de sesión no definidas");
    header('Location: /tfg/rehabfine/public/pages/login.php');
    exit();
}

if ($_SESSION['admin'] !== true) {
    error_log("Admin-index: Acceso denegado - Usuario no es administrador");
    header('Location: /tfg/rehabfine/app/views/paciente/inicio.php');
    exit();
}

error_log("Admin-index: Acceso permitido para usuario: " . $_SESSION['usuario_id']);

// Verificar si el usuario existe en la base de datos
require_once dirname(dirname(dirname(__FILE__))) . '/models/Usuario.php';
$usuarioModel = new Usuario();
$usuario = $usuarioModel->obtenerPorId($_SESSION['usuario_id']);

if (!$usuario || $usuario['tipo_usuario'] !== 'admin') {
    error_log("Admin-index: Acceso denegado - Usuario no encontrado o no es administrador en la base de datos");
    session_destroy();
    header('Location: /tfg/rehabfine/public/pages/login.php');
    exit();
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h1 class="text-center mb-5">Panel de Administración</h1>
            
            <div class="row g-4">
                <!-- Botón Gestión de Productos -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-boxes fa-3x mb-3 text-primary"></i>
                            <h5 class="card-title">Gestión de Productos</h5>
                            <p class="card-text">Administra el catálogo de productos</p>
                            <a href="/tfg/rehabfine/app/views/admin/productos.php" class="btn btn-primary">
                                <i class="fas fa-cogs"></i> Gestionar Productos
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Botón Administrar Usuarios -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-users-cog fa-3x mb-3 text-success"></i>
                            <h5 class="card-title">Administrar Usuarios</h5>
                            <p class="card-text">Gestiona los usuarios del sistema</p>
                            <a href="../admin/usuarios.php" class="btn btn-success">
                                <i class="fas fa-users"></i> Gestionar Usuarios
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Botón Verificación de Pagos -->
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-credit-card fa-3x mb-3 text-info"></i>
                            <h5 class="card-title">Verificación de Pagos</h5>
                            <p class="card-text">Gestiona los pagos pendientes de verificación</p>
                            <a href="../admin/verificacion_pagos.php" class="btn btn-info text-white">
                                <i class="fas fa-check-circle"></i> Verificar Pagos
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?> 