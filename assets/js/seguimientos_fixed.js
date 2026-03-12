document.addEventListener('DOMContentLoaded', function() {
    // Cargar lista de clientes
    const clientesUrl = window.location.origin + '/tfg/rehabfine/api/clientes.php';
    console.log('URL de clientes:', clientesUrl);
    
    fetch(clientesUrl, {
        // Añadir un timeout para evitar esperas indefinidas
        signal: AbortSignal.timeout(10000) // 10 segundos de timeout
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Error en la respuesta del servidor: ' + response.status);
        }
        return response.json();
    })
    .then(clientes => {
        const select = document.getElementById('cliente');
        if (select) {
            clientes.forEach(cliente => {
                const option = document.createElement('option');
                option.value = cliente.id_usuario;
                option.textContent = cliente.nombre;
                select.appendChild(option);
            });
        }
    })
    .catch(error => {
        console.error('Error al cargar clientes:', error);
        alert('Error al cargar la lista de clientes: ' + error.message);
    });
    
    // Manejar envío del formulario de nuevo seguimiento
    const formSeguimiento = document.getElementById('formSeguimiento');
    if (formSeguimiento) {
        formSeguimiento.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Mostrar los datos que se están enviando para depuración
            console.log('Enviando datos de seguimiento:');
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }
            
            // Usar la ruta absoluta completa para evitar problemas de resolución
            const apiUrl = window.location.origin + '/tfg/rehabfine/api/seguimientos.php';
            console.log('URL de la API:', apiUrl);
            
            try {
                fetch(apiUrl, {
                    method: 'POST',
                    body: formData,
                    // Añadir un timeout para evitar esperas indefinidas
                    signal: AbortSignal.timeout(10000) // 10 segundos de timeout
                })
                .then(response => {
                    console.log('Respuesta del servidor:', response);
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Datos recibidos:', data);
                    if (data.success) {
                        alert('Seguimiento creado correctamente');
                        window.location.reload();
                    } else {
                        alert('Error al crear el seguimiento: ' + (data.error || 'Verificar los logs del servidor'));
                    }
                })
                .catch(error => {
                    console.error('Error detallado:', error);
                    alert('Error al crear el seguimiento: ' + error.message);
                });
            } catch (error) {
                console.error('Error en la solicitud:', error);
                alert('Error al intentar enviar la solicitud: ' + error.message);
            }
        });
    }
    
    // Manejar botones de ver detalles
    document.querySelectorAll('.ver-seguimiento').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            
            const detailUrl = window.location.origin + `/tfg/rehabfine/api/seguimientos.php?id=${id}`;
            console.log('URL de detalle:', detailUrl);
            
            try {
                fetch(detailUrl, {
                    signal: AbortSignal.timeout(10000) // 10 segundos de timeout
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor: ' + response.status);
                    }
                    return response.json();
                })
                .then(seguimiento => {
                    document.getElementById('detalle_cliente').textContent = seguimiento.nombre_cliente;
                    document.getElementById('detalle_fecha').textContent = new Date(seguimiento.fecha).toLocaleDateString();
                    document.getElementById('detalle_semana').textContent = `Semana ${seguimiento.semana_tratamiento}`;
                    document.getElementById('detalle_ejercicios').textContent = seguimiento.ejercicios_asignados;
                    document.getElementById('detalle_dolor').textContent = seguimiento.dolor_reportado || 'No reportado';
                    document.getElementById('detalle_notas').textContent = seguimiento.notas_fisio || 'Sin notas';
                    
                    // Mostrar imagen si existe
                    const detalleImagen = document.getElementById('detalle_imagen_ejercicios');
                    detalleImagen.innerHTML = '';
                    if (seguimiento.imagen_ejercicios) {
                        const img = document.createElement('img');
                        img.src = window.location.origin + `/tfg/rehabfine/uploads/ejercicios/${seguimiento.imagen_ejercicios}`;
                        img.className = 'img-fluid mt-2';
                        img.style.maxHeight = '300px';
                        detalleImagen.appendChild(img);
                    }
                    
                    if (seguimiento.proxima_sesion) {
                        document.getElementById('detalle_proxima_sesion').textContent = 
                            `Programada para: ${new Date(seguimiento.proxima_sesion).toLocaleString()}`;
                    } else {
                        document.getElementById('detalle_proxima_sesion').textContent = 'No programada';
                    }
                    
                    new bootstrap.Modal(document.getElementById('modalVerSeguimiento')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles del seguimiento: ' + error.message);
                });
            } catch (error) {
                console.error('Error en la solicitud:', error);
                alert('Error al intentar cargar los detalles: ' + error.message);
            }
        });
    });
    
    // Manejar botones de editar
    document.querySelectorAll('.editar-seguimiento').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            
            const editUrl = window.location.origin + `/tfg/rehabfine/api/seguimientos.php?id=${id}`;
            console.log('URL de edición:', editUrl);
            
            try {
                fetch(editUrl, {
                    signal: AbortSignal.timeout(10000) // 10 segundos de timeout
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor: ' + response.status);
                    }
                    return response.json();
                })
                .then(seguimiento => {
                    document.getElementById('edit_id').value = seguimiento.id_seguimiento;
                    document.getElementById('edit_ejercicios').value = seguimiento.ejercicios_asignados;
                    document.getElementById('edit_dolor').value = seguimiento.dolor_reportado || '';
                    document.getElementById('edit_notas').value = seguimiento.notas_fisio || '';
                    document.getElementById('edit_proxima_sesion').value = seguimiento.proxima_sesion ? 
                        seguimiento.proxima_sesion.slice(0, 16) : '';
                    
                    // Mostrar imagen actual si existe
                    const imagenActual = document.getElementById('imagen_actual');
                    imagenActual.innerHTML = '';
                    if (seguimiento.imagen_ejercicios) {
                        const img = document.createElement('img');
                        img.src = window.location.origin + `/tfg/rehabfine/uploads/ejercicios/${seguimiento.imagen_ejercicios}`;
                        img.className = 'img-fluid mt-2';
                        img.style.maxHeight = '200px';
                        imagenActual.appendChild(img);
                    }
                    
                    new bootstrap.Modal(document.getElementById('modalEditarSeguimiento')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos del seguimiento: ' + error.message);
                });
            } catch (error) {
                console.error('Error en la solicitud:', error);
                alert('Error al intentar cargar los datos: ' + error.message);
            }
        });
    });
    
    // Manejar guardado de edición
    const guardarEdicionBtn = document.getElementById('guardarEdicion');
    if (guardarEdicionBtn) {
        guardarEdicionBtn.addEventListener('click', function() {
            const form = document.getElementById('formEditarSeguimiento');
            const formData = new FormData(form);
            
            const updateUrl = window.location.origin + '/tfg/rehabfine/api/seguimientos.php';
            console.log('URL de actualización:', updateUrl);
            
            try {
                fetch(updateUrl, {
                    method: 'PUT',
                    body: formData,
                    signal: AbortSignal.timeout(10000) // 10 segundos de timeout
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        alert('Seguimiento actualizado correctamente');
                        window.location.reload();
                    } else {
                        alert('Error al actualizar el seguimiento: ' + (data.error || 'Verificar los logs del servidor'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al actualizar el seguimiento: ' + error.message);
                });
            } catch (error) {
                console.error('Error en la solicitud:', error);
                alert('Error al intentar actualizar: ' + error.message);
            }
        });
    }
});
