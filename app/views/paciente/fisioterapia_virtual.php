<?php
// Asegurarse de que la sesión esté iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir el archivo de configuración
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';

// Verificar si el usuario tiene el servicio activo
$servicioActivo = false;
if (isset($_SESSION['usuario_id'])) {
    try {
        $db = Conexion::getInstance()->conectar();
        $query = "SELECT servicio_activo FROM usuarios WHERE id_usuario = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['usuario_id']]);
        $servicioActivo = (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error al verificar servicio activo: " . $e->getMessage());
    }
}

// Incluir el encabezado
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<style>
    .dotted-line {
        border-top: 2px dotted #ccc;
        margin: 10px 0;
    }
    .icon-circle {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #00aaff;
    }
    .pricing-details {
        padding: 10px 0;
    }
    .pricing-card {
        transition: transform 0.3s;
    }
    .pricing-card:hover {
        transform: translateY(-5px);
    }
</style>

<main>
    <!-- Hero Section -->
    <section class="virtual-therapy-hero py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 mb-4">Fisioterapia Virtual</h1>
                    <p class="lead mb-4">Accede a servicios profesionales de fisioterapia desde la comodidad de tu hogar</p>
                    <a href="/tfg/rehabfine/app/views/paciente/solicitar_servicio.php" class="btn btn-primary btn-lg">Solicitar Servicio</a>
                </div>
                <div class="col-lg-6">
                    <img src="/tfg/rehabfine/public/assets/img/Captura1.PNG" alt="Sesión Virtual" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Beneficios -->
    <section class="benefits py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Beneficios de la Fisioterapia Virtual</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-home mb-3 fa-2x text-primary"></i>
                            <h3 class="h5">Comodidad</h3>
                            <p>Recibe atención profesional sin salir de casa</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-clock mb-3 fa-2x text-primary"></i>
                            <h3 class="h5">Flexibilidad Horaria</h3>
                            <p>Agenda tus sesiones en el horario que mejor te convenga</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-user-md mb-3 fa-2x text-primary"></i>
                            <h3 class="h5">Profesionales Certificados</h3>
                            <p>Atención personalizada con fisioterapeutas expertos</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Cómo Funciona -->
    <section class="how-it-works py-5">
        <div class="container">
            <h2 class="text-center mb-5">¿Cómo Funciona?</h2>
            <div class="row">
                <div class="col-md-3">
                    <div class="step text-center">
                        <div class="step-number">1</div>
                        <h3 class="h5 mt-3">Agenda tu Cita</h3>
                        <p>Selecciona el día y hora que prefieras</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step text-center">
                        <div class="step-number">2</div>
                        <h3 class="h5 mt-3">Evaluación Inicial</h3>
                        <p>Diagnóstico completo de tu condición</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step text-center">
                        <div class="step-number">3</div>
                        <h3 class="h5 mt-3">Plan Personalizado</h3>
                        <p>Diseñamos un programa específico para ti</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step text-center">
                        <div class="step-number">4</div>
                        <h3 class="h5 mt-3">Seguimiento</h3>
                        <p>Monitoreamos tu progreso constantemente</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Formulario de Contacto -->
    <section class="contact-form py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-4 text-white" style="background-color: #00aaff; padding: 20px; border-radius: 8px;">
                    <div class="p-3">
                        <h2 class="text-center mb-4">CONTACTA CON NOSOTROS</h2>
                        <p class="text-center mb-3">Puedes ponerte en contacto con nosotros a través de nuestro número (llamando o por whatsapp)</p>
                        <div class="text-center mb-4">
                            <i class="fab fa-whatsapp fa-3x me-3"></i>
                            <i class="fas fa-phone fa-3x"></i>
                        </div>
                        <h3 class="text-center mb-3">Mediante el formulario</h3>
                        <div class="text-center mb-4">
                            <i class="fas fa-envelope fa-3x"></i>
                        </div>
                        <h3 class="text-center mb-3">A través de nuestras redes sociales</h3>
                        <div class="text-center">
                             <i class="fab fa-instagram fa-3x"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="card border-0 shadow">
                        <div class="card-body p-5">
                            <?php if ($servicioActivo): ?>
                                <h2 class="text-center mb-4">Programa tu Primera Consulta</h2>
                                <form id="consultaForm">
                                    <div class="mb-3">
                                        <input type="text" class="form-control" name="nombre" placeholder="Nombre completo" required>
                                    </div>
                                    <div class="mb-3">
                                        <input type="email" class="form-control" name="email" placeholder="Correo electrónico" required>
                                    </div>
                                    <div class="mb-3">
                                        <input type="tel" class="form-control" name="telefono" placeholder="Teléfono" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="tipoConsulta">Tipo de consulta</label>
                                        <select class="form-select" id="tipoConsulta" name="tipo_sesion" required>
                                            <option value="">Selecciona el tipo de consulta</option>
                                            <option value="Presencial">Presencial</option>
                                            <option value="Virtual">Virtual</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Fecha de la consulta</label>
                                        <input type="date" class="form-control" name="fecha" required min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Hora disponible</label>
                                        <select class="form-select" name="hora" required>
                                            <option value="">Selecciona una hora</option>
                                            <option value="09:00">09:00</option>
                                            <option value="10:00">10:00</option>
                                            <option value="11:00">11:00</option>
                                            <option value="12:00">12:00</option>
                                            <option value="16:00">16:00</option>
                                            <option value="17:00">17:00</option>
                                            <option value="18:00">18:00</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <textarea class="form-control" name="notas" rows="4" placeholder="Describe brevemente tu condición" required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">Solicitar Consulta</button>
                                </form>
                            <?php else: ?>
                                <div class="text-center">
                                    <h2 class="mb-4">Acceso a Fisioterapia Virtual</h2>
                                    <div class="alert alert-info mb-4">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Para acceder a los servicios de fisioterapia virtual, necesitas tener un pedido aprobado por un administrador.
                                    </div>
                                    <p class="mb-4">Puedes solicitar el servicio completando un formulario o realizar una compra en nuestra tienda.</p>
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                        <a href="/tfg/rehabfine/app/views/paciente/solicitar_servicio.php" class="btn btn-success btn-lg me-md-2">Solicitar Servicio</a>
                                        <a href="/tfg/rehabfine/app/views/tienda/tienda.php" class="btn btn-primary btn-lg">Ir a la Tienda</a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Sección de Precios -->
<section class="pricing py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5">Nuestros Precios</h2>
        <div class="row justify-content-center">
            <div class="col-md-5 mb-4">
                <div class="pricing-card p-4 bg-white rounded shadow-sm">
                    <div class="d-flex align-items-center mb-4">
                        <div class="icon-circle bg-primary text-white me-3">
                            <i class="fas fa-user-md fa-2x"></i>
                        </div>
                        <div>
                            <h3 class="h4 mb-0">SESIÓN FISIOTERAPIA 50 MINUTOS</h3>
                        </div>
                    </div>
                    <div class="pricing-details">
                        <div class="d-flex justify-content-between py-2">
                            <span>SESIÓN INDIVIDUAL</span>
                            <span class="fw-bold">45€</span>
                        </div>
                        <hr class="dotted-line">
                        <div class="d-flex justify-content-between py-2">
                            <span>BONO 3 SESIONES</span>
                            <span class="fw-bold">126€</span>
                        </div>
                        <hr class="dotted-line">
                        <div class="d-flex justify-content-between py-2">
                            <span>BONO 6 SESIONES</span>
                            <span class="fw-bold">228€</span>
                        </div>
                        <li>Acceso a la clínica Ocejón Fisioterapia de manera local</li>
                        <a href="https://ocejonfisioterapia.com/contacta-con-nosotros/" class="btn btn-primary">Solicitar</a>
                    </div>
                </div>
            </div>
            <div class="col-md-5 mb-4">
                <div class="pricing-card p-4 bg-white rounded shadow-sm">
                    <div class="d-flex align-items-center mb-4">
                        <div class="icon-circle bg-primary text-white me-3">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                        <div>
                            <h3 class="h4 mb-0">SESIÓN FISIOTERAPIA 30 MINUTOS</h3>
                        </div>
                    </div>
                    <div class="pricing-details">
                        <div class="d-flex justify-content-between py-2">
                            <span>SESIÓN INDIVIDUAL</span>
                            <span class="fw-bold">30€</span>
                        </div>
                        <hr class="dotted-line">
                        <div class="d-flex justify-content-between py-2">
                            <span>BONO 10 SESIONES</span>
                            <span class="fw-bold">250€</span>
                        </div>
                        <hr class="dotted-line">
                        <div class="d-flex justify-content-between py-2">
                            <span>FISIOTERAPIA VIRTUAL</span>
                            <span class="fw-bold">20€</span>
                        </div>
                        <li>Acceso a la clínica Ocejón Fisioterapia de manera local</li>
                        <a href="https://ocejonfisioterapia.com/contacta-con-nosotros/" class="btn btn-primary">Solicitar</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Texto recomendado -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="alert alert-info text-center p-4">
                    <p class="mb-0 fs-5"><strong>Para un tener un historial clínico más completo se recomienda visitar la clínica Ocejón Fisioterapia a través de su web <a href="https://ocejonfisioterapia.com/">ocejonfisioterapia.com</a></strong></p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const consultaForm = document.getElementById('consultaForm');
    
    if (consultaForm) {
        consultaForm.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log('Formulario enviado');

            // Verificar si el usuario está logueado
            <?php if (!isset($_SESSION['usuario_id'])): ?>
                alert('Debes iniciar sesión para solicitar una consulta');
                window.location.href = '../auth/login.php';
                return;
            <?php endif; ?>

            // Crear objeto con los datos del formulario
            const formData = new FormData(this);
            const data = {
                nombre: formData.get('nombre'),
                email: formData.get('email'),
                telefono: formData.get('telefono'),
                tipo_sesion: formData.get('tipo_sesion'),
                fecha: formData.get('fecha'),
                hora: formData.get('hora'),
                notas: formData.get('notas')
            };

            // Mostrar los datos que se van a enviar
            console.log('Enviando datos:');
            Object.entries(data).forEach(([key, value]) => {
                console.log(`${key}: ${value}`);
            });

            // URL relativa al controlador
            const url = '../controllers/cita_Controller.php?action=crearCita';
            console.log('Enviando petición a:', url);

            // Enviar los datos al servidor
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => {
                console.log('Respuesta recibida:', response.status, response.statusText);
                if (!response.ok) {
                    throw new Error(`Error del servidor: ${response.status} ${response.statusText}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Datos recibidos:', data);
                if (data.success) {
                    alert('Cita creada correctamente');
                    window.location.href = 'mis_citas.php';
                } else {
                    alert('Error al crear la cita: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error detallado:', error);
                console.error('URL intentada:', url);
                alert('Error al procesar la solicitud: ' + error.message);
            });
        });
    }
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>