<?php
require_once __DIR__ . '/../models/Conexion.php';
require_once __DIR__ . '/../models/Usuario.php';

class Registro_Controller {
    private $db;

    public function __construct() {
        $this->db = Conexion::getInstance();
    }

    public function registrarUsuario($nombre, $email, $telefono, $password) {
        try {
            // Depuración
            error_log("\n=== INICIO DE REGISTRO ===");
            error_log("Registro_Controller: Iniciando registro para usuario:");
            error_log("- Nombre: $nombre");
            error_log("- Email: $email");
            error_log("- Teléfono: $telefono");
            
            // Verificar la conexión
            error_log("Conectando a la base de datos...");
            $conn = $this->db->conectar();
            if (!$conn) {
                error_log("ERROR: No se pudo conectar a la base de datos");
                $error = $this->db->errorInfo();
                error_log("Error de conexión a la base de datos: " . print_r($error, true));
                return ['error' => 'Error de conexión a la base de datos. Por favor, intente más tarde.'];
            }

            // Verificar si el email ya existe
            $stmt = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ?");
            if (!$stmt) {
                $error = $conn->errorInfo();
                error_log("Error al preparar la consulta de verificación de email: " . print_r($error, true));
                return ['error' => 'Error al verificar el correo electrónico.'];
            }
            
            if (!$stmt->execute([$email])) {
                $error = $stmt->errorInfo();
                error_log("Error al ejecutar la consulta de verificación: " . print_r($error, true));
                return ['error' => 'Error al verificar el correo electrónico.'];
            }
            
            if ($stmt->fetchColumn() > 0) {
                error_log("Intento de registro con email ya existente: $email");
                return ['error' => 'El email ya está registrado. Por favor, utilice otro correo electrónico.'];
            }

            // Usar el modelo Usuario para crear el nuevo usuario
            $usuarioModel = new Usuario();
            
            error_log("Registro_Controller: Llamando a método crear del modelo Usuario con parámetros: nombre=$nombre, email=$email, telefono=$telefono");
            
            // El método crear espera: nombre, email, password, tipo_usuario, telefono, apellidos
            // Asegurarse de pasar los parámetros en el orden correcto
            $usuarioId = $usuarioModel->crear($nombre, $email, $password, 'cliente', $telefono, '');
            
            if ($usuarioId) {
                error_log("Registro_Controller: Usuario registrado correctamente con ID: $usuarioId");
                return [
                    'success' => 'Usuario registrado correctamente. Serás redirigido al login...',
                    'usuario_id' => $usuarioId
                ];
            } else {
                error_log("Registro_Controller: Error al registrar usuario - El método crear devolvió falso");
                return ['error' => 'No se pudo completar el registro. Por favor, verifica los datos e inténtalo de nuevo.'];
            }
        } catch (PDOException $e) {
            error_log("Error en registro (PDOException): " . $e->getMessage());
            error_log("Código de error: " . $e->getCode());
            error_log("Traza: " . $e->getTraceAsString());
            return ['error' => 'Error en el servidor. Por favor, intente más tarde.'];
        } catch (Exception $e) {
            error_log("Error en registro (Exception): " . $e->getMessage());
            error_log("Código de error: " . $e->getCode());
            error_log("Traza: " . $e->getTraceAsString());
            return ['error' => 'Ha ocurrido un error inesperado. Por favor, intente nuevamente.'];
        }
    }
}
?>