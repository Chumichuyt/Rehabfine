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
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Verificar si se ha proporcionado un ID de seguimiento
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: /tfg/rehabfine/app/views/fisioterapeuta/gestion_todos_seguimientos.php');
    exit();
}

$seguimiento_id = intval($_GET['id']);
$mensaje = '';
$tipoMensaje = '';

// Instanciar controladores
$seguimientoController = new Seguimiento_Controller();
$usuarioController = new Usuario_Controller();

// Obtener el seguimiento
$seguimiento = $seguimientoController->obtenerSeguimientoPorId($seguimiento_id);

if (!$seguimiento) {
    header('Location: /tfg/rehabfine/app/views/fisioterapeuta/gestion_todos_seguimientos.php');
    exit();
}

// Obtener información del paciente
$paciente = $usuarioController->obtenerUsuarioPorId($seguimiento['id_usuario_cliente']);

// Procesar la solicitud para agregar ejercicio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_ejercicio'])) {
    // Decodificar los ejercicios existentes
    $ejercicios = [];
    if (!empty($seguimiento['ejercicios_asignados'])) {
        $ejerciciosDecodificados = json_decode($seguimiento['ejercicios_asignados'], true);
        if (is_array($ejerciciosDecodificados)) {
            $ejercicios = $ejerciciosDecodificados;
        }
    }
    
    // Recoger datos del formulario
    $nuevoEjercicio = [
        'id' => uniqid('ej_'),
        'nombre' => isset($_POST['nombre']) ? $_POST['nombre'] : 'Ejercicio',
        'series' => isset($_POST['series']) ? $_POST['series'] : '3',
        'repeticiones' => isset($_POST['repeticiones']) ? $_POST['repeticiones'] : '10',
        'instrucciones' => isset($_POST['instrucciones']) ? $_POST['instrucciones'] : '',
        'imagen' => '/tfg/rehabfine/public/assets/img_ejercicios/default.jpg'
    ];
    
    // Procesar imagen si existe
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = dirname(dirname(dirname(__FILE__))) . '/public/uploads/ejercicios/';
        error_log("RUTA ABSOLUTA DEL DIRECTORIO DE SUBIDA: " . $uploadDir);
        
        // Verificar si el directorio existe
        if (!file_exists($uploadDir)) {
            error_log("El directorio no existe, intentando crearlo...");
            $result = mkdir($uploadDir, 0777, true);
            if ($result) {
                error_log("Directorio de imágenes creado exitosamente: $uploadDir");
            } else {
                error_log("ERROR: No se pudo crear el directorio: $uploadDir");
                error_log("Error: " . error_get_last()['message']);
            }
        } else {
            error_log("El directorio ya existe: $uploadDir");
        }
        
        // Verificar que el directorio tenga permisos de escritura
        if (!is_writable($uploadDir)) {
            error_log("El directorio no tiene permisos de escritura, intentando establecerlos...");
            $result = chmod($uploadDir, 0777);
            if ($result) {
                error_log("Permisos de escritura establecidos exitosamente para: $uploadDir");
            } else {
                error_log("ERROR: No se pudieron establecer permisos de escritura para: $uploadDir");
                error_log("Error: " . error_get_last()['message']);
            }
        } else {
            error_log("El directorio ya tiene permisos de escritura: $uploadDir");
        }
        
        // Verificar el estado final del directorio
        error_log("ESTADO FINAL DEL DIRECTORIO: $uploadDir");
        error_log("- Existe: " . (file_exists($uploadDir) ? 'Sí' : 'No'));
        error_log("- Es directorio: " . (is_dir($uploadDir) ? 'Sí' : 'No'));
        error_log("- Es escribible: " . (is_writable($uploadDir) ? 'Sí' : 'No'));
        error_log("- Permisos: " . substr(sprintf('%o', fileperms($uploadDir)), -4));
        
        $tmpName = $_FILES['imagen']['tmp_name'];
        $fileName = time() . '_ejercicio_' . uniqid() . '_' . basename($_FILES['imagen']['name']);
        $uploadFile = $uploadDir . $fileName;
        
        error_log("PROCESANDO IMAGEN PRINCIPAL");
        error_log("- Nombre original: " . $_FILES['imagen']['name']);
        error_log("- Nombre temporal: $tmpName");
        error_log("- Tamaño: " . $_FILES['imagen']['size'] . " bytes");
        error_log("- Tipo: " . $_FILES['imagen']['type']);
        error_log("- Código de error: " . $_FILES['imagen']['error']);
        error_log("- Ruta de destino: $uploadFile");
        
        // Verificar que el archivo temporal existe y es legible
        if (file_exists($tmpName) && is_readable($tmpName)) {
            error_log("El archivo temporal existe y es legible");
            
            // Asegurarse de que el directorio de destino exista y sea escribible
            if (!file_exists(dirname($uploadFile))) {
                error_log("Creando directorio padre para la imagen...");
                mkdir(dirname($uploadFile), 0777, true);
            }
            
            error_log("Intentando mover el archivo con move_uploaded_file()...");
            if (move_uploaded_file($tmpName, $uploadFile)) {
                $imagenUrl = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                $nuevoEjercicio['imagen'] = $imagenUrl;
                error_log("ÉXITO: Imagen subida correctamente a: $uploadFile");
                
                // Verificar que el archivo se haya copiado correctamente
                if (file_exists($uploadFile)) {
                    error_log("Verificación: el archivo existe en la ruta de destino");
                    error_log("Tamaño del archivo copiado: " . filesize($uploadFile) . " bytes");
                } else {
                    error_log("ERROR CRÍTICO: El archivo no existe en la ruta de destino después de move_uploaded_file");
                }
            } else {
                error_log("ERROR: move_uploaded_file() falló");
                error_log("Detalles del error: " . error_get_last()['message']);
                error_log("Detalles: tmp_name=$tmpName, destino=$uploadFile");
                
                // Intentar copiar el archivo directamente como alternativa
                error_log("Intentando método alternativo con copy()...");
                if (copy($tmpName, $uploadFile)) {
                    $imagenUrl = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                    $nuevoEjercicio['imagen'] = $imagenUrl;
                    error_log("ÉXITO ALTERNATIVO: Imagen copiada correctamente usando copy()");
                    
                    // Verificar que el archivo se haya copiado correctamente
                    if (file_exists($uploadFile)) {
                        error_log("Verificación: el archivo existe en la ruta de destino después de copy()");
                        error_log("Tamaño del archivo copiado: " . filesize($uploadFile) . " bytes");
                    } else {
                        error_log("ERROR CRÍTICO: El archivo no existe en la ruta de destino después de copy()");
                    }
                } else {
                    error_log("ERROR: También falló el intento de copia directa");
                    error_log("Detalles del error: " . error_get_last()['message']);
                    
                    // Último intento con file_put_contents
                    error_log("Intentando último método con file_put_contents()...");
                    $contenido = file_get_contents($tmpName);
                    if ($contenido !== false) {
                        if (file_put_contents($uploadFile, $contenido) !== false) {
                            $imagenUrl = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                            $nuevoEjercicio['imagen'] = $imagenUrl;
                            error_log("ÉXITO ÚLTIMO RECURSO: Imagen copiada con file_put_contents()");
                        } else {
                            error_log("ERROR FINAL: No se pudo escribir el archivo con file_put_contents()");
                        }
                    } else {
                        error_log("ERROR FINAL: No se pudo leer el archivo temporal con file_get_contents()");
                    }
                }
            }
        } else {
            error_log("ERROR: El archivo temporal no existe o no es legible: $tmpName");
            if (!file_exists($tmpName)) {
                error_log("El archivo temporal NO EXISTE");
            } else if (!is_readable($tmpName)) {
                error_log("El archivo temporal EXISTE pero NO ES LEGIBLE");
            }
        }
    }
    
    // Añadir el nuevo ejercicio
    $ejercicios[] = $nuevoEjercicio;
    
    // Actualizar el seguimiento
    // Asegurarse de que el primer ejercicio tenga una imagen asignada para la imagen principal del seguimiento
    if (!empty($ejercicios) && !empty($nuevoEjercicio['imagen'])) {
        // Si el nuevo ejercicio tiene imagen y es el primero, usarla como imagen principal
        if (count($ejercicios) == 1) {
            $seguimientoController->actualizarImagenSeguimiento($seguimiento_id, $nuevoEjercicio['imagen']);
            error_log("Actualizando imagen principal del seguimiento con la del nuevo ejercicio: " . $nuevoEjercicio['imagen']);
        }
    }
    
    $resultado = $seguimientoController->actualizarEjerciciosSeguimiento($seguimiento_id, json_encode($ejercicios));
    
    if ($resultado['success']) {
        $mensaje = "Ejercicio añadido correctamente.";
        $tipoMensaje = "success";
        // Actualizar el seguimiento
        $seguimiento = $seguimientoController->obtenerSeguimientoPorId($seguimiento_id);
    } else {
        $mensaje = "Error al añadir el ejercicio: " . $resultado['message'];
        $tipoMensaje = "danger";
    }
}

