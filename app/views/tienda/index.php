<?php
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/producto_Controller.php';

// Procesar filtros
$filtros = [];

// Filtro por precio
if (isset($_GET['precio_min']) && $_GET['precio_min'] !== '') {
    $filtros['precio_min'] = floatval($_GET['precio_min']);
}

if (isset($_GET['precio_max']) && $_GET['precio_max'] !== '') {
    $filtros['precio_max'] = floatval($_GET['precio_max']);
}

// Filtro por categoría
if (isset($_GET['categoria']) && is_array($_GET['categoria'])) {
    $filtros['categoria'] = $_GET['categoria'];
}

$productoController = new Producto_Controller();
$productos = $productoController->obtenerProductos($filtros);

// Guardar los valores de los filtros para mostrarlos en el formulario
$precio_min = isset($_GET['precio_min']) ? $_GET['precio_min'] : '';
$precio_max = isset($_GET['precio_max']) ? $_GET['precio_max'] : '';
$categorias_seleccionadas = isset($_GET['categoria']) ? $_GET['categoria'] : [];
?>

<div class="container py-5">
    <div class="row">
        <!-- Sidebar de filtros -->
        <div class="col-md-3">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Filtros</h5>
                    <form action="" method="GET">
                        <div class="mb-3">
                            <label class="form-label">Categorías</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="categoria[]" value="rehabilitacion" id="rehabilitacion">
                                <label class="form-check-label" for="rehabilitacion">Rehabilitación</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="categoria[]" value="fisioterapia" id="fisioterapia">
                                <label class="form-check-label" for="fisioterapia">Fisioterapia</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="categoria[]" value="ejercicio" id="ejercicio">
                                <label class="form-check-label" for="ejercicio">Ejercicio</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="categoria[]" value="masaje" id="masaje">
                                <label class="form-check-label" for="masaje">Masaje</label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Precio</label>
                            <div class="input-group mb-2">
                                <input type="number" class="form-control" name="precio_min" placeholder="Mín" value="<?php echo htmlspecialchars($precio_min); ?>" min="0" step="0.01">
                                <input type="number" class="form-control" name="precio_max" placeholder="Máx" value="<?php echo htmlspecialchars($precio_max); ?>" min="0" step="0.01">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lista de productos -->
        <div class="col-md-9">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Productos -->
            <div class="row g-4">
                <?php if (isset($productos['error'])): ?>
                    <div class="alert alert-danger">
                        <?php echo $productos['error']; ?>
                    </div>
                <?php elseif (empty($productos)): ?>
                    <div class="alert alert-info">
                        No hay productos disponibles en este momento.
                    </div>
                <?php else: ?>
                    <?php foreach ($productos as $producto): ?>
                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="product-image-container" style="height: 180px; display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 10px;">
                                    <img src="/tfg/rehabfine/public/uploads/productos/<?php echo htmlspecialchars($producto['imagen_url']); ?>" 
                                         class="product-image" 
                                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                                         style="max-height: 160px; max-width: 100%; object-fit: contain;">
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($producto['nombre']); ?></h5>
                                    <p class="card-text text-muted small">
                                        <?php echo htmlspecialchars($producto['categoria']); ?>
                                    </p>
                                    <p class="card-text">
                                        <?php 
                                        $descripcion = htmlspecialchars($producto['descripcion']);
                                        echo strlen($descripcion) > 100 ? substr($descripcion, 0, 100) . '...' : $descripcion;
                                        ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="h5 mb-0"><?php echo number_format($producto['precio'], 2); ?>€</span>
                                        <div class="btn-group">
                                            <a href="/tfg/rehabfine/app/views/tienda/producto.php?id=<?php echo $producto['id_producto']; ?>" 
                                               class="btn btn-outline-primary">Ver detalles</a>
                                            <?php if (isset($_SESSION['usuario_id'])): ?>
                                                <button class="btn btn-primary agregar-carrito" 
                                                        data-producto-id="<?php echo $producto['id_producto']; ?>">
                                                    <i class="fas fa-cart-plus"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Manejar clic en botón de agregar al carrito
    const botonesCarrito = document.querySelectorAll('.agregar-carrito');
    botonesCarrito.forEach(boton => {
        boton.addEventListener('click', function() {
            const productoId = this.dataset.productoId;
            const boton = this;
            
            // Deshabilitar el botón mientras se procesa
            boton.disabled = true;
            boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            console.log(`Agregando producto ID: ${productoId} al carrito`);
            
            // Usar ruta absoluta para evitar problemas de conexión
            fetch('/tfg/rehabfine/app/views/tienda/agregar_al_carrito.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `producto_id=${productoId}&cantidad=1`,
                credentials: 'same-origin'
            })
            .then(response => {
                console.log('Respuesta recibida:', response.status);
                if (!response.ok) {
                    throw new Error(`Error de conexión: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Datos recibidos:', data);
                if (data.success) {
                    // Cambiar el botón a estado de éxito
                    boton.className = 'btn btn-success agregar-carrito';
                    boton.innerHTML = '<i class="fas fa-check"></i>';
                    
                    // Actualizar el contador del carrito
                    actualizarContadorCarrito();
                    
                    // Mostrar mensaje de éxito
                    mostrarMensaje('success', data.message || 'Producto agregado al carrito');
                    
                    // Restaurar el botón después de 2 segundos
                    setTimeout(() => {
                        boton.className = 'btn btn-primary agregar-carrito';
                        boton.innerHTML = '<i class="fas fa-cart-plus"></i>';
                        boton.disabled = false;
                    }, 2000);
                } else {
                    // Restaurar el botón en caso de error
                    boton.className = 'btn btn-danger agregar-carrito';
                    boton.innerHTML = '<i class="fas fa-times"></i>';
                    setTimeout(() => {
                        boton.className = 'btn btn-primary agregar-carrito';
                        boton.innerHTML = '<i class="fas fa-cart-plus"></i>';
                        boton.disabled = false;
                    }, 2000);
                    
                    throw new Error(data.error || 'Error al agregar al carrito');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Restaurar el botón en caso de error
                boton.className = 'btn btn-danger agregar-carrito';
                boton.innerHTML = '<i class="fas fa-times"></i>';
                setTimeout(() => {
                    boton.className = 'btn btn-primary agregar-carrito';
                    boton.innerHTML = '<i class="fas fa-cart-plus"></i>';
                    boton.disabled = false;
                }, 2000);
                
                mostrarMensaje('danger', error.message || 'Error de conexión. Por favor, inténtalo de nuevo.');
            });
        });
    });

    // Función para mostrar mensajes
    function mostrarMensaje(tipo, mensaje) {
        const alert = document.createElement('div');
        alert.className = `alert alert-${tipo} alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3`;
        alert.style.zIndex = '1050';
        alert.innerHTML = `
            ${mensaje}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        document.body.appendChild(alert);
        setTimeout(() => alert.remove(), 3000);
    }

    // Función para actualizar el contador del carrito con manejo de errores
    function actualizarContadorCarrito() {
        fetch('/tfg/rehabfine/app/views/tienda/obtener_cantidad_carrito.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error al obtener la cantidad del carrito');
                }
                return response.json();
            })
            .then(data => {
                const contador = document.getElementById('contador-carrito');
                if (contador) {
                    contador.textContent = data.cantidad;
                    contador.style.display = data.cantidad > 0 ? 'block' : 'none';
                }
            })
            .catch(error => {
                console.error('Error al actualizar el contador:', error);
            });
    }

    // Actualizar contador al cargar la página
    actualizarContadorCarrito();
});
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>