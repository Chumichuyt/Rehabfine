<?php
// Activar la visualización de errores para depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Corregir rutas de inclusión
$appRoot = dirname(dirname(dirname(__FILE__)));
$configPath = dirname($appRoot) . '/config/config.php';
require_once $configPath;

// Iniciar sesión después de cargar la configuración
session_start();

require_once $appRoot . '/controllers/seguimiento_Controller.php';
require_once $appRoot . '/controllers/usuario_Controller.php';
require_once $appRoot . '/models/Conexion.php';

// Verificar si el usuario está logueado y es fisioterapeuta
// Comentado temporalmente para pruebas
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Ya no necesitamos asignar un ID temporal, ya que la verificación de sesión está activa

$mensaje = '';
$tipo_mensaje = '';

// Instanciar controladores
$seguimientoController = new Seguimiento_Controller();
$usuarioController = new Usuario_Controller();

// Obtener todos los seguimientos
$seguimientos = $seguimientoController->obtenerTodosSeguimientos();

// Obtener todos los usuarios para el filtro
$usuarios = $usuarioController->obtenerTodosLosUsuarios();

// Filtrar por usuario si se ha seleccionado uno
$usuario_filtro = isset($_GET['usuario_id']) ? intval($_GET['usuario_id']) : 0;
if ($usuario_filtro > 0) {
    $seguimientosFiltrados = [];
    foreach ($seguimientos as $seguimiento) {
        if ($seguimiento['id_usuario_cliente'] == $usuario_filtro) {
            $seguimientosFiltrados[] = $seguimiento;
        }
    }
    $seguimientos = $seguimientosFiltrados;
}

// Depurar las solicitudes POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("Solicitud POST recibida: " . print_r($_POST, true));
}

// Procesar la solicitud para eliminar seguimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_seguimiento'])) {
    error_log("Procesando solicitud para eliminar seguimiento");
    $seguimiento_id = isset($_POST['seguimiento_id_eliminar']) ? intval($_POST['seguimiento_id_eliminar']) : 0;
    error_log("ID del seguimiento a eliminar: $seguimiento_id");
    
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

// Procesar la solicitud para crear nuevo seguimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_seguimiento'])) {
    error_log("Procesando solicitud para crear nuevo seguimiento");
    $usuario_id = isset($_POST['usuario_id_nuevo']) ? intval($_POST['usuario_id_nuevo']) : 0;
    $fisioterapeuta_id = isset($_POST['fisioterapeuta_id']) ? intval($_POST['fisioterapeuta_id']) : $_SESSION['usuario_id'];
    $fecha_inicio = isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : date('Y-m-d');
    $proxima_sesion = isset($_POST['proxima_sesion']) ? $_POST['proxima_sesion'] : date('Y-m-d', strtotime('+7 days'));
    $notas = isset($_POST['notas']) ? $_POST['notas'] : '';
    
    error_log("Datos del nuevo seguimiento: usuario_id=$usuario_id, fisioterapeuta_id=$fisioterapeuta_id");
    
    if ($usuario_id > 0) {
        // Preparar los datos para crear el seguimiento
        $datos = [
            'usuario_id' => $usuario_id,
            'fisioterapeuta_id' => $fisioterapeuta_id,
            'fecha_inicio' => $fecha_inicio,
            'proxima_sesion' => $proxima_sesion,
            'notas' => $notas,
            'ejercicios_asignados' => json_encode([]) // Inicialmente sin ejercicios
        ];
        
        // Crear el seguimiento
        $resultado = $seguimientoController->crearSeguimiento($datos);
        
        if ($resultado['success']) {
            $mensaje = "Seguimiento creado correctamente para el paciente.";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al crear el seguimiento: " . $resultado['message'];
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "Error: Debe seleccionar un paciente válido.";
        $tipo_mensaje = "danger";
    }
}

