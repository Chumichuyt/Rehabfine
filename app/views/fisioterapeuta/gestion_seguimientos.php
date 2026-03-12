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
require_once $appRoot . '/controllers/cita_Controller.php';
require_once $appRoot . '/models/Conexion.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

$mensaje = '';
$tipoMensaje = '';
$seguimientoController = new Seguimiento_Controller();
$citaController = new Cita_Controller();

// Obtener las citas del fisioterapeuta
try {
    // Obtener directamente las citas de la base de datos en formato adecuado para el selector
    $db = Conexion::getInstance()->conectar();
    $query = "SELECT c.id, c.fecha, c.hora, c.usuario_id, u.nombre as nombre_usuario 
             FROM citas c 
             JOIN usuarios u ON c.usuario_id = u.id_usuario 
             WHERE c.estado = 'confirmada' 
             ORDER BY c.fecha DESC, c.hora ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log('Citas encontradas para selector: ' . count($citas));
    
    // Obtener la lista de pacientes (usuarios tipo cliente)
    $query = "SELECT id_usuario, nombre, email, telefono 
             FROM usuarios 
             WHERE tipo_usuario = 'cliente' 
             ORDER BY nombre ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log('Pacientes encontrados para selector: ' . count($pacientes));
} catch (Exception $e) {
    error_log('Error al obtener datos para selectores: ' . $e->getMessage());
    $citas = [];
    $pacientes = [];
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
            
            // Verificar que la imagen por defecto exista
            $rutaImagenDefecto = $_SERVER['DOCUMENT_ROOT'] . '/tfg/rehabfine/public/assets/img_ejercicios/default.jpg';
            if (!file_exists($rutaImagenDefecto)) {
                error_log("Imagen por defecto no encontrada: $rutaImagenDefecto. Creando directorio si es necesario.");
                
                // Crear el directorio si no existe
                $dirImagenes = $_SERVER['DOCUMENT_ROOT'] . '/tfg/rehabfine/public/assets/img_ejercicios/';
                if (!file_exists($dirImagenes)) {
                    mkdir($dirImagenes, 0777, true);
                    error_log("Directorio de imágenes creado: $dirImagenes");
                }
                
                // Copiar una imagen por defecto si existe en la otra ubicación
                $rutaAlternativa = $_SERVER['DOCUMENT_ROOT'] . '/tfg/rehabfine/public/assets/img_ejercicios/default.jpg';
                if (file_exists($rutaAlternativa)) {
                    copy($rutaAlternativa, $rutaImagenDefecto);
                    error_log("Imagen por defecto copiada desde: $rutaAlternativa");
                }
            }
            
            // Añadir el nuevo ejercicio a la lista
            $ejercicios[] = $nuevoEjercicio;
            
            // Actualizar el seguimiento con los ejercicios
            $ejerciciosJson = json_encode($ejercicios);
            
            // Actualizar en la base de datos
            $db = Conexion::getInstance()->conectar();
            // Verificar qué nombre de columna se usa en la tabla
            $query = "SHOW COLUMNS FROM seguimientos LIKE 'ejercicios%'";
            $stmtCheck = $db->prepare($query);
            $stmtCheck->execute();
            $columna = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            $nombreColumna = 'ejercicios';
            if ($columna && $columna['Field'] === 'ejercicios_asignados') {
                $nombreColumna = 'ejercicios_asignados';
            }
            
            $stmt = $db->prepare("UPDATE seguimientos SET $nombreColumna = :ejercicios WHERE id_seguimiento = :id");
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

// Procesar el formulario de seguimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_seguimiento'])) {
    // Recoger datos del formulario
    $datos = [
        'cita_id' => isset($_POST['cita_id']) ? intval($_POST['cita_id']) : null,
        'usuario_id' => isset($_POST['paciente_id']) ? intval($_POST['paciente_id']) : (isset($_POST['usuario_id']) ? intval($_POST['usuario_id']) : 0),
        'fisioterapeuta_id' => $_SESSION['usuario_id'],
        'notas' => isset($_POST['notas']) ? trim($_POST['notas']) : '',
        'progreso' => isset($_POST['progreso']) ? intval($_POST['progreso']) : 0,
        'fecha_siguiente_sesion' => isset($_POST['fecha_siguiente_sesion']) ? $_POST['fecha_siguiente_sesion'] : null,
        'hora_siguiente_sesion' => isset($_POST['hora_siguiente_sesion']) ? $_POST['hora_siguiente_sesion'] : null
    ];
    
    // Validar que se haya seleccionado un paciente
    if (empty($datos['usuario_id'])) {
        $mensaje = "Debe seleccionar un paciente para crear el seguimiento.";
        $tipoMensaje = "danger";
    } else {
    
    // Procesar los ejercicios
    $ejercicios = [];
    
    // Crear directorio para imágenes si no existe
    $uploadDir = dirname(dirname(dirname(__FILE__))) . '/public/uploads/ejercicios/';
    error_log("RUTA ABSOLUTA DEL DIRECTORIO DE SUBIDA: " . $uploadDir);
    
    // Verificar si el directorio existe y crearlo con los permisos adecuados
    if (!file_exists($uploadDir)) {
        error_log("El directorio no existe, intentando crearlo...");
        $result = mkdir($uploadDir, 0777, true);
        if ($result) {
            error_log("Directorio creado exitosamente");
            // Establecer permisos explícitamente
            chmod($uploadDir, 0777);
            error_log("Permisos establecidos a 0777");
        } else {
            error_log("ERROR: No se pudo crear el directorio");
            error_log("Detalles del error: " . error_get_last()['message']);
            
            // Intentar crear directorios padres uno por uno
            $path = '';
            $parts = explode('/', str_replace('\\', '/', $uploadDir));
            foreach ($parts as $part) {
                if (empty($part)) continue;
                $path .= '/' . $part;
                if (!file_exists($path)) {
                    error_log("Intentando crear directorio: $path");
                    if (mkdir($path, 0777)) {
                        chmod($path, 0777);
                        error_log("Directorio creado: $path");
                    } else {
                        error_log("ERROR: No se pudo crear $path");
                    }
                }
            }
        }
    } else {
        // Si el directorio ya existe, asegurarse de que tenga los permisos correctos
        chmod($uploadDir, 0777);
        error_log("Permisos actualizados para directorio existente: $uploadDir");
    }
    
    // Verificar el estado final del directorio
    error_log("ESTADO FINAL DEL DIRECTORIO: $uploadDir");
    error_log("- Existe: " . (file_exists($uploadDir) ? 'Sí' : 'No'));
    
    // La subida de imagen principal ha sido eliminada
    
    if (isset($_POST['ejercicio_nombre']) && is_array($_POST['ejercicio_nombre'])) {
        for ($i = 0; $i < count($_POST['ejercicio_nombre']); $i++) {
            if (!empty($_POST['ejercicio_nombre'][$i])) {
                // Procesar imagen del ejercicio si existe
                $imagenEjercicio = '';
                if (isset($_FILES['ejercicio_imagen']['name'][$i]) && !empty($_FILES['ejercicio_imagen']['name'][$i])) {
                    $tmpName = $_FILES['ejercicio_imagen']['tmp_name'][$i];
                    $fileName = time() . '_ejercicio_' . $i . '_' . basename($_FILES['ejercicio_imagen']['name'][$i]);
                    
                    // Asegurarse de que el directorio de destino exista
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                        error_log("Directorio creado: $uploadDir");
                    }
                    
                    // Verificar permisos del directorio
                    if (!is_writable($uploadDir)) {
                        chmod($uploadDir, 0777);
                        error_log("Permisos cambiados para el directorio: $uploadDir");
                    }
                    
                    $uploadPath = $uploadDir . $fileName;
                    
                    error_log("PROCESANDO IMAGEN DE EJERCICIO #$i");
                    error_log("- Nombre original: " . $_FILES['ejercicio_imagen']['name'][$i]);
                    error_log("- Nombre temporal: $tmpName");
                    error_log("- Tamaño: " . $_FILES['ejercicio_imagen']['size'][$i] . " bytes");
                    error_log("- Tipo: " . $_FILES['ejercicio_imagen']['type'][$i]);
                    error_log("- Código de error: " . $_FILES['ejercicio_imagen']['error'][$i]);
                    error_log("- Ruta de destino: $uploadPath");
                    
                    // Verificar que el archivo temporal existe y es legible
                    if (file_exists($tmpName) && is_readable($tmpName)) {
                        error_log("El archivo temporal existe y es legible");
                        
                        // Intentar mover el archivo con move_uploaded_file
                        if (move_uploaded_file($tmpName, $uploadPath)) {
                            $imagenEjercicio = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                            error_log("ÉXITO: Imagen subida correctamente a: $uploadPath");
                            
                            // Verificar que el archivo se haya copiado correctamente
                            if (file_exists($uploadPath)) {
                                error_log("Verificación: el archivo existe en la ruta de destino");
                                error_log("Tamaño del archivo copiado: " . filesize($uploadPath) . " bytes");
                                
                                // Asegurar que el archivo tiene los permisos correctos
                                chmod($uploadPath, 0644);
                            } else {
                                error_log("ERROR CRÍTICO: El archivo no existe en la ruta de destino después de move_uploaded_file");
                            }
                        } else {
                            error_log("ERROR: move_uploaded_file() falló");
                            error_log("Detalles del error: " . error_get_last()['message']);
                            
                            // Intentar método alternativo con copy
                            if (copy($tmpName, $uploadPath)) {
                                $imagenEjercicio = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                                error_log("ÉXITO ALTERNATIVO: Imagen copiada correctamente usando copy()");
                                chmod($uploadPath, 0644);
                            } else {
                                error_log("ERROR: También falló el intento de copia directa");
                                
                                // Último intento con file_put_contents
                                $contenido = file_get_contents($tmpName);
                                if ($contenido !== false) {
                                    if (file_put_contents($uploadPath, $contenido) !== false) {
                                        $imagenEjercicio = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                                        error_log("ÉXITO ÚLTIMO RECURSO: Imagen copiada con file_put_contents()");
                                        chmod($uploadPath, 0644);
                                    } else {
                                        error_log("ERROR FINAL: No se pudo escribir el archivo con file_put_contents()");
                                        error_log("Detalles del error: " . error_get_last()['message']);
                                    }
                                } else {
                                    error_log("ERROR FINAL: No se pudo leer el archivo temporal con file_get_contents()");
                                    error_log("Detalles del error: " . error_get_last()['message']);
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
                $ejercicio = [
                    'nombre' => $_POST['ejercicio_nombre'][$i],
                    'series' => isset($_POST['ejercicio_series'][$i]) ? $_POST['ejercicio_series'][$i] : '',
                    'repeticiones' => isset($_POST['ejercicio_repeticiones'][$i]) ? $_POST['ejercicio_repeticiones'][$i] : '',
                    'instrucciones' => isset($_POST['ejercicio_instrucciones'][$i]) ? $_POST['ejercicio_instrucciones'][$i] : '',
                    'imagen' => $imagenEjercicio
                ];
                $ejercicios[] = $ejercicio;
            }
        }
    }
    
    // Añadir ejercicios a los datos
    $datos['ejercicios_asignados'] = json_encode($ejercicios);
    
    // Establecer imagen principal del seguimiento (primera imagen de ejercicio o vacío)
    if (!empty($ejercicios) && !empty($ejercicios[0]['imagen'])) {
        $datos['imagen_ejercicios'] = $ejercicios[0]['imagen'];
    } else {
        $datos['imagen_ejercicios'] = ''; // No establecer imagen por defecto si no hay ninguna
    }
    
    // Crear el seguimiento
    $resultado = $seguimientoController->crearSeguimiento($datos);
    
    if ($resultado['success']) {
        $mensaje = $resultado['message'];
        $tipoMensaje = 'success';
    } else {
        $mensaje = $resultado['message'];
        $tipoMensaje = 'danger';
    }
    } // Cierre del else (validación de usuario_id)
}

// Incluir la cabecera
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3">Gestión de Seguimientos</h1>
            <p class="text-muted">Crea y gestiona seguimientos para tus pacientes</p>
        </div>
        <div>
            <!-- Botones de diagnóstico y verificación eliminados -->
        </div>
    </div>
    
    <?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    

    
    <div class="row mb-4">
        <div class="col-auto">
            <a href="/tfg/rehabfine/app/views/fisioterapeuta/ver_pacientes.php" class="btn btn-primary">
                <i class="fas fa-users"></i> Ver Pacientes
            </a>
        </div>
        <div class="col-auto">
            <a href="/tfg/rehabfine/app/views/fisioterapeuta/gestion_todos_seguimientos.php" class="btn btn-primary">
                <i class="fas fa-list"></i> Ver Todos los Seguimientos
            </a>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Crear Nuevo Seguimiento</h5>
        </div>
        <div class="card-body">
                    <form method="post" action="/tfg/rehabfine/app/views/fisioterapeuta/gestion_seguimientos.php" enctype="multipart/form-data">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="paciente_id" class="form-label">Seleccionar Paciente</label>
                                <select class="form-select" id="paciente_id" name="paciente_id" required>
                                    <option value="">Seleccione un paciente...</option>
                                    <?php foreach ($pacientes as $paciente): ?>
                                    <option value="<?php echo $paciente['id_usuario']; ?>">
                                        <?php echo htmlspecialchars($paciente['nombre']); ?>
                                        <?php if (!empty($paciente['email'])): ?>
                                            - <?php echo htmlspecialchars($paciente['email']); ?>
                                        <?php endif; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="cita_id" class="form-label">Seleccionar Cita (opcional)</label>
                                <select class="form-select" id="cita_id" name="cita_id">
                                    <option value="">Seleccione una cita...</option>
                                    <?php foreach ($citas as $cita): ?>
                                    <option value="<?php echo $cita['id']; ?>" 
                                            data-usuario-id="<?php echo $cita['usuario_id']; ?>"
                                            data-usuario-nombre="<?php echo $cita['nombre_usuario'] ?? 'Cliente'; ?>">
                                        <?php echo date('d/m/Y', strtotime($cita['fecha'])) . ' - ' . 
                                                 date('H:i', strtotime($cita['hora'])) . ' - ' . 
                                                 ($cita['nombre_usuario'] ?? 'Cliente'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" id="usuario_id" name="usuario_id" value="">
                            </div>
                            <div class="col-md-6">
                                <label for="progreso" class="form-label">Progreso del Paciente (%)</label>
                                <input type="range" class="form-range" id="progreso" name="progreso" min="0" max="100" value="0">
                                <div class="d-flex justify-content-between">
                                    <span>0%</span>
                                    <span id="progreso_valor">0%</span>
                                    <span>100%</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="fecha_siguiente_sesion" class="form-label">Fecha Próxima Sesión</label>
                                <input type="date" class="form-control" id="fecha_siguiente_sesion" name="fecha_siguiente_sesion">
                            </div>
                            <div class="col-md-6">
                                <label for="hora_siguiente_sesion" class="form-label">Hora Próxima Sesión</label>
                                <input type="time" class="form-control" id="hora_siguiente_sesion" name="hora_siguiente_sesion">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notas" class="form-label">Notas y Recomendaciones</label>
                            <textarea class="form-control" id="notas" name="notas" rows="3" placeholder="Escribe aquí tus observaciones y recomendaciones para el paciente..."></textarea>
                        </div>


                        
                        <h5 class="mt-4 mb-3">Ejercicios Recomendados</h5>
                        
                        <div id="ejercicios_container">
                            <div class="ejercicio-item card mb-3">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nombre del Ejercicio</label>
                                            <input type="text" class="form-control" name="ejercicio_nombre[]" placeholder="Ej: Estiramiento Lumbar">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">Series</label>
                                            <input type="text" class="form-control" name="ejercicio_series[]" placeholder="Ej: 3">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">Repeticiones</label>
                                            <input type="text" class="form-control" name="ejercicio_repeticiones[]" placeholder="Ej: 10">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-8 mb-3">
                                            <label class="form-label">Instrucciones</label>
                                            <textarea class="form-control" name="ejercicio_instrucciones[]" rows="2" placeholder="Explica cómo realizar el ejercicio..."></textarea>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Imagen del Ejercicio</label>
                                            <input type="file" class="form-control" name="ejercicio_imagen[]" accept="image/*">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <button type="button" id="agregar_ejercicio" class="btn btn-outline-primary">
                                <i class="fas fa-plus"></i> Añadir Otro Ejercicio
                            </button>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" name="crear_seguimiento" class="btn btn-primary">Guardar Seguimiento</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Actualizar el valor del progreso
    const progresoInput = document.getElementById('progreso');
    const progresoValor = document.getElementById('progreso_valor');
    
    if (progresoInput && progresoValor) {
        progresoInput.addEventListener('input', function() {
            progresoValor.textContent = this.value + '%';
        });
    }
    
    // El código para actualizar el valor del dolor ha sido eliminado
    
    // Actualizar el ID de usuario al seleccionar una cita
    const citaSelect = document.getElementById('cita_id');
    const usuarioIdInput = document.getElementById('usuario_id');
    
    if (citaSelect && usuarioIdInput) {
        citaSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const usuarioId = selectedOption.getAttribute('data-usuario-id');
            usuarioIdInput.value = usuarioId;
        });
    }
    
    // Agregar más ejercicios
    const agregarEjercicioBtn = document.getElementById('agregar_ejercicio');
    const ejerciciosContainer = document.getElementById('ejercicios_container');
    
    if (agregarEjercicioBtn && ejerciciosContainer) {
        agregarEjercicioBtn.addEventListener('click', function() {
            const ejercicioTemplate = document.querySelector('.ejercicio-item').cloneNode(true);
            
            // Limpiar los valores de los campos
            const inputs = ejercicioTemplate.querySelectorAll('input, textarea');
            inputs.forEach(input => {
                input.value = '';
            });
            
            // Añadir botón para eliminar este ejercicio
            const deleteBtn = document.createElement('button');
            deleteBtn.type = 'button';
            deleteBtn.className = 'btn btn-sm btn-danger position-absolute top-0 end-0 m-2';
            deleteBtn.innerHTML = '<i class="fas fa-times"></i>';
            deleteBtn.addEventListener('click', function() {
                ejerciciosContainer.removeChild(ejercicioTemplate);
            });
            
            ejercicioTemplate.style.position = 'relative';
            ejercicioTemplate.appendChild(deleteBtn);
            
            ejerciciosContainer.appendChild(ejercicioTemplate);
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
});
</script>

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

<!-- Script para sincronizar los selectores de pacientes y citas -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sincronizar el selector de pacientes con el selector de citas
    const pacienteSelect = document.getElementById('paciente_id');
    const citaSelect = document.getElementById('cita_id');
    const usuarioIdInput = document.getElementById('usuario_id');
    
    if (pacienteSelect && citaSelect && usuarioIdInput) {
        // Cuando se selecciona un paciente
        pacienteSelect.addEventListener('change', function() {
            const pacienteId = this.value;
            usuarioIdInput.value = pacienteId;
            
            // Filtrar las citas para mostrar solo las del paciente seleccionado
            const citaOptions = citaSelect.querySelectorAll('option');
            
            // Resetear el selector de citas
            citaSelect.selectedIndex = 0;
            
            // Mostrar u ocultar opciones según el paciente seleccionado
            citaOptions.forEach(option => {
                if (option.value === '') return; // Mantener la opción por defecto
                
                const citaUsuarioId = option.getAttribute('data-usuario-id');
                if (citaUsuarioId === pacienteId) {
                    option.style.display = '';
                } else {
                    option.style.display = 'none';
                }
            });
        });
        
        // Cuando se selecciona una cita
        citaSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const usuarioId = selectedOption.getAttribute('data-usuario-id');
                
                // Actualizar el selector de pacientes para que coincida con la cita seleccionada
                const pacienteOptions = pacienteSelect.querySelectorAll('option');
                
                pacienteOptions.forEach(option => {
                    if (option.value === usuarioId) {
                        pacienteSelect.value = usuarioId;
                    }
                });
                
                usuarioIdInput.value = usuarioId;
            }
        });
    }
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
