<?php
class Tienda_Controller {
    private $db;

    public function __construct() {
        require_once __DIR__ . '/../models/Conexion.php';
        $this->db = (new Conexion())->conectar();
    }

    public function subirProducto($nombre, $precio, $descripcion, $imagen) {
        try {
            // Validar datos
            if (empty($nombre) || empty($precio) || !is_numeric($precio)) {
                return ['error' => 'Datos del producto inválidos'];
            }

            // Procesar la imagen
            $nombreImagen = $this->procesarImagen($imagen);
            if (isset($nombreImagen['error'])) {
                return $nombreImagen;
            }

            // Insertar en la base de datos
            $query = "INSERT INTO productos (nombre, precio, descripcion, imagen) VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($query);
            $resultado = $stmt->execute([$nombre, $precio, $descripcion, $nombreImagen]);

            if ($resultado) {
                return ['success' => 'Producto agregado correctamente'];
            } else {
                return ['error' => 'Error al guardar el producto'];
            }
        } catch (PDOException $e) {
            return ['error' => 'Error en la base de datos: ' . $e->getMessage()];
        }
    }

    private function procesarImagen($imagen) {
        // Validar que sea una imagen
        $tiposPermitidos = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($imagen['type'], $tiposPermitidos)) {
            return ['error' => 'Tipo de archivo no permitido'];
        }

        // Validar tamaño (máximo 5MB)
        if ($imagen['size'] > 5 * 1024 * 1024) {
            return ['error' => 'La imagen es demasiado grande'];
        }

        // Generar nombre único
        $extension = pathinfo($imagen['name'], PATHINFO_EXTENSION);
        $nombreArchivo = uniqid() . '.' . $extension;
        $rutaDestino = 'public/uploads/' . $nombreArchivo;

        // Mover archivo
        if (move_uploaded_file($imagen['tmp_name'], $rutaDestino)) {
            return $nombreArchivo;
        } else {
            return ['error' => 'Error al subir la imagen'];
        }
    }

    public function obtenerProductos() {
        try {
            $query = "SELECT * FROM productos ORDER BY id DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return ['error' => 'Error al obtener productos'];
        }
    }
}