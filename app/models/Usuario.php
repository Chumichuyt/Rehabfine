<?php
require_once __DIR__ . '/Conexion.php';

class Usuario {
    private $db;

    public function __construct() {
        try {
            $this->db = Conexion::getInstance()->conectar();
            if (!$this->db) {
                error_log("Error en constructor de Usuario: No se pudo establecer la conexión a la base de datos");
                // Intentar nuevamente
                $this->db = Conexion::getInstance()->conectar();
                if (!$this->db) {
                    error_log("Error crítico: Segundo intento de conexión a la base de datos falló");
                } else {
                    error_log("Conexión a la base de datos establecida en segundo intento");
                }
            } else {
                error_log("Conexión a la base de datos establecida correctamente en constructor de Usuario");
            }
            $this->asegurarTablaUsuarios();
        } catch (Exception $e) {
            error_log("Error en constructor de Usuario: " . $e->getMessage());
        }
    }

    /**
     * Crea o actualiza la tabla 'usuarios' automáticamente
     */
    private function asegurarTablaUsuarios() {
        $sqlCreate = "CREATE TABLE IF NOT EXISTS usuarios (
            id_usuario INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL,
            apellidos VARCHAR(100),
            email VARCHAR(100) NOT NULL,
            contraseña VARCHAR(255) NOT NULL,
            tipo_usuario VARCHAR(50) NOT NULL,
            telefono VARCHAR(20),
            servicio_activo TINYINT(1) DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $this->db->exec($sqlCreate);

        $columnas = [
            'servicio_activo' => "ALTER TABLE usuarios ADD COLUMN servicio_activo TINYINT(1) DEFAULT 0",
            'telefono' => "ALTER TABLE usuarios ADD COLUMN telefono VARCHAR(20)",
            'apellidos' => "ALTER TABLE usuarios ADD COLUMN apellidos VARCHAR(100)"
        ];
        $result = $this->db->query("DESCRIBE usuarios");
        $cols = $result ? $result->fetchAll(PDO::FETCH_COLUMN) : [];
        foreach ($columnas as $col => $sql) {
            if (!in_array($col, $cols)) {
                try {
                    $this->db->exec($sql);
                } catch (PDOException $e) {
                    // Si la columna ya existe, ignorar
                }
            }
        }
    }

    public function verificarCredenciales($email, $password) {
        try {
            error_log("Intentando verificar credenciales para email: " . $email);
            
            $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            error_log("Usuario encontrado: " . print_r($usuario, true));

            if (!$usuario) {
                error_log("No se encontró usuario con ese email");
                return false;
            }

            error_log("Verificando contraseña...");
            if (password_verify($password, $usuario['contraseña'])) {
                error_log("Contraseña correcta");
                return $usuario;
            }
            
            error_log("Contraseña incorrecta");
            return false;
        } catch (PDOException $e) {
            error_log("Error al verificar credenciales: " . $e->getMessage());
            throw $e;
        }
    }

    public function obtenerPorId($id) {
        try {
            error_log("Usuario: Obteniendo usuario por ID: " . $id);
            
            $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
            $stmt->execute([$id]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            error_log("Usuario: Resultado de obtenerPorId: " . print_r($usuario, true));
            
            return $usuario;
        } catch (PDOException $e) {
            error_log("Error al obtener usuario por ID: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerPorEmail($email) {
        try {
            $query = "SELECT * FROM usuarios WHERE email = :email";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener usuario por email: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerTodos() {
        try {
            $query = "SELECT * FROM usuarios ORDER BY id_usuario DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener usuarios: " . $e->getMessage());
            return [];
        }
    }
    
    public function obtenerPorTipo($tipo) {
        try {
            $query = "SELECT * FROM usuarios WHERE tipo_usuario = :tipo ORDER BY nombre ASC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':tipo', $tipo);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener usuarios por tipo: " . $e->getMessage());
            return [];
        }
    }

    public function crear($nombre, $email, $password, $tipo_usuario, $telefono = null, $apellidos = null) {
        try {
            error_log("Iniciando creación de usuario: $nombre, $email, $tipo_usuario");
            
            $query = "INSERT INTO usuarios (nombre, email, contraseña, tipo_usuario, telefono, apellidos) 
                     VALUES (:nombre, :email, :password, :tipo_usuario, :telefono, :apellidos)";
            
            error_log("Query: $query");
            
            $stmt = $this->db->prepare($query);
            if (!$stmt) {
                $error = $this->db->errorInfo();
                error_log("Error al preparar la consulta: " . print_r($error, true));
                return false;
            }
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $password_hash);
            $stmt->bindParam(':tipo_usuario', $tipo_usuario);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->bindParam(':apellidos', $apellidos);
            
            $result = $stmt->execute();
            
            if (!$result) {
                $error = $stmt->errorInfo();
                error_log("Error al ejecutar la consulta: " . print_r($error, true));
                return false;
            }
            
            error_log("Usuario creado exitosamente");
            return $this->db->lastInsertId();
            
        } catch (PDOException $e) {
            error_log("Error en Usuario::crear - " . $e->getMessage());
            error_log("Código de error: " . $e->getCode());
            error_log("Traza: " . $e->getTraceAsString());
            return false;
        }
    }

    public function actualizar($id, $nombre, $email, $tipo_usuario) {
        try {
            $query = "UPDATE usuarios 
                     SET nombre = :nombre, 
                         email = :email, 
                         tipo_usuario = :tipo_usuario 
                     WHERE id_usuario = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':tipo_usuario', $tipo_usuario);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al actualizar usuario: " . $e->getMessage());
            return false;
        }
    }

    public function eliminar($id) {
        try {
            // Primero eliminar las citas asociadas al usuario
            $query_citas = "DELETE FROM citas WHERE usuario_id = :id";
            $stmt_citas = $this->db->prepare($query_citas);
            $stmt_citas->bindParam(':id', $id);
            $stmt_citas->execute();

            // Luego eliminar el usuario
            $query = "DELETE FROM usuarios WHERE id_usuario = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al eliminar usuario: " . $e->getMessage());
            return false;
        }
    }

