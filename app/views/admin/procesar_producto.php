<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/producto_Controller.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Verificar si se ha enviado el formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['mensaje'] = 'Método de acceso no permitido';
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: /tfg/rehabfine/app/views/admin/productos.php');
    exit();
}

// Obtener y validar los datos del formulario
$nombre = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$precio = floatval($_POST['precio'] ?? 0);
$stock = intval($_POST['stock'] ?? 0);
$tipo_producto = intval($_POST['tipo_producto'] ?? 0);

// Validar datos básicos
if (empty($nombre) || empty($descripcion) || $precio <= 0 || $stock < 0 || $tipo_producto <= 0) {
    $_SESSION['mensaje'] = 'Por favor, complete todos los campos correctamente';
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: subir_producto.php');
    exit();
}

// Verificar que se haya subido una imagen
if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['mensaje'] = 'Error al subir la imagen';
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: subir_producto.php');
    exit();
}

// Crear el producto en la base de datos
$productoController = new Producto_Controller();

try {
    // Pasar solo la referencia a la imagen, no procesarla aquí
    $resultado = $productoController->subirProducto(
        $nombre,
        $descripcion,
        $precio,
        $stock,
        $tipo_producto,  // Este es el ID del tipo de producto
        $_FILES['imagen']
    );
    
    if (isset($resultado['success'])) {
        $_SESSION['mensaje'] = 'Producto subido correctamente';
        $_SESSION['mensaje_tipo'] = 'success';
        header('Location: /tfg/rehabfine/app/views/admin/productos.php');
    } else {
        // Añadir más información de depuración
        $_SESSION['mensaje'] = 'Error al guardar el producto en la base de datos: ' . ($resultado['error'] ?? 'Error desconocido');
        $_SESSION['mensaje_tipo'] = 'danger';
        header('Location: subir_producto.php');
    }
} catch (Exception $e) {
    $_SESSION['mensaje'] = 'Error: ' . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: subir_producto.php');
}
exit();