<?php
// Asegurarnos de que no hay salida antes de los headers
if (ob_get_length()) ob_clean();

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// Manejar la petición OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();

require_once __DIR__ . '/../models/Conexion.php';
require_once __DIR__ . '/../models/Cita.php';

class SolicitudController {
    private $db;
    private $citaModel;

    public function __construct() {
        $this->db = Conexion::getInstance()->conectar();
        $this->citaModel = new Cita();
    }

    /**
     * Procesa la creación de una cita
     */
    public function crearSolicitud() {
        try {
            // Recibir datos JSON del POST
            $json = file_get_contents('php://input');
            error_log("JSON recibido: " . $json);
            
            $data = json_decode($json, true);
            error_log("Datos decodificados: " . print_r($data, true));

            if (!$data) {
                error_log("Error: Datos JSON inválidos o vacíos");
                return [
                    'success' => false,
                    'message' => 'Datos inválidos o formato incorrecto'
                ];
            }

            // Verificar que el usuario está logueado
            if (!isset($_SESSION['usuario_id'])) {
                error_log("Error: Usuario no logueado");
                return [
                    'success' => false,
                    'message' => 'Debes iniciar sesión para solicitar una cita'
                ];
            }

            // Extraer los datos del formulario
            $usuario_id = $_SESSION['usuario_id'];
            $tipo_sesion = $data['tipo_solicitud'] ?? '';
            $nombre = $data['nombre'] ?? '';
            $apellidos = $data['apellidos'] ?? '';
            $email = $data['email'] ?? '';
            $telefono = $data['telefono'] ?? '';
            $fecha = date('Y-m-d'); // Fecha actual
            $hora = date('H:i:s'); // Hora actual
            $notas = $data['motivo_consulta'] ?? '';

            error_log("Datos procesados - Usuario: $usuario_id, Tipo: $tipo_sesion, Nombre: $nombre, Email: $email");

            // Validar datos requeridos
            if (empty($tipo_sesion) || empty($nombre) || empty($apellidos) || empty($email) || empty($telefono)) {
                error_log("Error: Campos requeridos vacíos");
                return [
                    'success' => false,
                    'message' => 'Todos los campos son obligatorios'
                ];
            }

            // Crear la cita
            $cita_id = $this->citaModel->crearCita(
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

            if (!$cita_id) {
                error_log("Error: No se pudo crear la cita");
                return [
                    'success' => false,
                    'message' => 'Error al crear la cita. Por favor, inténtalo de nuevo.'
                ];
            }

            error_log("Cita creada exitosamente con ID: $cita_id");

            return [
                'success' => true,
                'message' => 'Cita registrada correctamente. Nos pondremos en contacto contigo pronto.',
                'id_cita' => $cita_id
            ];

        } catch (PDOException $e) {
            error_log("Error PDO al crear cita: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al registrar la cita: ' . $e->getMessage()
            ];
        } catch (Exception $e) {
            error_log("Error general al crear cita: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error general: ' . $e->getMessage()
            ];
        }
    }
}

// Procesar la solicitud si se llama directamente al controlador
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    // Verificar la acción solicitada
    $action = $_GET['action'] ?? '';
    
    $controller = new SolicitudController();
    
    $resultado = [];
    if ($action == 'crearSolicitud') {
        $resultado = $controller->crearSolicitud();
    } else {
        $resultado = [
            'success' => false,
            'message' => 'Acción no reconocida'
        ];
    }
    
    echo json_encode($resultado);
    exit;
}
?>
