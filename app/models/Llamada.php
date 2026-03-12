<?php
require_once dirname(dirname(__FILE__)) . '/models/Conexion.php';

class Llamada {
    private $db;

    public function __construct() {
        $this->db = Conexion::getInstance()->conectar();
    }

    /**
     * Crea una nueva llamada
     */
    public function crearLlamada($datos) {
        try {
            // Verificar que los datos necesarios estén presentes
            if (!isset($datos['fisioterapeuta_id']) || !isset($datos['cliente_id']) || 
                !isset($datos['enlace'])) {
                return [
                    'success' => false,
                    'message' => 'Faltan datos requeridos para crear la llamada',
                    'error_details' => 'Campos requeridos: fisioterapeuta_id, cliente_id, enlace'
                ];
            }
            
            // Usar el enlace proporcionado como url_sala
            $datos['url_sala'] = $datos['enlace'];
            
            // Usar el título como notas si está presente, o un valor por defecto
            if (isset($datos['titulo'])) {
                $datos['notas'] = $datos['titulo'];
                if (isset($datos['descripcion']) && !empty($datos['descripcion'])) {
                    $datos['notas'] .= " - " . $datos['descripcion'];
                }
            } else {
                $datos['notas'] = isset($datos['descripcion']) ? $datos['descripcion'] : 'Videollamada';
            }
            
            // Asegurarse de que se guarde también el enlace original
            if (!isset($datos['enlace']) && isset($datos['url_sala'])) {
                $datos['enlace'] = $datos['url_sala'];
            }
            
            // Verificar que el cliente exista
            $queryCliente = "SELECT COUNT(*) FROM usuarios WHERE id_usuario = :cliente_id AND tipo_usuario = 'cliente'";
            $stmtCliente = $this->db->prepare($queryCliente);
            $stmtCliente->bindParam(':cliente_id', $datos['cliente_id'], PDO::PARAM_INT);
            $stmtCliente->execute();
            
            if ($stmtCliente->fetchColumn() == 0) {
                return [
                    'success' => false,
                    'message' => 'El cliente seleccionado no existe o no es válido',
                    'error_details' => 'ID de cliente: ' . $datos['cliente_id']
                ];
            }
            
            $query = "INSERT INTO llamadas (
                fisioterapeuta_id, 
                cliente_id, 
                url_sala, 
                notas,
                fecha_hora,
                estado
            ) VALUES (
                :fisioterapeuta_id, 
                :cliente_id, 
                :url_sala, 
                :notas,
                NOW(),
                :estado
            )";
            
            $stmt = $this->db->prepare($query);
            
            $stmt->bindParam(':fisioterapeuta_id', $datos['fisioterapeuta_id'], PDO::PARAM_INT);
            $stmt->bindParam(':cliente_id', $datos['cliente_id'], PDO::PARAM_INT);
            $stmt->bindParam(':url_sala', $datos['url_sala'], PDO::PARAM_STR);
            $stmt->bindParam(':notas', $datos['notas'], PDO::PARAM_STR);
            
            // Establecer un estado predeterminado si no se proporciona
            if (!isset($datos['estado'])) {
                $datos['estado'] = 'pendiente';
            }
            $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_STR);
            
            $resultado = $stmt->execute();
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Videollamada creada con éxito',
                    'id' => $this->db->lastInsertId()
                ];
            } else {
                $errorInfo = $stmt->errorInfo();
                return [
                    'success' => false,
                    'message' => 'Error al crear la videollamada',
                    'error_details' => 'Error SQL: ' . $errorInfo[2]
                ];
            }
        } catch (PDOException $e) {
            error_log("Error al crear llamada: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al crear la videollamada',
                'error_details' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene todas las llamadas de un fisioterapeuta
     */
    public function obtenerLlamadasPorFisioterapeuta($fisioterapeuta_id) {
        try {
            $query = "SELECT l.*, 
                        u.nombre as cliente_nombre,
                        DATE_FORMAT(l.fecha_hora, '%d/%m/%Y %H:%i') as fecha_formateada
                      FROM llamadas l
                      LEFT JOIN usuarios u ON l.cliente_id = u.id_usuario
                      WHERE l.fisioterapeuta_id = :fisioterapeuta_id
                      ORDER BY l.fecha_hora DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':fisioterapeuta_id', $fisioterapeuta_id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener llamadas por fisioterapeuta: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene todas las llamadas de un cliente
     */
    public function obtenerLlamadasPorCliente($cliente_id) {
        try {
            $query = "SELECT l.*, 
                        u.nombre as fisioterapeuta_nombre,
                        DATE_FORMAT(l.fecha_hora, '%d/%m/%Y %H:%i') as fecha_formateada
                      FROM llamadas l
                      LEFT JOIN usuarios u ON l.fisioterapeuta_id = u.id_usuario
                      WHERE l.cliente_id = :cliente_id
                      ORDER BY l.fecha_hora DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':cliente_id', $cliente_id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener llamadas por cliente: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene una llamada por su ID
     */
    public function obtenerLlamadaPorId($id) {
        try {
            $query = "SELECT l.*, 
                        uf.nombre as fisioterapeuta_nombre,
                        uc.nombre as cliente_nombre,
                        DATE_FORMAT(l.fecha_hora, '%d/%m/%Y %H:%i') as fecha_formateada
                      FROM llamadas l
                      LEFT JOIN usuarios uf ON l.fisioterapeuta_id = uf.id_usuario
                      LEFT JOIN usuarios uc ON l.cliente_id = uc.id_usuario
                      WHERE l.id_llamada = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener llamada por ID: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Actualiza el estado de una llamada
     */
    public function actualizarEstadoLlamada($id, $estado) {
        try {
            $query = "UPDATE llamadas SET estado = :estado WHERE id_llamada = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);
            
            $resultado = $stmt->execute();
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Estado de llamada actualizado con éxito'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al actualizar el estado de la llamada'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error al actualizar estado de llamada: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al actualizar el estado de la llamada: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Elimina una llamada
     */
    public function eliminarLlamada($id) {
        try {
            $query = "DELETE FROM llamadas WHERE id_llamada = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            $resultado = $stmt->execute();
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Llamada eliminada con éxito'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al eliminar la llamada'
                ];
            }
        } catch (PDOException $e) {
            error_log("Error al eliminar llamada: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al eliminar la llamada: ' . $e->getMessage()
            ];
        }
    }
}
?>