// Procesar la solicitud para agregar ejercicio rápido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_ejercicio_rapido'])) {
    error_log("Procesando solicitud para agregar ejercicio rápido");
    $seguimiento_id = isset($_POST['seguimiento_id_ejercicio']) ? intval($_POST['seguimiento_id_ejercicio']) : 0;
    error_log("ID del seguimiento para añadir ejercicio: $seguimiento_id");
    
    if ($seguimiento_id > 0) {
        // Obtener el seguimiento actual
        $seguimiento = $seguimientoController->obtenerSeguimientoPorId($seguimiento_id);
        
        if ($seguimiento) {
            // Crear un ejercicio de ejemplo
            $ejercicioEjemplo = [
                'nombre' => 'Ejercicio de ejemplo',
                'series' => 3,
                'repeticiones' => 10,
                'instrucciones' => 'Instrucciones para realizar el ejercicio',
                'imagen' => '/tfg/rehabfine/public/assets/img_ejercicios/default.jpg'
            ];
            
            // Verificar si ya hay ejercicios asignados
            $ejerciciosActuales = json_decode($seguimiento['ejercicios_asignados'] ?? '[]', true);
            
            // Añadir el nuevo ejercicio
            $ejerciciosActuales[] = $ejercicioEjemplo;
            
            // Actualizar el seguimiento con el nuevo ejercicio
            $datosActualizacion = [
                'id' => $seguimiento_id,
                'ejercicios_asignados' => json_encode($ejerciciosActuales)
            ];
            
            // Actualizar el seguimiento en la base de datos
            $resultado = $seguimientoController->actualizarSeguimiento($datosActualizacion);
            
            if ($resultado['success']) {
                $mensaje = "Ejercicio añadido correctamente al seguimiento.";
                $tipoMensaje = "success";
                // Actualizar la lista de seguimientos después de añadir el ejercicio
                $seguimientos = $seguimientoController->obtenerTodosSeguimientos();
            } else {
                $mensaje = "Error al añadir el ejercicio: " . $resultado['message'];
                $tipoMensaje = "danger";
            }
        } else {
            $mensaje = "No se encontró el seguimiento especificado.";
            $tipoMensaje = "danger";
        }
    } else {
        $mensaje = "ID de seguimiento no válido.";
        $tipoMensaje = "danger";
    }
}

// Obtener información de los pacientes para mostrar sus nombres
$pacientes = [];
foreach ($seguimientos as $seguimiento) {
    // Ahora sabemos que el ID del cliente está en id_usuario_cliente
    $usuarioId = $seguimiento['id_usuario_cliente'];
    
    if ($usuarioId && !isset($pacientes[$usuarioId])) {
        $paciente = $usuarioController->obtenerUsuarioPorId($usuarioId);
        if ($paciente) {
            $pacientes[$usuarioId] = $paciente;
        }
    }
}

// Incluir el header
$rutaCabecera = dirname(dirname(__FILE__)) . '/components/cabecera.php';
if (file_exists($rutaCabecera)) {
    include $rutaCabecera;
} else {
    error_log("Error: No se encuentra el archivo de cabecera en: $rutaCabecera");
    echo "<div class='alert alert-danger'>Error al cargar la cabecera. Por favor, contacte al administrador.</div>";
}
?>

