<?php
require_once __DIR__ . '/../models/Producto.php';

class Producto_Controller {
    private $db;
    private $upload_dir;
    private $tiposPermitidos = [
        'image/jpeg',
        'image/jpg',
        'image/pjpeg',
        'image/png',
        'image/gif',
        'image/x-png',
        'image/webp'
    ];
    private $maxFileSize = 50 * 1024 * 1024; // 50MB
    private $productoModel;

    public function __construct() {
        require_once __DIR__ . '/../models/Conexion.php';
        $this->db = Conexion::getInstance()->conectar();
        $this->productoModel = new Producto();
        
        // Definir la ruta de uploads
        $this->upload_dir = dirname(dirname(dirname(__FILE__))) . '/public/uploads/productos/';
        
        // Crear el directorio de imágenes si no existe
        if (!file_exists($this->upload_dir)) {
            mkdir($this->upload_dir, 0777, true);
        }

        // Aumentar límites de PHP para subida de archivos
        ini_set('upload_max_filesize', '50M');
        ini_set('post_max_size', '50M');
        ini_set('memory_limit', '512M');
    }

    private function validarDatosProducto($nombre, $precio, $stock, $id_tipo) {
        // Validación mínima
        if (empty($nombre)) {
            throw new Exception('El nombre es obligatorio');
        }
    }

    private function procesarImagen($imagen) {
        if (!isset($imagen['error']) || is_array($imagen['error'])) {
            error_log("Error: Imagen no válida");
            return null;
        }
    
        if ($imagen['error'] !== UPLOAD_ERR_OK) {
            error_log("Error al subir imagen: " . $imagen['error']);
            return null;
        }
    
        // Asegurarse de que el directorio existe
        if (!file_exists($this->upload_dir)) {
            if (!mkdir($this->upload_dir, 0777, true)) {
                error_log("Error: No se pudo crear el directorio " . $this->upload_dir);
                return null;
            }
        }
    
        // Generar nombre único para la imagen
        $extension = strtolower(pathinfo($imagen['name'], PATHINFO_EXTENSION));
        $nombreArchivo = uniqid() . '.' . $extension;
        $rutaDestino = $this->upload_dir . $nombreArchivo;
    
        // Intentar mover el archivo
        if (!move_uploaded_file($imagen['tmp_name'], $rutaDestino)) {
            error_log("Error: No se pudo mover el archivo a " . $rutaDestino);
            return null;
        }
    
        error_log("Imagen procesada correctamente: " . $nombreArchivo);
        return $nombreArchivo;
    }

    private function obtenerIdTipoProducto($categoria) {
        $query = "SELECT id_tipo FROM tipo_producto WHERE nombre = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$categoria]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($resultado) {
            return $resultado['id_tipo'];
        }

