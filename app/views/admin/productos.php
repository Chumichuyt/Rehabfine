<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/producto_Controller.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

$productoController = new producto_Controller();
$productos = $productoController->obtenerTodosLosProductos();

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gestión de Productos</h2>
            <a href="/tfg/rehabfine/app/views/admin/subir_producto.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nuevo Producto
            </a>
        </div>

        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['mensaje_tipo']; ?> alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['mensaje'];
                unset($_SESSION['mensaje']);
                unset($_SESSION['mensaje_tipo']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Imagen</th>
                                <th>Nombre</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($productos)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">No hay productos disponibles</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($productos as $producto): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($producto['id_producto']); ?></td>
                                        <td>
                                            <?php if (!empty($producto['imagen'])): ?>
                                                <img src="/tfg/rehabfine/uploads/productos/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                                                     alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                                                     class="img-thumbnail"
                                                     style="max-width: 100px;">
                                            <?php else: ?>
                                                <span class="text-muted">Sin imagen</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                                        <td><?php echo number_format($producto['precio'], 2); ?> €</td>
                                        <td><?php echo htmlspecialchars($producto['stock']); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" 
                                                        class="btn btn-sm btn-warning editar-producto"
                                                        data-id="<?php echo $producto['id_producto']; ?>"
                                                        data-nombre="<?php echo htmlspecialchars($producto['nombre']); ?>"
                                                        data-descripcion="<?php echo htmlspecialchars($producto['descripcion']); ?>"
                                                        data-precio="<?php echo number_format($producto['precio'], 2); ?>"
                                                        data-stock="<?php echo $producto['stock']; ?>"
                                                        data-imagen="<?php echo htmlspecialchars($producto['imagen_url']); ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger eliminar-producto"
                                                        data-id="<?php echo $producto['id_producto']; ?>"
                                                        data-nombre="<?php echo htmlspecialchars($producto['nombre']); ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Producto -->
    <div class="modal fade" id="editarProductoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editarProductoForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id_producto" name="id_producto">
                        <div class="mb-3">
                            <label for="edit_nombre" class="form-label">Nombre del Producto</label>
                            <input type="text" class="form-control" id="edit_nombre" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="edit_descripcion" name="descripcion" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit_precio" class="form-label">Precio (€)</label>
                            <input type="number" class="form-control" id="edit_precio" name="precio" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_stock" class="form-label">Stock</label>
                            <input type="number" class="form-control" id="edit_stock" name="stock" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_imagen" class="form-label">Imagen del Producto</label>
                            <div id="imagen_actual" class="mb-2"></div>
                            <input type="file" class="form-control" id="edit_imagen" name="imagen" accept="image/*">
                            <div class="form-text">Deje vacío para mantener la imagen actual. Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 50MB</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="actualizarProducto">Guardar Cambios</button>
                </div>
            </div>
        </div>
    </div>

    <?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Editar producto
        const editarProductoModal = new bootstrap.Modal(document.getElementById('editarProductoModal'));
        
        document.querySelectorAll('.editar-producto').forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                const nombre = this.dataset.nombre;
                const descripcion = this.dataset.descripcion;
                const precio = this.dataset.precio;
                const stock = this.dataset.stock;
                const imagen = this.dataset.imagen;
                
                document.getElementById('edit_id_producto').value = id;
                document.getElementById('edit_nombre').value = nombre;
                document.getElementById('edit_descripcion').value = descripcion;
                document.getElementById('edit_precio').value = precio;
                document.getElementById('edit_stock').value = stock;
                
                // Mostrar imagen actual si existe
                const imagenActual = document.getElementById('imagen_actual');
                if (imagen) {
                    imagenActual.innerHTML = `<img src="/tfg/rehabfine/uploads/productos/${imagen}" alt="Imagen actual" class="img-thumbnail" style="max-width: 200px;">`;
                } else {
                    imagenActual.innerHTML = '';
                }
                
                editarProductoModal.show();
            });
        });

        // Actualizar producto
        document.getElementById('actualizarProducto').addEventListener('click', function() {
            const form = document.getElementById('editarProductoForm');
            const formData = new FormData(form);
            
            fetch('/tfg/rehabfine/app/views/admin/actualizar_producto.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error al actualizar producto: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al actualizar producto');
            });
        });

        // Eliminar producto
        document.querySelectorAll('.eliminar-producto').forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                const nombre = this.dataset.nombre;
                const row = this.closest('tr'); // Obtener la fila que contiene este botón
                
                if (confirm(`¿Estás seguro de que deseas eliminar el producto "${nombre}"?`)) {
                    // Deshabilitar el botón y cambiar su apariencia
                    this.disabled = true;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    
                    // Crear los datos para la solicitud
                    const formData = new FormData();
                    formData.append('id_producto', id);
                    
                    // Usar el script de eliminación directa pero con AJAX
                    fetch('/tfg/rehabfine/app/views/admin/eliminar_producto_directo.php?id=' + id, {
                        method: 'GET',
                        credentials: 'same-origin'
                    })
                    .then(response => {
                        // Si la eliminación fue exitosa, eliminar la fila de la tabla
                        if (response.ok) {
                            // Animar la eliminación de la fila
                            row.style.transition = 'all 0.5s';
                            row.style.opacity = '0';
                            row.style.height = '0';
                            
                            // Eliminar la fila después de la animación
                            setTimeout(() => {
                                row.remove();
                                
                                // Mostrar mensaje de éxito temporal
                                const successMsg = document.createElement('div');
                                successMsg.className = 'alert alert-success alert-dismissible fade show';
                                successMsg.innerHTML = `
                                    <strong>Éxito!</strong> Producto "${nombre}" eliminado correctamente.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                `;
                                document.querySelector('.container').prepend(successMsg);
                                
                                // Eliminar el mensaje después de 5 segundos
                                setTimeout(() => {
                                    successMsg.remove();
                                }, 5000);
                                
                                // Verificar si no quedan productos
                                const remainingRows = document.querySelectorAll('tbody tr').length;
                                if (remainingRows === 0) {
                                    const tbody = document.querySelector('tbody');
                                    tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay productos disponibles</td></tr>';
                                }
                            }, 500);
                        } else {
                            // Si hubo un error, restaurar el botón
                            this.disabled = false;
                            this.innerHTML = '<i class="fas fa-trash"></i>';
                            
                            // Mostrar mensaje de error
                            const errorMsg = document.createElement('div');
                            errorMsg.className = 'alert alert-danger alert-dismissible fade show';
                            errorMsg.innerHTML = `
                                <strong>Error!</strong> No se pudo eliminar el producto "${nombre}".
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            `;
                            document.querySelector('.container').prepend(errorMsg);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        
                        // Restaurar el botón
                        this.disabled = false;
                        this.innerHTML = '<i class="fas fa-trash"></i>';
                        
                        // Mostrar mensaje de error
                        const errorMsg = document.createElement('div');
                        errorMsg.className = 'alert alert-danger alert-dismissible fade show';
                        errorMsg.innerHTML = `
                            <strong>Error!</strong> No se pudo eliminar el producto "${nombre}". ${error.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        `;
                        document.querySelector('.container').prepend(errorMsg);
                    });
                }
            });
        });
    });
    </script>
</body>
</html>