<div class="container mt-4">
    
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3">Gestión de Todos los Seguimientos</h1>
            <p class="text-muted">Administra todos los seguimientos de pacientes</p>
        </div>
        <div class="col-auto">
            <a href="gestion_seguimientos.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Crear Nuevo Seguimiento
            </a>
        </div>
    </div>

    <?php if (isset($mensaje)): ?>
    <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <!-- Filtro por usuario -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">Filtrar por Usuario</h5>
        </div>
        <div class="card-body">
            <form method="get" action="" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="usuario_id" class="form-label">Seleccionar Usuario:</label>
                    <select name="usuario_id" id="usuario_id" class="form-select">
                        <option value="0">Todos los usuarios</option>
                        <?php foreach ($usuarios as $usuario): ?>
                        <option value="<?php echo $usuario['id_usuario']; ?>" <?php echo ($usuario_filtro == $usuario['id_usuario']) ? 'selected' : ''; ?>>
                            <?php echo $usuario['nombre'] . ' ' . (isset($usuario['apellidos']) ? $usuario['apellidos'] : ''); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <?php if ($usuario_filtro > 0): ?>
                    <a href="/tfg/rehabfine/app/views/fisioterapeuta/gestion_todos_seguimientos.php" class="btn btn-secondary">Quitar filtro</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Botón para crear nuevo seguimiento -->
    <div class="mb-4">
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalCrearSeguimiento">
            <i class="fas fa-plus"></i> Crear Nuevo Seguimiento
        </button>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="card-title mb-0">Listado de Seguimientos</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="tablaSeguimientos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Paciente</th>
                            <th>Fecha</th>
                            <th>Próxima Sesión</th>
                            <th>Fisioterapeuta</th>
                            <th>Progreso</th>
                            <th>Ejercicios</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($seguimientos as $seguimiento): ?>
                        <tr>
                            <td><?php echo $seguimiento['id_seguimiento']; ?></td>
                            <td>
                                <?php 
                                // Usar el campo correcto para el ID del cliente
                                $usuarioId = $seguimiento['id_usuario_cliente'];
                                
                                if ($usuarioId && isset($pacientes[$usuarioId])) {
                                    // Verificar si existe la clave 'apellidos' antes de usarla
                                    $nombre = $pacientes[$usuarioId]['nombre'] ?? '';
                                    $apellidos = $pacientes[$usuarioId]['apellidos'] ?? '';
                                    echo htmlspecialchars(trim($nombre . ' ' . $apellidos));
                                } else {
                                    echo 'Paciente #' . $usuarioId;
                                }
                                ?>
                            </td>
                            <td><?php echo $seguimiento['fecha_formateada'] ?? date('d M, Y', strtotime($seguimiento['fecha'])); ?></td>
                            <td>
                                <?php 
                                if (!empty($seguimiento['proxima_sesion'])) {
                                    echo $seguimiento['fecha_siguiente_formateada'] ?? date('d M, Y', strtotime($seguimiento['proxima_sesion']));
                                    if (!empty($seguimiento['hora_siguiente_sesion'])) {
                                        echo ' a las ' . $seguimiento['hora_siguiente_sesion'];
                                    }
                                } else {
                                    echo 'No programada';
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($seguimiento['fisioterapeuta_nombre'] ?? 'No asignado'); ?></td>
                            <td>
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $seguimiento['progreso']; ?>%;" aria-valuenow="<?php echo $seguimiento['progreso']; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="text-muted"><?php echo $seguimiento['progreso']; ?>%</small>
                            </td>
                            <td>
                                <?php 
                                // Usar el campo correcto para los ejercicios
                                $ejerciciosData = isset($seguimiento['ejercicios']) ? $seguimiento['ejercicios'] : (isset($seguimiento['ejercicios_asignados']) ? $seguimiento['ejercicios_asignados'] : '');
                                $ejercicios = !empty($ejerciciosData) ? json_decode($ejerciciosData, true) : [];
                                echo count($ejercicios ?? []) . ' ejercicio(s)';
                                error_log("Datos de ejercicios en gestion_todos_seguimientos: " . json_encode($seguimiento));
                                ?>
                            </td>
                            <td>
                                <a href="seguimiento_detalle.php?id=<?php echo $seguimiento['id_seguimiento']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Ver
                                </a>
                                
                                <!-- Formulario para añadir ejercicio rápido -->
                                <form method="post" action="" style="display:inline;">
                                    <input type="hidden" name="seguimiento_id_ejercicio" value="<?php echo $seguimiento['id_seguimiento']; ?>">
                                    <input type="hidden" name="agregar_ejercicio_rapido" value="1">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="fas fa-plus"></i> Añadir Ejercicio
                                    </button>
                                </form>
                                
                                <!-- Formulario para eliminar seguimiento -->
                                <form method="post" action="" style="display:inline;" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este seguimiento? Esta acción no se puede deshacer.');">
                                    <input type="hidden" name="seguimiento_id_eliminar" value="<?php echo $seguimiento['id_seguimiento']; ?>">
                                    <input type="hidden" name="eliminar_seguimiento" value="1">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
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
    // Asegurarse de que Bootstrap está disponible
    if (typeof bootstrap === 'undefined') {
        console.error('Bootstrap no está disponible. Asegúrate de incluir bootstrap.bundle.min.js');
        // Cargar Bootstrap dinámicamente si no está disponible
        const bootstrapScript = document.createElement('script');
        bootstrapScript.src = 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js';
        document.head.appendChild(bootstrapScript);
        
        // Esperar a que Bootstrap se cargue
        bootstrapScript.onload = function() {
            console.log('Bootstrap cargado dinámicamente');
            inicializarFuncionalidad();
        };
    } else {
        inicializarFuncionalidad();
    }
    
    function inicializarFuncionalidad() {
    // Inicializar DataTables
    if ($.fn.DataTable) {
        $('#tablaSeguimientos').DataTable({
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.10.25/i18n/Spanish.json'
            },
            order: [[0, 'desc']], // Ordenar por ID de seguimiento (descendente)
            responsive: true
        });
    }
    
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
            // Usar el formulario existente en lugar de crear uno dinámico
            const form = document.getElementById('formAgregarEjercicio');
            
            // Asegurarse de que el ID del seguimiento está establecido
            document.getElementById('seguimiento_id_ejercicio').value = seguimientoIdInput.value;
            
            // Añadir un campo oculto para indicar la acción
            let actionField = document.querySelector('input[name="agregar_ejercicio_rapido"]');
            if (!actionField) {
                actionField = document.createElement('input');
                actionField.type = 'hidden';
                actionField.name = 'agregar_ejercicio_rapido';
                form.appendChild(actionField);
            }
            actionField.value = '1';
            
            console.log('Enviando formulario para agregar ejercicio');
            console.log('ID del seguimiento:', seguimientoIdInput.value);
            
            // Enviar el formulario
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
            // Usar el formulario existente en lugar de crear uno dinámico
            const form = document.getElementById('formEliminarSeguimiento');
            
            // Asegurarse de que el ID del seguimiento está establecido
            document.getElementById('seguimiento_id_eliminar').value = seguimientoIdEliminarInput.value;
            
            // Añadir un campo oculto para indicar la acción
            let actionField = document.querySelector('input[name="eliminar_seguimiento"]');
            if (!actionField) {
                actionField = document.createElement('input');
                actionField.type = 'hidden';
                actionField.name = 'eliminar_seguimiento';
                form.appendChild(actionField);
            }
            actionField.value = '1';
            
            console.log('Enviando formulario para eliminar seguimiento');
            console.log('ID del seguimiento a eliminar:', seguimientoIdEliminarInput.value);
            
            // Enviar el formulario
            form.submit();
        });
    }
    } // Cierre de la función inicializarFuncionalidad
});
</script>

