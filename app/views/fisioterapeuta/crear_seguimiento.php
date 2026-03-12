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

$mensaje = '';
$tipo_mensaje = '';

// Instanciar controladores
$seguimientoController = new Seguimiento_Controller();
$usuarioController = new Usuario_Controller();

// Verificar si se proporciona un ID de usuario
$usuario_id = isset($_GET['usuario_id']) ? intval($_GET['usuario_id']) : 0;
$paciente = null;

// Agregar logs para depuración
error_log("Creando seguimiento para usuario_id: $usuario_id");

if ($usuario_id > 0) {
    try {
        // Obtener información del paciente
        $paciente = $usuarioController->obtenerUsuarioPorId($usuario_id);
        error_log("Resultado de obtenerUsuarioPorId: " . ($paciente ? json_encode($paciente) : "no encontrado"));
        
        if (!$paciente) {
            $mensaje = "No se encontró el paciente con ID: $usuario_id";
            $tipo_mensaje = "danger";
            error_log($mensaje);
            $usuario_id = 0;
        } else if ($paciente['tipo_usuario'] != 'cliente') {
            $mensaje = "El usuario seleccionado no es un paciente (tipo: {$paciente['tipo_usuario']})";
            $tipo_mensaje = "danger";
            error_log($mensaje);
            $usuario_id = 0;
        }
    } catch (Exception $e) {
        $mensaje = "Error al obtener información del paciente: " . $e->getMessage();
        $tipo_mensaje = "danger";
        error_log($mensaje);
        $usuario_id = 0;
    }
}

// Procesar el formulario para crear nuevo seguimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_seguimiento'])) {
    $usuario_id = isset($_POST['usuario_id']) ? intval($_POST['usuario_id']) : 0;
    $fisioterapeuta_id = isset($_POST['fisioterapeuta_id']) ? intval($_POST['fisioterapeuta_id']) : $_SESSION['usuario_id'];
    $fecha_inicio = isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : date('Y-m-d');
    $proxima_sesion = isset($_POST['proxima_sesion']) ? $_POST['proxima_sesion'] : date('Y-m-d', strtotime('+7 days'));
    $notas = isset($_POST['notas']) ? $_POST['notas'] : '';
    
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
            
            // Redirigir a la página de seguimientos del paciente
            header("Location: /tfg/rehabfine/app/views/fisioterapeuta/seguimientos.php?usuario_id=" . $usuario_id);
            exit();
        } else {
            $mensaje = "Error al crear el seguimiento: " . $resultado['message'];
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "Error: Debe seleccionar un paciente válido.";
        $tipo_mensaje = "danger";
    }
}

// Obtener todos los pacientes para el selector
$pacientes = $usuarioController->obtenerUsuariosPorTipo('cliente');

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
    <div class="mb-4">
        <a href="/tfg/rehabfine/app/views/fisioterapeuta/ver_pacientes.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Volver a Lista de Pacientes
        </a>
    </div>
    
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3">Crear Nuevo Seguimiento</h1>
            <p class="text-muted">Complete el formulario para crear un nuevo seguimiento para el paciente</p>
        </div>
    </div>
    
    <?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="card-title mb-0">Formulario de Nuevo Seguimiento</h5>
        </div>
        <div class="card-body">
            <form method="post" action="">
                <input type="hidden" name="crear_seguimiento" value="1">
                <input type="hidden" name="fisioterapeuta_id" value="<?php echo $_SESSION['usuario_id']; ?>">
                
                <div class="mb-3">
                    <label for="usuario_id" class="form-label">Seleccionar Paciente:</label>
                    <select name="usuario_id" id="usuario_id" class="form-select" required <?php echo $usuario_id > 0 ? 'disabled' : ''; ?>>
                        <option value="">Seleccione un paciente</option>
                        <?php foreach ($pacientes as $p): ?>
                            <option value="<?php echo $p['id_usuario']; ?>" <?php echo ($usuario_id == $p['id_usuario']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['nombre'] . ' ' . (isset($p['apellidos']) ? $p['apellidos'] : '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($usuario_id > 0): ?>
                    <input type="hidden" name="usuario_id" value="<?php echo $usuario_id; ?>">
                    <?php endif; ?>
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
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="/tfg/rehabfine/app/views/fisioterapeuta/ver_pacientes.php" class="btn btn-outline-secondary me-md-2">Cancelar</a>
                    <button type="submit" class="btn btn-success">Crear Seguimiento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
