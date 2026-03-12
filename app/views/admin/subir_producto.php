<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Subir Nuevo Producto</h4>
                    </div>
                    <div class="card-body">
                        <form action="/tfg/rehabfine/app/views/admin/procesar_producto.php" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre del Producto</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>

                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="3" required></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="precio" class="form-label">Precio (€)</label>
                                <input type="number" class="form-control" id="precio" name="precio" step="0.01" min="0" required>
                            </div>

                            <div class="mb-3">
                                <label for="stock" class="form-label">Stock</label>
                                <input type="number" class="form-control" id="stock" name="stock" min="0" required>
                            </div>

                            <div class="mb-3">
                                <label for="tipo_producto" class="form-label">Tipo de Producto</label>
                                <select class="form-control" id="tipo_producto" name="tipo_producto" required>
                                    <option value="">Seleccione un tipo</option>
                                    <?php
                                    require_once dirname(dirname(dirname(__FILE__))) . '/models/TipoProducto.php';
                                    $tipoProducto = new TipoProducto();
                                    $tipos = $tipoProducto->obtenerTodos();
                                    foreach ($tipos as $tipo) {
                                        echo "<option value='" . $tipo['id_tipo'] . "'>" . htmlspecialchars($tipo['nombre']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="imagen" class="form-label">Imagen del Producto</label>
                                <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*" required>
                                <div class="form-text">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 50MB</div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Producto
                                </button>
                                <a href="/tfg/rehabfine/app/views/admin/productos.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Volver a Gestión de Productos
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>