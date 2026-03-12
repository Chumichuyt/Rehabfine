<?php
require_once 'Conexion.php';

class Carrito {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::getInstance()->conectar();
    }

    public function agregarProducto($usuarioId, $productoId, $cantidad) {
        try {
            // Registrar los datos recibidos para depuración
            error_log("Agregando producto - Usuario: $usuarioId, Producto: $productoId, Cantidad: $cantidad");
            
            // Verificar si la conexión está activa
            if (!$this->conexion) {
                error_log("Error: No hay conexión a la base de datos");
                $this->conexion = Conexion::getInstance()->conectar();
                if (!$this->conexion) {
                    error_log("Error: No se pudo establecer la conexión a la base de datos");
                    return false;
                }
            }
            
            // Verificar si el producto existe
            $sqlProducto = "SELECT id_producto, precio FROM productos WHERE id_producto = ?";
            $stmtProducto = $this->conexion->prepare($sqlProducto);
            $stmtProducto->execute([$productoId]);
            $producto = $stmtProducto->fetch(\PDO::FETCH_ASSOC);
            
            if (!$producto) {
                error_log("Error: El producto con ID $productoId no existe");
                return false;
            }
            
            $precio = $producto['precio'];
            error_log("Precio del producto $productoId: $precio");
            
            // Verificar si el producto ya está en el carrito
            $sql = "SELECT id FROM carrito WHERE usuario_id = ? AND producto_id = ? AND tipo = 'producto'";
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$usuarioId, $productoId]);
            $item = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($item) {
                // Actualizar cantidad si el producto ya existe
                $sql = "UPDATE carrito SET cantidad = cantidad + ? WHERE usuario_id = ? AND producto_id = ? AND tipo = 'producto'";
                $stmt = $this->conexion->prepare($sql);
                $result = $stmt->execute([$cantidad, $usuarioId, $productoId]);
                error_log("Producto actualizado en carrito: " . ($result ? "Éxito" : "Error"));
                return $result;
            } else {
                // Insertar nuevo item
                $sql = "INSERT INTO carrito (usuario_id, producto_id, cantidad, precio, tipo) VALUES (?, ?, ?, ?, 'producto')";
                $stmt = $this->conexion->prepare($sql);
                $result = $stmt->execute([$usuarioId, $productoId, $cantidad, $precio]);
                
                if (!$result) {
                    error_log("Error al insertar en carrito: " . print_r($stmt->errorInfo(), true));
                } else {
                    error_log("Producto agregado al carrito correctamente. ID: " . $this->conexion->lastInsertId());
                }
                
                return $result;
            }
        } catch (\PDOException $e) {
            error_log("Error en agregarProducto: " . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            error_log("Excepción general en agregarProducto: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerCarrito($usuarioId) {
        try {
            error_log("Obteniendo carrito para usuario: $usuarioId");
            
            // Registrar estado de la conexión
            if (!$this->conexion) {
                error_log("Error: No hay conexión a la base de datos en obtenerCarrito");
                $this->conexion = Conexion::getInstance()->conectar();
                if (!$this->conexion) {
                    error_log("Error: No se pudo establecer la conexión a la base de datos en obtenerCarrito");
                    return [];
                }
            }
            
            // Consulta mejorada para obtener productos con JOIN
            $sqlCarritoProductos = "SELECT c.*, p.nombre, p.imagen_url, p.precio as precio_producto 
                                  FROM carrito c 
                                  INNER JOIN productos p ON c.producto_id = p.id_producto 
                                  WHERE c.usuario_id = ? AND c.tipo = 'producto'";
            $stmtCarrito = $this->conexion->prepare($sqlCarritoProductos);
            $stmtCarrito->execute([$usuarioId]);
            $productosCarrito = $stmtCarrito->fetchAll(\PDO::FETCH_ASSOC);
            
            error_log("Productos encontrados en carrito: " . print_r($productosCarrito, true));
            
            $productos = [];
            foreach ($productosCarrito as $producto) {
                $producto['tipo'] = 'producto';
                $producto['precio'] = $producto['precio_producto'];
                $productos[] = $producto;
            }
            
            // Obtener citas del carrito
            $sqlCitas = "SELECT c.*, 'cita' as tipo, 'Cita Virtual' as nombre 
                        FROM carrito c 
                        WHERE c.usuario_id = ? AND c.tipo = 'cita'";
            $stmtCitas = $this->conexion->prepare($sqlCitas);
            $stmtCitas->execute([$usuarioId]);
            $citas = $stmtCitas->fetchAll(\PDO::FETCH_ASSOC);
            
            // Obtener servicios del carrito
            $sqlServicios = "SELECT c.*, 'servicio' as tipo 
                           FROM carrito c 
                           WHERE c.usuario_id = ? AND c.tipo = 'servicio'";
            $stmtServicios = $this->conexion->prepare($sqlServicios);
            $stmtServicios->execute([$usuarioId]);
            $servicios = $stmtServicios->fetchAll(\PDO::FETCH_ASSOC);
            
            // Combinar resultados
            $items = array_merge($productos, $citas, $servicios);
            
            error_log("Total items en carrito: " . count($items));
            error_log("Items finales: " . print_r($items, true));
            
            return $items;
        } catch (\PDOException $e) {
            error_log("Error en obtenerCarrito: " . $e->getMessage());
            return [];
        }
    }

    public function actualizarCantidad($usuarioId, $productoId, $cantidad) {
        try {
            $sql = "UPDATE carrito SET cantidad = ? WHERE usuario_id = ? AND producto_id = ?";
            $stmt = $this->conexion->prepare($sql);
            return $stmt->execute([$cantidad, $usuarioId, $productoId]);
        } catch (\PDOException $e) {
            error_log("Error en actualizarCantidad: " . $e->getMessage());
            throw new \Exception("Error al actualizar la cantidad");
        }
    }

    public function eliminarProducto($usuarioId, $productoId) {
        try {
            $sql = "DELETE FROM carrito WHERE usuario_id = ? AND producto_id = ? AND tipo = 'producto'";
            $stmt = $this->conexion->prepare($sql);
            return $stmt->execute([$usuarioId, $productoId]);
        } catch (\PDOException $e) {
            error_log("Error en eliminarProducto: " . $e->getMessage());
            return false;
        }
    }
    
    public function eliminarCita($usuarioId, $citaId) {
        try {
            $sql = "DELETE FROM carrito WHERE usuario_id = ? AND cita_id = ? AND tipo = 'cita'";
            $stmt = $this->conexion->prepare($sql);
            return $stmt->execute([$usuarioId, $citaId]);
        } catch (\PDOException $e) {
            error_log("Error en eliminarCita: " . $e->getMessage());
            return false;
        }
    }

    public function vaciarCarrito($usuarioId) {
        try {
            $sql = "DELETE FROM carrito WHERE usuario_id = ?";
            $stmt = $this->conexion->prepare($sql);
            return $stmt->execute([$usuarioId]);
        } catch (\PDOException $e) {
            error_log("Error en vaciarCarrito: " . $e->getMessage());
            throw new \Exception("Error al vaciar el carrito");
        }
    }
    
    /**
     * Calcula el total del carrito para un usuario
     * @param int $usuarioId ID del usuario
     * @return float Total del carrito
     */
    public function obtenerTotal($usuarioId) {
        try {
            // Consulta para obtener la suma de (precio * cantidad) de todos los items del carrito
            $sql = "SELECT SUM(precio * cantidad) as total FROM carrito WHERE usuario_id = ?";
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$usuarioId]);
            $resultado = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            // Si no hay items, devolver 0
            if (!$resultado || $resultado['total'] === null) {
                return 0.00;
            }
            
            return (float) $resultado['total'];
        } catch (\PDOException $e) {
            error_log("Error en obtenerTotal: " . $e->getMessage());
            return 0.00; // En caso de error, devolver 0
        }
    }
    
    /**
     * Obtiene todas las citas del carrito de un usuario específico
     * @param int $usuarioId ID del usuario
     * @return array Array con las citas del carrito
     */
    public function obtenerCitasDirectas($usuarioId) {
        try {
            // Verificar la conexión a la base de datos
            if (!$this->conexion) {
                $this->conexion = Conexion::getInstance()->conectar();
                if (!$this->conexion) {
                    error_log("Error: No se pudo establecer la conexión a la base de datos en obtenerCitasDirectas");
                    return [];
                }
            }
            
            // Consulta mejorada con INNER JOIN para obtener todos los datos de una sola vez
            $sql = "SELECT 
                    c.id as carrito_id, 
                    c.usuario_id, 
                    c.cita_id, 
                    c.cantidad, 
                    c.precio, 
                    'cita' as tipo, 
                    ct.fecha, 
                    ct.hora, 
                    ct.tipo_sesion, 
                    ct.notas, 
                    ct.estado,
                    'Cita Virtual' as nombre 
                FROM carrito c 
                INNER JOIN citas ct ON c.cita_id = ct.id_cita 
                WHERE c.usuario_id = ? AND c.tipo = 'cita'";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$usuarioId]);
            $citas = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            error_log("obtenerCitasDirectas: Encontradas " . count($citas) . " citas en carrito con INNER JOIN");
            
            // Si no se encontraron citas con INNER JOIN, intentar obtener solo las entradas del carrito
            if (count($citas) === 0) {
                $sqlCarrito = "SELECT c.*, 'cita' as tipo, 'Cita Virtual' as nombre 
                              FROM carrito c 
                              WHERE c.usuario_id = ? AND c.tipo = 'cita'";
                $stmtCarrito = $this->conexion->prepare($sqlCarrito);
                $stmtCarrito->execute([$usuarioId]);
                $citasCarrito = $stmtCarrito->fetchAll(\PDO::FETCH_ASSOC);
                
                error_log("obtenerCitasDirectas: Encontradas " . count($citasCarrito) . " citas solo en tabla carrito");
                
                // Para cada cita en el carrito, intentar obtener sus detalles
                foreach ($citasCarrito as &$cita) {
                    if (!empty($cita['cita_id'])) {
                        $sqlDetalle = "SELECT fecha, hora, tipo_sesion, notas, estado FROM citas WHERE id_cita = ?";
                        $stmtDetalle = $this->conexion->prepare($sqlDetalle);
                        $stmtDetalle->execute([$cita['cita_id']]);
                        $detalle = $stmtDetalle->fetch(\PDO::FETCH_ASSOC);
                        
                        if ($detalle) {
                            $cita = array_merge($cita, $detalle);
                            error_log("Detalles recuperados para cita ID: " . $cita['cita_id']);
                        } else {
                            error_log("No se encontraron detalles para la cita ID: " . $cita['cita_id'] . ". Posible inconsistencia en la base de datos.");
                            
                            // Intentar verificar si la cita existe en la tabla citas
                            $sqlVerificar = "SELECT COUNT(*) FROM citas WHERE id_cita = ?";
                            $stmtVerificar = $this->conexion->prepare($sqlVerificar);
                            $stmtVerificar->execute([$cita['cita_id']]);
                            $existe = $stmtVerificar->fetchColumn();
                            
                            if ($existe == 0) {
                                error_log("La cita ID: " . $cita['cita_id'] . " no existe en la tabla citas. Posible error de integridad referencial.");
                            }
                        }
                    }
                }
                
                $citas = $citasCarrito;
            }
            
            // Asegurarse de que todas las citas tengan los campos necesarios
            foreach ($citas as &$cita) {
                // Asegurar que el tipo esté correctamente establecido
                $cita['tipo'] = 'cita';
                // Asegurar que tenga un nombre para mostrar
                if (!isset($cita['nombre'])) {
                    $cita['nombre'] = 'Cita Virtual';
                }
                // Formatear fecha y hora para visualización si existen
                if (isset($cita['fecha']) && isset($cita['hora'])) {
                    $cita['descripcion'] = 'Fecha: ' . date('d/m/Y', strtotime($cita['fecha'])) . ' - Hora: ' . $cita['hora'];
                }
            }
            
            error_log("obtenerCitasDirectas: Devolviendo " . count($citas) . " citas finales");
            return $citas;
        } catch (\PDOException $e) {
            error_log("Error en obtenerCitasDirectas: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Agrega un servicio al carrito
     * @param int $usuarioId ID del usuario
     * @param string $tipoServicio Tipo de servicio (fisioterapia_virtual, seguimiento_ejercicios, etc.)
     * @param float $precio Precio del servicio
     * @param string $fechaPreferida Fecha preferida para el servicio (opcional)
     * @param string $horaPreferida Hora preferida para el servicio (opcional)
     * @param string $descripcionServicio Descripción o motivo de la consulta (opcional)
     * @return mixed ID del servicio agregado si se agregó correctamente, False en caso contrario
     */
    public function agregarServicio($usuarioId, $tipoServicio, $precio, $fechaPreferida = null, $horaPreferida = null, $descripcionServicio = null) {
        try {
            error_log("Agregando servicio - Usuario: $usuarioId, Tipo: $tipoServicio, Precio: $precio");
            
            // Verificar si la conexión está activa
            if (!$this->conexion) {
                error_log("Error: No hay conexión a la base de datos");
                $this->conexion = Conexion::getInstance()->conectar();
                if (!$this->conexion) {
                    error_log("Error: No se pudo establecer la conexión a la base de datos");
                    return false;
                }
            }
            
            // Crear un nombre descriptivo para el servicio
            $nombreServicio = $this->obtenerNombreServicio($tipoServicio);
            if ($fechaPreferida && $horaPreferida) {
                $nombreServicio .= " - " . date('d/m/Y', strtotime($fechaPreferida)) . " " . $horaPreferida;
            }
            
            // Insertar el servicio en el carrito
            $sql = "INSERT INTO carrito (usuario_id, producto_id, cantidad, precio, tipo, nombre_servicio, fecha_servicio, hora_servicio, descripcion_servicio, tipo_servicio) 
                   VALUES (?, 0, 1, ?, 'servicio', ?, ?, ?, ?, ?)";
            $stmt = $this->conexion->prepare($sql);
            $result = $stmt->execute([
                $usuarioId, 
                $precio, 
                $nombreServicio, 
                $fechaPreferida, 
                $horaPreferida, 
                $descripcionServicio, 
                $tipoServicio
            ]);
            
            if (!$result) {
                error_log("Error al insertar servicio en carrito: " . print_r($stmt->errorInfo(), true));
                return false;
            } else {
                $servicioId = $this->conexion->lastInsertId();
                error_log("Servicio agregado al carrito correctamente. ID: " . $servicioId);
                return $servicioId;
            }
        } catch (\PDOException $e) {
            error_log("Error en agregarServicio: " . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            error_log("Excepción general en agregarServicio: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene un nombre descriptivo para el tipo de servicio
     * @param string $tipoServicio Tipo de servicio
     * @return string Nombre descriptivo del servicio
     */
    private function obtenerNombreServicio($tipoServicio) {
        $nombres = [
            'fisioterapia_virtual' => 'Sesión de Fisioterapia Virtual',
            'seguimiento_ejercicios' => 'Seguimiento de Ejercicios',
            'consulta_especializada' => 'Consulta Especializada',
            'valoracion_inicial' => 'Valoración Inicial'
        ];
        
        return isset($nombres[$tipoServicio]) ? $nombres[$tipoServicio] : 'Servicio de Fisioterapia';
    }
    
    /**
     * Elimina un item del carrito por su ID
     * @param int $usuarioId ID del usuario
     * @param int $id ID del item en el carrito
     * @return bool True si se eliminó correctamente, False en caso contrario
     */
    public function eliminarItem($usuarioId, $id) {
        try {
            $sql = "DELETE FROM carrito WHERE id = ? AND usuario_id = ?";
            $stmt = $this->conexion->prepare($sql);
            $result = $stmt->execute([$id, $usuarioId]);
            
            if (!$result) {
                error_log("Error al eliminar item del carrito: " . print_r($stmt->errorInfo(), true));
            } else {
                error_log("Item eliminado del carrito correctamente. ID: $id");
            }
            
            return $result;
        } catch (\PDOException $e) {
            error_log("Error en eliminarItem: " . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            error_log("Excepción general en eliminarItem: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene la cantidad total de items en el carrito de un usuario
     * @param int $usuarioId ID del usuario
     * @return int Cantidad total de items en el carrito
     */
    public function obtenerCantidadTotal($usuarioId) {
        try {
            $sql = "SELECT SUM(cantidad) as total FROM carrito WHERE usuario_id = ?";
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$usuarioId]);
            $resultado = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            return $resultado['total'] ? intval($resultado['total']) : 0;
        } catch (\PDOException $e) {
            error_log("Error en obtenerCantidadTotal: " . $e->getMessage());
            return 0;
        } catch (\Exception $e) {
            error_log("Excepción general en obtenerCantidadTotal: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Agrega un item al carrito
     * @param array $item Datos del item a agregar
     * @return bool Resultado de la operación
     */
    public function agregarItem($item) {
        try {
            // Validar datos requeridos
            if (!isset($item['id_usuario']) || !isset($item['tipo'])) {
                error_log("Error: Faltan datos requeridos en agregarItem");
                return false;
            }

            // Insertar en la tabla del carrito
            $query = "INSERT INTO carrito (
                usuario_id, 
                tipo, 
                cantidad, 
                precio, 
                fecha, 
                hora, 
                descripcion, 
                tipo_servicio
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->conexion->prepare($query);
            $resultado = $stmt->execute([
                $item['id_usuario'],
                $item['tipo'],
                $item['cantidad'] ?? 1,
                $item['precio'] ?? 0,
                $item['fecha'] ?? null,
                $item['hora'] ?? null,
                $item['descripcion'] ?? null,
                $item['tipo_servicio'] ?? null
            ]);

            if (!$resultado) {
                error_log("Error al insertar en carrito: " . print_r($stmt->errorInfo(), true));
                return false;
            }

            error_log("Item agregado al carrito correctamente: " . print_r($item, true));
            return true;

        } catch (PDOException $e) {
            error_log("Error PDO en agregarItem: " . $e->getMessage());
            return false;
        } catch (Exception $e) {
            error_log("Error general en agregarItem: " . $e->getMessage());
            return false;
        }
    }
}
?> 
