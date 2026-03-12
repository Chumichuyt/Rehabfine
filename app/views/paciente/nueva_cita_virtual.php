<?php
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/cita_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/fisioterapeuta_Controller.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Obtener la lista de fisioterapeutas
$fisioterapeutaController = new Fisioterapeuta_Controller();
$fisioterapeutas = $fisioterapeutaController->obtenerTodos();

// Procesar el formulario
$mensaje = '';
$tipoMensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = $_POST['fecha'] ?? '';
    $hora = $_POST['hora'] ?? '';
    $fisioterapeutaId = $_POST['fisioterapeuta_id'] ?? '';
    $motivo = $_POST['motivo'] ?? '';
    $nombre = $_POST['nombre'] ?? '';
    $apellidos = $_POST['apellidos'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    
    // Validar datos
    if (empty($fecha) || empty($hora) || empty($fisioterapeutaId)) {
        $mensaje = 'Por favor, complete todos los campos obligatorios.';
        $tipoMensaje = 'danger';
    } elseif (empty($nombre) || empty($email) || empty($telefono)) {
        $mensaje = 'Por favor, complete todos los datos personales (nombre, email, teléfono).';
        $tipoMensaje = 'danger';
    } else {
        // Crear la cita
        $citaController = new Cita_Controller();
        $resultado = $citaController->crearCita(
            $_SESSION['usuario_id'],
            $fecha,
            $hora,
            'Virtual',  // Tipo de cita: Virtual
            $motivo,    // Notas
            $nombre,    // Nombre del cliente (del formulario)
            $apellidos, // Apellidos del cliente (del formulario)
            $email,     // Email del cliente (del formulario)
            $telefono   // Teléfono del cliente (del formulario)
        );
        
        if ($resultado && isset($resultado['success']) && $resultado['success']) {
            $_SESSION['mensaje'] = 'Cita virtual añadida al carrito correctamente. Ahora puedes confirmarla o proceder al pago.';
            $_SESSION['tipo_mensaje'] = 'success';
            header('Location: /tfg/rehabfine/app/views/paciente/carrito_citas.php');
            exit();
        } else {
            $mensaje = $resultado['message'] ?? 'Error al programar la cita. Por favor, inténtelo de nuevo.';
            $tipoMensaje = 'danger';
        }
    }
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1>Nueva Cita Virtual</h1>
            <p class="lead">Programa una sesión de fisioterapia online</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?php echo APP_URL; ?>/pages/mis_citas_virtuales.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Volver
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
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Datos de la Cita</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="fecha" class="form-label">Fecha <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="fecha" name="fecha" required
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="hora" class="form-label">Hora <span class="text-danger">*</span></label>
                                <select class="form-select" id="hora" name="hora" required>
                                    <option value="">Seleccione una hora</option>
                                    <?php
                                    // Generar opciones de hora (de 9:00 a 19:00)
                                    for ($h = 9; $h <= 19; $h++) {
                                        $hora = sprintf('%02d:00', $h);
                                        echo "<option value=\"$hora\">$hora</option>";
                                        
                                        // También añadir la media hora si no es la última hora
                                        if ($h < 19) {
                                            $mediaHora = sprintf('%02d:30', $h);
                                            echo "<option value=\"$mediaHora\">$mediaHora</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="fisioterapeuta_id" class="form-label">Fisioterapeuta <span class="text-danger">*</span></label>
                            <select class="form-select" id="fisioterapeuta_id" name="fisioterapeuta_id" required>
                                <option value="">Seleccione un fisioterapeuta</option>
                                <?php foreach ($fisioterapeutas as $fisio): ?>
                                    <option value="<?php echo $fisio['id_fisioterapeuta']; ?>">
                                        <?php echo htmlspecialchars($fisio['nombre']); ?> - 
                                        <?php echo htmlspecialchars($fisio['especialidad']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <hr class="my-4">
                        <h5>Datos personales</h5>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo htmlspecialchars($_SESSION['nombre'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="apellidos" class="form-label">Apellidos <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="apellidos" name="apellidos" value="<?php echo htmlspecialchars($_SESSION['apellidos'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="telefono" class="form-label">Teléfono <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="telefono" name="telefono" value="<?php echo htmlspecialchars($_SESSION['telefono'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="motivo" class="form-label">Motivo de la consulta</label>
                            <textarea class="form-control" id="motivo" name="motivo" rows="3" 
                                      placeholder="Describe brevemente el motivo de tu consulta..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Programar Cita Virtual
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Información</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <i class="fas fa-info-circle me-2 text-primary"></i>
                            Las citas virtuales tienen una duración de 45 minutos.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-euro-sign me-2 text-primary"></i>
                            El costo de la consulta virtual es de 35€.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-calendar-alt me-2 text-primary"></i>
                            Puedes cancelar o reprogramar hasta 24 horas antes.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-laptop me-2 text-primary"></i>
                            Necesitarás un dispositivo con cámara y micrófono.
                        </li>
                    </ul>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Recomendaciones</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <i class="fas fa-check-circle me-2 text-success"></i>
                            Elige un espacio tranquilo y bien iluminado.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-check-circle me-2 text-success"></i>
                            Viste ropa cómoda que permita ver las áreas a tratar.
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-check-circle me-2 text-success"></i>
                            Prepara cualquier material que te hayan indicado.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Términos y Condiciones -->
<div class="modal fade" id="terminosModal" tabindex="-1" aria-labelledby="terminosModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="terminosModalLabel">Términos y Condiciones para Citas Virtuales</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6>1. Servicio de Telemedicina</h6>
                <p>Las citas virtuales de RehabFine son un servicio de telemedicina que permite a los pacientes recibir atención de fisioterapia a distancia mediante videoconferencia.</p>
                
                <h6>2. Privacidad y Confidencialidad</h6>
                <p>Todas las sesiones son privadas y confidenciales. No se realizan grabaciones de las sesiones sin el consentimiento explícito del paciente.</p>
                
                <h6>3. Requisitos Técnicos</h6>
                <p>El paciente debe disponer de un dispositivo con cámara, micrófono y conexión a internet estable para poder participar en la sesión virtual.</p>
                
                <h6>4. Limitaciones del Servicio</h6>
                <p>Las citas virtuales no sustituyen completamente a las citas presenciales. El fisioterapeuta puede determinar que es necesaria una evaluación presencial.</p>
                
                <h6>5. Cancelaciones y Reprogramaciones</h6>
                <p>Las cancelaciones o reprogramaciones deben realizarse con al menos 24 horas de antelación. En caso contrario, se cobrará el 50% del valor de la consulta.</p>
                
                <h6>6. Pago</h6>
                <p>El pago de la consulta virtual se realiza en el momento de la reserva mediante tarjeta de crédito o débito.</p>
                
                <h6>7. Responsabilidad</h6>
                <p>El paciente es responsable de seguir las indicaciones del fisioterapeuta y de informar sobre cualquier molestia o dolor durante los ejercicios.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
