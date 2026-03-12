<?php
// Habilitar visualización de errores para depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Cita.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Obtener conexión a la base de datos
$db = Conexion::getInstance()->conectar();

// Obtener citas en el carrito
$citasCarrito = [];
try {
    // Consulta mejorada para evitar ambigüedad en los campos
    $query = "SELECT c.id as carrito_id, c.usuario_id, c.cita_id, c.precio, c.tipo, 
              ci.id as id_cita, ci.fecha, ci.hora, ci.tipo_sesion, ci.notas, ci.estado, ci.enlace
              FROM carrito c
              JOIN citas ci ON c.cita_id = ci.id_cita
              WHERE c.usuario_id = ? AND c.tipo = 'cita'";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['usuario_id']]);
    $citasCarrito = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si no hay citas en el carrito, verificar si hay citas pendientes
    if (empty($citasCarrito)) {
        $modeloCita = new Cita();
        $citasPendientes = $modeloCita->obtenerCitasUsuario($_SESSION['usuario_id'], 'Pendiente');
        if (!empty($citasPendientes)) {
            // Formatear las citas pendientes para mostrarlas
            foreach ($citasPendientes as &$cita) {
                $cita['carrito_id'] = 0; // No está en el carrito
                $cita['tipo'] = 'cita';
                $cita['precio'] = 50.00; // Precio estándar para citas
            }
            $citasCarrito = $citasPendientes;
        }
    }
} catch (PDOException $e) {
    $error = "Error al obtener citas del carrito: " . $e->getMessage();
}

// Se ha eliminado la lógica de procesamiento de confirmación directa de citas para simplificar el flujo

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1>Citas en tu Carrito</h1>
            <p class="lead">Confirma tus citas virtuales pendientes</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="/tfg/rehabfine/app/views/paciente/mis_citas_virtuales.php" class="btn btn-outline-primary">
                <i class="fas fa-calendar-alt me-2"></i>Mis Citas Virtuales
            </a>
        </div>
    </div>

    <?php if (isset($_GET['mensaje'])): ?>
        <div class="alert alert-<?php echo $_GET['tipo'] ?? 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $_GET['mensaje']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($citasCarrito)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>No tienes citas pendientes en tu carrito. 
            <a href="/tfg/rehabfine/app/views/paciente/nueva_cita_virtual.php" class="alert-link">Programa una ahora</a>.
        </div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Citas Pendientes de Confirmación</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Fecha y Hora</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                                <th>Precio</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citasCarrito as $cita): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></strong><br>
                                        <span class="text-muted"><?php 
                                            // Asegurarse de que la hora se muestra correctamente
                                            $horaFormateada = (isset($cita['hora'])) ? date('H:i', strtotime($cita['hora'])) : '00:00';
                                            echo $horaFormateada; ?> hrs</span>
                                    </td>
                                    <td>
                                        <?php 
                                        $tipoSesion = $cita['tipo_sesion'] ?? 'Desconocido';
                                        $iconoTipo = 'fa-calendar-check';
                                        $colorBadge = 'bg-secondary';
                                        
                                        if (strtolower($tipoSesion) == 'virtual' || strtolower($tipoSesion) == 'online') {
                                            $iconoTipo = 'fa-video';
                                            $colorBadge = 'bg-info';
                                            $tipoMostrar = 'Virtual';
                                        } elseif (strtolower($tipoSesion) == 'presencial') {
                                            $iconoTipo = 'fa-user-md';
                                            $colorBadge = 'bg-primary';
                                            $tipoMostrar = 'Presencial';
                                        } else {
                                            $tipoMostrar = $tipoSesion;
                                        }
                                        ?>
                                        <span class="badge <?php echo $colorBadge; ?>">
                                            <i class="fas <?php echo $iconoTipo; ?> me-1"></i> <?php echo $tipoMostrar; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-shopping-cart me-1"></i> En Carrito
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo number_format($cita['precio'], 2); ?> €
                                    </td>
                                    <td class="text-end">
                                        <!-- Se ha eliminado el botón de confirmación directa para simplificar el flujo -->
                                        <a href="/tfg/rehabfine/app/views/tienda/carrito.php" class="btn btn-primary btn-sm ms-1">
                                            <i class="fas fa-shopping-cart me-1"></i> Ir al Carrito
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Información</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info mb-0">
                    <h5><i class="fas fa-info-circle me-2"></i>¿Cómo confirmar tus citas?</h5>
                    <p>Tienes dos opciones para confirmar tus citas virtuales:</p>
                    <ol>
                        <li><strong>Confirmar directamente:</strong> Puedes confirmar cada cita individualmente sin realizar un pago.</li>
                        <li><strong>Pagar en el carrito:</strong> Si prefieres realizar el pago, puedes proceder al carrito de compras.</li>
                    </ol>
                    <p class="mb-0">Una vez confirmada, tu cita aparecerá en la sección "Mis Citas Virtuales" y podrás unirte a ella cuando llegue el momento.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
