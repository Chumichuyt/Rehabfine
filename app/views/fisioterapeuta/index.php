<?php
session_start();
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';

// Verificar si el usuario está autenticado y es fisioterapeuta
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <h1 class="text-center mb-4">Panel de Fisioterapeuta</h1>
    <p class="text-center text-muted mb-5">Bienvenido al centro de control para gestionar tus pacientes y servicios</p>

    <div class="row mb-5">
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <i class="fas fa-calendar-check text-primary fa-2x mb-3"></i>
                    <h4 class="card-title">Gestión de Citas</h4>
                    <p class="card-text">Administra tus citas con pacientes, visualiza el calendario y gestiona las sesiones programadas.</p>
                    <a href="/tfg/rehabfine/app/views/fisioterapeuta/citas.php" class="btn btn-primary">Gestionar Citas</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <i class="fas fa-user-md text-primary fa-2x mb-3"></i>
                    <h4 class="card-title">Seguimiento de Pacientes</h4>
                    <p class="card-text">Accede al historial y seguimiento de tus pacientes, incluyendo ejercicios y progresos.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="/tfg/rehabfine/app/views/fisioterapeuta/gestion_seguimientos.php" class="btn btn-primary">Gestión Completa</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <i class="fas fa-video text-primary fa-2x mb-3"></i>
                    <h4 class="card-title">Sesiones Virtuales</h4>
                    <p class="card-text">Gestiona tus sesiones de fisioterapia virtual con pacientes.</p>
                    <a href="/tfg/rehabfine/app/views/fisioterapeuta/videollamadas.php" class="btn btn-primary">Gestionar Videollamadas</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <i class="fas fa-comments text-primary fa-2x mb-3"></i>
                    <h4 class="card-title">Mensajes</h4>
                    <p class="card-text">Comunícate con tus pacientes a través del sistema de mensajería.</p>
                    <a href="/tfg/rehabfine/app/views/fisioterapeuta/mensajes.php" class="btn btn-primary">Ver Mensajes</a>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>

<style>
/* Estilos generales */
.bg-light {
    background-color: #f8f9fa !important;
}

.text-primary {
    color: #3498db !important;
}

.text-success {
    color: #2ecc71 !important;
}

.border-primary {
    border-color: #3498db !important;
}

.border-success {
    border-color: #2ecc71 !important;
}

/* Estilos de tarjetas */
.card {
    transition: all 0.3s ease;
    border-radius: 8px;
    overflow: hidden;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1) !important;
}

.card-header {
    border-bottom: none;
    padding: 1rem 1.5rem;
}

.bg-primary {
    background-color: #3498db !important;
}

.bg-success {
    background-color: #2ecc71 !important;
}

.card-body {
    padding: 1.5rem;
}

.card-text {
    color: #6c757d;
    margin-bottom: 1.5rem;
}

/* Estilos de botones */
.btn-outline-primary {
    color: #3498db;
    border-color: #3498db;
}

.btn-outline-primary:hover {
    background-color: #3498db;
    color: white;
}

.btn-outline-success {
    color: #2ecc71;
    border-color: #2ecc71;
}

.btn-outline-success:hover {
    background-color: #2ecc71;
    color: white;
}

.btn-outline-secondary {
    color: #6c757d;
    border-color: #6c757d;
}

.btn-outline-secondary:hover {
    background-color: #6c757d;
    color: white;
}

/* Estilos responsivos */
@media (max-width: 768px) {
    .d-flex {
        flex-direction: column;
    }
    
    .d-flex .btn {
        margin-bottom: 0.5rem;
    }
}
</style>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>