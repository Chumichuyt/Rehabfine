<?php
session_start();
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/llamada_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/usuario_Controller.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

$mensaje = '';
$tipo_mensaje = '';

// Instanciar controladores
$llamadaController = new Llamada_Controller();
$usuarioController = new Usuario_Controller();

// Obtener todos los clientes para el selector
$clientes = $usuarioController->obtenerUsuariosPorTipo('cliente');

// Obtener todas las llamadas del fisioterapeuta
$llamadas = $llamadaController->obtenerLlamadasPorFisioterapeuta($_SESSION['usuario_id']);

// Depuración de clientes
$debug_clientes = false; // Desactivado - solo activar para depuración

// Procesar la solicitud para crear nueva llamada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_llamada'])) {
    $cliente_id = isset($_POST['cliente_id']) ? intval($_POST['cliente_id']) : 0;
    $titulo = isset($_POST['titulo']) ? trim($_POST['titulo']) : '';
    $enlace = isset($_POST['enlace']) ? trim($_POST['enlace']) : '';
    $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
    
    // Depuración de datos recibidos
    if ($debug_clientes) {
        error_log("Datos recibidos: cliente_id=$cliente_id, titulo=$titulo, enlace=$enlace");
    }
    
    if ($cliente_id > 0 && !empty($titulo) && !empty($enlace)) {
        // Preparar los datos para crear la llamada
        $datos = [
            'fisioterapeuta_id' => $_SESSION['usuario_id'],
            'cliente_id' => $cliente_id,
            'titulo' => $titulo,
            'enlace' => $enlace,
            'descripcion' => $descripcion,
            'estado' => 'activo'
        ];
        
        // Depuración de datos a insertar
        if ($debug_clientes) {
            error_log("Datos a insertar: " . print_r($datos, true));
        }
        
        // Crear la llamada
        $resultado = $llamadaController->crearLlamada($datos);
        
        if ($resultado['success']) {
            $mensaje = $resultado['message'];
            $tipo_mensaje = "success";
            // Actualizar la lista de llamadas
            $llamadas = $llamadaController->obtenerLlamadasPorFisioterapeuta($_SESSION['usuario_id']);
        } else {
            $mensaje = $resultado['message'] . (isset($resultado['error_details']) ? " - Detalles: " . $resultado['error_details'] : "");
            $tipo_mensaje = "danger";
        }
    } else {
        $campos_faltantes = [];
        if ($cliente_id <= 0) $campos_faltantes[] = "Paciente";
        if (empty($enlace)) $campos_faltantes[] = "Enlace";
        
        $mensaje = "Error: Todos los campos obligatorios deben ser completados. Campos faltantes: " . implode(", ", $campos_faltantes);
        $tipo_mensaje = "danger";
    }
}

// Procesar la solicitud para eliminar llamada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_llamada'])) {
    $llamada_id = isset($_POST['llamada_id']) ? intval($_POST['llamada_id']) : 0;
    
    if ($llamada_id > 0) {
        // Eliminar la llamada
        $resultado = $llamadaController->eliminarLlamada($llamada_id);
        
        if ($resultado['success']) {
            $mensaje = $resultado['message'];
            $tipo_mensaje = "success";
            // Actualizar la lista de llamadas
            $llamadas = $llamadaController->obtenerLlamadasPorFisioterapeuta($_SESSION['usuario_id']);
        } else {
            $mensaje = $resultado['message'];
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "ID de llamada no válido.";
        $tipo_mensaje = "danger";
    }
}

// Incluir el header
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3">Gestión de Llamadas</h1>
            <p class="text-muted">Administra las videollamadas con tus pacientes</p>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearLlamada">
                <i class="fas fa-plus"></i> Nueva Llamada
            </button>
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
            <h5 class="mb-0">Mis Llamadas</h5>
        </div>
        <div class="card-body">
            <?php if (empty($llamadas)): ?>
                <div class="alert alert-info">
                    No tienes llamadas programadas. Crea una nueva llamada para comenzar.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>Título</th>
                                <th>Fecha de Creación</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($llamadas as $llamada): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($llamada['cliente_nombre']); ?></td>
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
                                                <i class="fas fa-video"></i> Unirse
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-secondary" disabled>
                                                <i class="fas fa-video"></i> No disponible
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-danger btn-eliminar-llamada" data-id="<?php echo $llamada['id_llamada']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

<!-- Modal para crear nueva llamada -->
<div class="modal fade" id="modalCrearLlamada" tabindex="-1" aria-labelledby="modalCrearLlamadaLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalCrearLlamadaLabel">Crear Nueva Llamada</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formCrearLlamada" method="post" action="">
                    <input type="hidden" name="crear_llamada" value="1">
                    
                    <div class="mb-3">
                        <label for="cliente_id" class="form-label">Seleccionar Paciente:</label>
                        <select name="cliente_id" id="cliente_id" class="form-select" required>
                            <option value="">Seleccione un paciente</option>
                            <?php if (!empty($clientes)): ?>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?php echo $cliente['id_usuario']; ?>">
                                        <?php echo htmlspecialchars($cliente['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option disabled>No hay pacientes disponibles</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="titulo" class="form-label">Título:</label>
                        <input type="text" class="form-control" id="titulo" name="titulo" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="enlace" class="form-label">Enlace de la Videollamada:</label>
                        <input type="url" class="form-control" id="enlace" name="enlace" required placeholder="https://meet.jitsi.si/RehabFine-123456">
                        <div class="form-text">
                            Puedes usar servicios como <a href="https://meet.jit.si/" target="_blank">Jitsi Meet</a> para crear enlaces de videollamada gratuitos.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción (opcional):</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formCrearLlamada" class="btn btn-primary">Crear Llamada</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de confirmación para eliminar -->
<div class="modal fade" id="modalConfirmarEliminar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirmar Eliminación</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar esta llamada?</p>
                <p>Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <form id="formEliminarLlamada" method="post" action="">
                    <input type="hidden" name="eliminar_llamada" value="1">
                    <input type="hidden" name="llamada_id" id="llamada_id_eliminar" value="">
                    <button type="submit" class="btn btn-danger">Eliminar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Manejar el clic en el botón de eliminar llamada
    const botonesEliminar = document.querySelectorAll('.btn-eliminar-llamada');
    const modalConfirmarEliminar = new bootstrap.Modal(document.getElementById('modalConfirmarEliminar'));
    const inputLlamadaIdEliminar = document.getElementById('llamada_id_eliminar');
    
    botonesEliminar.forEach(function(boton) {
        boton.addEventListener('click', function() {
            const llamadaId = this.getAttribute('data-id');
            inputLlamadaIdEliminar.value = llamadaId;
            modalConfirmarEliminar.show();
        });
    });
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
