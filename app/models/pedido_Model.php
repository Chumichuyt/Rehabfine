<?php
require_once dirname(__FILE__) . '/Conexion.php';

class PedidoModel {
    private $db;

    public function __construct() {
        $this->db = Conexion::getInstance()->conectar();
    }

    /**
     * Obtiene todos los pedidos de un usuario específico
     * @param int $usuarioId ID del usuario
     * @return array Lista de pedidos del usuario
     */
    public function obtenerPedidosPorUsuario($usuarioId) {
        try {
            $query = "SELECT p.*, 
                     GROUP_CONCAT(
                         CONCAT(dp.cantidad, '|', dp.precio_unitario, '|', pr.nombre)
                         SEPARATOR '||'
                     ) as detalles_productos
                     FROM pedidos p
                     LEFT JOIN detalle_pedido dp ON p.id_pedido = dp.pedido_id
                     LEFT JOIN productos pr ON dp.producto_id = pr.id_producto
                     WHERE p.usuario_id = ?
                     GROUP BY p.id_pedido
                     ORDER BY p.fecha_pedido DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$usuarioId]);
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Procesar los detalles de los productos
            foreach ($pedidos as &$pedido) {
                $detalles = [];
                if (!empty($pedido['detalles_productos'])) {
                    $productos = explode('||', $pedido['detalles_productos']);
                    foreach ($productos as $producto) {
                        if (empty($producto)) continue;
                        
                        $partes = explode('|', $producto);
                        if (count($partes) >= 3) {
                            $cantidad = $partes[0];
                            $precio = $partes[1];
                            $nombre = $partes[2];
                            
                            $detalles[] = [
                                'cantidad' => $cantidad,
                                'precio_unitario' => $precio,
                                'nombre_producto' => $nombre
                            ];
                        }
                    }
                }
                $pedido['detalles'] = $detalles;
                unset($pedido['detalles_productos']);
            }

