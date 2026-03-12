<?php
require_once __DIR__ . '/Conexion.php';

class TipoProducto {
    private $db;

    public function __construct() {
        $this->db = Conexion::getInstance()->conectar();
    }

    public function obtenerTodos() {
        try {
            $query = "SELECT * FROM tipo_producto ORDER BY nombre ASC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en obtenerTodos de TipoProducto: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerPorId($id) {
        try {
            $query = "SELECT * FROM tipo_producto WHERE id_tipo = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en obtenerPorId de TipoProducto: " . $e->getMessage());
            return null;
        }
    }

    public function crear($nombre, $descripcion = null) {
        try {
            $query = "INSERT INTO tipo_producto (nombre, descripcion) VALUES (:nombre, :descripcion)";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':descripcion', $descripcion);
            $stmt->execute();
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error en crear TipoProducto: " . $e->getMessage());
            throw new Exception("Error al crear el tipo de producto");
        }
    }
}