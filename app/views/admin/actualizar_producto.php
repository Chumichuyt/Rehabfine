<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/producto_Controller.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para realizar esta acción']);
    exit();
}

// Verificar que se hayan enviado todos los campos requeridos
if (!isset($_POST['id_producto']) || !isset($_POST['nombre']) || !isset($_POST['descripcion']) || 
    !isset($_POST['precio']) || !isset($_POST['stock'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan campos requeridos']);
    exit();
}

$productoController = new producto_Controller();
$productoActual = $productoController->obtenerProductoPorId($_POST['id_producto']);

if (!$productoActual) {
    echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
    exit();
}

$datosProducto = [
    'id_producto' => $_POST['id_producto'],
    'nombre' => $_POST['nombre'],
    'descripcion' => $_POST['descripcion'],
    'precio' => $_POST['precio'],
    'stock' => $_POST['stock'],
    'imagen_url' => $productoActual['imagen_url'] // Mantener la imagen actual por defecto
];

// Procesar la imagen si se ha subido una nueva
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
    $imagen = $_FILES['imagen'];
    $tiposPermitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg', 'image/pjpeg', 'image/x-png'];
    $maxFileSize = 50 * 1024 * 1024; // 50MB

    if (!in_array($imagen['type'], $tiposPermitidos)) {
        echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido. Use JPG, PNG o GIF']);
        exit();
    }

    if ($imagen['size'] > $maxFileSize) {
        echo json_encode(['success' => false, 'message' => 'La imagen excede el tamaño máximo permitido (50MB)']);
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
        echo json_encode(['success' => false, 'message' => 'Error al guardar la nueva imagen']);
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
    echo json_encode(['success' => true, 'message' => 'Producto actualizado correctamente']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?> 