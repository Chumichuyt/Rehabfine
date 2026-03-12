<?php
session_start();
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/llamada_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Verificar si el usuario es un cliente
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'cliente') {
    header('Location: /tfg/rehabfine/app/views/paciente/inicio.php');
    exit();
}

// Instanciar controlador
$llamadaController = new Llamada_Controller();

// Obtener todas las llamadas del cliente
$llamadas = $llamadaController->obtenerLlamadasPorCliente($_SESSION['usuario_id']);

// Incluir el header
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3">Mis Videollamadas</h1>
            <p class="text-muted">Gestiona tus sesiones de videollamada con tu fisioterapeuta</p>
        </div>
    </div>

    <!-- Tabla de llamadas -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Videollamadas Programadas</h5>
        </div>
        <div class="card-body">
            <?php if (empty($llamadas)): ?>
                <div class="alert alert-info">
                    No tienes videollamadas programadas. Tu fisioterapeuta te asignará una cuando sea necesario.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Fisioterapeuta</th>
                                <th>Título</th>
                                <th>Fecha de Creación</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($llamadas as $llamada): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($llamada['fisioterapeuta_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($llamada['titulo']); ?></td>
                                    <td><?php echo htmlspecialchars($llamada['fecha_formateada']); ?></td>
                                    <td>
                                        <?php 
                                        $badgeClass = 'secondary';
                                        if ($llamada['estado'] == 'activo') {
                                            $badgeClass = 'success';
                                        } elseif ($llamada['estado'] == 'cancelado') {
                                            $badgeClass = 'danger';
                                        } elseif ($llamada['estado'] == 'completado') {
                                            $badgeClass = 'secondary';
                                        }
                                        ?>
                                        <span class="badge bg-<?php echo $badgeClass; ?>">
                                            <?php echo ucfirst($llamada['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($llamada['estado'] == 'activo'): ?>
                                            <a href="<?php echo htmlspecialchars($llamada['enlace']); ?>" target="_blank" class="btn btn-sm btn-success">
                                                <i class="fas fa-video me-1"></i> Unirse
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-secondary" disabled>
                                                <i class="fas fa-video me-1"></i> No disponible
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Información sobre Videollamadas</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <i class="fas fa-info-circle me-2 text-primary"></i>
                            Las videollamadas te permiten consultar con tu fisioterapeuta de manera virtual.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-clock me-2 text-primary"></i>
                            Podrás unirte a la videollamada cuando su estado sea "Activo".
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-laptop me-2 text-primary"></i>
                            Necesitarás un dispositivo con cámara, micrófono y conexión a internet.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-bell me-2 text-primary"></i>
                            Recibirás notificaciones cuando tu fisioterapeuta programe una nueva videollamada.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Recomendaciones</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <i class="fas fa-check-circle me-2 text-success"></i>
                            Busca un espacio tranquilo y bien iluminado para tu sesión.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-check-circle me-2 text-success"></i>
                            Viste ropa cómoda que permita ver las áreas a tratar.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-check-circle me-2 text-success"></i>
                            Ten a mano los elementos que te haya indicado tu fisioterapeuta.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-check-circle me-2 text-success"></i>
                            Conéctate con tiempo para probar tu cámara y micrófono.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
