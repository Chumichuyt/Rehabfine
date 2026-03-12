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

// Verificar si se ha enviado el formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['mensaje'] = 'Método de acceso no permitido';
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: /tfg/rehabfine/app/views/admin/productos.php');
    exit();
}

// Obtener y validar los datos del formulario
$idProducto = intval($_POST['id_producto'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$precio = floatval($_POST['precio'] ?? 0);
$stock = intval($_POST['stock'] ?? 0);

// Validar datos básicos
if ($idProducto <= 0 || empty($nombre) || empty($descripcion) || $precio <= 0 || $stock < 0) {
    $_SESSION['mensaje'] = 'Por favor, complete todos los campos correctamente';
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: editar_producto.php?id=' . $idProducto);
    exit();
}

$productoController = new producto_Controller();
$productoActual = $productoController->obtenerProductoPorId($idProducto);

if (!$productoActual) {
    $_SESSION['mensaje'] = 'Producto no encontrado';
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: /tfg/rehabfine/app/views/admin/productos.php');
    exit();
}

$datosProducto = [
    'id_producto' => $idProducto,
    'nombre' => $nombre,
    'descripcion' => $descripcion,
    'precio' => $precio,
    'stock' => $stock,
    'imagen_url' => $productoActual['imagen_url'] // Mantener la imagen actual por defecto
];

// Procesar la imagen si se ha subido una nueva
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
    $imagen = $_FILES['imagen'];
    $tiposPermitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg', 'image/pjpeg', 'image/x-png'];
    $maxFileSize = 50 * 1024 * 1024; // 50MB

    if (!in_array($imagen['type'], $tiposPermitidos)) {
        $_SESSION['mensaje'] = 'Tipo de archivo no permitido. Use JPG, PNG o GIF';
        $_SESSION['mensaje_tipo'] = 'danger';
        header('Location: editar_producto.php?id=' . $idProducto);
        exit();
    }

    if ($imagen['size'] > $maxFileSize) {
        $_SESSION['mensaje'] = 'La imagen excede el tamaño máximo permitido (50MB)';
        $_SESSION['mensaje_tipo'] = 'danger';
        header('Location: editar_producto.php?id=' . $idProducto);
        exit();
    }

    // Crear el directorio de uploads si no existe
    $uploadDir = __DIR__ . '/../../../../public/uploads/productos/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Generar nombre único para la nueva imagen
    $extension = pathinfo($imagen['name'], PATHINFO_EXTENSION);
    $nombreImagen = uniqid() . '.' . $extension;
    $rutaImagen = $uploadDir . $nombreImagen;

    // Mover la nueva imagen al directorio de uploads
    if (!move_uploaded_file($imagen['tmp_name'], $rutaImagen)) {
        $_SESSION['mensaje'] = 'Error al guardar la nueva imagen';
        $_SESSION['mensaje_tipo'] = 'danger';
        header('Location: editar_producto.php?id=' . $idProducto);
        exit();
    }

    // Eliminar la imagen anterior si existe
    if (!empty($productoActual['imagen_url'])) {
        $imagenAnterior = $uploadDir . $productoActual['imagen_url'];
        if (file_exists($imagenAnterior)) {
            unlink($imagenAnterior);
        }
    }

    $datosProducto['imagen_url'] = $nombreImagen;
}

try {
    $resultado = $productoController->actualizarProducto($datosProducto);
    
    if ($resultado) {
        $_SESSION['mensaje'] = 'Producto actualizado correctamente';
        $_SESSION['mensaje_tipo'] = 'success';
        header('Location: /tfg/rehabfine/app/views/admin/productos.php');
    } else {
        $_SESSION['mensaje'] = 'Error al actualizar el producto';
        $_SESSION['mensaje_tipo'] = 'danger';
        header('Location: editar_producto.php?id=' . $idProducto);
    }
} catch (Exception $e) {
    $_SESSION['mensaje'] = 'Error: ' . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'danger';
    header('Location: editar_producto.php?id=' . $idProducto);
}
exit(); 