<!-- Modal para crear nuevo seguimiento -->
<div class="modal fade" id="modalCrearSeguimiento" tabindex="-1" aria-labelledby="modalCrearSeguimientoLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalCrearSeguimientoLabel">Crear Nuevo Seguimiento</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formCrearSeguimiento" method="post" action="/tfg/rehabfine/app/views/fisioterapeuta/gestion_todos_seguimientos.php">
                    <input type="hidden" name="crear_seguimiento" value="1">
                    <input type="hidden" name="fisioterapeuta_id" value="<?php echo $_SESSION['usuario_id']; ?>">
                    
                    <div class="mb-3">
                        <label for="usuario_id_nuevo" class="form-label">Seleccionar Paciente:</label>
                        <select name="usuario_id_nuevo" id="usuario_id_nuevo" class="form-select" required>
                            <option value="">Seleccione un paciente</option>
                            <?php foreach ($usuarios as $usuario): ?>
                                <?php if (isset($usuario['tipo_usuario']) && $usuario['tipo_usuario'] == 'cliente'): ?>
                                <option value="<?php echo $usuario['id_usuario']; ?>">
                                    <?php echo $usuario['nombre'] . ' ' . (isset($usuario['apellidos']) ? $usuario['apellidos'] : ''); ?>
                                </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="fecha_inicio" class="form-label">Fecha de Inicio:</label>
                        <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="proxima_sesion" class="form-label">Próxima Sesión:</label>
                        <input type="date" class="form-control" id="proxima_sesion" name="proxima_sesion" required value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="notas" class="form-label">Notas:</label>
                        <textarea class="form-control" id="notas" name="notas" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formCrearSeguimiento" class="btn btn-success">Crear Seguimiento</button>
            </div>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