// Procesar la solicitud para eliminar ejercicio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_ejercicio'])) {
    $ejercicio_id = isset($_POST['ejercicio_id']) ? $_POST['ejercicio_id'] : '';
    
    if (!empty($ejercicio_id) && !empty($seguimiento['ejercicios_asignados'])) {
        $ejercicios = json_decode($seguimiento['ejercicios_asignados'], true);
        
        if (is_array($ejercicios)) {
            $nuevosEjercicios = [];
            foreach ($ejercicios as $ejercicio) {
                if ($ejercicio['id'] != $ejercicio_id) {
                    $nuevosEjercicios[] = $ejercicio;
                }
            }
            
            $resultado = $seguimientoController->actualizarEjerciciosSeguimiento($seguimiento_id, json_encode($nuevosEjercicios));
            
            if ($resultado['success']) {
                $mensaje = "Ejercicio eliminado correctamente.";
                $tipoMensaje = "success";
                // Actualizar el seguimiento
                $seguimiento = $seguimientoController->obtenerSeguimientoPorId($seguimiento_id);
            } else {
                $mensaje = "Error al eliminar el ejercicio: " . $resultado['message'];
                $tipoMensaje = "danger";
            }
        }
    }
}

// Procesar la solicitud para actualizar progreso
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_progreso'])) {
    $progreso = isset($_POST['progreso']) ? intval($_POST['progreso']) : 0;
    
    if ($progreso >= 0 && $progreso <= 100) {
        $resultado = $seguimientoController->actualizarProgresoSeguimiento($seguimiento_id, $progreso);
        
        if ($resultado['success']) {
            $mensaje = "Progreso actualizado correctamente.";
            $tipoMensaje = "success";
            // Actualizar el seguimiento
            $seguimiento = $seguimientoController->obtenerSeguimientoPorId($seguimiento_id);
        } else {
            $mensaje = "Error al actualizar el progreso: " . $resultado['message'];
            $tipoMensaje = "danger";
        }
    } else {
        $mensaje = "El progreso debe estar entre 0 y 100.";
        $tipoMensaje = "danger";
    }
}

