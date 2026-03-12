<?php
session_start();

// Incluir archivos necesarios con rutas correctas
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/llamada_Controller.php';

// Verificar si el usuario está logueado y es cliente
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'cliente') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

$mensaje = '';
$tipo_mensaje = '';

// Instanciar controlador
$llamadaController = new Llamada_Controller();

// Obtener todas las llamadas del cliente
try {
    $llamadas = $llamadaController->obtenerLlamadasPorCliente($_SESSION['usuario_id']);
} catch (Exception $e) {
    error_log("Error al obtener llamadas: " . $e->getMessage());
    $mensaje = "Error al obtener las videollamadas. Por favor, inténtalo de nuevo más tarde.";
    $tipo_mensaje = "danger";
    $llamadas = [];
}

// Incluir el header
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3">Mis Videollamadas</h1>
            <p class="text-muted">Accede a tus videollamadas programadas con fisioterapeutas</p>
        </div>
    </div>

    <?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <!-- Tabla de llamadas -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Mis Videollamadas</h5>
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
                                    <td>
                                        <?php 
                                        $nombreFisio = '';
                                        if (isset($llamada['fisioterapeuta_nombre'])) {
                                            $nombreFisio = $llamada['fisioterapeuta_nombre'];
                                            if (isset($llamada['fisioterapeuta_apellidos'])) {
                                                $nombreFisio .= ' ' . $llamada['fisioterapeuta_apellidos'];
                                            } elseif (isset($llamada['apellidos'])) {
                                                $nombreFisio .= ' ' . $llamada['apellidos'];
                                            }
                                        } else {
                                            $nombreFisio = 'Fisioterapeuta';
                                        }
                                        echo htmlspecialchars($nombreFisio);
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($llamada['notas'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($llamada['fecha_formateada']); ?></td>
                                    <td>
                                        <?php 
                                        $badgeClass = 'secondary';
                                        switch ($llamada['estado']) {
                                            case 'activo':
                                                $badgeClass = 'success';
                                                break;
                                            case 'completado':
                                                $badgeClass = 'primary';
                                                break;
                                            case 'cancelado':
                                                $badgeClass = 'danger';
                                                break;
                                        }
                                        ?>
                                        <span class="badge bg-<?php echo $badgeClass; ?>">
                                            <?php echo ucfirst($llamada['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($llamada['estado'] === 'activo' || $llamada['estado'] === 'pendiente' || empty($llamada['estado'])): ?>
                                            <a href="<?php echo htmlspecialchars($llamada['url_sala'] ?? ''); ?>" target="_blank" class="btn btn-sm btn-primary">
                                                <i class="fas fa-video"></i> Unirse a la Videollamada
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-secondary" disabled>
                                                <i class="fas fa-video"></i> No disponible
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php /* La descripción ahora forma parte del campo notas que ya se muestra en la columna Título */ ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="card mt-4">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0">Información sobre Videollamadas</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5>¿Cómo unirse a una videollamada?</h5>
                    <ol>
                        <li>Haz clic en el botón "Unirse a la Videollamada" cuando sea la hora programada.</li>
                        <li>Se abrirá una nueva pestaña con la plataforma de videollamada.</li>
                        <li>Permite el acceso a tu cámara y micrófono cuando el navegador lo solicite.</li>
                        <li>Espera a que tu fisioterapeuta se una a la sesión.</li>
                    </ol>
                </div>
                <div class="col-md-6">
                    <h5>Recomendaciones</h5>
                    <ul>
                        <li>Utiliza una conexión a Internet estable.</li>
                        <li>Busca un lugar tranquilo y bien iluminado.</li>
                        <li>Asegúrate de tener espacio suficiente para realizar los ejercicios que te indique el fisioterapeuta.</li>
                        <li>Ten a mano cualquier material que puedas necesitar para la sesión.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
