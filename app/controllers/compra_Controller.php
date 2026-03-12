<?php
require_once dirname(dirname(__FILE__)) . '/models/Compra.php';

class Compra_Controller {
    private $compraModel;
    
    public function __construct() {
        $this->compraModel = new Compra();
    }
    
    /**
     * Obtiene todas las compras de un usuario
     */
    public function obtenerComprasUsuario($id_usuario) {
        return $this->compraModel->obtenerComprasUsuario($id_usuario);
    }
    
    /**
     * Obtiene una compra específica por su ID
     */
    public function obtenerCompra($id_compra) {
        return $this->compraModel->obtenerCompra($id_compra);
    }
    
    /**
     * Crea una nueva compra
     */
    public function crearCompra($datos) {
        // Validar datos
        if (empty($datos['id_usuario']) || empty($datos['total']) || empty($datos['productos'])) {
            return [
                'success' => false,
                'message' => 'Faltan datos obligatorios para crear la compra'
            ];
        }
        
        $id_compra = $this->compraModel->crearCompra($datos);
        
        if ($id_compra) {
            return [
                'success' => true,
                'message' => 'Compra creada correctamente',
                'id_compra' => $id_compra
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Error al crear la compra'
            ];
        }
    }
    
    /**
     * Actualiza el estado de una compra
     */
    public function actualizarEstadoCompra($id_compra, $estado) {
        $resultado = $this->compraModel->actualizarEstadoCompra($id_compra, $estado);
        
        if ($resultado) {
            return [
                'success' => true,
                'message' => 'Estado de compra actualizado correctamente'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Error al actualizar el estado de la compra'
            ];
        }
    }
    
    /**
     * Actualiza la información de seguimiento de una compra
     */
    public function actualizarSeguimientoCompra($id_compra, $numero_seguimiento) {
        $resultado = $this->compraModel->actualizarSeguimientoCompra($id_compra, $numero_seguimiento);
        
        if ($resultado) {
            return [
                'success' => true,
                'message' => 'Información de seguimiento actualizada correctamente'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Error al actualizar la información de seguimiento'
            ];
        }
    }
}
?>
