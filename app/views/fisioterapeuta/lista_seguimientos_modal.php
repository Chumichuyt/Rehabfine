<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/seguimiento_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

$mensaje = '';
$tipoMensaje = '';
$seguimientoController = new Seguimiento_Controller();

// Obtener todos los seguimientos
$seguimientos = $seguimientoController->obtenerTodosSeguimientos();

// Procesar la solicitud para eliminar seguimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_seguimiento'])) {
    $seguimiento_id = isset($_POST['seguimiento_id_eliminar']) ? intval($_POST['seguimiento_id_eliminar']) : 0;
    
    if ($seguimiento_id > 0) {
        // Eliminar el seguimiento
        $resultado = $seguimientoController->eliminarSeguimiento($seguimiento_id);
        
        if ($resultado['success']) {
            $mensaje = $resultado['message'];
            $tipoMensaje = "success";
            // Actualizar la lista de seguimientos después de eliminar
            $seguimientos = $seguimientoController->obtenerTodosSeguimientos();
        } else {
            $mensaje = $resultado['message'];
            $tipoMensaje = "danger";
        }
    } else {
        $mensaje = "ID de seguimiento no válido.";
        $tipoMensaje = "danger";
    }
}

// Procesar la solicitud para agregar ejercicio rápido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_ejercicio_rapido'])) {
    $seguimiento_id = isset($_POST['seguimiento_id_ejercicio']) ? intval($_POST['seguimiento_id_ejercicio']) : 0;
    
    if ($seguimiento_id > 0) {
        // Obtener el seguimiento
        $seguimiento = $seguimientoController->obtenerSeguimientoPorId($seguimiento_id);
        
        if ($seguimiento) {
            // Decodificar los ejercicios existentes
            $ejercicios = [];
            if (!empty($seguimiento['ejercicios'])) {
                $ejerciciosDecodificados = json_decode($seguimiento['ejercicios'], true);
                if (is_array($ejerciciosDecodificados)) {
                    $ejercicios = $ejerciciosDecodificados;
                }
            }
            
            // Crear un ejercicio de ejemplo
            $nuevoEjercicio = [
                'id' => uniqid('ej_'),
                'nombre' => 'Ejercicio de ejemplo',
                'series' => '3',
                'repeticiones' => '10',
                'instrucciones' => 'Instrucciones para realizar el ejercicio',
                'imagen' => '/tfg/rehabfine/public/assets/img_ejercicios/default.jpg'
            ];
            
            // Añadir el nuevo ejercicio a la lista
            $ejercicios[] = $nuevoEjercicio;
            
            // Actualizar el seguimiento con los ejercicios
            $ejerciciosJson = json_encode($ejercicios);
            
            // Actualizar en la base de datos
            $db = Conexion::getInstance()->conectar();
            $stmt = $db->prepare("UPDATE seguimientos SET ejercicios_asignados = :ejercicios WHERE id_seguimiento = :id");
            $params = [
                ':ejercicios' => $ejerciciosJson,
                ':id' => $seguimiento_id
            ];
            
            if ($stmt->execute($params)) {
                $mensaje = "Se ha añadido un ejercicio de ejemplo al seguimiento correctamente.";
                $tipoMensaje = "success";
            } else {
                $mensaje = "Error al actualizar el seguimiento.";
                $tipoMensaje = "danger";
            }
        } else {
            $mensaje = "No se encontró el seguimiento seleccionado.";
            $tipoMensaje = "danger";
        }
    } else {
        $mensaje = "ID de seguimiento no válido.";
        $tipoMensaje = "danger";
    }
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <h1 class="mb-4">Lista de Seguimientos</h1>
    
    <?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Seguimientos de Pacientes</h5>
        </div>
        <div class="card-body">
            <?php if (empty($seguimientos)): ?>
            <div class="alert alert-info">
                No hay seguimientos registrados.
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Paciente</th>
                            <th>Fecha</th>
                            <th>Progreso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($seguimientos as $seguimiento): ?>
                        <tr>
                            <td><?php echo $seguimiento['id_seguimiento']; ?></td>
                            <td><?php echo htmlspecialchars($seguimiento['fisioterapeuta_nombre']); ?></td>
                            <td><?php echo $seguimiento['fecha_formateada']; ?></td>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $seguimiento['progreso']; ?>%;" aria-valuenow="<?php echo $seguimiento['progreso']; ?>" aria-valuemin="0" aria-valuemax="100"><?php echo $seguimiento['progreso']; ?>%</div>
                                </div>
                            </td>
                            <td>
                                <a href="/tfg/rehabfine/app/views/fisioterapeuta/seguimiento_detalle.php?id=<?php echo $seguimiento['id_seguimiento']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Ver
                                </a>
                                <button type="button" class="btn btn-sm btn-success btn-agregar-ejercicio" data-id="<?php echo $seguimiento['id_seguimiento']; ?>">
                                    <i class="fas fa-plus"></i> Añadir Ejercicio
                                </button>
                                <button type="button" class="btn btn-sm btn-danger btn-eliminar-seguimiento" data-id="<?php echo $seguimiento['id_seguimiento']; ?>">
                                    <i class="fas fa-trash"></i> Eliminar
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
    
    <div class="d-flex justify-content-between">
        <a href="gestion_seguimientos.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Volver a Gestión de Seguimientos
        </a>
    </div>
