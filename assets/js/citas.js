document.addEventListener('DOMContentLoaded', function() {
    // Inicializar el calendario
    const calendarEl = document.getElementById('calendario');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'es',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: 'api/citas.php',
        eventClick: function(info) {
            // Mostrar detalles de la cita
            const cita = info.event;
            document.getElementById('edit_id').value = cita.id;
            document.getElementById('edit_fecha').value = cita.startStr.split('T')[0];
            document.getElementById('edit_hora').value = cita.startStr.split('T')[1].substring(0, 5);
            document.getElementById('edit_tipo_sesion').value = cita.extendedProps.tipo_sesion;
            document.getElementById('edit_estado').value = cita.extendedProps.estado;
            document.getElementById('edit_notas').value = cita.extendedProps.notas;
            
            const modal = new bootstrap.Modal(document.getElementById('modalEditarCita'));
            modal.show();
        }
    });
    calendar.render();
    
    // Cargar lista de clientes
    fetch('api/clientes.php')
        .then(response => response.json())
        .then(clientes => {
            const select = document.getElementById('cliente');
            clientes.forEach(cliente => {
                const option = document.createElement('option');
                option.value = cliente.id_usuario;
                option.textContent = cliente.nombre;
                select.appendChild(option);
            });
        });
    
    // Manejar envío del formulario de nueva cita
    document.getElementById('formCita').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        fetch('api/citas.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert('Cita creada correctamente');
                this.reset();
                calendar.refetchEvents();
                location.reload(); // Recargar la página para actualizar la tabla
            } else {
                alert('Error al crear la cita');
            }
        });
    });
    
    // Manejar edición de cita
    document.getElementById('guardarEdicion').addEventListener('click', function() {
        const formData = new FormData(document.getElementById('formEditarCita'));
        
        fetch('api/citas.php', {
            method: 'PUT',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert('Cita actualizada correctamente');
                bootstrap.Modal.getInstance(document.getElementById('modalEditarCita')).hide();
                calendar.refetchEvents();
                location.reload(); // Recargar la página para actualizar la tabla
            } else {
                alert('Error al actualizar la cita');
            }
        });
    });
    
    // Manejar eliminación de cita
    document.querySelectorAll('.eliminar-cita').forEach(button => {
        button.addEventListener('click', function() {
            if (confirm('¿Estás seguro de que deseas eliminar esta cita?')) {
                const id = this.dataset.id;
                
                fetch(`api/citas.php?id=${id}`, {
                    method: 'DELETE'
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert('Cita eliminada correctamente');
                        calendar.refetchEvents();
                        location.reload(); // Recargar la página para actualizar la tabla
                    } else {
                        alert('Error al eliminar la cita');
                    }
                });
            }
        });
    });
    
    // Manejar edición de cita desde la tabla
    document.querySelectorAll('.editar-cita').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            
            fetch(`api/citas.php?id=${id}`)
                .then(response => response.json())
                .then(cita => {
                    document.getElementById('edit_id').value = cita.id;
                    document.getElementById('edit_fecha').value = cita.fecha;
                    document.getElementById('edit_hora').value = cita.hora;
                    document.getElementById('edit_tipo_sesion').value = cita.tipo_sesion;
                    document.getElementById('edit_estado').value = cita.estado;
                    document.getElementById('edit_notas').value = cita.notas;
                    
                    const modal = new bootstrap.Modal(document.getElementById('modalEditarCita'));
                    modal.show();
                });
        });
    });
}); 