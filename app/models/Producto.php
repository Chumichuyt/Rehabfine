<?php
require_once __DIR__ . '/../../config/config.php';

class Producto {
    private $db;

    public function __construct() {
        $this->db = conectarDB();
    }

    public function obtenerTodos() {
        try {
            $query = "SELECT p.*, t.nombre as categoria 
                     FROM productos p 
                     LEFT JOIN tipo_producto t ON p.id_tipo = t.id_tipo 
                     ORDER BY p.id_producto DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en obtenerTodos: " . $e->getMessage());
            throw new Exception("Error al obtener los productos");
        }
    }

    public function obtenerPorId($id) {
        try {
            $query = "SELECT p.*, t.nombre as categoria 
                     FROM productos p 
                     LEFT JOIN tipo_producto t ON p.id_tipo = t.id_tipo 
                     WHERE p.id_producto = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Registrar el resultado para depuración
            error_log("Producto obtenido para ID $id: " . print_r($producto, true));
            
            return $producto;
        } catch (PDOException $e) {
            error_log("Error en obtenerPorId: " . $e->getMessage());
            throw new Exception("Error al obtener el producto");
        }
    }

    public function crear($datos) {
        try {
            $query = "INSERT INTO productos (nombre, descripcion, precio, stock, id_tipo, imagen_url) 
                     VALUES (:nombre, :descripcion, :precio, :stock, :id_tipo, :imagen_url)";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':nombre', $datos['nombre']);
            $stmt->bindParam(':descripcion', $datos['descripcion']);
            $stmt->bindParam(':precio', $datos['precio']);
            $stmt->bindParam(':stock', $datos['stock']);
            $stmt->bindParam(':id_tipo', $datos['id_tipo']);
            $stmt->bindParam(':imagen_url', $datos['imagen_url']);
            $stmt->execute();
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error en crear: " . $e->getMessage());
            throw new Exception("Error al crear el producto");
        }
    }

    public function actualizar($datos) {
        try {
            $query = "UPDATE productos 
                     SET nombre = :nombre, 
                         descripcion = :descripcion, 
                         precio = :precio, 
                         stock = :stock,
                         id_tipo = :id_tipo";
            
            if (isset($datos['imagen_url'])) {
                $query .= ", imagen_url = :imagen_url";
            }
            
            $query .= " WHERE id_producto = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':nombre', $datos['nombre']);
            $stmt->bindParam(':descripcion', $datos['descripcion']);
            $stmt->bindParam(':precio', $datos['precio']);
            $stmt->bindParam(':stock', $datos['stock']);
            $stmt->bindParam(':id_tipo', $datos['id_tipo']);
            $stmt->bindParam(':id', $datos['id_producto']);
            
            if (isset($datos['imagen_url'])) {
                $stmt->bindParam(':imagen_url', $datos['imagen_url']);
            }
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error en actualizar: " . $e->getMessage());
            throw new Exception("Error al actualizar el producto");
        }
    }

    public function eliminar($id) {
        try {
            // Primero verificar si el producto existe
            $checkQuery = "SELECT id_producto FROM productos WHERE id_producto = :id";
            $checkStmt = $this->db->prepare($checkQuery);
            $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() === 0) {
                return false; // El producto no existe
            }
            
            // Intentar eliminar el producto
            $query = "DELETE FROM productos WHERE id_producto = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $result = $stmt->execute();
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                error_log("Error en eliminar (SQL): " . implode(", ", $errorInfo));
                throw new Exception("Error SQL al eliminar el producto: " . $errorInfo[2]);
            }
            
            return $result;
        } catch (PDOException $e) {
            error_log("Error en eliminar: " . $e->getMessage());
            
            // Verificar si es un error de clave foránea
            if (strpos($e->getMessage(), 'foreign key constraint fails') !== false) {
                throw new Exception("No se puede eliminar el producto porque está siendo utilizado en pedidos o carritos");
            }
            
            throw new Exception("Error al eliminar el producto: " . $e->getMessage());
        }
    }
} 