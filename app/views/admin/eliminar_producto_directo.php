<?php
// Habilitar la visualización de errores para depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar sesión
session_start();

// Definir la ruta base
$baseDir = dirname(dirname(dirname(dirname(__FILE__))));

// Incluir el archivo de configuración
require_once $baseDir . '/config/config.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    die("<div style='background-color: #f8d7da; color: #721c24; padding: 15px; margin: 20px; border-radius: 5px;'>
            <h3>Error de permisos</h3>
            <p>No tienes permisos para realizar esta acción</p>
            <a href='/tfg/rehabfine/app/views/admin/productos.php' class='btn btn-primary'>Volver a Gestión de Productos</a>
         </div>");
}

// Verificar que se recibió el ID del producto
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("<div style='background-color: #f8d7da; color: #721c24; padding: 15px; margin: 20px; border-radius: 5px;'>
            <h3>Error</h3>
            <p>ID de producto no proporcionado o inválido</p>
            <a href='/tfg/rehabfine/app/views/admin/productos.php' class='btn btn-primary'>Volver a Gestión de Productos</a>
         </div>");
}

$id = $_GET['id'];

try {
    // Conectar directamente a la base de datos
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8', 
        DB_USER, 
        DB_PASS, 
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
    );
    
    // Iniciar transacción
    $db->beginTransaction();
    
    // Verificar si el producto existe
    $checkQuery = "SELECT id_producto FROM productos WHERE id_producto = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$id]);
    
    if ($checkStmt->rowCount() === 0) {
        throw new Exception("El producto con ID $id no existe");
    }
    
    // 1. Primero eliminar registros relacionados en carrito
    try {
        $query = "DELETE FROM carrito WHERE producto_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        // Intentar con id_producto si producto_id falla
        try {
            $query = "DELETE FROM carrito WHERE id_producto = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$id]);
        } catch (PDOException $e2) {
            // Ignorar errores si no existe la columna
        }
    }
    
    // 2. Eliminar registros relacionados en detalle_pedido
    try {
        $query = "DELETE FROM detalle_pedido WHERE producto_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        // Intentar con id_producto si producto_id falla
        try {
            $query = "DELETE FROM detalle_pedido WHERE id_producto = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$id]);
        } catch (PDOException $e2) {
            // Ignorar errores si no existe la columna
        }
    }
    
    // 3. Finalmente eliminar el producto
    $query = "DELETE FROM productos WHERE id_producto = ?";
    $stmt = $db->prepare($query);
    $result = $stmt->execute([$id]);
    
    if ($result && $stmt->rowCount() > 0) {
        // Confirmar la transacción
        $db->commit();
        $mensaje = "<div style='background-color: #d4edda; color: #155724; padding: 15px; margin: 20px; border-radius: 5px;'>
                    <h3>Éxito</h3>
                    <p>Producto eliminado correctamente</p>
                    <a href='/tfg/rehabfine/app/views/admin/productos.php' class='btn btn-primary'>Volver a Gestión de Productos</a>
                  </div>";
    } else {
        // Si algo falla, revertir la transacción
        $db->rollBack();
        $errorInfo = $stmt->errorInfo();
        $mensaje = "<div style='background-color: #f8d7da; color: #721c24; padding: 15px; margin: 20px; border-radius: 5px;'>
                    <h3>Error</h3>
                    <p>No se pudo eliminar el producto</p>
                    <p>Detalles: " . implode(", ", $errorInfo) . "</p>
                    <a href='/tfg/rehabfine/app/views/admin/productos.php' class='btn btn-primary'>Volver a Gestión de Productos</a>
                  </div>";
    }
} catch (Exception $e) {
    // Si algo falla, mostrar el error
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    $mensaje = "<div style='background-color: #f8d7da; color: #721c24; padding: 15px; margin: 20px; border-radius: 5px;'>
                <h3>Error</h3>
                <p>Error al eliminar el producto: " . $e->getMessage() . "</p>
                <p>Trace: <pre>" . $e->getTraceAsString() . "</pre></p>
                <a href='/tfg/rehabfine/app/views/admin/productos.php' class='btn btn-primary'>Volver a Gestión de Productos</a>
              </div>";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar Producto - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <?php if (isset($mensaje)) echo $mensaje; ?>
        <div class="text-center mt-4">
            <a href="/tfg/rehabfine/app/views/admin/productos.php" class="btn btn-primary">Volver a Gestión de Productos</a>
        </div>
    </div>
</body>
</html>