// Incluir la cabecera
$rutaCabecera = dirname(dirname(__FILE__)) . '/components/cabecera.php';
if (file_exists($rutaCabecera)) {
    include $rutaCabecera;
} else {
    error_log("Error: No se encuentra el archivo de cabecera en: $rutaCabecera");
    echo "<div class='alert alert-danger'>Error al cargar la cabecera. Por favor, contacte al administrador.</div>";
}
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col">
            <h1 class="mb-0">Detalle de Seguimiento</h1>
            <p class="text-muted">ID: <?php echo $seguimiento_id; ?></p>
        </div>
        <div class="col-auto">
            <a href="/tfg/rehabfine/app/views/fisioterapeuta/gestion_todos_seguimientos.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left"></i> Volver a Todos los Seguimientos
            </a>
        </div>
    </div>
    
    <?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Información del Seguimiento</h5>
                </div>
                <div class="card-body">
                    <p><strong>Paciente:</strong> <?php echo isset($paciente['nombre']) ? htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidos']) : 'No disponible'; ?></p>
                    <p><strong>Fecha de Inicio:</strong> <?php echo date('d/m/Y', strtotime($seguimiento['fecha_inicio'])); ?></p>
                    <p><strong>Próxima Sesión:</strong> <?php echo date('d/m/Y', strtotime($seguimiento['proxima_sesion'])); ?></p>
                    <p><strong>Progreso:</strong></p>
                    <div class="progress mb-3" style="height: 25px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $seguimiento['progreso']; ?>%;" aria-valuenow="<?php echo $seguimiento['progreso']; ?>" aria-valuemin="0" aria-valuemax="100">
                            <?php echo $seguimiento['progreso']; ?>%
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalActualizarProgreso">
                        <i class="fas fa-edit"></i> Actualizar Progreso
                    </button>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Notas</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($seguimiento['notas'])): ?>
                    <p class="text-muted">No hay notas disponibles.</p>
                    <?php else: ?>
                    <p><?php echo nl2br(htmlspecialchars($seguimiento['notas'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Ejercicios Asignados</h5>
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#modalAgregarEjercicio">
                        <i class="fas fa-plus"></i> Añadir Ejercicio
                    </button>
                </div>
                <div class="card-body">
                    <?php 
                    $ejercicios = [];
                    if (!empty($seguimiento['ejercicios_asignados'])) {
                        $ejercicios = json_decode($seguimiento['ejercicios_asignados'], true);
                    }
                    
                    if (empty($ejercicios)): 
                    ?>
                    <div class="alert alert-info">
                        No hay ejercicios asignados a este seguimiento.
                    </div>
                    <?php else: ?>
                    <div class="row">
                        <?php foreach ($ejercicios as $ejercicio): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card h-100">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($ejercicio['nombre']); ?></h5>
                                </div>
                                <?php if (!empty($ejercicio['imagen'])): ?>
                                <img src="<?php echo $ejercicio['imagen']; ?>" class="card-img-top" alt="Imagen del ejercicio" style="max-height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body">
                                    <p><strong>Series:</strong> <?php echo $ejercicio['series']; ?></p>
                                    <p><strong>Repeticiones:</strong> <?php echo $ejercicio['repeticiones']; ?></p>
                                    <?php if (!empty($ejercicio['instrucciones'])): ?>
                                    <p><strong>Instrucciones:</strong></p>
                                    <p><?php echo nl2br(htmlspecialchars($ejercicio['instrucciones'])); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer">
                                    <form method="post" action="/tfg/rehabfine/app/views/fisioterapeuta/seguimiento_detalle.php?id=<?php echo $seguimiento_id; ?>" class="d-inline">
                                        <input type="hidden" name="ejercicio_id" value="<?php echo $ejercicio['id']; ?>">
                                        <input type="hidden" name="eliminar_ejercicio" value="1">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('¿Está seguro de eliminar este ejercicio?');">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para añadir ejercicio -->
<div class="modal fade" id="modalAgregarEjercicio" tabindex="-1" aria-labelledby="modalAgregarEjercicioLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalAgregarEjercicioLabel">Añadir Ejercicio</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formAgregarEjercicio" method="post" action="/tfg/rehabfine/app/views/fisioterapeuta/seguimiento_detalle.php?id=<?php echo $seguimiento_id; ?>" enctype="multipart/form-data">
                    <input type="hidden" name="agregar_ejercicio" value="1">
                    
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre del Ejercicio:</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="series" class="form-label">Series:</label>
                            <input type="number" class="form-control" id="series" name="series" min="1" value="3" required>
                        </div>
                        <div class="col-md-6">
                            <label for="repeticiones" class="form-label">Repeticiones:</label>
                            <input type="number" class="form-control" id="repeticiones" name="repeticiones" min="1" value="10" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="instrucciones" class="form-label">Instrucciones:</label>
                        <textarea class="form-control" id="instrucciones" name="instrucciones" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="imagen" class="form-label">Imagen (opcional):</label>
                        <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formAgregarEjercicio" class="btn btn-success">Añadir Ejercicio</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para actualizar progreso -->
<div class="modal fade" id="modalActualizarProgreso" tabindex="-1" aria-labelledby="modalActualizarProgresoLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalActualizarProgresoLabel">Actualizar Progreso</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formActualizarProgreso" method="post" action="/tfg/rehabfine/app/views/fisioterapeuta/seguimiento_detalle.php?id=<?php echo $seguimiento_id; ?>">
                    <input type="hidden" name="actualizar_progreso" value="1">
                    
                    <div class="mb-3">
                        <label for="progreso" class="form-label">Progreso (0-100%):</label>
                        <input type="range" class="form-range" id="progreso" name="progreso" min="0" max="100" value="<?php echo $seguimiento['progreso']; ?>" oninput="actualizarValorProgreso(this.value)">
                        <div class="text-center">
                            <span id="valorProgreso"><?php echo $seguimiento['progreso']; ?>%</span>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formActualizarProgreso" class="btn btn-primary">Actualizar</button>
            </div>
        </div>
    </div>
</div>

<script>
    function actualizarValorProgreso(valor) {
        document.getElementById('valorProgreso').textContent = valor + '%';
    }
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
