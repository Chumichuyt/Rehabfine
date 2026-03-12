<?php
require_once __DIR__ . '/../models/pedido_Model.php';

class Pedido_Controller {
    private $pedidoModel;

    public function __construct() {
        $this->pedidoModel = new PedidoModel();
    }

    /**
     * Obtiene todos los pedidos de un usuario específico
     * @param int $usuarioId ID del usuario
     * @return array Lista de pedidos del usuario
     */
    public function obtenerPedidosUsuario($usuarioId) {
        return $this->pedidoModel->obtenerPedidosPorUsuario($usuarioId);
    }

    /**
     * Obtiene un pedido específico por su ID
     * @param int $pedidoId ID del pedido
     * @return array Información del resultado
     */
    public function obtenerPedido($pedidoId) {
        $pedido = $this->pedidoModel->obtenerDetallePedido($pedidoId);
        if ($pedido) {
            return ['success' => true, 'pedido' => $pedido];
        } else {
            return ['success' => false, 'message' => 'No se encontró el pedido solicitado'];
        }
    }

    /**
     * Obtiene los detalles de un pedido específico
     * @param int $pedidoId ID del pedido
     * @return array Detalles del pedido
     */
    public function obtenerDetallePedido($pedidoId) {
        return $this->pedidoModel->obtenerDetallePedido($pedidoId);
    }
    
    /**
     * Obtiene los detalles completos de un pedido (líneas de pedido)
     * @param int $pedidoId ID del pedido
     * @param bool $esCompra Indica si el ID corresponde a una compra en lugar de un pedido
     * @return array Líneas de detalle del pedido o compra
     */
    public function obtenerDetallesPedido($pedidoId, $esCompra = false) {
        if ($esCompra) {
            // Si es una compra, intentar obtener los detalles desde la tabla detalle_compra
            try {
                $db = Conexion::getInstance()->conectar();
                
                // Verificar si existe la tabla detalle_compra
                $checkTableQuery = "SHOW TABLES LIKE 'detalle_compra'";
                $checkTableStmt = $db->prepare($checkTableQuery);
                $checkTableStmt->execute();
                $tablaSingular = $checkTableStmt->fetchColumn();
                
                // Verificar si existe la tabla detalles_compra
                $checkTablePluralQuery = "SHOW TABLES LIKE 'detalles_compra'";
                $checkTablePluralStmt = $db->prepare($checkTablePluralQuery);
                $checkTablePluralStmt->execute();
                $tablaPlural = $checkTablePluralStmt->fetchColumn();
                
                // Determinar qué tabla usar
                $tablaDetalles = $tablaSingular ? 'detalle_compra' : ($tablaPlural ? 'detalles_compra' : 'detalle_compra');
                
                // Consulta para obtener los detalles de la compra
                $query = "SELECT dc.*, p.nombre as nombre_producto, p.imagen_url, p.descripcion 
                          FROM $tablaDetalles dc
                          LEFT JOIN productos p ON dc.id_producto = p.id_producto
                          WHERE dc.id_compra = ?";
                
                $stmt = $db->prepare($query);
                $stmt->execute([$pedidoId]);
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Error al obtener detalles de compra: " . $e->getMessage());
                return [];
            }
        } else {
            // Si es un pedido normal, usar el método del modelo
            return $this->pedidoModel->obtenerLineasPedido($pedidoId);
        }
    }

    /**
     * Obtiene todos los pedidos por estado
     * @param string $estado Estado del pedido (pendiente, pagado, cancelado, etc.)
     * @param int $limite Límite de resultados (opcional)
     * @return array Lista de pedidos con el estado especificado
     */
    public function obtenerPedidosPorEstado($estado, $limite = null) {
        return $this->pedidoModel->obtenerPedidosPorEstado($estado, $limite);
    }

    /**
     * Crea un nuevo pedido
     * @param array $datosPedido Datos del pedido a crear
     * @return array Resultado de la operación
     */
    public function crearPedido($datosPedido) {
        return $this->pedidoModel->crearPedido($datosPedido);
    }

    /**
     * Actualiza el estado de un pedido
     * @param int $pedidoId ID del pedido
     * @param string $estado Nuevo estado
     * @return array Resultado de la operación
     */
    public function actualizarEstadoPedido($pedidoId, $estado) {
        return $this->pedidoModel->actualizarEstado($pedidoId, $estado);
    }
    
    /**
     * Obtiene estadísticas de pedidos
     * @return array Estadísticas de pedidos
     */
    public function obtenerEstadisticasPedidos() {
        return $this->pedidoModel->obtenerEstadisticasPedidos();
    }
    
    /**
     * Obtiene el ID del usuario que realizó un pedido
     * @param int $pedidoId ID del pedido
     * @return int|false ID del usuario o false si no se encuentra
     */
    public function obtenerUsuarioPorPedido($pedidoId) {
        try {
            $db = Conexion::getInstance()->conectar();
            $query = "SELECT id_usuario FROM pedidos WHERE id_pedido = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$pedidoId]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error al obtener usuario por pedido: " . $e->getMessage());
            return false;
        }
    }
} 