        $query = "INSERT INTO tipo_producto (nombre) VALUES (?)";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$categoria]);
        return $this->db->lastInsertId();
    }

    public function obtenerTodosLosProductos() {
        try {
            return $this->productoModel->obtenerTodos();
        } catch (Exception $e) {
            error_log("Error al obtener productos: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerProductoPorId($id) {
        try {
            $producto = $this->productoModel->obtenerPorId($id);
            // Asegurarse de que el producto existe y tiene los campos necesarios
            if ($producto) {
                // Asegurarse de que todos los campos necesarios existen
                if (!isset($producto['imagen_url']) || empty($producto['imagen_url'])) {
                    $producto['imagen_url'] = 'default.jpg'; // Imagen por defecto
                }
                if (!isset($producto['categoria'])) {
                    $producto['categoria'] = 'Sin categoría';
                }
            }
            return $producto;
        } catch (Exception $e) {
            error_log("Error al obtener producto: " . $e->getMessage());
            return null;
        }
    }

    public function subirProducto($nombre, $descripcion, $precio, $stock, $id_tipo, $imagen) {
        try {
            // Iniciar transacción
            $this->db->beginTransaction();
            
            // Validación mínima
            if (empty($nombre)) {
                throw new Exception('El nombre es obligatorio');
            }
            
            // Procesar la imagen
            $nombreArchivo = null;
            if (isset($imagen) && $imagen['error'] !== UPLOAD_ERR_NO_FILE) {
                $nombreArchivo = $this->procesarImagen($imagen);
            }

            // Preparar los datos para la inserción
            $datos = [
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'precio' => $precio,
                'stock' => $stock,
                'id_tipo' => $id_tipo,
                'imagen_url' => $nombreArchivo
            ];

            // Insertar en la base de datos usando el modelo
            $productoModel = new Producto();
            $id_producto = $productoModel->crear($datos);

            if (!$id_producto) {
                throw new Exception('Error al guardar el producto');
            }

            // Confirmar la transacción
            $this->db->commit();
            return ['success' => 'Producto agregado correctamente'];
            
        } catch (Exception $e) {
            // Revertir la transacción en caso de error
            $this->db->rollBack();
            return ['error' => $e->getMessage()];
        }
    }

    public function obtenerProductos($filtros = []) {
        try {
            $query = "SELECT p.*, t.nombre as categoria 
                     FROM productos p 
                     LEFT JOIN tipo_producto t ON p.id_tipo = t.id_tipo";
            
            $condiciones = [];
            $params = [];
            
            // Filtrar por precio mínimo
            if (!empty($filtros['precio_min']) && is_numeric($filtros['precio_min'])) {
                $condiciones[] = "p.precio >= :precio_min";
                $params[':precio_min'] = $filtros['precio_min'];
            }
            
            // Filtrar por precio máximo
            if (!empty($filtros['precio_max']) && is_numeric($filtros['precio_max'])) {
                $condiciones[] = "p.precio <= :precio_max";
                $params[':precio_max'] = $filtros['precio_max'];
            }
            
            // Filtrar por categoría
            if (!empty($filtros['categoria']) && is_array($filtros['categoria'])) {
                $categoriaPlaceholders = [];
                foreach ($filtros['categoria'] as $index => $categoria) {
                    $placeholder = ":categoria{$index}";
                    $categoriaPlaceholders[] = $placeholder;
                    $params[$placeholder] = $categoria;
                }
                if (!empty($categoriaPlaceholders)) {
                    $condiciones[] = "t.nombre IN (" . implode(", ", $categoriaPlaceholders) . ")";
                }
            }
            
            // Añadir condiciones a la consulta
            if (!empty($condiciones)) {
                $query .= " WHERE " . implode(" AND ", $condiciones);
            }
            
            // Ordenar los resultados
            $query .= " ORDER BY p.id_producto DESC";
            
            $stmt = $this->db->prepare($query);
            
            // Vincular parámetros
            foreach ($params as $param => $value) {
                $stmt->bindValue($param, $value);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en obtenerProductos: " . $e->getMessage());
            return ['error' => 'Error al obtener productos'];
        }
    }

    /**
     * Obtiene un producto por su ID incluyendo categoría
     * @param int $id ID del producto
     * @return array|null Array asociativo con los datos del producto o null si no se encuentra
     */
    public function obtenerProducto($id) {
        try {
            $query = "SELECT p.*, t.nombre as categoria 
                     FROM productos p 
                     LEFT JOIN tipo_producto t ON p.id_tipo = t.id_tipo 
                     WHERE p.id_producto = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en obtenerProducto: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene la categoría de un producto por su ID
     * @param int $id_tipo ID del tipo de producto
     * @return string|null Nombre de la categoría o null si no se encuentra
     */
    public function obtenerCategoriaPorId($id_tipo) {
        try {
            $query = "SELECT nombre FROM tipo_producto WHERE id_tipo = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$id_tipo]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado ? $resultado['nombre'] : null;
        } catch (PDOException $e) {
            error_log("Error en obtenerCategoriaPorId: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene el ID de un tipo de producto por su nombre
     * @param string $nombreCategoria Nombre de la categoría
     * @return int|null ID del tipo de producto o null si no se encuentra
     */
    public function obtenerIdTipoPorNombre($nombreCategoria) {
        try {
            $query = "SELECT id_tipo FROM tipo_producto WHERE nombre = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$nombreCategoria]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado ? $resultado['id_tipo'] : null;
        } catch (PDOException $e) {
            error_log("Error en obtenerIdTipoPorNombre: " . $e->getMessage());
            return null;
        }
    }

    public function obtenerProductosPorTipo($tipo_id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM producto WHERE tipo_producto_id = ?");
            $stmt->execute([$tipo_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener productos por tipo: " . $e->getMessage());
            return false;
        }
    }

    public function eliminarProducto($id) {
        try {
            // Iniciar transacción
            $this->db->beginTransaction();

            // Obtener información de la imagen antes de eliminar
            $query = "SELECT imagen_url FROM productos WHERE id_producto = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$id]);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$producto) {
                throw new Exception('Producto no encontrado');
            }
            
            // Guardar la ruta de la imagen para eliminarla después
            $imagen_url = $producto['imagen_url'] ?? null;
            $ruta_imagen = null;
            if ($imagen_url && $imagen_url !== 'default.jpg') {
                $ruta_imagen = $this->upload_dir . $imagen_url;
                // Verificar que la imagen existe
                if (!file_exists($ruta_imagen)) {
                    error_log("Advertencia: La imagen {$ruta_imagen} no existe en el sistema de archivos");
                    $ruta_imagen = null;
                }
            }

            // Verificar y eliminar registros relacionados en carrito (usando producto_id)
            try {
                $query = "DELETE FROM carrito WHERE producto_id = ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([$id]);
            } catch (PDOException $e) {
                // Intentar con id_producto si producto_id falla
                $query = "DELETE FROM carrito WHERE id_producto = ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([$id]);
            }

            // Verificar y eliminar registros relacionados en detalle_pedido (usando producto_id)
            try {
                $query = "DELETE FROM detalle_pedido WHERE producto_id = ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([$id]);
            } catch (PDOException $e) {
                // Intentar con id_producto si producto_id falla
                $query = "DELETE FROM detalle_pedido WHERE id_producto = ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([$id]);
            }

            // Eliminar el producto
            $query = "DELETE FROM productos WHERE id_producto = ?";
            $stmt = $this->db->prepare($query);
            $result = $stmt->execute([$id]);
            
            if (!$result) {
                throw new Exception('No se pudo eliminar el producto');
            }

            // Confirmar la transacción
            $this->db->commit();
            
            // Eliminar la imagen después de confirmar la transacción
            $imagen_eliminada = false;
            if ($ruta_imagen) {
                try {
                    if (unlink($ruta_imagen)) {
                        $imagen_eliminada = true;
                        error_log("Imagen eliminada correctamente: {$ruta_imagen}");
                    } else {
                        error_log("No se pudo eliminar la imagen: {$ruta_imagen}");
                    }
                } catch (Exception $e) {
                    error_log("Error al eliminar la imagen {$ruta_imagen}: " . $e->getMessage());
                }
            }

            $mensaje = 'Producto eliminado correctamente';
            if ($ruta_imagen && !$imagen_eliminada) {
                $mensaje .= ', pero no se pudo eliminar la imagen asociada';
            }

            return ['success' => true, 'message' => $mensaje];
        } catch (Exception $e) {
            // Si algo falla, revertir la transacción
            $this->db->rollBack();
            error_log("Error en eliminarProducto: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function actualizarProducto($datos) {
        try {
            // Validar datos básicos
            if (empty($datos['nombre']) || empty($datos['descripcion']) || 
                !isset($datos['precio']) || !isset($datos['stock'])) {
                throw new Exception('Faltan datos requeridos');
            }

            // Preparar la consulta SQL
            $sql = "UPDATE productos SET 
                    nombre = ?, 
                    descripcion = ?, 
                    precio = ?, 
                    stock = ?";
            
            $params = [
                $datos['nombre'],
                $datos['descripcion'],
                $datos['precio'],
                $datos['stock']
            ];

            // Si hay una nueva imagen, añadirla a la actualización
            if (!empty($datos['imagen_url'])) {
                $sql .= ", imagen_url = ?";
                $params[] = $datos['imagen_url'];
            }

            $sql .= " WHERE id_producto = ?";
            $params[] = $datos['id_producto'];

            // Ejecutar la actualización
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute($params);

            if (!$resultado) {
                throw new Exception('Error al actualizar el producto');
            }

            return true;
        } catch (Exception $e) {
            error_log("Error en actualizarProducto: " . $e->getMessage());
            throw $e;
        }
    }
}

// Procesar la solicitud si se llama directamente al controlador
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    $controller = new Producto_Controller();
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'obtenerProductos':
            $controller->obtenerProductosAction();
            break;
        case 'obtenerProducto':
            $id = $_GET['id'] ?? null;
            if ($id) {
                $controller->obtenerProductoAction($id);
            } else {
                echo json_encode(['success' => false, 'message' => 'ID de producto no proporcionado']);
            }
            break;
        case 'subir':
            // Asumiendo que los datos y el archivo vienen por POST
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $precio = $_POST['precio'] ?? 0;
            $stock = $_POST['stock'] ?? 0;
            $id_tipo = $_POST['id_tipo'] ?? null;
            $imagen = $_FILES['imagen'] ?? null;
            $resultado = $controller->subirProducto($nombre, $descripcion, $precio, $stock, $id_tipo, $imagen);
            // Dependiendo de tu flujo, podrías redirigir o mostrar un mensaje JSON
            if (isset($resultado['error'])) {
                $_SESSION['error'] = $resultado['error'];
            } else {
                $_SESSION['success'] = $resultado['success'];
            }
             header('Location: /tfg/rehabfine/app/views/admin/productos.php');
             exit;
        case 'eliminar':
            $id_producto = $_POST['id_producto'] ?? null;
             if ($id_producto) {
                 $resultado = $controller->eliminarProducto($id_producto);
                 if (isset($resultado['error'])) {
                     $_SESSION['error'] = $resultado['error'];
                 } else {
                     $_SESSION['success'] = $resultado['success'];
                 }
             }
             header('Location: /tfg/rehabfine/app/views/admin/productos.php');
             exit;
        case 'actualizar':
            $datos = $_POST;
            $imagen = $_FILES['imagen'] ?? null;
            $resultado = $controller->actualizarProducto($datos, $imagen);
            if (isset($resultado['error'])) {
                $_SESSION['error'] = $resultado['error'];
            } else {
                $_SESSION['success'] = $resultado['success'];
            }
             header('Location: /tfg/rehabfine/app/views/admin/productos.php');
             exit;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}

?>