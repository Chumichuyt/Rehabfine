<?php
// Activar la visualización de errores para depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar buffer de salida para evitar problemas con headers
ob_start();

require_once dirname(dirname(dirname(__FILE__))) . '/../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cargar la cabecera antes de cualquier operación que pueda fallar
include dirname(dirname(__FILE__)) . '/components/cabecera.php';

try {
    require_once dirname(dirname(dirname(__FILE__))) . '/controllers/producto_Controller.php';
    
    // Verificar si se ha proporcionado un ID de producto
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        echo "<div class='container mt-5'><div class='alert alert-warning'>No se ha especificado un producto.</div></div>";
        include dirname(dirname(__FILE__)) . '/components/pie.php';
        exit();
    }
    
    $producto_id = intval($_GET['id']);
    $productoController = new Producto_Controller();
    $producto = $productoController->obtenerProductoPorId($producto_id);
    
    // Si el producto no existe, mostrar mensaje de error
    if (!$producto) {
        echo "<div class='container mt-5'><div class='alert alert-danger'>El producto solicitado no existe.</div></div>";
        include dirname(dirname(__FILE__)) . '/components/pie.php';
        exit();
    }
    
    // Asegurarse de que todos los campos necesarios existen
    if (!isset($producto['imagen_url'])) {
        $producto['imagen_url'] = 'default.jpg';
    }
    if (!isset($producto['categoria'])) {
        $producto['categoria'] = 'Sin categoría';
    }
    
} catch (Exception $e) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Error: " . $e->getMessage() . "</div></div>";
    include dirname(dirname(__FILE__)) . '/components/pie.php';
    exit();
}

?>

<main class="container py-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/tfg/rehabfine/app/views/tienda/index.php">Tienda</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($producto['nombre']); ?></li>
        </ol>
    </nav>

    <div class="row mb-5">
        <div class="col-md-5">
            <div class="product-image-container text-center p-4" style="background-color: #f8f9fa; border-radius: 8px;">
                <?php if (!empty($producto['imagen_url'])): ?>
                    <img src="/tfg/rehabfine/public/uploads/productos/<?php echo htmlspecialchars($producto['imagen_url']); ?>" 
                         class="img-fluid product-detail-image" 
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                         style="max-height: 400px; object-fit: contain;" 
                         onerror="this.onerror=null; this.src='/tfg/rehabfine/public/img/producto-default.jpg';">
                <?php else: ?>
                    <img src="/tfg/rehabfine/public/img/producto-default.jpg" 
                         class="img-fluid product-detail-image" 
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                         style="max-height: 400px; object-fit: contain;">
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-7">
            <h1 class="mb-3"><?php echo htmlspecialchars($producto['nombre']); ?></h1>
            <p class="text-muted mb-3"><?php echo htmlspecialchars($producto['categoria']); ?></p>
            <div class="mb-4">
                <p><?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?></p>
            </div>
            <div class="d-flex align-items-center mb-4">
                <h2 class="h3 mb-0 me-4"><?php echo number_format($producto['precio'], 2); ?>€</h2>
                <p class="text-muted mb-0">
                    <?php if ($producto['stock'] > 0): ?>
                        <span class="text-success">En stock (<?php echo $producto['stock']; ?> disponibles)</span>
                    <?php else: ?>
                        <span class="text-danger">Agotado</span>
                    <?php endif; ?>
                </p>
            </div>
            
            <?php if (isset($_SESSION['usuario_id']) && $producto['stock'] > 0): ?>
                <form id="form-agregar-carrito" class="mb-4">
                    <div class="row g-3">
                        <div class="col-auto">
                            <div class="input-group">
                                <label class="input-group-text" for="cantidad">Cantidad</label>
                                <input type="number" class="form-control" id="cantidad" name="cantidad" value="1" min="1" max="<?php echo $producto['stock']; ?>" style="width: 70px;">
                            </div>
                        </div>
                        <div class="col-auto">
                            <button type="button" id="btn-agregar-carrito" class="btn btn-primary" data-producto-id="<?php echo $producto['id_producto']; ?>">
                                <i class="fas fa-cart-plus me-2"></i>Añadir al carrito
                            </button>
                        </div>
                    </div>
                </form>
            <?php elseif (!isset($_SESSION['usuario_id'])): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>Inicia sesión para añadir productos al carrito
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnAgregarCarrito = document.getElementById('btn-agregar-carrito');
    if (btnAgregarCarrito) {
        btnAgregarCarrito.addEventListener('click', function() {
            const productoId = this.dataset.productoId;
            const cantidad = document.getElementById('cantidad').value;
            const boton = this;
            
            // Deshabilitar el botón mientras se procesa
            boton.disabled = true;
            boton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Procesando...';
            
            // Usar ruta absoluta para evitar problemas de conexión
            fetch('/tfg/rehabfine/app/views/tienda/agregar_al_carrito.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `producto_id=${productoId}&cantidad=${cantidad}`,
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Error de conexión: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Cambiar el botón a estado de éxito
                    boton.className = 'btn btn-success';
                    boton.innerHTML = '<i class="fas fa-check me-2"></i>Añadido al carrito';
                    
                    // Actualizar el contador del carrito si existe
                    const contadorCarrito = document.querySelector('.contador-carrito');
                    if (contadorCarrito && data.total_items) {
                        contadorCarrito.textContent = data.total_items;
                        contadorCarrito.style.display = 'inline-block';
                    } else if (data.total_items && data.total_items > 0) {
                        // Si no existe el contador pero hay items, crearlo
                        const iconoCarrito = document.querySelector('.fa-shopping-cart');
                        if (iconoCarrito && iconoCarrito.parentNode) {
                            const nuevoContador = document.createElement('span');
                            nuevoContador.className = 'badge bg-danger contador-carrito';
                            nuevoContador.textContent = data.total_items;
                            iconoCarrito.parentNode.appendChild(nuevoContador);
                        }
                    }
                    
                    // Restaurar el botón después de 2 segundos
                    setTimeout(() => {
                        boton.className = 'btn btn-primary';
                        boton.innerHTML = '<i class="fas fa-cart-plus me-2"></i>Añadir al carrito';
                        boton.disabled = false;
                    }, 2000);
                } else {
                    // Mostrar mensaje de error
                    alert(data.error || 'Error al añadir el producto al carrito');
                    boton.disabled = false;
                    boton.innerHTML = '<i class="fas fa-cart-plus me-2"></i>Añadir al carrito';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al procesar la solicitud');
                boton.disabled = false;
                boton.innerHTML = '<i class="fas fa-cart-plus me-2"></i>Añadir al carrito';
            });
        });
    }
});
</script>

<?php 
include dirname(dirname(__FILE__)) . '/components/pie.php'; 

// Enviar el contenido del buffer y finalizar
ob_end_flush();
?>