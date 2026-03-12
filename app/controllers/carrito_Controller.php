<?php
require_once __DIR__ . '/../models/Carrito.php';

class CarritoController {
    private $carrito;

    public function __construct() {
        $this->carrito = new Carrito();
    }
    
    /**
     * Agrega un servicio al carrito
     * @param array $servicio Datos del servicio a agregar
     * @return array Resultado de la operación
     */
    public function agregarServicio($servicio) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                return [
                    'success' => false,
                    'message' => 'Debes iniciar sesión para agregar servicios al carrito'
                ];
            }

            $id_usuario = $_SESSION['usuario_id'];
            
            // Obtener el precio del servicio según el tipo
            $precio = $this->obtenerPrecioServicio($servicio['tipo_servicio']);

            if ($precio === false) {
                return [
                    'success' => false,
                    'message' => 'Tipo de servicio no válido'
                ];
            }

            // Crear el item del carrito
            $item = [
                'id_usuario' => $id_usuario,
                'tipo' => 'servicio',
                'id_item' => uniqid('serv_'),
                'cantidad' => 1,
                'precio' => $precio,
                'fecha' => $servicio['fecha_preferida'],
                'hora' => $servicio['hora_preferida'],
                'descripcion' => $servicio['motivo_consulta'],
                'tipo_servicio' => $servicio['tipo_servicio']
            ];

            // Agregar al carrito usando el modelo
            $resultado = $this->carrito->agregarItem($item);

            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Servicio agregado al carrito correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al agregar el servicio al carrito'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en agregarServicio: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al procesar la solicitud: ' . $e->getMessage()
            ];
        }
    }

    private function obtenerPrecioServicio($tipo_servicio) {
        // Precios fijos para cada tipo de servicio
        $precios = [
            'fisioterapia_virtual' => 20.00,
            'seguimiento_ejercicios' => 40.00,
            'consulta_especializada' => 60.00,
            'valoracion_inicial' => 45.00
        ];
    
        return isset($precios[$tipo_servicio]) ? $precios[$tipo_servicio] : false;
    }

    public function agregarProducto($usuarioId, $productoId, $cantidad) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                return ['success' => false, 'error' => 'Debes iniciar sesión para agregar productos al carrito'];
            }

            if ($cantidad <= 0) {
                return ['success' => false, 'error' => 'La cantidad debe ser mayor a 0'];
            }

            $resultado = $this->carrito->agregarProducto($usuarioId, $productoId, $cantidad);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Producto agregado al carrito correctamente'];
            } else {
                return ['success' => false, 'error' => 'Error al agregar el producto al carrito'];
            }
        } catch (Exception $e) {
            error_log("Error en agregarProducto: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno del servidor'];
        }
    }

    /**
     * Obtiene todos los items del carrito de un usuario, incluyendo productos, citas y servicios
     * @param int $usuarioId ID del usuario
     * @return array Resultado con éxito/error, items y total
     */
    public function obtenerCarrito($usuarioId) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                error_log("Error: Usuario no está logueado en obtenerCarrito");
                return ['success' => false, 'error' => 'Debes iniciar sesión para ver el carrito'];
            }

            error_log("Obteniendo carrito para usuario ID: " . $usuarioId);
            
            // Obtener todos los items del carrito (productos y servicios)
            $items = $this->carrito->obtenerCarrito($usuarioId);
            error_log("Items obtenidos del carrito: " . print_r($items, true));
            
            // Obtener específicamente las citas
            $citasDirectas = $this->carrito->obtenerCitasDirectas($usuarioId);
            error_log("Citas directas obtenidas: " . print_r($citasDirectas, true));
            
            // Verificar si hay citas en los items del carrito
            $citasExistentes = array_filter($items, function($item) {
                return isset($item['tipo']) && $item['tipo'] === 'cita';
            });
            
            // Si no hay citas en los items pero sí en citasDirectas, agregarlas
            if (count($citasExistentes) === 0 && count($citasDirectas) > 0) {
                error_log("Agregando " . count($citasDirectas) . " citas al array de items");
                $items = array_merge($items, $citasDirectas);
            }
            
            // Calcular el total del carrito
            $total = $this->carrito->obtenerTotal($usuarioId);
            error_log("Total calculado del carrito: " . $total);
            
            error_log("Total de items devueltos por el controlador: " . count($items));
            error_log("Items finales: " . print_r($items, true));

            return [
                'success' => true,
                'items' => $items,
                'total' => $total
            ];
        } catch (Exception $e) {
            error_log("Error en obtenerCarrito: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno del servidor: ' . $e->getMessage()];
        }
    }

    public function actualizarCantidad($usuarioId, $productoId, $cantidad) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                return ['success' => false, 'error' => 'Debes iniciar sesión para modificar el carrito'];
            }

            if ($cantidad <= 0) {
                return ['success' => false, 'error' => 'La cantidad debe ser mayor a 0'];
            }

            $resultado = $this->carrito->actualizarCantidad($usuarioId, $productoId, $cantidad);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Cantidad actualizada correctamente'];
            } else {
                return ['success' => false, 'error' => 'Error al actualizar la cantidad'];
            }
        } catch (Exception $e) {
            error_log("Error en actualizarCantidad: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno del servidor'];
        }
    }

    public function eliminarProducto($usuarioId, $productoId) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                return ['success' => false, 'error' => 'Debes iniciar sesión para modificar el carrito'];
            }

            $resultado = $this->carrito->eliminarProducto($usuarioId, $productoId);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Producto eliminado del carrito correctamente'];
            } else {
                return ['success' => false, 'error' => 'Error al eliminar el producto del carrito'];
            }
        } catch (Exception $e) {
            error_log("Error en eliminarProducto: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno del servidor'];
        }
    }
    
    public function eliminarCita($usuarioId, $citaId) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                return ['success' => false, 'error' => 'Debes iniciar sesión para modificar el carrito'];
            }

            $resultado = $this->carrito->eliminarCita($usuarioId, $citaId);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Cita eliminada del carrito correctamente'];
            } else {
                return ['success' => false, 'error' => 'Error al eliminar la cita del carrito'];
            }
        } catch (Exception $e) {
            error_log("Error en eliminarCita: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno del servidor'];
        }
    }

    public function vaciarCarrito($usuarioId) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                return ['success' => false, 'error' => 'Debes iniciar sesión para modificar el carrito'];
            }

            $resultado = $this->carrito->vaciarCarrito($usuarioId);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Carrito vaciado correctamente'];
            } else {
                return ['success' => false, 'error' => 'Error al vaciar el carrito'];
            }
        } catch (Exception $e) {
            error_log("Error en vaciarCarrito: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno del servidor'];
        }
    }
    
    public function obtenerCantidadTotal($usuarioId) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                return 0;
            }
            
            return $this->carrito->obtenerCantidadTotal($usuarioId);
        } catch (Exception $e) {
            error_log("Error en obtenerCantidadTotal: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Elimina un servicio del carrito
     * @param int $usuarioId ID del usuario
     * @param int $id ID del servicio en el carrito
     * @return array Resultado de la operación
     */
    public function eliminarItem($usuarioId, $id) {
        try {
            if (!isset($_SESSION['usuario_id'])) {
                return ['success' => false, 'error' => 'Debes iniciar sesión para modificar el carrito'];
            }

            $resultado = $this->carrito->eliminarItem($usuarioId, $id);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Item eliminado del carrito correctamente'];
            } else {
                return ['success' => false, 'error' => 'Error al eliminar el item del carrito'];
            }
        } catch (Exception $e) {
            error_log("Error en eliminarItem: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error interno del servidor'];
        }
    }
}