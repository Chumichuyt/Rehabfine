<?php
require_once 'Conexion.php';

class Compra {
    private $db;
    
    public function __construct() {
        $this->db = Conexion::getInstance()->conectar();
    }
    
    /**
     * Verifica si un usuario ha realizado compras de sesiones de fisioterapia
     */
    public function tieneSesionesFisioterapia($id_usuario) {
        try {
            // Verificar si el usuario tiene citas en la tabla citas
            $query = "SELECT COUNT(*) FROM citas WHERE usuario_id = ? AND estado != 'Cancelada'"; 
            $stmt = $this->db->prepare($query);
            $stmt->execute([$id_usuario]);
            $count = $stmt->fetchColumn();
            
            return $count > 0;
        } catch (PDOException $e) {
            error_log("Error al verificar sesiones de fisioterapia: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene todas las compras de un usuario
     */
    public function obtenerComprasUsuario($id_usuario) {
        try {
            $query = "SELECT * FROM compras_realizadas WHERE id_usuario = ? ORDER BY fecha_compra DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$id_usuario]);
            $compras = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Para cada compra, obtener sus detalles
            foreach ($compras as &$compra) {
                $compra['detalles'] = $this->obtenerDetallesCompra($compra['id_compra']);
            }
            
            return $compras;
        } catch (PDOException $e) {
            error_log("Error al obtener compras del usuario: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene los detalles de una compra específica
     */
    public function obtenerDetallesCompra($id_compra) {
        try {
            $detalles = [];
            
            // Primero verificamos si existe la tabla detalle_compra (singular)
            $checkTableQuery = "SHOW TABLES LIKE 'detalle_compra'";
            $checkTableStmt = $this->db->prepare($checkTableQuery);
            $checkTableStmt->execute();
            $tablaSingular = $checkTableStmt->fetchColumn();
            
            // Verificamos si existe la tabla detalles_compra (plural)
            $checkTablePluralQuery = "SHOW TABLES LIKE 'detalles_compra'";
            $checkTablePluralStmt = $this->db->prepare($checkTablePluralQuery);
            $checkTablePluralStmt->execute();
            $tablaPlural = $checkTablePluralStmt->fetchColumn();
            
            error_log("Verificación de tablas - detalle_compra: " . ($tablaSingular ? 'Existe' : 'No existe') . 
                     ", detalles_compra: " . ($tablaPlural ? 'Existe' : 'No existe'));
            
            // Determinamos qué tabla usar
            $tablaDetalles = $tablaSingular ? 'detalle_compra' : ($tablaPlural ? 'detalles_compra' : 'detalle_compra');
            
            // Mejorada la consulta para obtener más información del producto
            $query = "SELECT dc.*, p.nombre as nombre_producto, p.imagen_url, p.descripcion, p.precio, 
                             p.imagen as imagen_producto
                      FROM $tablaDetalles dc
                      LEFT JOIN productos p ON dc.id_producto = p.id_producto
                      WHERE dc.id_compra = ?";
            
            error_log("Consultando tabla: $tablaDetalles para compra ID: $id_compra");
            $stmt = $this->db->prepare($query);
            $stmt->execute([$id_compra]);
            $detallesProductos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Registrar información para depuración
            if (empty($detallesProductos)) {
                error_log("No se encontraron detalles de productos para la compra ID: $id_compra en la tabla $tablaDetalles");
                
                // Verificar si existen registros en la tabla de detalles
                $checkQuery = "SELECT * FROM $tablaDetalles WHERE id_compra = ?";
                $checkStmt = $this->db->prepare($checkQuery);
                $checkStmt->execute([$id_compra]);
                $detallesCrudos = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
                
                error_log("Registros crudos en $tablaDetalles para compra ID $id_compra: " . json_encode($detallesCrudos));
                
                // Verificar si hay productos en la tabla productos
                $productosQuery = "SELECT * FROM productos";
                $productosStmt = $this->db->query($productosQuery);
                $todosLosProductos = $productosStmt->fetchAll(PDO::FETCH_ASSOC);
                error_log("Total de productos en la base de datos: " . count($todosLosProductos));
                
                // Si hay registros pero no se encontraron en el JOIN, intentar obtener los datos de otra manera
                if (!empty($detallesCrudos)) {
                    $detallesProductos = [];
                    foreach ($detallesCrudos as $detalle) {
                        $productoQuery = "SELECT * FROM productos WHERE id_producto = ?";
                        $productoStmt = $this->db->prepare($productoQuery);
                        $productoStmt->execute([$detalle['id_producto']]);
                        $producto = $productoStmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($producto) {
                            $detalle['nombre_producto'] = $producto['nombre'];
                            $detalle['imagen_url'] = $producto['imagen'] ?? $producto['imagen_url'] ?? '';
                            $detalle['descripcion'] = $producto['descripcion'] ?? '';
                            $detalle['precio'] = $detalle['precio_unitario'] ?? $producto['precio'] ?? 0;
                            $detallesProductos[] = $detalle;
                        }
                    }
                    error_log("Productos recuperados manualmente: " . json_encode($detallesProductos));
                }
            } else {
                error_log("Se encontraron " . count($detallesProductos) . " detalles de productos para la compra ID: $id_compra");
                error_log("Detalles de productos: " . json_encode($detallesProductos));
                $detalles = $detallesProductos;
            }
            
            // Verificar si existe la tabla detalle_cita_compra
            $checkCitaTableQuery = "SHOW TABLES LIKE 'detalle_cita_compra'";
            $checkCitaTableStmt = $this->db->prepare($checkCitaTableQuery);
            $checkCitaTableStmt->execute();
            $tablaCitaExiste = $checkCitaTableStmt->fetchColumn();
            
            // Inicializar array de detalles de citas
            $detallesCitas = [];
            
            if ($tablaCitaExiste) {
                try {
                    // Obtener detalles de citas asociadas a la compra
                    $queryCitas = "SELECT dcc.*, c.fecha, c.hora, c.tipo_sesion, c.notas, 
                                   'Consulta de Fisioterapia' as nombre_servicio,
                                   u.nombre as nombre_fisioterapeuta, u.apellidos as apellidos_fisioterapeuta,
                                   1 as cantidad, dcc.precio as precio_unitario
                                   FROM detalle_cita_compra dcc
                                   JOIN citas c ON dcc.id_cita = c.id_cita
                                   LEFT JOIN usuarios u ON c.fisioterapeuta_id = u.id_usuario
                                   WHERE dcc.id_compra = ?";
                    
                    $stmtCitas = $this->db->prepare($queryCitas);
                    $stmtCitas->execute([$id_compra]);
                    $detallesCitas = $stmtCitas->fetchAll(PDO::FETCH_ASSOC);
                    error_log("Detalles de citas encontrados: " . count($detallesCitas));
                } catch (PDOException $e) {
                    error_log("Error al obtener detalles de citas: " . $e->getMessage());
                }
                
                if (!empty($detallesCitas)) {
                    error_log("Se encontraron " . count($detallesCitas) . " detalles de citas para la compra ID: $id_compra");
                    
                    // Formatear los detalles de citas para que sean compatibles con el formato de productos
                    foreach ($detallesCitas as &$cita) {
                        $cita['id_detalle'] = $cita['id'] ?? 0;
                        $cita['id_producto'] = 0; // No es un producto
                        $cita['nombre_producto'] = $cita['nombre_servicio'];
                        $cita['subtotal'] = $cita['precio'];
                        $cita['es_cita'] = true;
                        $cita['fecha_formateada'] = date('d/m/Y', strtotime($cita['fecha']));
                        $cita['hora_formateada'] = date('H:i', strtotime($cita['hora']));
                    }
                    
                    // Añadir las citas a los detalles
                    $detalles = array_merge($detalles, $detallesCitas);
                }
            } else {
                error_log("La tabla detalle_cita_compra no existe. No se pueden obtener detalles de citas.");
                
                // Verificar si hay citas con pedido_id igual al id_compra
                $checkCitasQuery = "SHOW COLUMNS FROM citas LIKE 'pedido_id'";
                $checkCitasStmt = $this->db->prepare($checkCitasQuery);
                $checkCitasStmt->execute();
                $columnaPedidoIdExiste = $checkCitasStmt->fetchColumn();
                
                if ($columnaPedidoIdExiste) {
                    $queryCitasDirectas = "SELECT c.id, c.fecha, c.hora, c.tipo_sesion, c.notas, 
                                          'Consulta de Fisioterapia' as nombre_servicio,
                                          u.nombre as nombre_fisioterapeuta, u.apellidos as apellidos_fisioterapeuta,
                                          1 as cantidad, 50.00 as precio_unitario, 50.00 as precio
                                          FROM citas c
                                          LEFT JOIN usuarios u ON c.fisioterapeuta_id = u.id_usuario
                                          WHERE c.pedido_id = ?";
                    
                    $stmtCitasDirectas = $this->db->prepare($queryCitasDirectas);
                    $stmtCitasDirectas->execute([$id_compra]);
                    $detallesCitasDirectas = $stmtCitasDirectas->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (!empty($detallesCitasDirectas)) {
                        error_log("Se encontraron " . count($detallesCitasDirectas) . " citas directas para la compra ID: $id_compra");
                        
                        // Formatear los detalles de citas para que sean compatibles con el formato de productos
                        foreach ($detallesCitasDirectas as &$cita) {
                            $cita['id_detalle'] = $cita['id'] ?? 0;
                            $cita['id_producto'] = 0; // No es un producto
                            $cita['nombre_producto'] = $cita['nombre_servicio'];
                            $cita['subtotal'] = $cita['precio'];
                            $cita['es_cita'] = true;
                            $cita['fecha_formateada'] = date('d/m/Y', strtotime($cita['fecha']));
                            $cita['hora_formateada'] = date('H:i', strtotime($cita['hora']));
                        }
                        
                        // Añadir las citas a los detalles
                        $detalles = array_merge($detalles, $detallesCitasDirectas);
                    }
                }
            }
            
            return $detalles;
        } catch (PDOException $e) {
            error_log("Error al obtener detalles de compra: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene una compra específica por su ID
     */
    public function obtenerCompra($id_compra) {
        try {
            $query = "SELECT * FROM compras_realizadas WHERE id_compra = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$id_compra]);
            $compra = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($compra) {
                // Obtener detalles de la compra
                $detalles = $this->obtenerDetallesCompra($id_compra);
                
                // Si no hay detalles, verificar si hay productos en detalle_compra
                if (empty($detalles)) {
                    $queryProductos = "SELECT dc.*, p.nombre as nombre_producto, p.descripcion, 
                                             COALESCE(p.imagen, p.imagen_url, '') as imagen,
                                             COALESCE(dc.precio_unitario, p.precio, 0) as precio
                                      FROM detalle_compra dc
                                      LEFT JOIN productos p ON dc.id_producto = p.id_producto
                                      WHERE dc.id_compra = ?";
                    
                    $stmtProductos = $this->db->prepare($queryProductos);
                    $stmtProductos->execute([$id_compra]);
                    $productos = $stmtProductos->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (!empty($productos)) {
                        $compra['detalles'] = $productos;
                        error_log("Productos recuperados directamente: " . json_encode($productos));
                    } else {
                        $compra['detalles'] = [];
                        error_log("No se encontraron productos para la compra ID: $id_compra");
                    }
                } else {
                    $compra['detalles'] = $detalles;
                }
                
                error_log("Detalles de la compra ID $id_compra: " . json_encode($compra['detalles']));
            }
            
            return $compra;
        } catch (PDOException $e) {
            error_log("Error al obtener compra: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return null;
        }
    }
    
    /**
     * Crea una nueva compra
     */
    public function crearCompra($datos) {
        try {
            // Verificar que la conexión a la base de datos esté activa
            if (!$this->db) {
                error_log("Error: No hay conexión a la base de datos en crearCompra");
                $this->db = Conexion::getInstance()->conectar();
                if (!$this->db) {
                    error_log("Error crítico: No se pudo establecer la conexión a la base de datos");
                    return false;
                }
            }
            
            $this->db->beginTransaction();
            
            // Insertar en la tabla compras_realizadas
            $query = "INSERT INTO compras_realizadas (id_usuario, fecha_compra, total, estado, metodo_pago, direccion_envio) 
                      VALUES (?, NOW(), ?, ?, ?, ?)";            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                $datos['id_usuario'],
                $datos['total'],
                $datos['estado'],
                $datos['metodo_pago'],
                $datos['direccion_envio']
            ]);
            
            $id_compra = $this->db->lastInsertId();
            error_log("Compra creada con ID: $id_compra");
            
            // Insertar detalles de la compra (productos)
            if (!empty($datos['productos'])) {
                // Verificar qué tabla de detalles existe
                $checkTableQuery = "SHOW TABLES LIKE 'detalle_compra'";
                $checkTableStmt = $this->db->prepare($checkTableQuery);
                $checkTableStmt->execute();
                $tablaSingular = $checkTableStmt->fetchColumn();
                
                $checkTablePluralQuery = "SHOW TABLES LIKE 'detalles_compra'";
                $checkTablePluralStmt = $this->db->prepare($checkTablePluralQuery);
                $checkTablePluralStmt->execute();
                $tablaPlural = $checkTablePluralStmt->fetchColumn();
                
                error_log("Verificación de tablas para inserción - detalle_compra: " . ($tablaSingular ? 'Existe' : 'No existe') . 
                         ", detalles_compra: " . ($tablaPlural ? 'Existe' : 'No existe'));
                
                // Usar la tabla que existe, o crear detalle_compra si ninguna existe
                $tablaDetalles = $tablaSingular ? 'detalle_compra' : ($tablaPlural ? 'detalles_compra' : 'detalle_compra');
                error_log("Insertando detalles en tabla: $tablaDetalles");
                
                $query = "INSERT INTO $tablaDetalles (id_compra, id_producto, cantidad, precio_unitario, subtotal) 
                          VALUES (?, ?, ?, ?, ?)";
                $stmt = $this->db->prepare($query);
                
                foreach ($datos['productos'] as $producto) {
                    // Verificar que el producto exista
                    $checkQuery = "SELECT COUNT(*) FROM productos WHERE id_producto = ?";
                    $checkStmt = $this->db->prepare($checkQuery);
                    $checkStmt->execute([$producto['id_producto']]);
                    $exists = $checkStmt->fetchColumn();
                    
                    if (!$exists) {
                        error_log("ADVERTENCIA: El producto ID {$producto['id_producto']} no existe en la base de datos");
                    }
                    
                    $subtotal = $producto['cantidad'] * $producto['precio_unitario'];
                    error_log("Insertando detalle de compra: Producto ID {$producto['id_producto']}, Cantidad {$producto['cantidad']}, Precio {$producto['precio_unitario']}, Subtotal $subtotal");
                    
                    $stmt->execute([
                        $id_compra,
                        $producto['id_producto'],
                        $producto['cantidad'],
                        $producto['precio_unitario'],
                        $subtotal
                    ]);
                    
                    error_log("Detalle de compra insertado correctamente");
                }
            } else {
                error_log("ADVERTENCIA: No hay productos para insertar en la compra ID: $id_compra");
            }
            
            // Insertar detalles de citas y actualizar las citas con el ID de compra
            if (!empty($datos['citas'])) {
                error_log("Procesando " . count($datos['citas']) . " citas para la compra ID: $id_compra");
                
                // Verificar si existe la tabla detalle_cita_compra, si no, crearla
                $checkCitaTableQuery = "SHOW TABLES LIKE 'detalle_cita_compra'";
                $checkCitaTableStmt = $this->db->prepare($checkCitaTableQuery);
                $checkCitaTableStmt->execute();
                $tablaCitaExiste = $checkCitaTableStmt->fetchColumn();
                
                if (!$tablaCitaExiste) {
                    // Crear la tabla si no existe
                    $createTableQuery = "CREATE TABLE IF NOT EXISTS detalle_cita_compra (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        id_compra INT NOT NULL,
                        id_cita INT NOT NULL,
                        precio DECIMAL(10,2) NOT NULL,
                        FOREIGN KEY (id_compra) REFERENCES compras_realizadas(id_compra) ON DELETE CASCADE,
                        FOREIGN KEY (id_cita) REFERENCES citas(id) ON DELETE CASCADE
                    )";
                    $this->db->exec($createTableQuery);
                    error_log("Tabla detalle_cita_compra creada");
                }
                
                // Insertar en detalle_cita_compra
                $query = "INSERT INTO detalle_cita_compra (id_compra, id_cita, precio) VALUES (?, ?, ?)";
                $stmt = $this->db->prepare($query);
                
                foreach ($datos['citas'] as $cita) {
                    $stmt->execute([
                        $id_compra,
                        $cita['id_cita'],
                        $cita['precio']
                    ]);
                    error_log("Detalle de cita insertado: Cita ID {$cita['id_cita']}, Precio {$cita['precio']}");
                    
                    // Actualizar la cita con el ID de compra
                    $updateCitaQuery = "UPDATE citas SET pedido_id = ? WHERE id_cita = ?";
                    $updateCitaStmt = $this->db->prepare($updateCitaQuery);
                    
                    // Verificar si la columna pedido_id existe en la tabla citas
                    $citaActualizada = false;
                    
                    // Primero intentamos actualizar directamente
                    try {
                        $updateCitaStmt->execute([$id_compra, $cita['id_cita']]);
                        error_log("Cita ID {$cita['id_cita']} actualizada con pedido_id $id_compra");
                        $citaActualizada = true;
                    } catch (PDOException $citaError) {
                        // Si la columna no existe, intentar crearla
                        if (strpos($citaError->getMessage(), "Unknown column 'pedido_id'") !== false) {
                            error_log("La columna pedido_id no existe en la tabla citas. Intentando crearla...");
                            try {
                                $alterTableQuery = "ALTER TABLE citas ADD COLUMN pedido_id INT NULL";
                                $this->db->exec($alterTableQuery);
                                
                                // Intentar actualizar de nuevo
                                $updateCitaStmt->execute([$id_compra, $cita['id_cita']]);
                                error_log("Columna pedido_id creada y cita actualizada");
                                $citaActualizada = true;
                            } catch (PDOException $alterError) {
                                error_log("Error al crear columna pedido_id: " . $alterError->getMessage());
                            }
                        } else {
                            // Si es otro error, registrarlo pero continuar
                            error_log("Error al actualizar cita: " . $citaError->getMessage());
                        }
                    }
                    
                    if (!$citaActualizada) {
                        error_log("No se pudo actualizar la cita ID {$cita['id_cita']} con el pedido_id $id_compra");
                    }
                }
            }
            
            if ($this->db->inTransaction()) {
                $this->db->commit();
            }
            error_log("Transacción completada correctamente para la compra ID: $id_compra");
            return $id_compra;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Error al crear compra: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return false;
        }
    }
    
    /**
     * Actualiza el estado de una compra
     */
    public function actualizarEstadoCompra($id_compra, $estado) {
        try {
            $query = "UPDATE compras_realizadas SET estado = ? WHERE id_compra = ?";
            $stmt = $this->db->prepare($query);
            return $stmt->execute([$estado, $id_compra]);
        } catch (PDOException $e) {
            error_log("Error al actualizar estado de compra: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualiza la información de seguimiento de una compra
     */
    public function actualizarSeguimientoCompra($id_compra, $numero_seguimiento) {
        try {
            $query = "UPDATE compras_realizadas SET numero_seguimiento = ? WHERE id_compra = ?";
            $stmt = $this->db->prepare($query);
            return $stmt->execute([$numero_seguimiento, $id_compra]);
        } catch (PDOException $e) {
            error_log("Error al actualizar seguimiento de compra: " . $e->getMessage());
            return false;
        }
    }
}
?>