    public function existeEmail($email) {
        try {
            $query = "SELECT COUNT(*) as total FROM usuarios WHERE email = :email";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado['total'] > 0;
        } catch (PDOException $e) {
            error_log("Error al verificar email: " . $e->getMessage());
            return false;
        }
    }

    public function existeEmailOtroUsuario($email, $id) {
        try {
            $query = "SELECT COUNT(*) as total 
                     FROM usuarios 
                     WHERE email = :email AND id_usuario != :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado['total'] > 0;
        } catch (PDOException $e) {
            error_log("Error al verificar email: " . $e->getMessage());
            return false;
        }
    }

    public function esUltimoAdmin($id) {
        try {
            // Primero verificar si el usuario a eliminar es admin
            $query = "SELECT tipo_usuario FROM usuarios WHERE id_usuario = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario['tipo_usuario'] !== 'admin') {
                return false;
            }
            
            // Contar cuántos administradores hay
            $query = "SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'admin'";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $resultado['total'] <= 1;
        } catch (PDOException $e) {
            error_log("Error al verificar último admin: " . $e->getMessage());
            return true; // Por seguridad, asumimos que es el último admin
        }
    }

    public function actualizarPerfil($id, $nombre, $email, $telefono) {
        try {
            error_log("Iniciando actualizarPerfil para usuario ID: $id");
            error_log("Datos a actualizar: nombre=$nombre, email=$email, telefono=$telefono");
            
            // Verificar que la conexión a la base de datos esté activa
            if (!$this->db) {
                error_log("Error: La conexión a la base de datos no está disponible");
                $this->db = Conexion::getInstance()->conectar();
                if (!$this->db) {
                    error_log("Error: No se pudo establecer la conexión a la base de datos");
                    return false;
                }
                error_log("Conexión a la base de datos restablecida");
            }
            
            $query = "UPDATE usuarios 
                     SET nombre = :nombre, 
                         email = :email, 
                         telefono = :telefono 
                     WHERE id_usuario = :id";
            
            error_log("Preparando consulta: $query");
            $stmt = $this->db->prepare($query);
            
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telefono', $telefono);
            
            error_log("Ejecutando consulta...");
            $resultado = $stmt->execute();
            
            if ($resultado) {
                error_log("Perfil actualizado correctamente para usuario ID: $id");
            } else {
                error_log("Error al ejecutar la consulta: " . print_r($stmt->errorInfo(), true));
            }
            
            return $resultado;
        } catch (PDOException $e) {
            error_log("Error PDO al actualizar perfil: " . $e->getMessage());
            error_log("Código de error: " . $e->getCode());
            error_log("Traza: " . $e->getTraceAsString());
            return false;
        } catch (Exception $e) {
            error_log("Error general al actualizar perfil: " . $e->getMessage());
            error_log("Código de error: " . $e->getCode());
            error_log("Traza: " . $e->getTraceAsString());
            return false;
        }
    }

    public function cambiarPassword($id, $password) {
        try {
            error_log("Iniciando cambiarPassword para usuario ID: $id");
            
            // Verificar que la conexión a la base de datos esté activa
            if (!$this->db) {
                error_log("Error: La conexión a la base de datos no está disponible");
                $this->db = Conexion::getInstance()->conectar();
                if (!$this->db) {
                    error_log("Error: No se pudo establecer la conexión a la base de datos");
                    return false;
                }
                error_log("Conexión a la base de datos restablecida");
            }
            
            $query = "UPDATE usuarios 
                     SET contraseña = :password 
                     WHERE id_usuario = :id";
            
            error_log("Preparando consulta para cambiar contraseña");
            $stmt = $this->db->prepare($query);
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            error_log("Contraseña hasheada correctamente");
            
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':password', $password_hash);
            
            error_log("Ejecutando consulta para cambiar contraseña...");
            $resultado = $stmt->execute();
            
            if ($resultado) {
                error_log("Contraseña actualizada correctamente para usuario ID: $id");
            } else {
                error_log("Error al ejecutar la consulta de cambio de contraseña: " . print_r($stmt->errorInfo(), true));
            }
            
            return $resultado;
        } catch (PDOException $e) {
            error_log("Error PDO al cambiar contraseña: " . $e->getMessage());
            error_log("Código de error: " . $e->getCode());
            error_log("Traza: " . $e->getTraceAsString());
            return false;
        } catch (Exception $e) {
            error_log("Error general al cambiar contraseña: " . $e->getMessage());
            error_log("Código de error: " . $e->getCode());
            error_log("Traza: " . $e->getTraceAsString());
            return false;
        }
    }
}
?>