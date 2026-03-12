<?php
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Obtener datos del usuario
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/usuario_Controller.php';
$usuarioController = new Usuario_Controller();
$usuario = $usuarioController->obtenerUsuarioPorId($_SESSION['usuario_id']);

// Obtener historial de compras
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/pedido_Controller.php';
$pedidoController = new Pedido_Controller();
$pedidos = $pedidoController->obtenerPedidosUsuario($_SESSION['usuario_id']);

// Depuración
error_log("Usuario ID: {$_SESSION['usuario_id']}");
error_log("Número de pedidos encontrados: " . count($pedidos));
if (!empty($pedidos)) {
    error_log("Primer pedido: " . print_r($pedidos[0], true));
}

// Incluir cabecera
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

    <div class="container mt-5">
        <div class="row">
            <!-- Menú lateral -->
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist">
                            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#perfil" type="button">
                                <i class="fas fa-user me-2"></i>Mi Perfil
                            </button>
                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#password" type="button">
                                <i class="fas fa-key me-2"></i>Cambiar Contraseña
                            </button>
                            <!-- Botón Mis Compras eliminado pero se mantiene la funcionalidad del desplegable -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contenido principal -->
            <div class="col-md-9">
                <div class="tab-content" id="v-pills-tabContent">
                    <!-- Sección de Perfil -->
                    <div class="tab-pane fade show active" id="perfil">
                        <div class="card shadow-sm">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Mi Perfil</h5>
                            </div>
                            <div class="card-body">
                                <form id="perfilForm" action="actualizar_perfil.php" method="POST">
                                    <div class="mb-3">
                                        <label for="nombre" class="form-label">Nombre</label>
                                        <input type="text" class="form-control" id="nombre" name="nombre" 
                                               value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="telefono" class="form-label">Teléfono</label>
                                        <input type="tel" class="form-control" id="telefono" name="telefono" 
                                               value="<?php echo htmlspecialchars($usuario['telefono'] ?? ''); ?>">
                                    </div>
                                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Sección de Cambio de Contraseña -->
                    <div class="tab-pane fade" id="password">
                        <div class="card shadow-sm">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Cambiar Contraseña</h5>
                            </div>
                            <div class="card-body">
                                <form id="passwordForm" method="POST">
                                    <div class="mb-3">
                                        <label for="password_actual" class="form-label">Contraseña Actual</label>
                                        <input type="password" class="form-control" id="password_actual" 
                                               name="password_actual" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="password_nueva" class="form-label">Nueva Contraseña</label>
                                        <input type="password" class="form-control" id="password_nueva" 
                                               name="password_nueva" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="password_confirmar" class="form-label">Confirmar Nueva Contraseña</label>
                                        <input type="password" class="form-control" id="password_confirmar" 
                                               name="password_confirmar" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Cambiar Contraseña</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Sección de Mis Compras -->
                    <div class="tab-pane fade" id="compras">
                        <div class="card shadow-sm">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Mis Compras</h5>
                                <?php if (!empty($pedidos)): ?>
                                <button id="btnBorrarHistorial" class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash-alt me-1"></i> Borrar historial
                                </button>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if (empty($pedidos)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i> No tienes compras registradas.
                                </div>
                                <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Fecha</th>
                                                <th>Total</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pedidos as $pedido): ?>
                                            <tr>
                                                <td>#<?php echo $pedido['id_pedido']; ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($pedido['fecha_pedido'])); ?></td>
                                                <td><?php echo number_format($pedido['total'], 2); ?> €</td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $pedido['estado'] == 'pagado' ? 'success' : 
                                                            ($pedido['estado'] == 'pendiente' ? 'warning' : 'secondary'); 
                                                    ?>">
                                                        <?php echo ucfirst($pedido['estado']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary ver-detalle" data-id="<?php echo $pedido['id_pedido']; ?>">
                                                        <i class="fas fa-eye"></i> Ver
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver detalles del pedido -->
    <div class="modal fade" id="detallePedidoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalle del Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="detallePedidoContenido"></div>
                </div>
            </div>
        </div>
    </div>

    <?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Manejar el formulario de perfil
        document.getElementById('perfilForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            // Validación básica
            if (!formData.get('nombre') || !formData.get('email')) {
                alert('Por favor, completa todos los campos obligatorios.');
                return;
            }
            
            // Deshabilitar el botón durante el envío
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Guardando...';
            
            // Realizar la petición AJAX usando fetch
            fetch('actualizar_perfil.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor: ' + response.status);
                }
                return response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Respuesta del servidor:', text);
                        throw new Error('Error al procesar la respuesta del servidor');
                    }
                });
            })
            .then(data => {
                if (data.success) {
                    alert('Perfil actualizado correctamente');
                } else {
                    alert('Error: ' + (data.error || 'Error al actualizar el perfil'));
                }
            })
            .catch(error => {
                console.error('Error completo:', error);
                if (error.message.includes('Failed to fetch')) {
                    alert('Error de conexión. Por favor, verifica que el servidor esté funcionando y tu conexión a internet.');
                } else {
                    alert('Error al procesar la solicitud: ' + error.message);
                }
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            });
        });

        // Manejar los botones de ver detalle de pedido
        const botonesVerDetalle = document.querySelectorAll('.ver-detalle');
        const modalDetallePedido = new bootstrap.Modal(document.getElementById('detallePedidoModal'));
        
        botonesVerDetalle.forEach(boton => {
            boton.addEventListener('click', function() {
                const pedidoId = this.getAttribute('data-id');
                const contenidoDetalle = document.getElementById('detallePedidoContenido');
                
                // Mostrar indicador de carga
                contenidoDetalle.innerHTML = '<div class="text-center p-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-3">Cargando detalles del pedido...</p></div>';
                
                // Mostrar el modal
                modalDetallePedido.show();
                
                // Realizar la petición AJAX
                fetch('obtener_detalle_pedido.php?id=' + pedidoId)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Error de red o servidor: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // Usar el HTML generado por el servidor
                            contenidoDetalle.innerHTML = data.html;
                        } else {
                            contenidoDetalle.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>' + (data.error || 'Error al cargar los detalles del pedido') + '</div>';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        if (error.message.includes('Failed to fetch') || error.message.includes('NetworkError')) {
                            contenidoDetalle.innerHTML = '<div class="alert alert-danger"><i class="fas fa-wifi-slash me-2"></i>Error de conexión. Verifica tu conexión a internet y que el servidor esté funcionando.</div>';
                        } else {
                            contenidoDetalle.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Error al cargar los detalles del pedido: ' + error.message + '</div>';
                        }
                    });
            });
        });

        // Manejar el formulario de contraseña con indicador visual
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            // Validación básica
            if (!formData.get('password_actual') || !formData.get('password_nueva') || !formData.get('password_confirmar')) {
                alert('Por favor, completa todos los campos.');
                return;
            }
            
            if (formData.get('password_nueva') !== formData.get('password_confirmar')) {
                alert('Las contraseñas no coinciden');
                return;
            }
            
            // Deshabilitar el botón y mostrar indicador
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Actualizando...';
            
            // Realizar la petición AJAX usando fetch
            fetch('cambiar_password.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor: ' + response.status);
                }
                return response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Respuesta del servidor:', text);
                        throw new Error('Error al procesar la respuesta del servidor');
                    }
                });
            })
            .then(data => {
                if (data.success) {
                    alert('Contraseña actualizada correctamente');
                    document.getElementById('passwordForm').reset();
                } else {
                    alert('Error: ' + (data.error || 'Error al cambiar la contraseña'));
                }
            })
            .catch(error => {
                console.error('Error completo:', error);
                if (error.message.includes('Failed to fetch')) {
                    alert('Error de conexión. Por favor, verifica que el servidor esté funcionando y tu conexión a internet.');
                } else {
                    alert('Error al procesar la solicitud: ' + error.message);
                }
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            });
        });
        

        // Manejar la visualización de detalles del pedido
        document.querySelectorAll('.ver-detalle').forEach(button => {
            button.addEventListener('click', function() {
                const pedidoId = this.dataset.id;
                
                fetch(`obtener_detalle_pedido.php?id=${pedidoId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Error de red o servidor: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            const modal = new bootstrap.Modal(document.getElementById('detallePedidoModal'));
                            document.getElementById('detallePedidoContenido').innerHTML = data.html;
                            modal.show();
                        } else {
                            alert('Error al obtener los detalles del pedido');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        if (error.message.includes('Failed to fetch') || error.message.includes('NetworkError')) {
                            alert('Error de conexión. Verifica tu conexión a internet y que el servidor esté funcionando.');
                        } else {
                            alert('Error al obtener los detalles del pedido: ' + error.message);
                        }
                    });
            });
        });
        
        // Manejar el borrado del historial de compras
        const btnBorrarHistorial = document.getElementById('btnBorrarHistorial');
        if (btnBorrarHistorial) {
            btnBorrarHistorial.addEventListener('click', function() {
                if (confirm('¿Estás seguro de que deseas borrar todo tu historial de compras? Esta acción no se puede deshacer.')) {
                    // Mostrar indicador de carga
                    this.disabled = true;
                    this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Borrando...';
                    
                    fetch('borrar_historial_compras.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            usuario_id: <?php echo $_SESSION['usuario_id']; ?>
                        })
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Error de red o servidor: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            alert('Historial de compras borrado correctamente');
                            // Recargar la página para mostrar los cambios
                            window.location.reload();
                        } else {
                            alert('Error: ' + (data.message || 'No se pudo borrar el historial'));
                            this.disabled = false;
                            this.innerHTML = '<i class="fas fa-trash-alt me-1"></i> Borrar historial';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error al borrar el historial: ' + error.message);
                        this.disabled = false;
                        this.innerHTML = '<i class="fas fa-trash-alt me-1"></i> Borrar historial';
                    });
                }
            });
        }
    });
    </script>