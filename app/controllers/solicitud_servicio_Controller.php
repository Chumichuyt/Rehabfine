<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

require_once __DIR__ . '/../controllers/carrito_Controller.php';
require_once __DIR__ . '/../models/Conexion.php';

class SolicitudServicioController {
    private $db;
    private $carritoController;

    public function __construct() {
        $this->db = Conexion::getInstance()->conectar();
        $this->carritoController = new CarritoController();
    }

    /**
     * Procesa el formulario de solicitud de servicio
     */
    public function procesarSolicitud() {
        try {
            // Verificar que el usuario está logueado
            if (!isset($_SESSION['usuario_id'])) {
                return [
                    'success' => false,
                    'message' => 'Debes iniciar sesión para solicitar un servicio'
                ];
            }

            // Obtener los datos del formulario
            $id_usuario = $_SESSION['usuario_id'];
            $tipo_servicio = $_POST['tipo_servicio'] ?? '';
            $fecha_preferida = $_POST['fecha_preferida'] ?? '';
            $hora_preferida = $_POST['hora_preferida'] ?? '';
            $motivo_consulta = $_POST['motivo_consulta'] ?? '';

            // Validar datos requeridos
            if (empty($tipo_servicio) || empty($fecha_preferida) || empty($hora_preferida) || empty($motivo_consulta)) {
                return [
                    'success' => false,
                    'message' => 'Todos los campos son obligatorios'
                ];
            }

            // Crear el servicio
            $servicio = [
                'tipo_servicio' => $tipo_servicio,
                'fecha_preferida' => $fecha_preferida,
                'hora_preferida' => $hora_preferida,
                'motivo_consulta' => $motivo_consulta
            ];

            // Agregar el servicio al carrito
            $resultado = $this->carritoController->agregarServicio($servicio);

            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Servicio agregado al carrito correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al agregar el servicio al carrito'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en procesarSolicitud: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al procesar la solicitud: ' . $e->getMessage()
            ];
        }
    }

    private function registrarSesionVirtual($id_usuario, $fecha, $hora) {
        try {
            $db = Conexion::getInstance();
            $conn = $db->getConnection();

            $sql = "INSERT INTO sesiones_virtuales (id_usuario, fecha, hora, estado) 
                    VALUES (?, ?, ?, 'pendiente')";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id_usuario, $fecha, $hora]);

            return true;
        } catch (PDOException $e) {
            error_log("Error al registrar sesión virtual: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Registra los detalles específicos de la solicitud de servicio
     */
    private function registrarSolicitudServicio($pedidoId, $usuarioId, $tipoServicio, $fechaPreferida, $horaPreferida, $motivoConsulta) {
        try {
            // Insertar en la tabla de solicitudes de servicio
            $query = "INSERT INTO solicitudes_servicio 
                     (pedido_id, usuario_id, tipo_servicio, fecha_preferida, hora_preferida, motivo_consulta, estado, fecha_solicitud) 
                     VALUES (?, ?, ?, ?, ?, ?, 'pendiente', NOW())";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$pedidoId, $usuarioId, $tipoServicio, $fechaPreferida, $horaPreferida, $motivoConsulta]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Error al registrar solicitud de servicio: " . $e->getMessage());
            // No lanzamos excepción para no interrumpir el flujo, ya que el pedido ya se creó
            return false;
        }
    }
    
    /**
     * Registra una solicitud de servicio completa después del pago
     * @param array $datos Datos de la solicitud
     * @return array Resultado de la operación
     */
    public function registrarSolicitud($datos) {
        try {
            // Registrar todos los datos recibidos para depuración
            error_log("INICIO registrarSolicitud - Datos recibidos: " . json_encode($datos));
            
            // Verificar que tenemos los datos necesarios
            if (!isset($datos['id_usuario']) || !isset($datos['tipo_servicio']) || !isset($datos['id_pedido'])) {
                error_log("ERROR: Faltan datos obligatorios para registrar la solicitud");
                error_log("id_usuario presente: " . (isset($datos['id_usuario']) ? 'Sí' : 'No'));
                error_log("tipo_servicio presente: " . (isset($datos['tipo_servicio']) ? 'Sí' : 'No'));
                error_log("id_pedido presente: " . (isset($datos['id_pedido']) ? 'Sí' : 'No'));
                return [
                    'success' => false,
                    'message' => 'Faltan datos obligatorios para registrar la solicitud'
                ];
            }
            
            // Extraer datos
            $pedidoId = $datos['id_pedido'];
            $usuarioId = $datos['id_usuario'];
            $tipoServicio = $datos['tipo_servicio'];
            $fechaPreferida = $datos['fecha_preferida'] ?? null;
            $horaPreferida = $datos['hora_preferida'] ?? null;
            $motivoConsulta = $datos['motivo_consulta'] ?? '';
            $estado = $datos['estado'] ?? 'pendiente';
            
            error_log("Datos procesados: pedidoId=$pedidoId, usuarioId=$usuarioId, tipoServicio=$tipoServicio, fecha=$fechaPreferida, hora=$horaPreferida");
            
            // Determinar el fisioterapeuta asignado (podría ser aleatorio o fijo para pruebas)
            $fisioterapeutaId = 1; // ID por defecto para pruebas
            
            // Verificar conexión a la base de datos
            if (!$this->db) {
                error_log("ERROR: No hay conexión a la base de datos");
                $this->db = Conexion::getInstance()->conectar();
                if (!$this->db) {
                    error_log("ERROR FATAL: No se pudo establecer la conexión a la base de datos");
                    return [
                        'success' => false,
                        'message' => 'Error de conexión a la base de datos'
                    ];
                }
            }
            
            // Verificar si la tabla existe
            try {
                $checkQuery = "SHOW TABLES LIKE 'sesiones_virtuales'";
                $checkStmt = $this->db->prepare($checkQuery);
                $checkStmt->execute();
                $tableExists = $checkStmt->rowCount() > 0;
                error_log("Tabla sesiones_virtuales existe: " . ($tableExists ? 'Sí' : 'No'));
                
                if (!$tableExists) {
                    // Crear la tabla si no existe
                    $createQuery = "CREATE TABLE IF NOT EXISTS sesiones_virtuales (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        usuario_id INT NOT NULL,
                        fisioterapeuta_id INT NOT NULL,
                        fecha DATE NOT NULL,
                        hora TIME NOT NULL,
                        tipo_sesion VARCHAR(50) NOT NULL,
                        notas TEXT,
                        estado VARCHAR(20) DEFAULT 'pendiente',
                        fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
                        pedido_id INT,
                        sala_id VARCHAR(100),
                        INDEX (usuario_id),
                        INDEX (fisioterapeuta_id),
                        INDEX (pedido_id)
                    )";
                    $createStmt = $this->db->prepare($createQuery);
                    $createResult = $createStmt->execute();
                    error_log("Resultado de crear tabla: " . ($createResult ? 'Éxito' : 'Error'));
                }
            } catch (PDOException $e) {
                error_log("Error al verificar/crear tabla: " . $e->getMessage());
            }
            
            // Insertar en la tabla de sesiones virtuales
            $query = "INSERT INTO sesiones_virtuales 
                     (usuario_id, fisioterapeuta_id, fecha, hora, tipo_sesion, notas, estado, pedido_id) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            error_log("Query a ejecutar: $query");
            error_log("Parámetros: [$usuarioId, $fisioterapeutaId, $fechaPreferida, $horaPreferida, $tipoServicio, $motivoConsulta, $estado, $pedidoId]");
            
            $stmt = $this->db->prepare($query);
            $result = $stmt->execute([$usuarioId, $fisioterapeutaId, $fechaPreferida, $horaPreferida, $tipoServicio, $motivoConsulta, $estado, $pedidoId]);
            
            if (!$result) {
                error_log("Error al ejecutar la consulta: " . print_r($stmt->errorInfo(), true));
                return [
                    'success' => false,
                    'message' => 'Error al insertar en la base de datos: ' . $stmt->errorInfo()[2]
                ];
            }
            
            $sesionId = $this->db->lastInsertId();
            error_log("Sesión virtual registrada con ID: $sesionId para usuario: $usuarioId, tipo: $tipoServicio");
            
            return [
                'success' => true,
                'message' => 'Sesión virtual registrada correctamente',
                'id_sesion' => $sesionId
            ];
        } catch (PDOException $e) {
            error_log("Error PDO al registrar sesión virtual: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al registrar la sesión virtual: ' . $e->getMessage()
            ];
        } catch (Exception $e) {
            error_log("Error general al registrar sesión virtual: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error general: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene el precio del servicio según el tipo
     */
    private function obtenerPrecioServicio($tipoServicio) {
        $precios = [
            'fisioterapia_virtual' => 45.00,
            'seguimiento_ejercicios' => 35.00,
            'consulta_especializada' => 55.00,
            'valoracion_inicial' => 40.00
        ];

        return isset($precios[$tipoServicio]) ? $precios[$tipoServicio] : 45.00;
    }

    /**
     * Muestra el formulario de solicitud de servicio
     */
    public function mostrarFormulario() {
        include __DIR__ . '/../views/paciente/solicitar_servicio.php';
    }
}

// Procesar la solicitud si se llama directamente al controlador
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    $controller = new SolicitudServicioController();
    $resultado = $controller->procesarSolicitud();
    echo json_encode($resultado);
    exit;
}
?>
