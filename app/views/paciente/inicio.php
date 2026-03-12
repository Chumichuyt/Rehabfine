<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include dirname(dirname(__FILE__)) . '/components/cabecera.php'; 
?>

<main>
    <!-- Carrusel -->
    <div id="mainCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="2500">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#mainCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#mainCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#mainCarousel" data-bs-slide-to="2"></button>
        </div>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <div class="carousel-content" style="min-height: 600px; background-color: #f8f9fa;">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-lg-6">
                                <h2 class="display-4">Eficiencia y salud</h2>
                                <h3 class="h1 mb-4">Ecógrafo SAMSUNG V6</h3>
                                <p class="lead mb-4">Experimenta la tecnología de Samsung en nuestras instalaciones</p>
                                <div class="price-tag mb-4">
                                    <span class="h2 text-primary">14,999.99€</span>
                                    <span class="text-muted text-decoration-line-through ms-2">16,999.99€</span>
                                    <span class="badge bg-danger ms-2">-12%</span>
                                </div>
                                <div class="carousel-caption-custom bg-light p-3 rounded shadow-sm mb-4">
                                    <h4 class="text-dark">Tecnología de Última Generación</h4>
                                    <p class="text-dark mb-0">Diagnóstico preciso y detallado con la mejor calidad de imagen</p>
                                </div>
                                <a href="contacto.php" class="btn btn-primary btn-lg">Descúbrelo</a>
                                <div class="rating mt-3">
                                    <span class="badge bg-success">
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        4.5/5
                                    </span>
                                    <span class="ms-2 text-muted">Excelente</span>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <img src="/tfg/rehabfine/public/assets/img/ecografo.png" class="img-fluid" alt="Ecógrafo Samsung V6">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div style="height: 600px; overflow: hidden; position: relative;">
                    <img src="/tfg/rehabfine/public/assets/img/logo.PNG" class="w-100 h-100" alt="Fisioterapia Virtual" style="object-fit: cover; object-position: center;">
                    <div class="carousel-caption" style="background: rgba(0,0,0,0.5); padding: 20px; border-radius: 10px;">
                        <h2>Fisioterapia Virtual</h2>
                        <p>Sesiones personalizadas desde la comodidad de tu hogar</p>
                        <a href="fisioterapia-virtual.php" class="btn btn-primary">Reservar Sesión</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div style="height: 600px; overflow: hidden; position: relative;">
                    <img src="/tfg/rehabfine/public/assets/img/ocejon-fisioterapia-carrusel2.jpg" class="w-100 h-100" alt="Atención Personalizada" style="object-fit: cover; object-position: center;">
                    <div class="carousel-caption" style="background: rgba(0,0,0,0.5); padding: 20px; border-radius: 10px;">
                        <h2>Atención Personalizada</h2>
                        <p>Profesionales expertos a tu servicio</p>
                        <a href="contacto.php" class="btn btn-primary">Contáctanos</a>
                    </div>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Siguiente</span>
        </button>
    </div>

    <section class="hero py-5">
        <div class="container text-center">
            <h1 class="display-4 mb-3">Equipamiento de Fisioterapia de Calidad</h1>
            <p class="lead mb-4">Encuentra los mejores productos para apoyar tus necesidades de rehabilitación y fisioterapia</p>
            <a href="tienda.php" class="btn btn-primary btn-lg">Comprar Ahora</a>
        </div>
    </section>

    <section class="featured-products py-5">
        <div class="container">
            <h2 class="text-center mb-5">Productos Destacados</h2>
            <div class="row g-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card product-card h-100">
                        <div class="card-img-wrapper">
                            <img src="/tfg/rehabfine/public/assets/img_productos/foam_roller_Talessi.jpg" class="card-img-top" alt="Foam Roller" style="height: 200px; object-fit: contain;">
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">Foam Roller</h5>
                            <p class="card-text">$20.99</p>
                            <a href="/tfg/rehabfine/app/views/tienda/index.php"><button class="btn btn-outline-primary agregar-carrito-home" data-producto-id="1">Añadir al carrito</button></a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card product-card h-100">
                        <div class="card-img-wrapper">
                            <img src="/tfg/rehabfine/public/assets/img_productos/cogin_soporte_lumbar.jpg" class="card-img-top" alt="soporte lumbar" style="height: 200px; object-fit: contain;">
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">Soporte Lumbar</h5>
                            <p class="card-text">39.99€</p>
                            <a href="/tfg/rehabfine/app/views/tienda/index.php"><button class="btn btn-outline-primary agregar-carrito-home" data-producto-id="2">Añadir al carrito</button></a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card product-card h-100">
                        <div class="card-img-wrapper">
                            <img src="/tfg/rehabfine/public/assets/img_productos/banda_elastica.jpg" class="card-img-top" alt="Banda de resistencia" style="height: 200px; object-fit: contain;">
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">Banda de Resistencia</h5>
                            <p class="card-text">8.74€</p>
                            <a href="/tfg/rehabfine/app/views/tienda/index.php"><button class="btn btn-outline-primary agregar-carrito-home" data-producto-id="3">Añadir al carrito</button></a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card product-card h-100">
                        <div class="card-img-wrapper">
                            <img src="/tfg/rehabfine/public/assets/img_productos/pelota_de_masaje.jpg" class="card-img-top" alt="Pelota de masaje" style="height: 200px; object-fit: contain;">
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">Pelota de Masaje</h5>
                            <p class="card-text">4.99€</p>
                            <a href="/tfg/rehabfine/app/views/tienda/index.php"><button class="btn btn-outline-primary agregar-carrito-home" data-producto-id="4">Añadir al carrito</button></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="virtual-therapy py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="mb-4">Fisioterapia Virtual</h2>
                    <p class="mb-4">Conéctate con un fisioterapeuta licenciado para sesiones personalizadas en línea que ayudarán en tu recuperación.</p>
                    <a href="/tfg/rehabfine/app/views/fisioterapia-virtual.php" class="btn btn-primary btn-lg">Reservar Sesión</a>
                </div>
                <div class="col-lg-6">
                    <img src="/tfg/rehabfine/public/assets/img/Captura.PNG" alt="Sesión de Fisioterapia Virtual" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Inicializar todos los dropdowns
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
            return new bootstrap.Dropdown(dropdownToggleEl);
        });
        
        // Manejar clic en botones de agregar al carrito en la página de inicio
        const botonesCarritoHome = document.querySelectorAll('.agregar-carrito-home');
        botonesCarritoHome.forEach(boton => {
            boton.addEventListener('click', function() {
                const productoId = this.dataset.productoId;
                const boton = this;
                
                // Deshabilitar el botón mientras se procesa
                boton.disabled = true;
                boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Agregando...';
                
                fetch('/tfg/rehabfine/app/views/tienda/agregar_al_carrito.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `producto_id=${productoId}&cantidad=1`
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error de conexión');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Cambiar el botón a estado de éxito
                        boton.className = 'btn btn-success';
                        boton.innerHTML = '<i class="fas fa-check"></i> Agregado';
                        
                        // Actualizar el contador del carrito si existe
                        actualizarContadorCarrito();
                        
                        // Mostrar mensaje de éxito
                        mostrarMensaje('success', data.message || 'Producto agregado al carrito');
                        
                        // Restaurar el botón después de 2 segundos
                        setTimeout(() => {
                            boton.className = 'btn btn-outline-primary agregar-carrito-home';
                            boton.innerHTML = 'Añadir al carrito';
                            boton.disabled = false;
                        }, 2000);
                    } else {
                        throw new Error(data.error || 'Error al agregar al carrito');
                    }
                })
                .catch(error => {
                    // Restaurar el botón en caso de error
                    boton.className = 'btn btn-outline-primary agregar-carrito-home';
                    boton.innerHTML = 'Añadir al carrito';
                    boton.disabled = false;
                    
                    // Mostrar mensaje de error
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
        
        // Función para actualizar el contador del carrito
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

<?php include '../components/pie.php'; ?>