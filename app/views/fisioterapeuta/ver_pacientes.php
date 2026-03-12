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

require_once $appRoot . '/controllers/usuario_Controller.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Instanciar controlador
$usuarioController = new Usuario_Controller();

// Obtener todos los pacientes (usuarios de tipo cliente)
try {
    $pacientes = $usuarioController->obtenerUsuariosPorTipo('cliente');
    // Depuración
    error_log('Pacientes encontrados: ' . count($pacientes));
} catch (Exception $e) {
    error_log('Error al obtener pacientes: ' . $e->getMessage());
    $pacientes = [];
}

// Incluir la cabecera
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <h1 class="mb-4">Lista de Pacientes</h1>
    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Pacientes Registrados</h5>
        </div>
        <div class="card-body">
            <?php if (empty($pacientes)): ?>
            <div class="alert alert-info">
                No hay pacientes registrados.
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pacientes as $paciente): ?>
                        <tr>
                            <td><?php echo $paciente['id_usuario']; ?></td>
                            <td><?php echo htmlspecialchars($paciente['nombre'] . ' ' . (isset($paciente['apellidos']) ? $paciente['apellidos'] : '')); ?></td>
                            <td><?php echo htmlspecialchars($paciente['email']); ?></td>
                            <td><?php echo isset($paciente['telefono']) ? htmlspecialchars($paciente['telefono']) : 'No disponible'; ?></td>
                            <td>
                                <a href="/tfg/rehabfine/app/views/fisioterapeuta/seguimientos.php?usuario_id=<?php echo $paciente['id_usuario']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Ver Seguimientos
                                </a>
                                <a href="/tfg/rehabfine/app/views/fisioterapeuta/crear_seguimiento.php?usuario_id=<?php echo $paciente['id_usuario']; ?>" class="btn btn-sm btn-success">
                                    <i class="fas fa-plus"></i> Nuevo Seguimiento
                                </a>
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
        <a href="/tfg/rehabfine/app/views/fisioterapeuta/index.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Volver al Panel
        </a>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
