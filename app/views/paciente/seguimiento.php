<?php
session_start();
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/seguimiento_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Todos los usuarios tienen acceso al servicio
$servicioActivo = true;
// Mantenemos la variable para compatibilidad con el resto del código

// Obtener los seguimientos del usuario solo si tiene servicio activo
$ultimoSeguimiento = [];
$todosSeguimientos = [];
$semanasTratamiento = 0;

if ($servicioActivo) {
    $seguimientoController = new Seguimiento_Controller();
    $ultimoSeguimiento = $seguimientoController->obtenerUltimoSeguimiento($_SESSION['usuario_id']);
    $todosSeguimientos = $seguimientoController->obtenerSeguimientosPorUsuario($_SESSION['usuario_id']);

    // Calcular el número de semanas de tratamiento
    if (!empty($todosSeguimientos)) {
        $primerSeguimiento = end($todosSeguimientos);
        // Usar la clave 'fecha' en lugar de 'fecha_creacion' y verificar que exista
        if (isset($primerSeguimiento['fecha']) && !empty($primerSeguimiento['fecha'])) {
            $fechaInicio = new DateTime($primerSeguimiento['fecha']);
            $fechaActual = new DateTime();
            $intervalo = $fechaInicio->diff($fechaActual);
            $semanasTratamiento = ceil($intervalo->days / 7);
        }
    }
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<main>
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Mi Plan de Ejercicios</h1>
            <a href="mis_citas_" class="btn btn-primary">
                <i class="fas fa-history"></i> Ver Historial de Seguimientos
            </a>
        </div>
        
        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
        <div class="alert alert-info mt-3">
            <p><i class="fas fa-info-circle"></i> <strong>Información para administradores:</strong> Todas las imágenes de ejercicios deben estar en la ruta: <code>/tfg/rehabfine/public/assets/img_ejercicios/</code></p>
            <div class="d-flex gap-2 mt-2">
                <a href="/tfg/rehabfine/app/utils/test_imagenes.php" class="btn btn-sm btn-secondary"><i class="fas fa-search"></i> Diagnosticar imágenes</a>
                <a href="/tfg/rehabfine/app/utils/verificar_imagenes.php" class="btn btn-sm btn-info"><i class="fas fa-image"></i> Verificar y corregir rutas</a>
                <a href="/tfg/rehabfine/docs/gestion_imagenes.md" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-book"></i> Documentación</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($ultimoSeguimiento)): ?>
        <div class="alert alert-info">
            <p class="mb-0">Aún no tienes ningún seguimiento registrado. Después de tu primera sesión con el fisioterapeuta, podrás ver aquí tu plan de ejercicios y seguimiento.</p>
        </div>
        <?php else: ?>

        <!-- Nueva estructura según el sketch: 3 tarjetas en la parte superior -->
        <div class="row mb-4">
            <!-- Tarjeta 1: Progreso -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <div class="d-flex align-items-center">
                            <div class="progress flex-grow-1 me-2" style="height: 15px;">
                                <div class="progress-bar bg-success" role="progressbar" 
                                     style="width: <?php echo $ultimoSeguimiento['progreso']; ?>%" 
                                     aria-valuenow="<?php echo $ultimoSeguimiento['progreso']; ?>" 
                                     aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="text-success fw-bold"><?php echo $ultimoSeguimiento['progreso']; ?>%</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tarjeta 2: Tiempo -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <div class="d-flex justify-content-center align-items-center">
                            <i class="fas fa-clock text-primary me-2" style="font-size: 1.5rem;"></i>
                            <h3 class="h5 mb-0">Tiempo</h3>
                        </div>
                        <?php if ($semanasTratamiento > 0): ?>
                        <div class="mt-3">
                            <span><?php echo $semanasTratamiento; ?> semanas</span>
                        </div>
                        <div class="mt-1">
                            <span><?php echo $semanasTratamiento * 7; ?> días</span>
                        </div>
                        <?php else: ?>
                        <div class="mt-3">
                            <span class="text-muted">Tratamiento no iniciado</span>
                        </div>
                        <?php endif; ?>
                        <?php if ((isset($ultimoSeguimiento['fecha_siguiente_formateada']) && !empty($ultimoSeguimiento['fecha_siguiente_formateada'])) || 
                                 (isset($ultimoSeguimiento['hora_siguiente_sesion']) && !empty($ultimoSeguimiento['hora_siguiente_sesion']))): ?>
                        <div class="mt-3 pt-2 border-top">
                            <p class="mb-1"><strong>Próxima sesión:</strong></p>
                            <p class="mb-0">
                                <?php echo isset($ultimoSeguimiento['fecha_siguiente_formateada']) ? $ultimoSeguimiento['fecha_siguiente_formateada'] : ''; ?>
                                a las 
                                <?php echo isset($ultimoSeguimiento['hora_siguiente_sesion']) ? $ultimoSeguimiento['hora_siguiente_sesion'] : '--:--'; ?> h
                            </p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Tarjeta 3: Días -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <div class="d-flex justify-content-center align-items-center">
                            <i class="fas fa-calendar-day text-info me-2"></i>
                            <span><?php echo $semanasTratamiento * 7; ?> días</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($ultimoSeguimiento)): ?>
        <!-- Sin ejercicios asignados aún -->
        <div class="row">
            <div class="col-12">
                <div class="alert alert-info">
                    <p class="mb-0">Aún no tienes ejercicios asignados. Tu fisioterapeuta te asignará ejercicios después de tu primera sesión.</p>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- Nueva estructura según el sketch: Ejercicios a la izquierda y Notas/Dolor a la derecha -->
        <div class="row">
            <!-- Columna izquierda: Ejercicios -->
            <div class="col-md-8">
                <h2 class="mb-4">Ejercicios</h2>
                
                <?php 
                // Obtener los ejercicios del seguimiento
                $ejercicios = [];
                
                // Registrar para depuración
                error_log("Datos de seguimiento: " . json_encode($ultimoSeguimiento));
                
                // Primero intentamos con el campo 'ejercicios_asignados' (nombre real en la BD)
                if (isset($ultimoSeguimiento['ejercicios_asignados']) && !empty($ultimoSeguimiento['ejercicios_asignados'])) {
                    $ejerciciosJson = $ultimoSeguimiento['ejercicios_asignados'];
                    error_log("Ejercicios JSON (desde campo 'ejercicios_asignados'): " . $ejerciciosJson);
                    $ejerciciosDecodificados = json_decode($ejerciciosJson, true);
                    if (is_array($ejerciciosDecodificados)) {
                        $ejercicios = $ejerciciosDecodificados;
                        error_log("Ejercicios decodificados correctamente desde 'ejercicios_asignados': " . count($ejercicios) . " ejercicios");
                    } else {
                        error_log("Error al decodificar JSON de ejercicios_asignados: " . json_last_error_msg());
                    }
                } 
                // Si no existe o está vacío, intentamos con 'ejercicios' (que es un alias en la consulta SQL)
                elseif (isset($ultimoSeguimiento['ejercicios']) && !empty($ultimoSeguimiento['ejercicios'])) {
                    $ejerciciosJson = $ultimoSeguimiento['ejercicios'];
                    error_log("Ejercicios JSON (desde campo 'ejercicios'): " . $ejerciciosJson);
                    $ejerciciosDecodificados = json_decode($ejerciciosJson, true);
                    if (is_array($ejerciciosDecodificados)) {
                        $ejercicios = $ejerciciosDecodificados;
                        error_log("Ejercicios decodificados correctamente desde 'ejercicios': " . count($ejercicios) . " ejercicios");
                    } else {
                        error_log("Error al decodificar JSON de ejercicios: " . json_last_error_msg());
                    }
                } else {
                    error_log("No se encontraron ejercicios en ninguno de los campos");
                    if (isset($ultimoSeguimiento['ejercicios'])) {
                        error_log("Valor de 'ejercicios': " . var_export($ultimoSeguimiento['ejercicios'], true));
                    }
                    if (isset($ultimoSeguimiento['ejercicios_asignados'])) {
                        error_log("Valor de 'ejercicios_asignados': " . var_export($ultimoSeguimiento['ejercicios_asignados'], true));
                    }
                    
                    // Intentar recuperar ejercicios de la base de datos directamente
                    try {
                        $db = Conexion::getInstance()->conectar();
                        $query = "SELECT ejercicios_asignados FROM seguimientos WHERE id_seguimiento = ?";
                        $stmt = $db->prepare($query);
                        $seguimientoId = $ultimoSeguimiento['id_seguimiento'] ?? 0;
                        $stmt->execute([$seguimientoId]);
                        $ejerciciosRaw = $stmt->fetchColumn();
                        
                        if ($ejerciciosRaw) {
                            error_log("Ejercicios recuperados directamente de la BD: " . $ejerciciosRaw);
                            $ejerciciosDecodificados = json_decode($ejerciciosRaw, true);
                            if (is_array($ejerciciosDecodificados)) {
                                $ejercicios = $ejerciciosDecodificados;
                                error_log("Ejercicios decodificados correctamente desde consulta directa: " . count($ejercicios) . " ejercicios");
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Error al recuperar ejercicios directamente: " . $e->getMessage());
                    }
                }
                
                // Verificar si tenemos ejercicios y procesarlos
                if (!empty($ejercicios)) {
                    // Procesar cada ejercicio para asegurar que las rutas de imágenes sean correctas
                    foreach ($ejercicios as &$ejercicio) {
                        if (isset($ejercicio['imagen']) && !empty($ejercicio['imagen'])) {
                            // Verificar si la imagen existe y corregir la ruta si es necesario
                            if (strpos($ejercicio['imagen'], '/tfg/rehabfine/') !== 0) {
                                // Ruta sin prefijo correcto
                                $ejercicio['imagen'] = '/tfg/rehabfine/public/uploads/ejercicios/' . basename($ejercicio['imagen']);
                            } else if (strpos($ejercicio['imagen'], '/tfg/rehabfine/public/assets/img/ejercicios/') === 0) {
                                // Corregir ruta antigua
                                $nombreArchivo = basename($ejercicio['imagen']);
                                $ejercicio['imagen'] = '/tfg/rehabfine/public/uploads/ejercicios/' . $nombreArchivo;
                                error_log("Ruta de imagen corregida: " . $ejercicio['imagen']);
                            } else if (strpos($ejercicio['imagen'], '/tfg/rehabfine/public/uploads/ejercicios/') !== 0) {
                                // Cualquier otra ruta dentro de /tfg/rehabfine/ pero no en la carpeta correcta
                                $nombreArchivo = basename($ejercicio['imagen']);
                                $ejercicio['imagen'] = '/tfg/rehabfine/public/uploads/ejercicios/' . $nombreArchivo;
                                error_log("Ruta de imagen normalizada: " . $ejercicio['imagen']);
                            }
                            
                            // Verificar si el archivo existe físicamente
                            $rutaFisica = $_SERVER['DOCUMENT_ROOT'] . $ejercicio['imagen'];
                            if (!file_exists($rutaFisica)) {
                                error_log("Archivo de imagen no encontrado: " . $rutaFisica);
                                // Intentar copiar la imagen desde la ruta antigua si existe
                                $rutaAntigua = $_SERVER['DOCUMENT_ROOT'] . '/tfg/rehabfine/public/assets/img/ejercicios/' . basename($ejercicio['imagen']);
                                $rutaAntigua2 = $_SERVER['DOCUMENT_ROOT'] . '/tfg/rehabfine/public/assets/img_ejercicios/' . basename($ejercicio['imagen']);
                                if (file_exists($rutaAntigua)) {
                                    $dirDestino = $_SERVER['DOCUMENT_ROOT'] . '/tfg/rehabfine/public/uploads/ejercicios/';
                                    if (!file_exists($dirDestino)) {
                                        mkdir($dirDestino, 0777, true);
                                    }
                                    copy($rutaAntigua, $rutaFisica);
                                    error_log("Imagen copiada desde ruta antigua: " . $rutaAntigua . " a " . $rutaFisica);
                                } else if (file_exists($rutaAntigua2)) {
                                    $dirDestino = $_SERVER['DOCUMENT_ROOT'] . '/tfg/rehabfine/public/uploads/ejercicios/';
                                    if (!file_exists($dirDestino)) {
                                        mkdir($dirDestino, 0777, true);
                                    }
                                    copy($rutaAntigua2, $rutaFisica);
                                    error_log("Imagen copiada desde ruta alternativa: " . $rutaAntigua2 . " a " . $rutaFisica);
                                } else {
                                    $ejercicio['imagen'] = '/tfg/rehabfine/public/uploads/ejercicios/default.jpg';
                                }
                            }
                        }
                    }
                    unset($ejercicio); // Romper la referencia
                }
                
                if (empty($ejercicios)): 
                ?>
                <div class="alert alert-info">
                    <p class="mb-0">No hay ejercicios asignados en este momento. Tu fisioterapeuta te asignará ejercicios en tu próxima sesión.</p>
                </div>
                <?php else: ?>
                
                <!-- Mostrar ejercicios en tarjetas grandes según el sketch -->
                <?php if (!empty($ejercicios)): ?>
                    <?php foreach ($ejercicios as $index => $ejercicio): ?>
                    <!-- Ejercicio <?php echo $index + 1; ?> -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <?php 
                                    // Asegurarse de que la ruta comience con /tfg/rehabfine/
                                    $rutaImagen = !empty($ejercicio['imagen']) ? $ejercicio['imagen'] : '/tfg/rehabfine/public/uploads/ejercicios/default.jpg';
                                    
                                    // Si la ruta no comienza con /tfg/rehabfine/, agregarla
                                    if (strpos($rutaImagen, '/tfg/rehabfine/') !== 0) {
                                        // Si es una ruta relativa como /public/uploads/...
                                        if (strpos($rutaImagen, '/public/') === 0) {
                                            $rutaImagen = '/tfg/rehabfine' . $rutaImagen;
                                        } else {
                                            // Si es solo un nombre de archivo, asumimos que está en uploads/ejercicios
                                            $rutaImagen = '/tfg/rehabfine/public/uploads/ejercicios/' . basename($rutaImagen);
                                        }
                                    }
                                    
                                    // Registrar para depuración
                                    error_log("Ruta de imagen corregida: {$rutaImagen}");
                                    ?>
                                    <div class="text-center">
                                        <img src="<?php echo htmlspecialchars($rutaImagen); ?>" 
                                             alt="<?php echo htmlspecialchars($ejercicio['nombre']); ?>" 
                                             class="img-fluid rounded" style="max-height: 120px;"
                                             onerror="this.onerror=null; this.src='/tfg/rehabfine/public/assets/img/logo.png';">
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <h3 class="h5"><?php echo htmlspecialchars($ejercicio['nombre']); ?></h3>
                                    <div class="mb-2">
                                        <span class="text-muted"><?php echo htmlspecialchars($ejercicio['series']); ?> series x <?php echo htmlspecialchars($ejercicio['repeticiones']); ?> repeticiones</span>
                                    </div>
                                    <p><?php echo htmlspecialchars($ejercicio['instrucciones']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <p class="mb-0">No hay ejercicios asignados en este momento.</p>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
                
            </div>
            
            <!-- Columna derecha: Notas y Dolor -->
            <div class="col-md-4">
                <!-- Notas -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h3 class="h5 mb-3">Notas</h3>
                        <?php if (!empty($ultimoSeguimiento['notas'])): ?>
                        <p><?php echo nl2br(htmlspecialchars($ultimoSeguimiento['notas'])); ?></p>
                        <?php else: ?>
                        <p class="text-muted">No hay notas disponibles.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Registro de Dolor -->
                <div class="card">
                    <div class="card-body">
                        <h3 class="h5 mb-3">Dolor</h3>
                        <form>
                            <div class="mb-3">
                                <input type="range" class="form-range" min="1" max="10" id="painLevel">
                                <div class="d-flex justify-content-between">
                                    <span>Mínimo</span>
                                    <span>Máximo</span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notas del dolor</label>
                                <textarea class="form-control" rows="3" placeholder="Describe cómo te sientes hoy..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Guardar</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        </div>
    </div>
</main>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>