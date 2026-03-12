<?php
require_once __DIR__ . '/Conexion.php';

class Pedido {
    private $db;

    public function __construct() {
        $this->db = Conexion::getInstance()->conectar();
    }

    public function obtenerPorUsuario($usuarioId) {
        try {
            // Consulta mejorada para obtener más información sobre los pedidos
            $query = "SELECT p.*, 
                     COALESCE((SELECT SUM(dp.cantidad * dp.precio_unitario) 
                      FROM detalle_pedido dp 
                      WHERE dp.pedido_id = p.id_pedido), p.total) as total,
                     (SELECT COUNT(*) FROM detalle_pedido dp WHERE dp.pedido_id = p.id_pedido) as num_items
                     FROM pedidos p 
                     WHERE p.usuario_id = ? 
                     ORDER BY p.fecha_pedido DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$usuarioId]);
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Registrar para depuración
            error_log("Pedidos encontrados para usuario $usuarioId: " . count($pedidos));
            if (empty($pedidos)) {
                error_log("No se encontraron pedidos para el usuario $usuarioId");
            }
            
            return $pedidos;
        } catch (PDOException $e) {
            error_log("Error al obtener pedidos del usuario: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerPorId($pedidoId) {
        try {
            $query = "SELECT * FROM pedidos WHERE id_pedido = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$pedidoId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener pedido por ID: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerDetalles($pedidoId) {
        try {
            $query = "SELECT dp.*, p.nombre as nombre_producto 
                     FROM detalle_pedido dp 
                     JOIN productos p ON dp.producto_id = p.id_producto 
                     WHERE dp.pedido_id = ?";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$pedidoId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener detalles del pedido: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene todos los pedidos por estado
     * @param string $estado Estado del pedido (pendiente, pagado, cancelado, etc.)
     * @param int $limite Límite de resultados (opcional)
     * @return array Lista de pedidos con el estado especificado
     */
    public function obtenerPedidosPorEstado($estado, $limite = null) {
        try {
            $query = "SELECT p.*, 
                     COALESCE((SELECT SUM(dp.cantidad * dp.precio_unitario) 
                      FROM detalle_pedido dp 
                      WHERE dp.pedido_id = p.id_pedido), p.total) as total,
                     (SELECT COUNT(*) FROM detalle_pedido dp WHERE dp.pedido_id = p.id_pedido) as num_items
                     FROM pedidos p 
                     WHERE p.estado = ? 
                     ORDER BY p.fecha_pedido DESC";
            
            if ($limite !== null) {
                $query .= " LIMIT ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([$estado, $limite]);
            } else {
                $stmt = $this->db->prepare($query);
                $stmt->execute([$estado]);
            }
            
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Registrar para depuración
            error_log("Pedidos encontrados con estado $estado: " . count($pedidos));
            if (empty($pedidos)) {
                error_log("No se encontraron pedidos con estado $estado");
            }
            
            return $pedidos;
        } catch (PDOException $e) {
            error_log("Error al obtener pedidos por estado: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Actualiza el estado de un pedido
     * @param int $pedidoId ID del pedido
     * @param string $estado Nuevo estado del pedido
     * @return array Resultado de la operación
     */
    public function actualizarEstadoPedido($pedidoId, $estado) {
        try {
            $query = "UPDATE pedidos SET estado = ?, fecha_actualizacion = NOW() WHERE id_pedido = ?";
            $stmt = $this->db->prepare($query);
            $resultado = $stmt->execute([$estado, $pedidoId]);
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Estado del pedido actualizado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'No se pudo actualizar el estado del pedido'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error al actualizar estado del pedido: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al actualizar el estado del pedido: ' . $e->getMessage()
            ];
        }
    }
}
?> 