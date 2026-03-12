<?php
// Definir las rutas de la aplicación
$routes = [
    // Rutas públicas
    '' => 'app/views/paciente/inicio.php',
    'login' => 'app/views/auth/login.php',
    'register' => 'app/views/auth/register.php',
    'logout' => 'app/views/auth/logout.php',
    'sobre-nosotros' => 'app/views/sobre_nosotros.php',
    'fisioterapia-virtual' => 'app/views/fisioterapia-virtual.php',
    
    // Rutas de la tienda
    'tienda' => 'app/views/tienda/index.php',
    'producto' => 'app/views/tienda/producto.php',
    'carrito' => 'app/views/tienda/carrito.php',
    
    // Rutas del fisioterapeuta
    'fisio/citas' => 'app/views/fisioterapeuta/citas.php',
    'fisio/seguimientos' => 'app/views/fisioterapeuta/seguimientos.php',
    'fisio/mensajes' => 'app/views/fisioterapeuta/mensajes.php',
    'fisio/perfil' => 'app/views/fisioterapeuta/perfil.php',
    'fisio/estadisticas' => 'app/views/fisioterapeuta/estadisticas.php',
    'fisio/gestion-llamadas' => 'public/pages/gestion_llamadas.php',
    
    // Rutas del cliente
    'cliente/mis-videollamadas' => 'public/pages/mis_videollamadas.php',
    'cliente/mis-citas' => 'public/pages/mis_citas_virtuales.php',
    'cliente/seguimiento' => 'public/pages/seguimiento_cliente.php',
    
    // Rutas de la API
    'api/citas' => 'api/citas.php',
    'api/seguimientos' => 'api/seguimientos.php',
    'api/perfil' => 'api/perfil.php',
    'api/clientes' => 'api/clientes.php',
    
    // Rutas de procesamiento
    'procesar-producto' => 'app/controllers/producto_Controller.php',
    'subir-producto' => 'app/controllers/producto_Controller.php',
    'crear-cita' => 'app/controllers/cita_Controller.php',
    'actualizar-cita' => 'app/controllers/cita_Controller.php',
    'agregar-carrito' => 'app/controllers/carrito_Controller.php',
    'actualizar-cantidad' => 'app/controllers/carrito_Controller.php',
    'eliminar-carrito' => 'app/controllers/carrito_Controller.php',
    'vaciar-carrito' => 'app/controllers/carrito_Controller.php',
    'eliminar-producto' => 'app/controllers/producto_Controller.php'
];

// Función para obtener la ruta correcta
function getRoute($url) {
    global $routes;
    
    // Eliminar parámetros de la URL
    $url = explode('?', $url)[0];
    
    // Eliminar barra inicial y final
    $url = trim($url, '/');
    
    // Si la ruta existe, devolver el archivo correspondiente
    if (isset($routes[$url])) {
        return $routes[$url];
    }
    
    // Si no existe, devolver la página de error 404
    return 'public/pages/404.php';
}
?> 