            return $pedidos;
        } catch (PDOException $e) {
            error_log("Error al obtener pedidos: " . $e->getMessage());
            return [];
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
            $query = "SELECT p.*, u.nombre, u.apellidos, u.email, u.telefono 
                     FROM pedidos p
                     JOIN usuarios u ON p.usuario_id = u.id_usuario
                     WHERE p.estado = ?
                     ORDER BY p.fecha_pedido DESC";
            
            if ($limite !== null && is_numeric($limite)) {
                $query .= " LIMIT " . intval($limite);
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$estado]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener pedidos por estado: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerDetallePedido($pedidoId) {
        try {
            // Primero obtenemos la información básica del pedido
            $queryPedido = "SELECT p.*, u.nombre as nombre_usuario, u.email, u.telefono
                     FROM pedidos p
                     JOIN usuarios u ON p.id_usuario = u.id_usuario
                     WHERE p.id_pedido = ?";
            
            $stmtPedido = $this->db->prepare($queryPedido);
            $stmtPedido->execute([$pedidoId]);
            $pedido = $stmtPedido->fetch(PDO::FETCH_ASSOC);

            if (!$pedido) {
                return false;
            }
            
            // Renombrar id_usuario a usuario_id para mantener consistencia
            $pedido['usuario_id'] = $pedido['id_usuario'];
            
            // Obtenemos los productos del pedido
            $queryProductos = "SELECT dp.cantidad, dp.precio_unitario, pr.nombre as nombre_producto, pr.imagen_url as imagen
                         FROM detalle_pedido dp
                         LEFT JOIN productos pr ON dp.id_producto = pr.id_producto
                         WHERE dp.id_pedido = ? AND dp.id_producto IS NOT NULL";
            
            $stmtProductos = $this->db->prepare($queryProductos);
            $stmtProductos->execute([$pedidoId]);
            $productos = $stmtProductos->fetchAll(PDO::FETCH_ASSOC);
            
            // Obtenemos las consultas del pedido
            $queryConsultas = "SELECT dp.cantidad, dp.precio_unitario, c.tipo as nombre_producto, 'consulta.jpg' as imagen, 
                               'consulta' as tipo_item
                         FROM detalle_pedido dp
                         LEFT JOIN consultas c ON dp.id_consulta = c.id_consulta
                         WHERE dp.id_pedido = ? AND dp.id_consulta IS NOT NULL";
            
            $stmtConsultas = $this->db->prepare($queryConsultas);
            $stmtConsultas->execute([$pedidoId]);
            $consultas = $stmtConsultas->fetchAll(PDO::FETCH_ASSOC);
            
            // Combinamos productos y consultas en un solo array de detalles
            $detalles = array_merge($productos, $consultas);
            
            // Si no hay detalles, creamos un array vacío
            if (empty($detalles)) {
                $detalles = [];
            }
            
            // Añadimos los detalles al pedido
            $pedido['detalles'] = $detalles;

            return $pedido;
        } catch (PDOException $e) {
            error_log("Error al obtener detalle del pedido: " . $e->getMessage());
            return false;
        }
    }

    public function crearPedido($datosPedido) {
        try {
            $this->db->beginTransaction();

            // Insertar el pedido
            $query = "INSERT INTO pedidos (id_usuario, total, estado, fecha_pedido) 
                     VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                $datosPedido['usuario_id'], 
                $datosPedido['total'], 
                $datosPedido['estado'], 
                $datosPedido['fecha']
            ]);
            $pedidoId = $this->db->lastInsertId();

            // Insertar los detalles del pedido
            $query = "INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario) 
                     VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($query);

            foreach ($datosPedido['items'] as $item) {
                $stmt->execute([
                    $pedidoId,
                    $item['id_producto'],
                    $item['cantidad'],
                    $item['precio']
                ]);
            }

            $this->db->commit();
            return [
                'success' => true,
                'pedido_id' => $pedidoId,
                'mensaje' => 'Pedido creado correctamente'
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log("Error al crear pedido: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Error al crear el pedido: ' . $e->getMessage()
            ];
        }
    }

    public function actualizarEstado($pedidoId, $estado) {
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
                'message' => 'Error al actualizar el estado: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtiene las líneas de detalle de un pedido
     * @param int $pedidoId ID del pedido
     * @return array Líneas de detalle del pedido
     */
    public function obtenerLineasPedido($pedidoId) {
        try {
            $lineas = [];
            
            // Intentamos primero obtener productos
            $query = "SELECT dp.*, p.nombre as nombre_producto, p.imagen_url 
                     FROM detalle_pedido dp
                     LEFT JOIN productos p ON dp.producto_id = p.id_producto
                     WHERE dp.pedido_id = ?";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$pedidoId]);
            $lineasProductos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($lineasProductos)) {
                error_log("Se encontraron " . count($lineasProductos) . " productos para el pedido ID: $pedidoId");
                $lineas = $lineasProductos;
            } else {
                error_log("No se encontraron productos para el pedido ID: $pedidoId");
            }
            
            // Intentamos obtener citas asociadas al pedido
            $query = "SELECT c.id as id_cita, c.fecha, c.hora, c.tipo_sesion, c.notas,
                      'Consulta de Fisioterapia' as nombre_servicio,
                      f.nombre as nombre_fisioterapeuta,
                      f.apellidos as apellidos_fisioterapeuta,
                      1 as cantidad, IFNULL(c.precio, 50.00) as precio_unitario,
                      c.id as id_detalle, 0 as id_producto,
                      IFNULL(c.precio, 50.00) as subtotal, 1 as es_cita
                      FROM citas c
                      LEFT JOIN usuarios f ON c.fisioterapeuta_id = f.id_usuario
                      WHERE c.pedido_id = ?";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$pedidoId]);
            $lineasCitas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($lineasCitas)) {
                error_log("Se encontraron " . count($lineasCitas) . " citas para el pedido ID: $pedidoId");
                
                // Formatear fechas y horas para mejor visualización
                foreach ($lineasCitas as &$cita) {
                    $cita['fecha_formateada'] = date('d/m/Y', strtotime($cita['fecha']));
                    $cita['hora_formateada'] = date('H:i', strtotime($cita['hora']));
                    $cita['nombre_producto'] = $cita['nombre_servicio'] . ' - ' . $cita['fecha_formateada'] . ' ' . $cita['hora_formateada'];
                }
                
                // Combinar productos y citas
                $lineas = array_merge($lineas, $lineasCitas);
            } else {
                error_log("No se encontraron citas para el pedido ID: $pedidoId");
            }
            
            return $lineas;
        } catch (PDOException $e) {
            error_log("Error al obtener líneas del pedido: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene estadísticas de pedidos para el dashboard de administración
     * @return array Estadísticas de pedidos
     */
    public function obtenerEstadisticasPedidos() {
        try {
            $estadisticas = [];
            
            // Total de pedidos por estado
            $query = "SELECT estado, COUNT(*) as total FROM pedidos GROUP BY estado";
            $stmt = $this->db->query($query);
            $estadisticas['por_estado'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Total de ventas por mes (últimos 6 meses)
            $query = "SELECT DATE_FORMAT(fecha_pedido, '%Y-%m') as mes, 
                      SUM(total) as total_ventas, COUNT(*) as num_pedidos 
                      FROM pedidos 
                      WHERE estado = 'pagado' 
                      AND fecha_pedido >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
                      GROUP BY mes 
                      ORDER BY mes DESC";
            $stmt = $this->db->query($query);
            $estadisticas['ventas_por_mes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Pedidos recientes (últimos 5)
            $query = "SELECT p.id_pedido, p.fecha_pedido, p.total, p.estado, 
                      u.nombre, u.apellidos 
                      FROM pedidos p 
                      JOIN usuarios u ON p.usuario_id = u.id_usuario 
                      ORDER BY p.fecha_pedido DESC LIMIT 5";
            $stmt = $this->db->query($query);
            $estadisticas['recientes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $estadisticas;
        } catch (PDOException $e) {
            error_log("Error al obtener estadísticas de pedidos: " . $e->getMessage());
            return [];
        }
    }
}