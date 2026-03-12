<?php
require_once __DIR__ . '/../models/Usuario.php';

class Login_Controller {
    private $usuarioModel;

    public function __construct() {
        $this->usuarioModel = new Usuario();
    }

    public function login($email, $password) {
        try {
            error_log("Login_Controller: Iniciando proceso de login para email: " . $email);
            
            $usuario = $this->usuarioModel->verificarCredenciales($email, $password);
            error_log("Login_Controller: Resultado de verificarCredenciales: " . print_r($usuario, true));
            
            if (!$usuario) {
                error_log("Login_Controller: Credenciales inválidas");
                return ['success' => false, 'message' => 'Email o contraseña incorrectos'];
            }

            // Establecer variables de sesión comunes
            $_SESSION['usuario_id'] = $usuario['id_usuario'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['email'] = $email;
            $_SESSION['tipo_usuario'] = $usuario['tipo_usuario'];
            $_SESSION['telefono'] = $usuario['telefono'] ?? '';
            $_SESSION['apellidos'] = $usuario['apellidos'] ?? '';
            
            // Verificar el tipo de usuario y redirigir según corresponda
            if ($usuario['tipo_usuario'] === 'admin') {
                error_log("Login_Controller: Usuario es administrador");
                $_SESSION['admin'] = true;
                error_log("Login_Controller: Sesión establecida para admin: " . print_r($_SESSION, true));
                return ['success' => true, 'redirect' => '/tfg/rehabfine/app/views/admin/index.php'];
            } elseif ($usuario['tipo_usuario'] === 'fisio') {
                error_log("Login_Controller: Usuario es fisioterapeuta");
                $_SESSION['admin'] = false;
                error_log("Login_Controller: Sesión establecida para fisioterapeuta: " . print_r($_SESSION, true));
                return ['success' => true, 'redirect' => '/tfg/rehabfine/app/views/fisioterapeuta/index.php'];
            } else {
                error_log("Login_Controller: Usuario es normal");
                $_SESSION['admin'] = false;
                error_log("Login_Controller: Sesión establecida para usuario normal: " . print_r($_SESSION, true));
                return ['success' => true, 'redirect' => '/tfg/rehabfine/app/views/paciente/inicio.php'];
            }
        } catch (Exception $e) {
            error_log("Login_Controller: Error en login - " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al iniciar sesión'];
        }
    }

    public function logout() {
        session_destroy();
        return ['success' => 'Sesión cerrada correctamente'];
    }
}