<?php
require_once dirname(dirname(__FILE__)) . '/models/Seguimiento.php';

class Seguimiento_Controller {
    private $seguimientoModel;
    
    public function __construct() {
        $this->seguimientoModel = new Seguimiento();
    }
    
    /**
     * Crea un nuevo seguimiento para un paciente
     */
    public function crearSeguimiento($datos) {
        // Validar datos
        if (empty($datos['usuario_id']) || empty($datos['fisioterapeuta_id'])) {
            return [
                'success' => false,
                'message' => 'Faltan datos obligatorios para crear el seguimiento'
            ];
        }
        
        // Asegurarse de que el progreso esté en el rango correcto (0-100)
        if (isset($datos['progreso'])) {
            $datos['progreso'] = max(0, min(100, intval($datos['progreso'])));
        } else {
            $datos['progreso'] = 0;
        }
        
        // Asegurarse de que el nivel de dolor esté en el rango correcto (1-10)
        if (isset($datos['nivel_dolor'])) {
            $datos['nivel_dolor'] = max(1, min(10, intval($datos['nivel_dolor'])));
        } else {
            $datos['nivel_dolor'] = 1;
        }
        
        try {
            // Crear el seguimiento
            $resultado = $this->seguimientoModel->crearSeguimiento($datos);
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Seguimiento creado correctamente'
                ];
            } else {
                // Obtener información del error desde los logs
                $errorInfo = error_get_last();
                $errorMessage = $errorInfo ? $errorInfo['message'] : 'Error desconocido';
                
                return [
                    'success' => false,
                    'message' => 'Error al crear el seguimiento: ' . $errorMessage
                ];
            }
        } catch (Exception $e) {
            error_log("Excepción al crear seguimiento: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al crear el seguimiento: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtiene todos los seguimientos de un paciente
     */
    public function obtenerSeguimientosPorUsuario($usuario_id) {
        return $this->seguimientoModel->obtenerSeguimientosPorUsuario($usuario_id);
    }
    
    /**
     * Obtiene un seguimiento específico por su ID
     */
    public function obtenerSeguimientoPorId($id) {
        return $this->seguimientoModel->obtenerSeguimientoPorId($id);
    }
    
    /**
     * Obtiene el último seguimiento de un paciente
     */
    public function obtenerUltimoSeguimiento($usuario_id) {
        return $this->seguimientoModel->obtenerUltimoSeguimiento($usuario_id);
    }
    
    /**
     * Elimina un seguimiento por su ID
     */
    public function eliminarSeguimiento($id) {
        try {
            $resultado = $this->seguimientoModel->eliminarSeguimiento($id);
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Seguimiento eliminado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al eliminar el seguimiento'
                ];
            }
        } catch (Exception $e) {
            error_log("Excepción al eliminar seguimiento: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al eliminar el seguimiento: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtiene todos los seguimientos
     */
    public function obtenerTodosSeguimientos() {
        try {
            return $this->seguimientoModel->obtenerTodosSeguimientos();
        } catch (Exception $e) {
            error_log("Excepción al obtener todos los seguimientos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Actualiza un seguimiento existente
     */
    public function actualizarSeguimiento($datos) {
        try {
            // Validar que exista el ID del seguimiento
            if (empty($datos['id'])) {
                return [
                    'success' => false,
                    'message' => 'Falta el ID del seguimiento para actualizar'
                ];
            }
            
            // Actualizar el seguimiento
            $resultado = $this->seguimientoModel->actualizarSeguimiento($datos);
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Seguimiento actualizado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al actualizar el seguimiento'
                ];
            }
        } catch (Exception $e) {
            error_log("Excepción al actualizar seguimiento: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al actualizar el seguimiento: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Actualiza los ejercicios asignados a un seguimiento
     */
    /**
     * Actualiza solo la imagen de un seguimiento
     */
    public function actualizarImagenSeguimiento($seguimiento_id, $imagen_url) {
        try {
            // Validar que exista el ID del seguimiento
            if (empty($seguimiento_id)) {
                return [
                    'success' => false,
                    'message' => 'Falta el ID del seguimiento para actualizar la imagen'
                ];
            }
            
            // Actualizar solo la imagen del seguimiento
            $datos = [
                'id' => $seguimiento_id,
                'imagen_ejercicios' => $imagen_url
            ];
            
            $resultado = $this->seguimientoModel->actualizarSeguimiento($datos);
            
            if ($resultado) {
                error_log("Imagen del seguimiento actualizada correctamente para el ID: " . $seguimiento_id . " con URL: " . $imagen_url);
                return [
                    'success' => true,
                    'message' => 'Imagen del seguimiento actualizada correctamente'
                ];
            } else {
                error_log("Error al actualizar la imagen del seguimiento ID: " . $seguimiento_id);
                return [
                    'success' => false,
                    'message' => 'Error al actualizar la imagen del seguimiento'
                ];
            }
        } catch (Exception $e) {
            error_log("Excepción al actualizar la imagen del seguimiento: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al actualizar la imagen del seguimiento: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Actualiza los ejercicios asignados a un seguimiento
     */
    public function actualizarEjerciciosSeguimiento($seguimiento_id, $ejercicios) {
        try {
            // Validar que exista el ID del seguimiento
            if (empty($seguimiento_id)) {
                return [
                    'success' => false,
                    'message' => 'Falta el ID del seguimiento para actualizar ejercicios'
                ];
            }
            
            // Convertir los ejercicios a formato JSON
            $ejerciciosJson = json_encode($ejercicios);
            error_log("Ejercicios a guardar (JSON): " . $ejerciciosJson);
            
            // Actualizar los ejercicios del seguimiento
            // Usamos el nombre correcto del campo en la base de datos: ejercicios_asignados
            $datos = [
                'id' => $seguimiento_id,
                'ejercicios_asignados' => $ejerciciosJson
            ];
            
            // Actualizar también la imagen principal del seguimiento
            // Tomamos la imagen del primer ejercicio como imagen principal
            $ejerciciosArray = json_decode($ejercicios, true);
            if (is_array($ejerciciosArray) && !empty($ejerciciosArray)) {
                // Si es un string JSON, decodificarlo primero
                if (is_string($ejerciciosArray[0])) {
                    $primerEjercicio = json_decode($ejerciciosArray[0], true);
                } else {
                    $primerEjercicio = $ejerciciosArray[0];
                }
                
                if (isset($primerEjercicio['imagen']) && !empty($primerEjercicio['imagen'])) {
                    $datos['imagen_ejercicios'] = $primerEjercicio['imagen'];
                    error_log("Actualizando imagen principal del seguimiento a: " . $primerEjercicio['imagen']);
                } else {
                    $datos['imagen_ejercicios'] = '/tfg/rehabfine/public/uploads/ejercicios/default.jpg';
                    error_log("Estableciendo imagen por defecto para el seguimiento");
                }
            }
            
            $resultado = $this->seguimientoModel->actualizarSeguimiento($datos);
            
            if ($resultado) {
                error_log("Ejercicios actualizados correctamente para el seguimiento ID: " . $seguimiento_id);
                return [
                    'success' => true,
                    'message' => 'Ejercicios actualizados correctamente'
                ];
            } else {
                error_log("Error al actualizar ejercicios para el seguimiento ID: " . $seguimiento_id);
                return [
                    'success' => false,
                    'message' => 'Error al actualizar los ejercicios del seguimiento'
                ];
            }
        } catch (Exception $e) {
            error_log("Excepción al actualizar ejercicios del seguimiento: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al actualizar los ejercicios: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Actualiza el progreso de un seguimiento
     */
    public function actualizarProgresoSeguimiento($seguimiento_id, $progreso) {
        try {
            // Validar que exista el ID del seguimiento
            if (empty($seguimiento_id)) {
                return [
                    'success' => false,
                    'message' => 'Falta el ID del seguimiento para actualizar el progreso'
                ];
            }
            
            // Asegurarse de que el progreso esté en el rango correcto (0-100)
            $progreso = max(0, min(100, intval($progreso)));
            
            // Actualizar el progreso del seguimiento
            $datos = [
                'id' => $seguimiento_id,
                'progreso' => $progreso
            ];
            
            $resultado = $this->seguimientoModel->actualizarSeguimiento($datos);
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Progreso actualizado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al actualizar el progreso del seguimiento'
                ];
            }
        } catch (Exception $e) {
            error_log("Excepción al actualizar progreso del seguimiento: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al actualizar el progreso: ' . $e->getMessage()
            ];
        }
    }
}
?>
