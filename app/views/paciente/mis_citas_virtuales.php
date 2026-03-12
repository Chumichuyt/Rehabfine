<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/cita_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Obtener las citas del usuario
$citaController = new Cita_Controller();
$citas = $citaController->obtenerCitasUsuario($_SESSION['usuario_id']);

// Información de depuración
$debug = isset($_GET['debug']) && $_GET['debug'] == 1;
if ($debug) {
    echo '<div class="container mt-3 mb-3">';
    echo '<h4>Información de depuración</h4>';
    echo '<pre>';
    print_r($citas);
    echo '</pre>';
    echo '</div>';
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1>Mis Citas Virtuales</h1>
            <p class="lead">Gestiona tus sesiones de fisioterapia online</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="mb-2">
                <a href="<?php echo APP_URL; ?>/pages/carrito_citas.php" class="btn btn-warning me-2">
                    <i class="fas fa-shopping-cart me-2"></i>Citas en Carrito
                </a>
                <a href="<?php echo APP_URL; ?>/pages/nueva_cita_virtual.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle me-2"></i>Nueva Cita Virtual
                </a>
            </div>
            <div class="d-flex gap-2">
                <a href="<?php echo APP_URL; ?>/pages/mis_llamadas.php" class="btn btn-info flex-grow-1">
                    <i class="fas fa-video me-2"></i>Sesiones Virtuales
                </a>
                <a href="<?php echo APP_URL; ?>/pages/mis_videollamadas.php" class="btn btn-success flex-grow-1">
                    <i class="fas fa-video-slash me-2"></i>Videollamadas
                </a>
            </div>
        </div>
    </div>

    <?php if (empty($citas)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>No tienes citas virtuales programadas. 
            <a href="<?php echo APP_URL; ?>/pages/nueva_cita_virtual.php" class="alert-link">Programa una ahora</a>.
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Próximas Citas</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Fecha y Hora</th>
                                        <th>Fisioterapeuta</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($citas as $cita): ?>
                                        <?php 
                                        // Mostrar todas las citas para depuración
                                        // Determinar el tipo de cita (para depuración)
                                        $tipoSesion = isset($cita['tipo_sesion']) ? $cita['tipo_sesion'] : (isset($cita['tipo']) ? $cita['tipo'] : 'Desconocido');
                                        
                                        // Determinar si la cita está próxima (menos de 15 minutos para comenzar)
                                        $fechaCita = new DateTime($cita['fecha'] . ' ' . $cita['hora']);
                                        $ahora = new DateTime();
                                        $diferencia = $fechaCita->getTimestamp() - $ahora->getTimestamp();
                                        $puedeUnirse = $diferencia <= 900 && $diferencia > -3600; // 15 min antes hasta 1 hora después
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></strong><br>
                                                <span class="text-muted"><?php echo date('H:i', strtotime($cita['hora'])); ?> hrs</span>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($cita['nombre_fisioterapeuta'] ?? 'Pendiente de asignar'); ?>
                                            </td>
                                            <td>
                                                <?php 
                                                // Mostrar el tipo de sesión real
                                                $tipoMostrar = $tipoSesion;
                                                $iconoTipo = 'fa-calendar-check';
                                                $colorBadge = 'bg-secondary';
                                                
                                                if (strtolower($tipoSesion) == 'virtual' || strtolower($tipoSesion) == 'online') {
                                                    $iconoTipo = 'fa-video';
                                                    $colorBadge = 'bg-info';
                                                    $tipoMostrar = 'Virtual';
                                                } elseif (strtolower($tipoSesion) == 'presencial') {
                                                    $iconoTipo = 'fa-user-md';
                                                    $colorBadge = 'bg-primary';
                                                    $tipoMostrar = 'Presencial';
                                                }
                                                ?>
                                                <span class="badge <?php echo $colorBadge; ?>">
                                                    <i class="fas <?php echo $iconoTipo; ?> me-1"></i> <?php echo $tipoMostrar; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($cita['estado'] == 'Confirmada'): ?>
                                                    <span class="badge bg-success">Confirmada</span>
                                                <?php elseif ($cita['estado'] == 'Pendiente'): ?>
                                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                                <?php elseif ($cita['estado'] == 'Cancelada'): ?>
                                                    <span class="badge bg-danger">Cancelada</span>
                                                <?php elseif ($cita['estado'] == 'Completada'): ?>
                                                    <span class="badge bg-secondary">Completada</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($puedeUnirse && $cita['estado'] == 'Confirmada'): ?>
                                                    <a href="<?php echo APP_URL; ?>/pages/sesion_virtual.php?cita_id=<?php echo $cita['id']; ?>" 
                                                       class="btn btn-success btn-sm">
                                                        <i class="fas fa-video me-1"></i> Unirse ahora
                                                    </a>
                                                <?php else: ?>
                                                    <?php if ($cita['estado'] != 'Cancelada' && $cita['estado'] != 'Completada'): ?>
                                                        <a href="<?php echo APP_URL; ?>/pages/reprogramar_cita.php?id=<?php echo $cita['id_cita'] ?? $cita['id']; ?>" 
                                                           class="btn btn-warning btn-sm">
                                                            <i class="fas fa-calendar-alt me-1"></i> Reprogramar
                                                        </a>
                                                        <button type="button" class="btn btn-danger btn-sm ms-1" 
                                                                onclick="eliminarCita(<?php echo $cita['id_cita'] ?? $cita['id']; ?>)">
                                                            <i class="fas fa-trash-alt me-1"></i> Eliminar
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Citas Pasadas</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Fecha y Hora</th>
                                        <th>Fisioterapeuta</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $hayCitasPasadas = false;
                                    foreach ($citas as $cita): 
                                        // Solo mostrar citas virtuales pasadas
                                        if (strtolower($cita['tipo']) !== 'virtual') continue;
                                        
                                        $fechaCita = new DateTime($cita['fecha'] . ' ' . $cita['hora']);
                                        $ahora = new DateTime();
                                        if ($fechaCita > $ahora && $cita['estado'] != 'Completada') continue;
                                        
                                        $hayCitasPasadas = true;
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></strong><br>
                                                <span class="text-muted"><?php echo date('H:i', strtotime($cita['hora'])); ?> hrs</span>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($cita['nombre_fisioterapeuta'] ?? 'No asignado'); ?>
                                            </td>
                                            <td>
                                                <?php if ($cita['estado'] == 'Completada'): ?>
                                                    <span class="badge bg-success">Completada</span>
                                                <?php elseif ($cita['estado'] == 'Cancelada'): ?>
                                                    <span class="badge bg-danger">Cancelada</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No asistió</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($cita['estado'] == 'Completada'): ?>
                                                    <a href="<?php echo APP_URL; ?>/pages/valoracion_cita.php?id=<?php echo $cita['id_cita']; ?>" 
                                                       class="btn btn-outline-primary btn-sm">
                                                        <i class="fas fa-star me-1"></i> Valorar
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (!$hayCitasPasadas): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-3">
                                                <p class="text-muted mb-0">No tienes citas virtuales pasadas</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Información sobre Citas Virtuales</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <i class="fas fa-info-circle me-2 text-primary"></i>
                            Las citas virtuales se realizan a través de nuestra plataforma de videoconferencia.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-clock me-2 text-primary"></i>
                            Podrás unirte a la sesión 15 minutos antes de la hora programada.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-laptop me-2 text-primary"></i>
                            Necesitarás un dispositivo con cámara, micrófono y conexión a internet.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-bell me-2 text-primary"></i>
                            Recibirás un recordatorio por email 1 hora antes de tu cita.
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

<!-- Script para manejar la eliminación de citas -->
<script>
function eliminarCita(citaId) {
    if (confirm('¿Estás seguro de que deseas eliminar esta cita?')) {
        fetch('/tfg/rehabfine/app/views/paciente/eliminar_cita_paciente.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                cita_id: citaId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Cita eliminada correctamente');
                location.reload();
            } else {
                alert('Error al eliminar la cita: ' + (data.message || 'Error desconocido'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }
}
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
