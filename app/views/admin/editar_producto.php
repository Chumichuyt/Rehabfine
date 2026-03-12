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

// Verificar si se proporcionó un ID de producto
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['mensaje'] = 'ID de producto no válido';
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: /tfg/rehabfine/app/views/admin/productos.php');
    exit();
}

$idProducto = intval($_GET['id']);
$productoController = new producto_Controller();
$producto = $productoController->obtenerProductoPorId($idProducto);

if (!$producto) {
    $_SESSION['mensaje'] = 'Producto no encontrado';
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: /tfg/rehabfine/app/views/admin/productos.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto - RehabFine</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo __DIR__ . '/../../../../styles.css'; ?>" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0">Editar Producto</h4>
                    </div>
                    <div class="card-body">
                        <form action="procesar_edicion.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">
                            
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre del Producto</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" 
                                          rows="3" required><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="precio" class="form-label">Precio (€)</label>
                                <input type="number" class="form-control" id="precio" name="precio" 
                                       step="0.01" min="0" value="<?php echo $producto['precio']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="stock" class="form-label">Stock</label>
                                <input type="number" class="form-control" id="stock" name="stock" 
                                       min="0" value="<?php echo $producto['stock']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="imagen" class="form-label">Imagen del Producto</label>
                                <?php if (!empty($producto['imagen_url'])): ?>
                                    <div class="mb-2">
                                        <img src="../../../uploads/productos/<?php echo htmlspecialchars($producto['imagen_url']); ?>" 
                                             alt="Imagen actual" class="img-thumbnail" style="max-width: 200px;">
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                                <div class="form-text">Deje vacío para mantener la imagen actual. Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 50MB</div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-save"></i> Guardar Cambios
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

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 