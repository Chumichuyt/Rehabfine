<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/seguimiento_Controller.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

$seguimientoController = new Seguimiento_Controller();
$seguimientos = $seguimientoController->obtenerTodosSeguimientos();

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <h1 class="mb-4">Lista de Seguimientos</h1>
    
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
                            <td><?php echo htmlspecialchars($seguimiento['cliente_nombre'] ?? 'Paciente sin nombre'); ?></td>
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
                                <a href="/tfg/rehabfine/app/views/fisioterapeuta/agregar_ejercicio_rapido.php?id=<?php echo $seguimiento['id_seguimiento']; ?>" class="btn btn-sm btn-success">
                                    <i class="fas fa-plus"></i> Añadir Ejercicio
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
        <a href="/tfg/rehabfine/app/views/fisioterapeuta/gestion_seguimientos.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Volver a Gestión de Seguimientos
        </a>
        <a href="/tfg/rehabfine/agregar_ejercicios.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Herramienta Rápida de Ejercicios
        </a>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
