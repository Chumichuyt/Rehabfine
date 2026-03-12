<?php
require_once dirname(dirname(__FILE__)) . '/models/Conexion.php';

class Seguimiento {
    private $db;

    public function __construct() {
        $this->db = Conexion::getInstance()->conectar();
    }

    /**
     * Crea un nuevo seguimiento para un paciente
     */
    public function crearSeguimiento($datos) {
        try {
            $query = "INSERT INTO seguimientos (
                id_usuario_cliente, 
                id_usuario_fisio, 
                fecha, 
                semana_tratamiento, 
                ejercicios_asignados, 
                dolor_reportado, 
                notas_fisio,
                proxima_sesion,
                imagen_ejercicios
            ) VALUES (
                :id_usuario_cliente, 
                :id_usuario_fisio, 
                :fecha, 
                :semana_tratamiento, 
                :ejercicios_asignados, 
                :dolor_reportado, 
                :notas_fisio,
                :proxima_sesion,
                :imagen_ejercicios
            )";
            
            // Preparar fecha actual
            $fechaActual = date('Y-m-d');
            
            // Preparar fecha y hora de próxima sesión
            $proximaSesion = null;
            if (!empty($datos['fecha_siguiente_sesion']) && !empty($datos['hora_siguiente_sesion'])) {
                try {
                    $horaCompleta = $datos['hora_siguiente_sesion'];
                    if (strlen($horaCompleta) == 5) { // Formato HH:MM
                        $horaCompleta .= ':00'; // Añadir segundos para formato DATETIME completo
                    }
                    $proximaSesion = $datos['fecha_siguiente_sesion'] . ' ' . $horaCompleta;
                    
                    // Validar que la fecha y hora sean correctas
                    $fechaObj = new DateTime($proximaSesion);
                    $proximaSesion = $fechaObj->format('Y-m-d H:i:s');
                } catch (Exception $e) {
                    error_log("Error al formatear la fecha y hora de próxima sesión: " . $e->getMessage());
                    $proximaSesion = null;
                }
            }
            
            $stmt = $this->db->prepare($query);
            
            // Usar variables para bindParam con valores predeterminados para evitar errores
            $usuarioId = $datos['usuario_id'] ?? 0;
            $fisioterapeutaId = $datos['fisioterapeuta_id'] ?? 0;
            $progreso = $datos['progreso'] ?? 0;
            $ejercicios = $datos['ejercicios_asignados'] ?? json_encode([]);
            $dolorReportadoStr = isset($datos['nivel_dolor']) ? strval($datos['nivel_dolor']) : '0'; // Convertir a string para el campo TEXT
            $notas = $datos['notas'] ?? '';
            $imagenEjercicios = $datos['imagen_ejercicios'] ?? '';
            
            error_log("Datos para crear seguimiento: " . json_encode($datos));
            
            $stmt->bindParam(':id_usuario_cliente', $usuarioId, PDO::PARAM_INT);
            $stmt->bindParam(':id_usuario_fisio', $fisioterapeutaId, PDO::PARAM_INT);
            $stmt->bindParam(':fecha', $fechaActual, PDO::PARAM_STR);
            $stmt->bindParam(':semana_tratamiento', $progreso, PDO::PARAM_INT); // Usamos progreso como semana_tratamiento
            $stmt->bindParam(':ejercicios_asignados', $ejercicios, PDO::PARAM_STR);
            $stmt->bindParam(':dolor_reportado', $dolorReportadoStr, PDO::PARAM_STR);
            $stmt->bindParam(':notas_fisio', $notas, PDO::PARAM_STR);
            
            if ($proximaSesion === null) {
                $stmt->bindValue(':proxima_sesion', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':proxima_sesion', $proximaSesion, PDO::PARAM_STR);
            }
            
            $stmt->bindParam(':imagen_ejercicios', $imagenEjercicios, PDO::PARAM_STR);
            
            $resultado = $stmt->execute();
            if (!$resultado) {
                $errorInfo = $stmt->errorInfo();
                error_log("Error SQL al crear seguimiento: " . implode(", ", $errorInfo));
                throw new PDOException("Error SQL al crear seguimiento: " . $errorInfo[2]);
            }
            return $resultado;
        } catch (PDOException $e) {
            error_log("Error al crear seguimiento: " . $e->getMessage());
            throw $e;
        } catch (Exception $e) {
            error_log("Excepción general al crear seguimiento: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Obtiene todos los seguimientos de un paciente
     */
    public function obtenerSeguimientosPorUsuario($usuario_id) {
        try {
            $query = "SELECT s.*, 
                        DATE_FORMAT(s.fecha, '%d %b, %Y') as fecha_formateada,
                        DATE_FORMAT(s.proxima_sesion, '%d %b, %Y') as fecha_siguiente_formateada,
                        TIME_FORMAT(s.proxima_sesion, '%H:%i') as hora_siguiente_sesion,
                        f.nombre as fisioterapeuta_nombre,
                        '' as fisioterapeuta_apellidos,
                        c.nombre as cliente_nombre,
                        c.apellidos as cliente_apellidos,
                        s.semana_tratamiento as progreso
                      FROM seguimientos s
                      LEFT JOIN usuarios f ON s.id_usuario_fisio = f.id_usuario
                      LEFT JOIN usuarios c ON s.id_usuario_cliente = c.id_usuario
                      WHERE s.id_usuario_cliente = :usuario_id
                      ORDER BY s.fecha DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Procesar los resultados para asegurar consistencia en los nombres de campos
            foreach ($seguimientos as &$seguimiento) {
                // Asegurar que ejercicios_asignados esté disponible tanto con su nombre original como con el alias
                if (isset($seguimiento['ejercicios_asignados'])) {
                    $seguimiento['ejercicios'] = $seguimiento['ejercicios_asignados'];
                }
                
                // Asegurar que notas_fisio esté disponible como notas
                if (isset($seguimiento['notas_fisio'])) {
                    $seguimiento['notas'] = $seguimiento['notas_fisio'];
                }
                
                // Registrar para depuración
                error_log("Seguimiento por usuario procesado: " . json_encode($seguimiento));
            }
            
            return $seguimientos;
        } catch (PDOException $e) {
            error_log("Error al obtener seguimientos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene un seguimiento específico por su ID
     */
    public function obtenerSeguimientoPorId($id) {
        try {
            $query = "SELECT s.*, 
                        DATE_FORMAT(s.fecha, '%d %b, %Y') as fecha_formateada,
                        DATE_FORMAT(s.proxima_sesion, '%d %b, %Y') as fecha_siguiente_formateada,
                        TIME_FORMAT(s.proxima_sesion, '%H:%i') as hora_siguiente_sesion,
                        u.nombre as fisioterapeuta_nombre,
                        '' as fisioterapeuta_apellidos,
                        s.semana_tratamiento as progreso
                      FROM seguimientos s
                      LEFT JOIN usuarios u ON s.id_usuario_fisio = u.id_usuario
                      WHERE s.id_seguimiento = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            $seguimiento = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($seguimiento) {
                // Asegurar que ejercicios_asignados esté disponible tanto con su nombre original como con el alias
                if (isset($seguimiento['ejercicios_asignados'])) {
                    $seguimiento['ejercicios'] = $seguimiento['ejercicios_asignados'];
                }
                
                // Asegurar que notas_fisio esté disponible como notas
                if (isset($seguimiento['notas_fisio'])) {
                    $seguimiento['notas'] = $seguimiento['notas_fisio'];
                }
                
                // Registrar para depuración
                error_log("Seguimiento por ID procesado: " . json_encode($seguimiento));
            }
            
            return $seguimiento;
        } catch (PDOException $e) {
            error_log("Error al obtener seguimiento: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene el último seguimiento de un paciente
     */
    public function obtenerUltimoSeguimiento($usuario_id) {
        try {
            $query = "SELECT s.*, 
                    DATE_FORMAT(s.fecha, '%d %b, %Y') as fecha_formateada,
                    DATE_FORMAT(s.proxima_sesion, '%d %b, %Y') as fecha_siguiente_formateada,
                    TIME_FORMAT(s.proxima_sesion, '%H:%i') as hora_siguiente_sesion,
                    u.nombre as fisioterapeuta_nombre,
                    '' as fisioterapeuta_apellidos,
                    s.semana_tratamiento as progreso,
                    s.ejercicios_asignados,
                    s.notas_fisio as notas
                  FROM seguimientos s
                  LEFT JOIN usuarios u ON s.id_usuario_fisio = u.id_usuario
                  WHERE s.id_usuario_cliente = :usuario_id
                  ORDER BY s.fecha DESC
                  LIMIT 1";
        
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
            $stmt->execute();
        
            $seguimiento = $stmt->fetch(PDO::FETCH_ASSOC);
        
            // Verificar si se encontró un seguimiento
            if ($seguimiento) {
                // Registrar para depuración
                error_log("Seguimiento encontrado para usuario ID: " . $usuario_id);
                error_log("Datos del seguimiento: " . json_encode($seguimiento));
            
                // Asegurarse de que los ejercicios estén disponibles en ambos campos
                if (isset($seguimiento['ejercicios_asignados']) && !empty($seguimiento['ejercicios_asignados'])) {
                    error_log("Ejercicios encontrados en el campo ejercicios_asignados: " . $seguimiento['ejercicios_asignados']);
                    // Asegurarse de que el campo ejercicios también esté disponible
                    $seguimiento['ejercicios'] = $seguimiento['ejercicios_asignados'];
                    
                    // Verificar si los ejercicios son un JSON válido
                    $ejerciciosDecodificados = json_decode($seguimiento['ejercicios_asignados'], true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        error_log("Error al decodificar JSON de ejercicios: " . json_last_error_msg());
                    } else {
                        error_log("Ejercicios decodificados correctamente: " . count($ejerciciosDecodificados) . " ejercicios");
                    }
                } else {
                    error_log("No se encontraron ejercicios en el campo ejercicios_asignados");
                }
            } else {
                error_log("No se encontró seguimiento para usuario ID: " . $usuario_id);
            }
        
            return $seguimiento;
        } catch (PDOException $e) {
            error_log("Error al obtener último seguimiento: " . $e->getMessage());
            return null;
        }
    }

    // La tabla seguimientos ya está definida en baseDeDatosCreacion.php
    
    /**
     * Obtiene todos los seguimientos
     */
    public function obtenerTodosSeguimientos() {
        try {
            $query = "SELECT s.*, 
                        DATE_FORMAT(s.fecha, '%d %b, %Y') as fecha_formateada,
                        DATE_FORMAT(s.proxima_sesion, '%d %b, %Y') as fecha_siguiente_formateada,
                        TIME_FORMAT(s.proxima_sesion, '%H:%i') as hora_siguiente_sesion,
                        f.nombre as fisioterapeuta_nombre,
                        '' as fisioterapeuta_apellidos,
                        c.nombre as cliente_nombre,
                        c.apellidos as cliente_apellidos,
                        s.semana_tratamiento as progreso
                      FROM seguimientos s
                      LEFT JOIN usuarios f ON s.id_usuario_fisio = f.id_usuario
                      LEFT JOIN usuarios c ON s.id_usuario_cliente = c.id_usuario
                      ORDER BY s.fecha DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Procesar los resultados para asegurar consistencia en los nombres de campos
            foreach ($seguimientos as &$seguimiento) {
                // Asegurar que ejercicios_asignados esté disponible tanto con su nombre original como con el alias
                if (isset($seguimiento['ejercicios_asignados'])) {
                    $seguimiento['ejercicios'] = $seguimiento['ejercicios_asignados'];
                }
                
                // Asegurar que notas_fisio esté disponible como notas
                if (isset($seguimiento['notas_fisio'])) {
                    $seguimiento['notas'] = $seguimiento['notas_fisio'];
                }
                
                // Registrar para depuración
                error_log("Seguimiento procesado: " . json_encode($seguimiento));
            }
            
            return $seguimientos;
        } catch (PDOException $e) {
            error_log("Error al obtener todos los seguimientos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Elimina un seguimiento por su ID
     */
    public function eliminarSeguimiento($id) {
        try {
            $query = "DELETE FROM seguimientos WHERE id_seguimiento = :id";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al eliminar seguimiento: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualiza un seguimiento existente
     */
    public function actualizarSeguimiento($datos) {
        try {
            // Construir la consulta dinámicamente basada en los campos proporcionados
            $campos = [];
            $valores = [];
            
            // Excluir el ID de los campos a actualizar
            $id = $datos['id'];
            unset($datos['id']);
            
            // Preparar los campos y valores para la consulta
            foreach ($datos as $campo => $valor) {
                $campos[] = "$campo = :$campo";
                $valores[":$campo"] = $valor;
            }
            
            // Si no hay campos para actualizar, retornar éxito
            if (empty($campos)) {
                return true;
            }
            
            // Construir la consulta SQL
            $query = "UPDATE seguimientos SET " . implode(", ", $campos) . " WHERE id_seguimiento = :id";
            $valores[":id"] = $id;
            
            // Preparar y ejecutar la consulta
            $stmt = $this->db->prepare($query);
            
            return $stmt->execute($valores);
        } catch (PDOException $e) {
            error_log("Error al actualizar seguimiento: " . $e->getMessage());
            return false;
        }
    }
}
?>
