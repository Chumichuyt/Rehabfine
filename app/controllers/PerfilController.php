<?php
class PerfilController {
    private $db;

    public function __construct() {
        $this->db = Conexion::getInstance();
    }

    public function obtenerDatos() {
        $conexion = $this->db->conectar();
        $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$_SESSION['usuario_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function actualizarDatos($datos) {
        $conexion = $this->db->conectar();
        $stmt = $conexion->prepare("UPDATE usuarios 
                                  SET nombre = ?, 
                                      email = ? 
                                  WHERE id_usuario = ?");
        return $stmt->execute([
            $datos['nombre'],
            $datos['email'],
            $_SESSION['usuario_id']
        ]);
    }

    public function cambiarContraseña($contraseña_actual, $nueva_contraseña) {
        $conexion = $this->db->conectar();
        
        // Verificar contraseña actual
        $stmt = $conexion->prepare("SELECT contraseña FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$_SESSION['usuario_id']]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (password_verify($contraseña_actual, $usuario['contraseña'])) {
            // Actualizar contraseña
            $nueva_contraseña_hash = password_hash($nueva_contraseña, PASSWORD_DEFAULT);
            $stmt = $conexion->prepare("UPDATE usuarios SET contraseña = ? WHERE id_usuario = ?");
            return $stmt->execute([$nueva_contraseña_hash, $_SESSION['usuario_id']]);
        }
        
        return false;
    }
}
?> 