</div>

<!-- Modal para añadir ejercicio rápido -->
<div class="modal fade" id="modalAgregarEjercicio" tabindex="-1" aria-labelledby="modalAgregarEjercicioLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalAgregarEjercicioLabel">Añadir Ejercicio Rápido</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Esta acción añadirá un ejercicio de ejemplo al seguimiento seleccionado.</p>
                <form id="formAgregarEjercicio" method="post" action="">
                    <input type="hidden" id="seguimiento_id_ejercicio" name="seguimiento_id_ejercicio" value="">
                    <div class="alert alert-info">
                        <p class="mb-0">Se añadirá un ejercicio con los siguientes datos:</p>
                        <ul class="mt-2 mb-0">
                            <li><strong>Nombre:</strong> Ejercicio de ejemplo</li>
                            <li><strong>Series:</strong> 3</li>
                            <li><strong>Repeticiones:</strong> 10</li>
                            <li><strong>Instrucciones:</strong> Instrucciones para realizar el ejercicio</li>
                        </ul>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="btnConfirmarAgregarEjercicio">Añadir Ejercicio</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para eliminar seguimiento -->
<div class="modal fade" id="modalEliminarSeguimiento" tabindex="-1" aria-labelledby="modalEliminarSeguimientoLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalEliminarSeguimientoLabel">Eliminar Seguimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar este seguimiento? Esta acción no se puede deshacer.</p>
                <p class="fw-bold">Se eliminarán todos los datos asociados, incluyendo ejercicios, notas y fechas de próximas sesiones.</p>
                <form id="formEliminarSeguimiento" method="post" action="">
                    <input type="hidden" id="seguimiento_id_eliminar" name="seguimiento_id_eliminar" value="">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btnConfirmarEliminarSeguimiento">Eliminar Seguimiento</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Funcionalidad para el modal de agregar ejercicio rápido
    const botonesAgregarEjercicio = document.querySelectorAll('.btn-agregar-ejercicio');
    const seguimientoIdInput = document.getElementById('seguimiento_id_ejercicio');
    const btnConfirmarAgregarEjercicio = document.getElementById('btnConfirmarAgregarEjercicio');
    const modalAgregarEjercicio = new bootstrap.Modal(document.getElementById('modalAgregarEjercicio'));
    
    // Configurar los botones para abrir el modal
    botonesAgregarEjercicio.forEach(boton => {
        boton.addEventListener('click', function() {
            const seguimientoId = this.getAttribute('data-id');
            seguimientoIdInput.value = seguimientoId;
            modalAgregarEjercicio.show();
        });
    });
    
    // Manejar la confirmación para agregar el ejercicio
    if (btnConfirmarAgregarEjercicio) {
        btnConfirmarAgregarEjercicio.addEventListener('click', function() {
            // Crear un formulario dinámico para enviar la solicitud
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            
            const seguimientoIdField = document.createElement('input');
            seguimientoIdField.type = 'hidden';
            seguimientoIdField.name = 'seguimiento_id_ejercicio';
            seguimientoIdField.value = seguimientoIdInput.value;
            
            const actionField = document.createElement('input');
            actionField.type = 'hidden';
            actionField.name = 'agregar_ejercicio_rapido';
            actionField.value = '1';
            
            form.appendChild(seguimientoIdField);
            form.appendChild(actionField);
            document.body.appendChild(form);
            
            form.submit();
        });
    }
    
    // Funcionalidad para el modal de eliminar seguimiento
    const botonesEliminarSeguimiento = document.querySelectorAll('.btn-eliminar-seguimiento');
    const seguimientoIdEliminarInput = document.getElementById('seguimiento_id_eliminar');
    const btnConfirmarEliminarSeguimiento = document.getElementById('btnConfirmarEliminarSeguimiento');
    const modalEliminarSeguimiento = new bootstrap.Modal(document.getElementById('modalEliminarSeguimiento'));
    
    // Configurar los botones para abrir el modal de eliminación
    botonesEliminarSeguimiento.forEach(boton => {
        boton.addEventListener('click', function() {
            const seguimientoId = this.getAttribute('data-id');
            seguimientoIdEliminarInput.value = seguimientoId;
            modalEliminarSeguimiento.show();
        });
    });
    
    // Manejar la confirmación para eliminar el seguimiento
    if (btnConfirmarEliminarSeguimiento) {
        btnConfirmarEliminarSeguimiento.addEventListener('click', function() {
            // Crear un formulario dinámico para enviar la solicitud
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            
            const seguimientoIdField = document.createElement('input');
            seguimientoIdField.type = 'hidden';
            seguimientoIdField.name = 'seguimiento_id_eliminar';
            seguimientoIdField.value = seguimientoIdEliminarInput.value;
            
            const actionField = document.createElement('input');
            actionField.type = 'hidden';
            actionField.name = 'eliminar_seguimiento';
            actionField.value = '1';
            
            form.appendChild(seguimientoIdField);
            form.appendChild(actionField);
            document.body.appendChild(form);
            
            form.submit();
        });
    }
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
