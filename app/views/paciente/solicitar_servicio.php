<?php
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h2 class="h4 mb-0">Solicitar Servicio de Fisioterapia</h2>
                </div>
                <div class="card-body">
                    <div id="mensaje" class="alert d-none"></div>

                    <form id="solicitudForm" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <h5 class="border-bottom pb-2">Tipo de Solicitud</h5>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipo_solicitud" id="solicitud_servicio" value="servicio" checked>
                                <label class="form-check-label" for="solicitud_servicio">
                                    Solicitar Servicio de Fisioterapia
                                </label>
                            </div>
                        </div>

                        <div id="servicio_fields">
                            <h5 class="border-bottom pb-2 mb-3">Datos Personales</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="nombre" class="form-label">Nombre</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" required>
                                    <div class="invalid-feedback">Por favor ingrese su nombre</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="apellidos" class="form-label">Apellidos</label>
                                    <input type="text" class="form-control" id="apellidos" name="apellidos" required>
                                    <div class="invalid-feedback">Por favor ingrese sus apellidos</div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Correo Electrónico</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                    <div class="invalid-feedback">Por favor ingrese un correo electrónico válido</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="telefono" class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" id="telefono" name="telefono" required pattern="[0-9]{9}">
                                    <div class="invalid-feedback">Por favor ingrese un número de teléfono válido (9 dígitos)</div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento</label>
                                    <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" required>
                                    <div class="invalid-feedback">Por favor seleccione su fecha de nacimiento</div>
                                </div>
                            </div>
                            <h5 class="border-bottom pb-2 mb-3 mt-4">Información de la Consulta</h5>
                            <div class="mb-3">
                                <label for="motivo_consulta" class="form-label">Motivo de la Consulta</label>
                                <textarea class="form-control" id="motivo_consulta" name="motivo_consulta" rows="4" required></textarea>
                                <div class="invalid-feedback">Por favor describa el motivo de su consulta</div>
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                Enviar Solicitud
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('solicitudForm');
    const submitBtn = document.getElementById('submitBtn');
    const spinner = submitBtn.querySelector('.spinner-border');
    const mensajeDiv = document.getElementById('mensaje');

    // Asegurar que el mensaje de error está inicialmente oculto
    mensajeDiv.classList.add('d-none');

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Deshabilitar el botón de envío
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');
        
        // Validar el formulario
        if (!form.checkValidity()) {
            e.stopPropagation();
            form.classList.add('was-validated');
            mostrarMensaje('danger', 'Por favor, complete todos los campos requeridos correctamente.');
            submitBtn.disabled = false;
            spinner.classList.add('d-none');
            return;
        }

        try {

            // Crear objeto con los datos del formulario
            const formData = new FormData(form);
            const data = {
                tipo_solicitud: formData.get('tipo_solicitud'),
                nombre: formData.get('nombre'),
                apellidos: formData.get('apellidos'),
                email: formData.get('email'),
                telefono: formData.get('telefono'),
                fecha_nacimiento: formData.get('fecha_nacimiento'),
                motivo_consulta: formData.get('motivo_consulta')
            };

            // Mostrar datos que se van a enviar (para depuración)
            console.log('Datos a enviar:', data);
            
            // Enviar la solicitud al servidor
            const response = await fetch('/tfg/rehabfine/app/controllers/solicitud_Controller.php?action=crearSolicitud', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });

            console.log('Respuesta recibida:', response);
            
            if (!response.ok) {
                throw new Error(`Error del servidor: ${response.status}`);
            }

            const result = await response.json();
            console.log('Datos recibidos:', result);

            if (result.success) {
                mostrarMensaje('success', result.message);
                form.reset();
            } else {
                mostrarMensaje('danger', result.message || 'Error al procesar la solicitud');
            }
        } catch (error) {
            console.error('Error en la solicitud:', error);
            mostrarMensaje('danger', 'Error de conexión. Por favor, verifica tu conexión a internet y que el servidor esté funcionando.');
        } finally {
            submitBtn.disabled = false;
            spinner.classList.add('d-none');
        }
    });

    function mostrarMensaje(tipo, mensaje) {
        console.log('Mostrando mensaje:', tipo, mensaje);
        
        // Primero, limpiar cualquier mensaje anterior
        const mensajesAnteriores = document.querySelectorAll('.alert');
        mensajesAnteriores.forEach(msg => msg.remove());
        
        // Crear el nuevo mensaje
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${tipo} alert-dismissible fade show mt-3 mb-3`;
        alertDiv.innerHTML = `
            ${mensaje}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        
        // Insertar el mensaje al principio del contenedor del formulario
        const cardBody = document.querySelector('.card-body');
        cardBody.insertBefore(alertDiv, form);
        
        // Auto-cerrar el mensaje después de 5 segundos
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 5000);
    }
});
</script>

<?php
include dirname(dirname(__FILE__)) . '/components/footer.php';
?>
