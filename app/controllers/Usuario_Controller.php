<?php
require_once __DIR__ . '/../models/Usuario.php';

class Usuario_Controller {
    private $usuarioModel;

    public function __construct() {
        $this->usuarioModel = new Usuario();
    }

    public function obtenerUsuarioPorId($id) {
        try {
            return $this->usuarioModel->obtenerPorId($id);
        } catch (Exception $e) {
            error_log("Error al obtener usuario por ID: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerTodosLosUsuarios() {
        return $this->usuarioModel->obtenerTodos();
    }
    
    public function obtenerUsuariosPorTipo($tipo) {
        try {
            return $this->usuarioModel->obtenerPorTipo($tipo);
        } catch (Exception $e) {
            error_log("Error al obtener usuarios por tipo: " . $e->getMessage());
            return [];
        }
    }

    public function crearUsuario($nombre, $email, $password, $tipo_usuario, $telefono = null, $apellidos = null) {
        try {
            // Validar que el email no esté en uso
            if ($this->usuarioModel->existeEmail($email)) {
                return ['success' => false, 'message' => 'El email ya está registrado'];
            }
            
            $resultado = $this->usuarioModel->crear($nombre, $email, $password, $tipo_usuario, $telefono, $apellidos);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Usuario creado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al crear el usuario'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function actualizarUsuario($id, $nombre, $email, $tipo_usuario) {
        try {
            // Validar que el email no esté en uso por otro usuario
            if ($this->usuarioModel->existeEmailOtroUsuario($email, $id)) {
                return ['success' => false, 'message' => 'El email ya está registrado por otro usuario'];
            }

            $resultado = $this->usuarioModel->actualizar($id, $nombre, $email, $tipo_usuario);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Usuario actualizado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al actualizar el usuario'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function eliminarUsuario($id) {
        try {
            // No permitir eliminar el último administrador
            if ($this->usuarioModel->esUltimoAdmin($id)) {
                return ['success' => false, 'message' => 'No se puede eliminar el último administrador'];
            }

            $resultado = $this->usuarioModel->eliminar($id);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Usuario eliminado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al eliminar el usuario'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function actualizarPerfil($datos) {
        try {
            // Validar que el email no esté en uso por otro usuario
            if ($this->usuarioModel->existeEmailOtroUsuario($datos['email'], $datos['id_usuario'])) {
                return ['success' => false, 'error' => 'El email ya está registrado por otro usuario'];
            }

            $resultado = $this->usuarioModel->actualizarPerfil(
                $datos['id_usuario'],
                $datos['nombre'],
                $datos['email'],
                $datos['telefono']
            );
            
            if ($resultado) {
                return ['success' => true];
            } else {
                return ['success' => false, 'error' => 'Error al actualizar el perfil'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Error: ' . $e->getMessage()];
        }
    }

    public function cambiarPassword($usuarioId, $passwordActual, $passwordNueva) {
        try {
            // Obtener el usuario
            $usuario = $this->usuarioModel->obtenerPorId($usuarioId);
            if (!$usuario) {
                return ['success' => false, 'error' => 'Usuario no encontrado'];
            }

            // Verificar la contraseña actual
            if (!password_verify($passwordActual, $usuario['contraseña'])) {
                return ['success' => false, 'error' => 'La contraseña actual es incorrecta'];
            }

            // Actualizar la contraseña
            $resultado = $this->usuarioModel->cambiarPassword($usuarioId, $passwordNueva);
            
            if ($resultado) {
                return ['success' => true];
            } else {
                return ['success' => false, 'error' => 'Error al cambiar la contraseña'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obtiene la lista de pacientes (usuarios de tipo 'cliente')
     * @return array Lista de pacientes
     */
    public function obtenerPacientes() {
        try {
            return $this->usuarioModel->obtenerPorTipo('cliente');
        } catch (Exception $e) {
            error_log("Error al obtener lista de pacientes: " . $e->getMessage());
            return [];
        }
    }

    // La función enviarEmailContraseña ha sido eliminada ya que ahora los usuarios establecen su propia contraseña
}
?> 