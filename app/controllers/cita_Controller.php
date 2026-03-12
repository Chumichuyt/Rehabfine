<?php
require_once __DIR__ . '/../models/Cita.php';
require_once __DIR__ . '/../models/Conexion.php';

class Cita_Controller {
    private $citaModel;
    private $db;

    public function __construct() {
        $this->citaModel = new Cita();
        $conexion = Conexion::getInstance();
        $this->db = $conexion->conectar();
        
        // Verificar si la conexión se estableció correctamente
        if (!$this->db) {
            error_log("Error: No se pudo establecer la conexión a la base de datos");
        }
    }

    public function crearCita($usuario_id, $fecha, $hora, $tipo_sesion, $notas = null, $nombre = null, $apellidos = null, $email = null, $telefono = null) {
        try {
            // Validar datos básicos
            if (!$usuario_id || !$fecha || !$hora || !$tipo_sesion) {
                return ['success' => false, 'message' => 'Datos incompletos para crear la cita'];
            }
            
            // Validar que tengamos al menos los datos personales básicos
            if (!$nombre || !$email) {
                return ['success' => false, 'message' => 'Datos personales incompletos (nombre, email)'];
            }
            
            // Si el teléfono está vacío, asignar un valor predeterminado
            if (empty($telefono)) {
                $telefono = '000000000'; // Número predeterminado
                error_log("Cita_Controller: Teléfono vacío, usando valor predeterminado");
            }

            // Iniciar transacción
            $this->db->beginTransaction();

            // Crear la cita con los datos personales
            $cita_id = $this->citaModel->crearCita(
                $usuario_id, 
                $fecha, 
                $hora, 
                $tipo_sesion, 
                $notas,
                $nombre,
                $apellidos ?? $nombre, // Si no hay apellidos, usamos el nombre
                $email,
                $telefono
            );
            
            if (!$cita_id) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Error al crear la cita en la base de datos'];
            }

            // Precio fijo para las citas
            $precio = 50.00;

            // Verificar si la cita ya está en el carrito
            $checkQuery = "SELECT id FROM carrito WHERE usuario_id = ? AND cita_id = ? AND tipo = 'cita'";
            $checkStmt = $this->db->prepare($checkQuery);
            $checkStmt->execute([$usuario_id, $cita_id]);
            
            if ($checkStmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Esta cita ya está en tu carrito'];
            }

            // Añadir la cita al carrito
            $query = "INSERT INTO carrito (usuario_id, cita_id, cantidad, precio, tipo) 
                     VALUES (?, ?, 1, ?, 'cita')";
            
            $stmt = $this->db->prepare($query);
            
            if (!$stmt->execute([$usuario_id, $cita_id, $precio])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Error al añadir la cita al carrito'];
            }

            // Confirmar la transacción
            $this->db->commit();
            
            return [
                'success' => true, 
                'message' => 'Cita creada y añadida al carrito correctamente',
                'cita_id' => $cita_id
            ];

        } catch (PDOException $e) {
            if ($this->db) {
                $this->db->rollBack();
            }
            error_log("Error al crear cita: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar la solicitud: ' . $e->getMessage()];
        }
    }

    public function obtenerCitasUsuario($usuario_id) {
        return $this->citaModel->obtenerCitasPorUsuario($usuario_id);
    }

    /**
     * Obtiene las citas asignadas a un fisioterapeuta específico
     * @param int $fisioterapeuta_id ID del fisioterapeuta
     * @return array Citas del fisioterapeuta formateadas para FullCalendar
     */
    public function obtenerCitasFisioterapeuta($fisioterapeuta_id) {
        return $this->citaModel->obtenerCitasPorFisioterapeuta($fisioterapeuta_id);
    }

    public function actualizarEstadoCita($cita_id, $estado) {
        if (empty($cita_id) || empty($estado)) {
            return ['success' => false, 'message' => 'Datos incompletos'];
        }

        if ($this->citaModel->actualizarEstado($cita_id, $estado)) {
            return ['success' => true, 'message' => 'Estado de la cita actualizado correctamente'];
        }

        return ['success' => false, 'message' => 'Error al actualizar el estado de la cita'];
    }
    
    public function eliminarCita($cita_id) {
        if (empty($cita_id)) {
            return ['success' => false, 'message' => 'ID de cita no proporcionado'];
        }
        
        if ($this->citaModel->eliminarCita($cita_id)) {
            return ['success' => true, 'message' => 'Cita eliminada correctamente'];
        }
        
        return ['success' => false, 'message' => 'Error al eliminar la cita'];
    }
}

// Procesar la solicitud si se llama directamente al controlador
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    $controller = new Cita_Controller();
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'crearCita':
            // Asegurarse de que es una solicitud POST
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                // Obtener datos del JSON
                $json = file_get_contents('php://input');
                $data = json_decode($json, true);

                if (!$data) {
                    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
                    exit;
                }

                // Validar datos requeridos
                $required_fields = ['nombre', 'email', 'telefono', 'tipo_sesion', 'fecha', 'hora'];
                foreach ($required_fields as $field) {
                    if (empty($data[$field])) {
                        echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
                        exit;
                    }
                }

                // Obtener el ID del usuario desde la sesión
                session_start();
                if (!isset($_SESSION['usuario_id'])) {
                    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
                    exit;
                }

                $usuario_id = $_SESSION['usuario_id'];
                $fecha = $data['fecha'];
                $hora = $data['hora'];
                $tipo_sesion = $data['tipo_sesion'];
                $notas = $data['notas'] ?? null;
                $nombre = $data['nombre'] ?? null;
                $apellidos = $data['apellidos'] ?? $data['nombre'];
                $email = $data['email'] ?? null;
                $telefono = $data['telefono'] ?? null;

                // Crear la cita con todos los datos personales
                $resultado = $controller->crearCita(
                    $usuario_id, 
                    $fecha, 
                    $hora, 
                    $tipo_sesion, 
                    $notas,
                    $nombre,
                    $apellidos,
                    $email,
                    $telefono
                );

                // Devolver respuesta
                header('Content-Type: application/json');
                echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
                exit;
            } else {
                echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            }
            break;

        case 'actualizarEstado':
             if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                 $datos = json_decode(file_get_contents('php://input'), true);
                 $cita_id = $datos['cita_id'] ?? null;
                 $estado = $datos['estado'] ?? null;

                 if ($cita_id && $estado) {
                     $resultado = $controller->actualizarEstadoCita($cita_id, $estado);
                 } else {
                     $resultado = ['success' => false, 'message' => 'Datos incompletos para actualizar el estado.'];
                 }
             } else {
                  $resultado = ['success' => false, 'message' => 'Método no permitido para actualizar estado.'];
             }
             break;

        case 'eliminarCita':
             if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                 $datos = json_decode(file_get_contents('php://input'), true);
                 $cita_id = $datos['cita_id'] ?? null;

                 if ($cita_id) {
                     $resultado = $controller->eliminarCita($cita_id);
                 } else {
                     $resultado = ['success' => false, 'message' => 'ID de cita no proporcionado para eliminar.'];
                 }
             } else {
                  $resultado = ['success' => false, 'message' => 'Método no permitido para eliminar cita.'];
             }
             break;

        // Puedes añadir otros casos para otras acciones si es necesario

        default:
            // Si la acción no es reconocida, se mantiene el resultado por defecto
            break;
    }

    // Asegurarse de que la respuesta es JSON
    if (isset($resultado)) {
        header('Content-Type: application/json');
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida']);
        exit;
    }
}