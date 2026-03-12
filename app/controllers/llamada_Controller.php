<?php
require_once dirname(dirname(__FILE__)) . '/models/Llamada.php';
require_once dirname(dirname(__FILE__)) . '/models/Usuario.php';

class Llamada_Controller {
    private $llamadaModel;
    private $usuarioModel;

    public function __construct() {
        $this->llamadaModel = new Llamada();
        $this->usuarioModel = new Usuario();
    }

    /**
     * Crea una nueva llamada
     */
    public function crearLlamada($datos) {
        // Validar datos
        if (empty($datos['fisioterapeuta_id']) || empty($datos['cliente_id']) || empty($datos['enlace'])) {
            return [
                'success' => false,
                'message' => 'Todos los campos obligatorios deben ser completados'
            ];
        }

        // Validar que el enlace sea una URL válida
        if (!filter_var($datos['enlace'], FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'message' => 'El enlace proporcionado no es una URL válida'
            ];
        }

        // Adaptar datos a la estructura de la tabla
        $datos['url_sala'] = $datos['enlace'];
        
        // Combinar título y descripción en el campo notas
        $notas = '';
        if (!empty($datos['titulo'])) {
            $notas = $datos['titulo'];
            if (!empty($datos['descripcion'])) {
                $notas .= ' - ' . $datos['descripcion'];
            }
        } elseif (!empty($datos['descripcion'])) {
            $notas = $datos['descripcion'];
        }
        $datos['notas'] = $notas;
        
        // Establecer estado predeterminado si no se proporciona
        if (!isset($datos['estado'])) {
            $datos['estado'] = 'activo';
        }

        // Crear la llamada
        return $this->llamadaModel->crearLlamada($datos);
    }

    /**
     * Obtiene todas las llamadas de un fisioterapeuta
     */
    public function obtenerLlamadasPorFisioterapeuta($fisioterapeuta_id) {
        return $this->llamadaModel->obtenerLlamadasPorFisioterapeuta($fisioterapeuta_id);
    }

    /**
     * Obtiene todas las llamadas de un cliente
     */
    public function obtenerLlamadasPorCliente($cliente_id) {
        return $this->llamadaModel->obtenerLlamadasPorCliente($cliente_id);
    }

    /**
     * Obtiene una llamada por su ID
     */
    public function obtenerLlamadaPorId($id) {
        return $this->llamadaModel->obtenerLlamadaPorId($id);
    }

    /**
     * Actualiza el estado de una llamada
     */
    public function actualizarEstadoLlamada($id, $estado) {
        // Validar estado
        $estadosValidos = ['activo', 'completado', 'cancelado'];
        if (!in_array($estado, $estadosValidos)) {
            return [
                'success' => false,
                'message' => 'Estado no válido'
            ];
        }

        return $this->llamadaModel->actualizarEstadoLlamada($id, $estado);
    }

    /**
     * Elimina una llamada
     */
    public function eliminarLlamada($id) {
        return $this->llamadaModel->eliminarLlamada($id);
    }

    /**
     * Obtiene todos los clientes para el selector
     */
    public function obtenerClientes() {
        // Crear una instancia del controlador de usuario para usar su método
        $usuarioController = new Usuario_Controller();
        return $usuarioController->obtenerUsuariosPorTipo('cliente');
    }
}
?>
