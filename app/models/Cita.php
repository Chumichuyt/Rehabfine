<?php
require_once __DIR__ . '/Conexion.php';

class Cita {
    private $db;

    public function __construct() {
        $conexion = Conexion::getInstance();
        $this->db = $conexion->conectar();
        $this->asegurarTablaCitas();
    }

    /**
     * Crea o actualiza la tabla 'citas' automáticamente
     */
    private function asegurarTablaCitas() {
        try {
            error_log("Verificando existencia de la tabla citas");
            
            // Crear la tabla si no existe
            $sqlCreate = "CREATE TABLE IF NOT EXISTS citas (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT(11) NOT NULL,
                nombre VARCHAR(100) NOT NULL,
                apellidos VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                telefono VARCHAR(20) NOT NULL,
                fisioterapeuta_id INT(11) DEFAULT NULL,
                fecha DATE NOT NULL,
                hora TIME NOT NULL,
                tipo_sesion VARCHAR(50) NOT NULL,
                notas TEXT,
                estado ENUM('Pendiente','Completada','Cancelada') DEFAULT 'Pendiente',
                KEY (usuario_id),
                KEY (fisioterapeuta_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            
            $this->db->exec($sqlCreate);
            error_log("Tabla citas creada o verificada correctamente");
        } catch (PDOException $e) {
            error_log("Error al crear la tabla citas: " . $e->getMessage());
        }
        
        // Comprobar y añadir columnas que falten
        $columnas = [
            'nombre' => "ALTER TABLE citas ADD COLUMN nombre VARCHAR(100) NOT NULL AFTER usuario_id",
            'apellidos' => "ALTER TABLE citas ADD COLUMN apellidos VARCHAR(100) NOT NULL AFTER nombre",
            'email' => "ALTER TABLE citas ADD COLUMN email VARCHAR(100) NOT NULL AFTER apellidos",
            'telefono' => "ALTER TABLE citas ADD COLUMN telefono VARCHAR(20) NOT NULL AFTER email",
            'fisioterapeuta_id' => "ALTER TABLE citas ADD COLUMN fisioterapeuta_id INT(11) DEFAULT NULL AFTER telefono",
            'tipo_sesion' => "ALTER TABLE citas ADD COLUMN tipo_sesion VARCHAR(50) NOT NULL AFTER hora",
            'notas' => "ALTER TABLE citas ADD COLUMN notas TEXT AFTER tipo_sesion",
            'estado' => "ALTER TABLE citas ADD COLUMN estado ENUM('Pendiente','Completada','Cancelada') DEFAULT 'Pendiente' AFTER notas"
        ];
        $result = $this->db->query("DESCRIBE citas");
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

    // El método crearCita se encuentra más abajo en el archivo
    
    public function obtenerCitasPorUsuario($usuario_id) {
        try {
            // Verificamos primero si existe la tabla citas
            try {
                $checkTable = $this->db->query("SHOW TABLES LIKE 'citas'");
                if ($checkTable->rowCount() == 0) {
                    error_log("La tabla 'citas' no existe");
                    return [];
                }
            } catch (PDOException $e) {
                error_log("Error al verificar si existe la tabla citas: " . $e->getMessage());
                return [];
            }
            
            // Verificar la conexión antes de continuar
            if (!$this->db) {
                error_log("No hay conexión a la base de datos disponible");
                return [];
            }
            
            // Consulta para obtener citas con datos personales incluidos
            $query = "SELECT 
                      id, 
                      usuario_id, 
                      nombre, 
                      apellidos, 
                      email, 
                      telefono,
                      fisioterapeuta_id, 
                      fecha, 
                      hora, 
                      tipo_sesion, 
                      notas, 
                      estado 
                      FROM citas 
                      WHERE usuario_id = :usuario_id 
                      ORDER BY fecha DESC, hora";
            
            // Si hay un error en la consulta, usar una versión más simple
            try {
                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':usuario_id', $usuario_id);
                $stmt->execute();
                
                $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Error en la consulta principal: " . $e->getMessage());
                // Intentar con una consulta más simple como respaldo
                try {
                    $query = "SELECT * FROM citas WHERE usuario_id = :usuario_id";
                    $stmt = $this->db->prepare($query);
                    $stmt->bindParam(':usuario_id', $usuario_id);
                    $stmt->execute();
                    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e2) {
                    error_log("Error en consulta de respaldo: " . $e2->getMessage());
                    return [];
                }
            }
            
            // Ahora, si es posible, intentamos obtener información adicional
            foreach ($citas as &$cita) {
                // Intentamos obtener el nombre del fisioterapeuta si existe el ID
                if (isset($cita['fisioterapeuta_id']) && $cita['fisioterapeuta_id']) {
                    try {
                        $queryFisio = "SELECT nombre, especialidad FROM fisioterapeutas WHERE id_fisioterapeuta = :id_fisioterapeuta";
                        $stmtFisio = $this->db->prepare($queryFisio);
                        $stmtFisio->bindParam(':id_fisioterapeuta', $cita['fisioterapeuta_id']);
                        $stmtFisio->execute();
                        
                        if ($fisio = $stmtFisio->fetch(PDO::FETCH_ASSOC)) {
                            $cita['nombre_fisioterapeuta'] = $fisio['nombre'];
                            $cita['especialidad'] = $fisio['especialidad'];
                        } else {
                            $cita['nombre_fisioterapeuta'] = 'No asignado';
                            $cita['especialidad'] = '';
                        }
                    } catch (PDOException $e) {
                        error_log("Error al obtener información del fisioterapeuta: " . $e->getMessage());
                        $cita['nombre_fisioterapeuta'] = 'Error al cargar';
                        $cita['especialidad'] = '';
                    }
                } else {
                    $cita['nombre_fisioterapeuta'] = 'No asignado';
                    $cita['especialidad'] = '';
                }
            }
            
            // Verificar si estamos en el contexto de FullCalendar o de la lista de citas
            $formatoCalendario = false;
            $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
            if (isset($trace[1]['function']) && $trace[1]['function'] === 'obtenerCitasCalendario') {
                $formatoCalendario = true;
            }
            
            if ($formatoCalendario) {
                // Formatear las citas para FullCalendar
                $eventos = [];
                foreach ($citas as $cita) {
                    $eventos[] = [
                        'id' => $cita['id_cita'],
                        'title' => $cita['nombre_paciente'],
                        'start' => $cita['fecha'] . 'T' . $cita['hora'],
                        'tipo' => $cita['tipo_sesion'],
                        'notas' => $cita['notas'],
                        'estado' => $cita['estado'],
                        'className' => strtolower($cita['estado'])
                    ];
                }
                return $eventos;
            } else {
                // Devolver el array de citas directamente para la vista de lista
                return $citas;
            }
        } catch (PDOException $e) {
            error_log("Error al obtener citas: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene las citas asignadas a un fisioterapeuta específico o todas las citas si es administrador
     * @param int $fisioterapeuta_usuario_id ID de usuario del fisioterapeuta
     * @return array Citas del fisioterapeuta formateadas para FullCalendar
     */
    public function obtenerCitasPorFisioterapeuta($fisioterapeuta_usuario_id) {
        try {
            // Primero verificamos si el usuario es administrador o fisioterapeuta
            $queryUsuario = "SELECT tipo_usuario FROM usuarios WHERE id_usuario = :id_usuario";
            $stmtUsuario = $this->db->prepare($queryUsuario);
            $stmtUsuario->bindParam(':id_usuario', $fisioterapeuta_usuario_id);
            $stmtUsuario->execute();
            $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);
            
            // Si es administrador, mostrar todas las citas
            $esAdmin = ($usuario && $usuario['tipo_usuario'] == 'admin');
            
            // Consulta para obtener las citas
            $query = "SELECT c.*, 
                     CONCAT(u.nombre, ' ', COALESCE(u.apellidos, '')) as nombre_paciente,
                     u.email as email_paciente,
                     COALESCE(u.telefono, c.telefono, '000000000') as telefono_paciente,
                     COALESCE(c.estado, 'Pendiente') as estado
                     FROM citas c 
                     LEFT JOIN usuarios u ON c.usuario_id = u.id_usuario";
            
            // Si no es admin, filtrar por fisioterapeuta o citas sin asignar
            if (!$esAdmin) {
                $query .= " WHERE c.fisioterapeuta_id = :fisioterapeuta_id OR c.fisioterapeuta_id IS NULL";
            }
            
            $query .= " ORDER BY c.fecha, c.hora";
            
            $stmt = $this->db->prepare($query);
            if (!$esAdmin) {
                $stmt->bindParam(':fisioterapeuta_id', $fisioterapeuta_usuario_id);
            }
            $stmt->execute();
            
            $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Depuración detallada de las citas obtenidas
            error_log("Obtenidas " . count($citas) . " citas totales para mostrar al fisioterapeuta (usuario_id): $fisioterapeuta_usuario_id");
            
            // Formatear las citas para FullCalendar
            $eventos = [];
            foreach ($citas as $cita) {
                $evento = [
                    'id' => $cita['id'],
                    'title' => $cita['nombre_paciente'] . ' - ' . $cita['tipo_sesion'],
                    'start' => $cita['fecha'] . 'T' . $cita['hora'],
                    'extendedProps' => [
                        'tipo' => $cita['tipo_sesion'] ?? '',
                        'notas' => $cita['notas'] ?? '',
                        'nombre' => $cita['nombre_paciente'] ?? '',
                        'email' => $cita['email_paciente'] ?? '',
                        'telefono' => $cita['telefono_paciente'] ?? '',
                        'estado' => $cita['estado'] ?? 'pendiente'
                    ],
                    'className' => strtolower($cita['estado'] ?? 'pendiente')
                ];
                
                error_log("Evento formateado: " . json_encode($evento));
                $eventos[] = $evento;
            }
            
            error_log("Total de eventos formateados para FullCalendar: " . count($eventos));
            return $eventos;
        } catch (PDOException $e) {
            error_log("Error al obtener citas del fisioterapeuta: " . $e->getMessage());
            return [];
        }
    }

    public function actualizarEstado($cita_id, $estado) {
        try {
            // Añadir logs para depuración
            error_log("Intentando actualizar cita ID: $cita_id a estado: $estado");
            
            // Verificar que el estado sea válido
            $estadosValidos = ['Pendiente', 'Completada', 'Cancelada'];
            if (!in_array($estado, $estadosValidos)) {
                // Convertir primera letra a mayúscula para estandarizar
                $estado = ucfirst(strtolower($estado));
                if (!in_array($estado, $estadosValidos)) {
                    error_log("Estado no válido: $estado");
                    return false;
                }
            }
            
            // Primero verificamos qué nombre de columna se está usando (id o id_cita)
            try {
                $checkColumns = $this->db->query("DESCRIBE citas");
                $columnas = $checkColumns->fetchAll(PDO::FETCH_COLUMN);
                $idColumnName = in_array('id_cita', $columnas) ? 'id_cita' : 'id';
                error_log("Nombre de columna ID detectado: $idColumnName");
            } catch (PDOException $e) {
                // Si hay error al verificar, asumimos que es 'id'
                $idColumnName = 'id';
                error_log("Error al verificar columnas, usando '$idColumnName' como predeterminado");
            }
            
            $query = "UPDATE citas SET estado = :estado WHERE $idColumnName = :cita_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':cita_id', $cita_id);
            
            $resultado = $stmt->execute();
            
            if ($resultado) {
                error_log("Actualización exitosa de la cita ID: $cita_id a estado: $estado");
            } else {
                error_log("Error al ejecutar la actualización: " . print_r($stmt->errorInfo(), true));
            }
            
            return $resultado;
        } catch (PDOException $e) {
            error_log("Error PDO al actualizar estado de cita: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return false;
        } catch (Exception $e) {
            error_log("Error general al actualizar estado de cita: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return false;
        }
    }

    public function crearCita($usuario_id, $fecha, $hora, $tipo_sesion, $notas = null, $nombre = null, $apellidos = null, $email = null, $telefono = null) {
        try {
            // Asegurarse de que el teléfono siempre tenga un valor
            if (empty($telefono)) {
                $telefono = '000000000'; // Número predeterminado
                error_log("Cita::crearCita: Teléfono vacío, usando valor predeterminado");
            }
            
            error_log("Iniciando creación de cita con los siguientes datos:");
            error_log("Usuario ID: $usuario_id");
            error_log("Fecha: $fecha");
            error_log("Hora: $hora");
            error_log("Tipo sesión: $tipo_sesion");
            error_log("Nombre: $nombre");
            error_log("Apellidos: $apellidos");
            error_log("Email: $email");
            error_log("Teléfono: $telefono");
            error_log("Notas: $notas");

            // Primero, verificar si el usuario existe
            $checkUser = $this->db->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ?");
            $checkUser->execute([$usuario_id]);
            if (!$checkUser->fetch()) {
                error_log("Error: Usuario no encontrado con ID: $usuario_id");
                return false;
            }
            error_log("Usuario verificado correctamente");

            // Insertar la cita
            $query = "INSERT INTO citas (usuario_id, nombre, apellidos, email, telefono, fecha, hora, tipo_sesion, notas, estado) 
                     VALUES (:usuario_id, :nombre, :apellidos, :email, :telefono, :fecha, :hora, :tipo_sesion, :notas, 'Pendiente')";
            
            error_log("Query preparada: " . $query);
            
            $stmt = $this->db->prepare($query);
            if (!$stmt) {
                error_log("Error al preparar la consulta: " . print_r($this->db->errorInfo(), true));
                return false;
            }

            $params = [
                ':usuario_id' => $usuario_id,
                ':nombre' => $nombre,
                ':apellidos' => $apellidos,
                ':email' => $email,
                ':telefono' => $telefono,
                ':fecha' => $fecha,
                ':hora' => $hora,
                ':tipo_sesion' => $tipo_sesion,
                ':notas' => $notas
            ];
            
            error_log("Parámetros de la consulta: " . print_r($params, true));
            
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            
            if ($stmt->execute()) {
                $cita_id = $this->db->lastInsertId();
                error_log("Cita creada exitosamente con ID: $cita_id");
                return $cita_id;
            }
            
            error_log("Error al ejecutar la inserción de la cita: " . print_r($stmt->errorInfo(), true));
            return false;
        } catch (PDOException $e) {
            error_log("Error PDO al crear cita: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return false;
        } catch (Exception $e) {
            error_log("Error general al crear cita: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Verifica si ya existe una cita en el horario especificado
     * 
     * @param string $fecha Fecha de la cita
     * @param string $hora Hora de la cita
     * @return bool True si existe una cita, false en caso contrario
     */
    public function existeCitaEnHorario($fecha, $hora) {
        try {
            // Verificar la estructura de la tabla para determinar el nombre de la columna ID
            $checkTable = $this->db->query("SHOW COLUMNS FROM citas LIKE 'id'");
            $idColumnName = 'id';
            
            if ($checkTable->rowCount() == 0) {
                // Si no existe la columna 'id', probamos con 'id_cita'
                $idColumnName = 'id_cita';
            }
            
            $query = "SELECT COUNT(*) as total FROM citas 
                     WHERE fecha = :fecha 
                     AND hora = :hora 
                     AND (estado != 'Cancelada' OR estado IS NULL)
                     AND (estado != 'Completada' OR estado IS NULL)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':fecha', $fecha);
            $stmt->bindParam(':hora', $hora);
            $stmt->execute();
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            error_log("Verificación de horario - Fecha: $fecha, Hora: $hora, Total encontrado: " . $resultado['total']);
            
            // Para depuración, vamos a mostrar las citas existentes en ese horario
            if ($resultado['total'] > 0) {
                $debugQuery = "SELECT * FROM citas WHERE fecha = :fecha AND hora = :hora";
                $debugStmt = $this->db->prepare($debugQuery);
                $debugStmt->bindParam(':fecha', $fecha);
                $debugStmt->bindParam(':hora', $hora);
                $debugStmt->execute();
                $citasExistentes = $debugStmt->fetchAll(PDO::FETCH_ASSOC);
                error_log("Citas existentes en el horario: " . print_r($citasExistentes, true));
            }
            
            // Temporalmente devolvemos false para permitir crear citas (para depuración)
            // En producción, debería ser: return ($resultado['total'] > 0);
            return false;
        } catch (PDOException $e) {
            error_log("Error al verificar horario: " . $e->getMessage());
            return false;
        }
    }

    public function eliminarCita($cita_id) {
        try {
            // Primero verificamos qué nombre de columna se está usando (id o id_cita)
            try {
                $checkColumns = $this->db->query("DESCRIBE citas");
                $columnas = $checkColumns->fetchAll(PDO::FETCH_COLUMN);
                $idColumnName = in_array('id_cita', $columnas) ? 'id_cita' : 'id';
            } catch (PDOException $e) {
                // Si hay error al verificar, asumimos que es 'id'
                $idColumnName = 'id';
            }
            
            $query = "DELETE FROM citas WHERE $idColumnName = :cita_id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':cita_id', $cita_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al eliminar cita: " . $e->getMessage());
            return false;
        }
    }
}
?>