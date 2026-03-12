<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/Cita_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/Usuario_Controller.php';

// Verificar si el usuario está logueado y es fisioterapeuta
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'fisio') {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// En esta aplicación, los fisioterapeutas pueden ver todas las citas en el sistema
// ya que no hay una columna fisioterapeuta_id en la tabla citas
$citaController = new Cita_Controller();
$usuarioController = new Usuario_Controller();

// Obtener todas las citas para mostrarlas en el calendario del fisioterapeuta
$citas = $citaController->obtenerCitasFisioterapeuta($_SESSION['usuario_id']);
error_log("Obteniendo citas para mostrar al fisioterapeuta (usuario_id): " . $_SESSION['usuario_id'] . ", encontradas: " . count($citas));

// Obtener la lista de pacientes (usuarios tipo cliente)
$pacientes = $usuarioController->obtenerPacientes();
error_log("Obteniendo lista de pacientes para el selector, encontrados: " . count($pacientes));

// Agregar mensaje de depuración en la página
echo "<!-- Depuración: Citas cargadas: " . count($citas) . " -->\n";

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<main>
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Gestión de Citas</h1>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevaCitaModal">
                <i class="fas fa-plus"></i> Nueva Cita
            </button>
        </div>
        
        <div class="row">
            <!-- Calendario -->
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-body">
                        <div id="calendar"></div>
                    </div>
                </div>
            </div>

            <!-- Panel lateral de detalles -->
            <div class="col-lg-4">
                <div class="card shadow">
                    <div class="card-body">
                        <h3 class="card-title">Detalles de la Cita</h3>
                        <div id="appointment-details">
                            <p class="text-muted">Selecciona una cita en el calendario para ver los detalles</p>
                        </div>
                        
                        <!-- Botones de acción -->
                        <div class="mt-4 d-flex gap-2 flex-wrap">
                            <button class="btn btn-success" id="completar-cita" style="display: none;">Marcar como Completada</button>
                            <button class="btn btn-danger" id="cancelar-cita" style="display: none;">Cancelar Cita</button>
                            <button class="btn btn-outline-danger" id="eliminar-cita" style="display: none;"><i class="fas fa-trash"></i> Eliminar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Nueva Cita -->
<div class="modal fade" id="nuevaCitaModal" tabindex="-1" aria-labelledby="nuevaCitaModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="nuevaCitaModalLabel">Nueva Cita</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="nuevaCitaForm">
                    <div class="mb-3">
                        <label for="usuario_id" class="form-label">Paciente</label>
                        <select class="form-select" id="usuario_id" name="usuario_id" required>
                            <option value="">Seleccione un paciente...</option>
                            <?php foreach ($pacientes as $paciente): ?>
                            <option value="<?php echo $paciente['id_usuario']; ?>" 
                                    data-email="<?php echo htmlspecialchars($paciente['email']); ?>"
                                    data-telefono="<?php echo htmlspecialchars($paciente['telefono'] ?? ''); ?>">
                                <?php echo htmlspecialchars($paciente['nombre']); ?>
                                <?php if (!empty($paciente['email'])): ?> - <?php echo htmlspecialchars($paciente['email']); ?><?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="fecha" class="form-label">Fecha</label>
                        <input type="date" class="form-control" id="fecha" name="fecha" required>
                    </div>
                    <div class="mb-3">
                        <label for="hora" class="form-label">Hora</label>
                        <input type="time" class="form-control" id="hora" name="hora" required>
                    </div>
                    <div class="mb-3">
                        <label for="tipo_sesion" class="form-label">Tipo de Sesión</label>
                        <select class="form-select" id="tipo_sesion" name="tipo_sesion" required>
                            <option value="">Seleccione un tipo</option>
                            <option value="Evaluación">Evaluación</option>
                            <option value="Tratamiento">Tratamiento</option>
                            <option value="Seguimiento">Seguimiento</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="notas" class="form-label">Notas</label>
                        <textarea class="form-control" id="notas" name="notas" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="guardarCita">Guardar Cita</button>
            </div>
        </div>
    </div>
</div>

<!-- Estilos para el calendario -->
<style>
.fc-event {
    cursor: pointer;
    padding: 2px 4px;
}
.fc-event.completada {
    background-color: #28a745;
    border-color: #28a745;
}
.fc-event.cancelada {
    background-color: #dc3545;
    border-color: #dc3545;
}
</style>

<!-- Scripts necesarios -->
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        locale: 'es',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        slotMinTime: '08:00:00',
        slotMaxTime: '20:00:00',
        allDaySlot: false,
        slotDuration: '00:30:00',
        selectable: false,
        selectMirror: true,
        dayMaxEvents: true,
        businessHours: {
            daysOfWeek: [ 1, 2, 3, 4, 5 ],
            startTime: '08:00',
            endTime: '20:00',
        },
        events: <?php echo json_encode($citas); ?>,
        eventClick: function(info) {
            // Mostrar detalles de la cita
            const detallesDiv = document.getElementById('appointment-details');
            const completarBtn = document.getElementById('completar-cita');
            const cancelarBtn = document.getElementById('cancelar-cita');
            const eliminarBtn = document.getElementById('eliminar-cita');
            
            detallesDiv.innerHTML = `
                <div class="mb-3">
                    <strong>Paciente:</strong> ${info.event.extendedProps.nombre || 'No especificado'}
                </div>
                <div class="mb-3">
                    <strong>Email:</strong> ${info.event.extendedProps.email || 'No especificado'}
                </div>
                <div class="mb-3">
                    <strong>Teléfono:</strong> ${info.event.extendedProps.telefono || 'No especificado'}
                </div>
                <div class="mb-3">
                    <strong>Fecha:</strong> ${info.event.start.toLocaleDateString()}
                </div>
                <div class="mb-3">
                    <strong>Hora:</strong> ${info.event.start.toLocaleTimeString()}
                </div>
                <div class="mb-3">
                    <strong>Tipo de Sesión:</strong> ${info.event.extendedProps.tipo || 'No especificado'}
                </div>
                <div class="mb-3">
                    <strong>Notas:</strong> ${info.event.extendedProps.notas || 'Sin notas'}
                </div>
                <div class="mb-3">
                    <strong>Estado:</strong> ${info.event.extendedProps.estado || 'Pendiente'}
                </div>
            `;
            
            // Mostrar botones de acción solo si la cita no está completada o cancelada
            if (info.event.extendedProps.estado !== 'Completada' && info.event.extendedProps.estado !== 'Cancelada') {
                completarBtn.style.display = 'block';
                cancelarBtn.style.display = 'block';
                
                // Configurar eventos de los botones
                completarBtn.onclick = function() {
                    if (confirm('¿Estás seguro de marcar esta cita como completada?')) {
                        actualizarEstadoCita(info.event.id, 'completada');
                    }
                };
                
                cancelarBtn.onclick = function() {
                    if (confirm('¿Estás seguro de cancelar esta cita?')) {
                        actualizarEstadoCita(info.event.id, 'cancelada');
                    }
                };
            } else {
                completarBtn.style.display = 'none';
                cancelarBtn.style.display = 'none';
            }
            
            // Siempre mostrar el botón de eliminar, independientemente del estado
            eliminarBtn.style.display = 'block';
            eliminarBtn.onclick = function() {
                eliminarCita(info.event.id);
            };
        }
    });
    calendar.render();

    // Manejar el guardado de nueva cita
    document.getElementById('guardarCita').addEventListener('click', function() {
        const form = document.getElementById('nuevaCitaForm');
        const formData = new FormData(form);
        
        // Verificar que todos los campos requeridos estén llenos
        const usuario_id = formData.get('usuario_id');
        const fecha = formData.get('fecha');
        const hora = formData.get('hora');
        const tipo_sesion = formData.get('tipo_sesion');
        
        if (!usuario_id || !fecha || !hora || !tipo_sesion) {
            alert('Por favor, completa todos los campos requeridos');
            return;
        }

        // Obtener los datos del paciente seleccionado
        const select = document.getElementById('usuario_id');
        const selectedOption = select.options[select.selectedIndex];
        const nombrePaciente = selectedOption.text.split(' - ')[0];
        const emailPaciente = selectedOption.dataset.email;
        // Asegurarse de que telefonoPaciente tenga un valor, incluso si es null
        const telefonoPaciente = selectedOption.dataset.telefono || '000000000';

        // Preparar los datos para enviar
        const data = {
            usuario_id: usuario_id,
            nombre: nombrePaciente,
            email: emailPaciente,
            telefono: telefonoPaciente,
            tipo_sesion: tipo_sesion,
            fecha: fecha,
            hora: hora,
            notas: formData.get('notas') || ''
        };

        console.log('Enviando datos para crear cita:', data);

        // URL con puerto explícito
        const baseUrl = window.location.origin; // Obtiene http://localhost:puerto
        const url = `${baseUrl}/tfg/rehabfine/app/controllers/cita_Controller.php?action=crearCita`;
        console.log('URL base:', baseUrl);
        console.log('Enviando petición a:', url);

        // Función para manejar errores de red
        function handleNetworkError(error) {
            console.error('Error de red:', error);
            console.error('URL intentada:', url);
            console.error('Estado de la conexión:', navigator.onLine ? 'En línea' : 'Desconectado');
            
            if (!navigator.onLine) {
                alert('No hay conexión a internet. Por favor, verifica tu conexión e inténtalo de nuevo.');
            } else {
                alert('Error al conectar con el servidor. Por favor, inténtalo de nuevo.');
            }
        }

        // Enviar la petición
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
                calendar.refetchEvents();
                $('#nuevaCitaModal').modal('hide');
                form.reset();
            } else {
                alert('Error al crear la cita: ' + data.message);
            }
        })
        .catch(error => {
            handleNetworkError(error);
        });
    });

    function actualizarEstadoCita(citaId, estado) {
        // Cambiar el endpoint para apuntar al controlador de citas
        fetch('/tfg/rehabfine/app/controllers/cita_Controller.php?action=actualizarEstado', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                cita_id: citaId,
                estado: estado
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Estado de la cita actualizado correctamente');
                location.reload();
            } else {
                alert('Error al actualizar el estado de la cita: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
    }

    function eliminarCita(citaId) {
        if (confirm('¿Estás seguro de que deseas eliminar esta cita?')) {
            // Cambiar el endpoint para apuntar al controlador de citas
            fetch('/tfg/rehabfine/app/controllers/cita_Controller.php?action=eliminarCita', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    cita_id: citaId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Cita eliminada correctamente');
                    location.reload();
                } else {
                    alert('Error al eliminar la cita: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
            });
        }
    }
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>