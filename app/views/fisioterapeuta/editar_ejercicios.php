<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/app/controllers/seguimiento_Controller.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] != 'fisioterapeuta') {
    header('Location: login.php');
    exit();
}

$mensaje = '';
$tipoMensaje = '';
$seguimientoController = new Seguimiento_Controller();

// Verificar si se proporciona un ID de seguimiento
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: gestion_seguimientos.php');
    exit();
}

$seguimiento_id = intval($_GET['id']);
$seguimiento = $seguimientoController->obtenerSeguimientoPorId($seguimiento_id);

// Verificar que el seguimiento exista
if (!$seguimiento) {
    header('Location: gestion_seguimientos.php');
    exit();
}

// Decodificar los ejercicios existentes
$ejercicios = [];
if (!empty($seguimiento['ejercicios'])) {
    $ejerciciosDecodificados = json_decode($seguimiento['ejercicios'], true);
    if (is_array($ejerciciosDecodificados)) {
        $ejercicios = $ejerciciosDecodificados;
    }
}

// Procesar el formulario para actualizar ejercicios
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_ejercicios'])) {
    // Recoger los ejercicios existentes y los nuevos
    $nuevosEjercicios = [];
    
    // Crear directorio para imágenes si no existe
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
    
    // Procesar los ejercicios existentes (mantener o actualizar)
    if (isset($_POST['ejercicio_id']) && is_array($_POST['ejercicio_id'])) {
        for ($i = 0; $i < count($_POST['ejercicio_id']); $i++) {
            $id = $_POST['ejercicio_id'][$i];
            
            // Si se marcó para eliminar, saltar este ejercicio
            if (isset($_POST['eliminar_ejercicio'][$id]) && $_POST['eliminar_ejercicio'][$id] == '1') {
                continue;
            }
            
            // Buscar el ejercicio existente
            $ejercicioExistente = null;
            foreach ($ejercicios as $ej) {
                if (isset($ej['id']) && $ej['id'] == $id) {
                    $ejercicioExistente = $ej;
                    break;
                }
            }
            
            if ($ejercicioExistente) {
                // Actualizar datos del ejercicio
                $ejercicio = [
                    'id' => $id,
                    'nombre' => $_POST['ejercicio_nombre_existente'][$i],
                    'series' => $_POST['ejercicio_series_existente'][$i],
                    'repeticiones' => $_POST['ejercicio_repeticiones_existente'][$i],
                    'instrucciones' => $_POST['ejercicio_instrucciones_existente'][$i],
                    'imagen' => $ejercicioExistente['imagen'] // Mantener la imagen existente por defecto
                ];
                
                // Procesar nueva imagen si se proporciona
                if (isset($_FILES['ejercicio_imagen_existente']['name'][$i]) && !empty($_FILES['ejercicio_imagen_existente']['name'][$i])) {
                    $tmpName = $_FILES['ejercicio_imagen_existente']['tmp_name'][$i];
                    $fileName = time() . '_ejercicio_' . $id . '_' . basename($_FILES['ejercicio_imagen_existente']['name'][$i]);
                    $uploadPath = $uploadDir . $fileName;
                    
                    // Verificar que el archivo temporal existe y es legible
                    if (file_exists($tmpName) && is_readable($tmpName)) {
                        if (move_uploaded_file($tmpName, $uploadPath)) {
                            $ejercicio['imagen'] = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                            error_log("Imagen subida correctamente a: $uploadPath");
                            
                            // Verificar que el archivo se haya copiado correctamente
                            if (file_exists($uploadPath)) {
                                error_log("Verificación: el archivo existe en la ruta de destino");
                            } else {
                                error_log("ERROR: El archivo no existe en la ruta de destino después de move_uploaded_file");
                            }
                        } else {
                            error_log("Error al subir la imagen del ejercicio existente $id: " . error_get_last()['message']);
                            error_log("Detalles: tmp_name=$tmpName, destino=$uploadPath");
                            
                            // Intentar copiar el archivo directamente como alternativa
                            if (copy($tmpName, $uploadPath)) {
                                $ejercicio['imagen'] = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                                error_log("Imagen copiada correctamente usando copy() como alternativa");
                            } else {
                                error_log("También falló el intento de copia directa: " . error_get_last()['message']);
                            }
                        }
                    } else {
                        error_log("El archivo temporal no existe o no es legible: $tmpName");
                    }
                }
                
                $nuevosEjercicios[] = $ejercicio;
            }
        }
    }
    
    // Procesar nuevos ejercicios
    if (isset($_POST['ejercicio_nombre']) && is_array($_POST['ejercicio_nombre'])) {
        for ($i = 0; $i < count($_POST['ejercicio_nombre']); $i++) {
            if (!empty($_POST['ejercicio_nombre'][$i])) {
                // Generar un ID único para el nuevo ejercicio
                $nuevoId = uniqid('ej_');
                
                // Procesar imagen del ejercicio si existe
                // Procesar nueva imagen si existe
                if (isset($_FILES['ejercicio_imagen']['name'][$i]) && !empty($_FILES['ejercicio_imagen']['name'][$i])) {
                    $tmpName = $_FILES['ejercicio_imagen']['tmp_name'][$i];
                    $fileName = time() . '_ejercicio_' . $i . '_' . basename($_FILES['ejercicio_imagen']['name'][$i]);
                    $uploadPath = $uploadDir . $fileName;
                    
                    error_log("PROCESANDO IMAGEN DE EJERCICIO EXISTENTE #$i");
                    error_log("- Nombre original: " . $_FILES['ejercicio_imagen']['name'][$i]);
                    error_log("- Nombre temporal: $tmpName");
                    error_log("- Tamaño: " . $_FILES['ejercicio_imagen']['size'][$i] . " bytes");
                    error_log("- Tipo: " . $_FILES['ejercicio_imagen']['type'][$i]);
                    error_log("- Código de error: " . $_FILES['ejercicio_imagen']['error'][$i]);
                    error_log("- Ruta de destino: $uploadPath");
                    
                    // Verificar que el archivo temporal existe y es legible
                    if (file_exists($tmpName) && is_readable($tmpName)) {
                        error_log("El archivo temporal existe y es legible");
                        
                        // Asegurarse de que el directorio de destino exista y sea escribible
                        if (!file_exists(dirname($uploadPath))) {
                            error_log("Creando directorio padre para la imagen...");
                            mkdir(dirname($uploadPath), 0777, true);
                        }
                        
                        error_log("Intentando mover el archivo con move_uploaded_file()...");
                        if (move_uploaded_file($tmpName, $uploadPath)) {
                            $imagenEjercicio = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                            error_log("ÉXITO: Imagen subida correctamente a: $uploadPath");
                            
                            // Verificar que el archivo se haya copiado correctamente
                            if (file_exists($uploadPath)) {
                                error_log("Verificación: el archivo existe en la ruta de destino");
                                error_log("Tamaño del archivo copiado: " . filesize($uploadPath) . " bytes");
                            } else {
                                error_log("ERROR CRÍTICO: El archivo no existe en la ruta de destino después de move_uploaded_file");
                            }
                        } else {
                            error_log("ERROR: move_uploaded_file() falló");
                            error_log("Detalles del error: " . error_get_last()['message']);
                            error_log("Detalles: tmp_name=$tmpName, destino=$uploadPath");
                            
                            // Intentar copiar el archivo directamente como alternativa
                            error_log("Intentando método alternativo con copy()...");
                            if (copy($tmpName, $uploadPath)) {
                                $imagenEjercicio = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
                                error_log("ÉXITO ALTERNATIVO: Imagen copiada correctamente usando copy()");
                                
                                // Verificar que el archivo se haya copiado correctamente
                                if (file_exists($uploadPath)) {
                                    error_log("Verificación: el archivo existe en la ruta de destino después de copy()");
                                    error_log("Tamaño del archivo copiado: " . filesize($uploadPath) . " bytes");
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
                                    if (file_put_contents($uploadPath, $contenido) !== false) {
                                        $imagenEjercicio = '/tfg/rehabfine/public/uploads/ejercicios/' . $fileName;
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
                
                $ejercicio = [
                    'id' => $nuevoId,
                    'nombre' => $_POST['ejercicio_nombre'][$i],
                    'series' => isset($_POST['ejercicio_series'][$i]) ? $_POST['ejercicio_series'][$i] : '',
                    'repeticiones' => isset($_POST['ejercicio_repeticiones'][$i]) ? $_POST['ejercicio_repeticiones'][$i] : '',
                    'instrucciones' => isset($_POST['ejercicio_instrucciones'][$i]) ? $_POST['ejercicio_instrucciones'][$i] : '',
                    'imagen' => $imagenEjercicio
                ];
                
                $nuevosEjercicios[] = $ejercicio;
            }
        }
    }
    
    // Actualizar el seguimiento con los nuevos ejercicios
    $datos = [
        'ejercicios' => json_encode($nuevosEjercicios)
    ];
    
    // Llamar al método para actualizar en la base de datos
    $stmt = $seguimientoController->db->prepare("UPDATE seguimientos SET ejercicios_asignados = :ejercicios WHERE id_seguimiento = :id");
    $params = [
        ':ejercicios' => $datos['ejercicios'],
        ':id' => $seguimiento_id
    ];
    
    if ($stmt->execute($params)) {
        $mensaje = "Los ejercicios se han actualizado correctamente.";
        $tipoMensaje = "success";
        
        // Actualizar la variable de ejercicios para mostrar los cambios
        $ejercicios = $nuevosEjercicios;
    } else {
        $mensaje = "Error al actualizar los ejercicios.";
        $tipoMensaje = "danger";
    }
}

include dirname(dirname(dirname(__FILE__))) . '/app/views/header.php';
?>

<div class="container py-5">
    <div class="mb-4">
        <a href="gestion_seguimientos.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Volver a Gestión de Seguimientos
        </a>
    </div>
    
    <h1 class="mb-4">Editar Ejercicios del Seguimiento</h1>
    
    <?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Información del Seguimiento</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Paciente:</strong> <?php echo htmlspecialchars($seguimiento['fisioterapeuta_nombre']); ?></p>
                    <p><strong>Fecha:</strong> <?php echo $seguimiento['fecha_formateada']; ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Progreso:</strong> <?php echo $seguimiento['progreso']; ?>%</p>
                    <p><strong>Nivel de dolor:</strong> <?php echo $seguimiento['dolor_reportado']; ?>/10</p>
                </div>
            </div>
        </div>
    </div>
    
    <form method="post" action="editar_ejercicios.php?id=<?php echo $seguimiento_id; ?>" enctype="multipart/form-data">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Ejercicios Actuales</h5>
            </div>
            <div class="card-body">
                <?php if (empty($ejercicios)): ?>
                <div class="alert alert-info">
                    No hay ejercicios asignados a este seguimiento. Añade nuevos ejercicios abajo.
                </div>
                <?php else: ?>
                
                <?php foreach ($ejercicios as $index => $ejercicio): ?>
                <div class="card mb-3 ejercicio-existente">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="eliminar_ejercicio[<?php echo $ejercicio['id'] ?? $index; ?>]" value="1" id="eliminar_<?php echo $index; ?>">
                                    <label class="form-check-label text-danger" for="eliminar_<?php echo $index; ?>">
                                        Eliminar este ejercicio
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <input type="hidden" name="ejercicio_id[]" value="<?php echo $ejercicio['id'] ?? $index; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre del Ejercicio</label>
                                <input type="text" class="form-control" name="ejercicio_nombre_existente[]" value="<?php echo htmlspecialchars($ejercicio['nombre']); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Series</label>
                                <input type="text" class="form-control" name="ejercicio_series_existente[]" value="<?php echo htmlspecialchars($ejercicio['series']); ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Repeticiones</label>
                                <input type="text" class="form-control" name="ejercicio_repeticiones_existente[]" value="<?php echo htmlspecialchars($ejercicio['repeticiones']); ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Instrucciones</label>
                                <textarea class="form-control" name="ejercicio_instrucciones_existente[]" rows="2"><?php echo htmlspecialchars($ejercicio['instrucciones']); ?></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Imagen del Ejercicio</label>
                                <?php if (!empty($ejercicio['imagen'])): ?>
                                <div class="mb-2">
                                    <img src="<?php echo htmlspecialchars($ejercicio['imagen']); ?>" alt="<?php echo htmlspecialchars($ejercicio['nombre']); ?>" class="img-thumbnail" style="max-height: 100px;">
                                </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" name="ejercicio_imagen_existente[]" accept="image/*">
                                <small class="text-muted">Deja en blanco para mantener la imagen actual</small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Añadir Nuevos Ejercicios</h5>
            </div>
            <div class="card-body">
                <div id="ejercicios_container">
                    <div class="card mb-3 ejercicio-item">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nombre del Ejercicio</label>
                                    <input type="text" class="form-control" name="ejercicio_nombre[]" placeholder="Ej: Flexiones de rodilla">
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
                    <button type="button" id="agregar_ejercicio" class="btn btn-outline-success">
                        <i class="fas fa-plus"></i> Añadir Otro Ejercicio
                    </button>
                </div>
            </div>
        </div>
        
        <div class="d-grid gap-2">
            <button type="submit" name="actualizar_ejercicios" class="btn btn-primary">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Agregar más ejercicios
    const agregarEjercicioBtn = document.getElementById('agregar_ejercicio');
    const ejerciciosContainer = document.getElementById('ejercicios_container');
    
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
});
</script>

<?php include dirname(dirname(dirname(__FILE__))) . '/app/views/footer.php'; ?>
