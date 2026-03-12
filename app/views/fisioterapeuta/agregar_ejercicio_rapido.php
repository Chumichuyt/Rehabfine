<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/seguimiento_Controller.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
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

// Procesar el formulario para añadir ejercicio rápido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_ejercicio_rapido'])) {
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
        $mensaje = "Se ha añadido un ejercicio de ejemplo al seguimiento.";
        $tipoMensaje = "success";
    } else {
        $mensaje = "Error al actualizar el seguimiento.";
        $tipoMensaje = "danger";
    }
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="mb-4">
        <a href="/tfg/rehabfine/app/views/fisioterapeuta/gestion_seguimientos.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Volver a Gestión de Seguimientos
        </a>
    </div>
    
    <h1 class="mb-4">Añadir Ejercicio Rápido</h1>
    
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
    
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">Añadir Ejercicio de Ejemplo</h5>
        </div>
        <div class="card-body">
            <p>Esta opción añadirá un ejercicio de ejemplo al seguimiento seleccionado. Después podrás editar este ejercicio desde la página de gestión de seguimientos.</p>
            
            <form method="post" action="/tfg/rehabfine/app/views/fisioterapeuta/agregar_ejercicio_rapido.php?id=<?php echo $seguimiento_id; ?>">
                <div class="d-grid gap-2">
                    <button type="submit" name="agregar_ejercicio_rapido" class="btn btn-success">
                        <i class="fas fa-plus"></i> Añadir Ejercicio de Ejemplo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
