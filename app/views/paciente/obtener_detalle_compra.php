<?php
// Limpiar cualquier salida previa
if (ob_get_level() > 0) {
    ob_clean();
}

// Configurar encabezados para JSON
header('Content-Type: application/json; charset=utf-8');

// Activar visualización de errores
error_reporting(E_ALL);
ini_set('display_errors', 0); // Desactivar visualización de errores en la salida

// Iniciar sesión solo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Registrar el inicio del script
error_log("Iniciando obtener_detalle_compra.php");

// Función para enviar respuestas JSON
function sendJsonResponse($success, $message = '', $data = null) {
    $response = ['success' => $success];
    if ($message) $response['message'] = $message;
    if ($data !== null) $response = array_merge($response, $data);
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

try {
    // Cargar configuración principal
    require_once dirname(dirname(dirname(__FILE__))) . '/../config/config.php';
    require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';
    require_once dirname(dirname(dirname(__FILE__))) . '/models/Compra.php';
    require_once dirname(dirname(dirname(__FILE__))) . '/controllers/compra_Controller.php';

    // Registrar que los archivos se cargaron correctamente
    error_log("Archivos requeridos cargados correctamente");
} catch (Exception $e) {
    error_log("Error al cargar archivos: " . $e->getMessage());
    sendJsonResponse(false, 'Error interno del servidor al cargar las dependencias');
}

// Función para obtener el color del badge según el estado
function getBadgeColor($estado) {
    switch($estado) {
        case 'Completada':
            return 'success';
        case 'Enviada':
            return 'info';
        case 'Pendiente':
            return 'warning';
        case 'Cancelada':
            return 'danger';
        case 'Entregada':
            return 'primary';
        default:
            return 'secondary';
    }
}

try {
    // Verificar si el usuario está logueado
    if (!isset($_SESSION['usuario_id'])) {
        error_log("Error: Usuario no autenticado");
        sendJsonResponse(false, 'Usuario no autorizado');
    }

    // Verificar si se proporcionó un ID de compra
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        error_log("Error: No se proporcionó ID de compra");
        sendJsonResponse(false, 'ID de compra no proporcionado');
    }

    $id_compra = intval($_GET['id']);
    error_log("Obteniendo detalles para la compra ID: " . $id_compra);

    $compraController = new Compra_Controller();
    error_log("Controlador de compra creado correctamente");
    
    $compra = $compraController->obtenerCompra($id_compra);
    error_log("Resultado de obtenerCompra: " . print_r($compra, true));
    
    if ($compra === null) {
        error_log("Error: La función obtenerCompra devolvió null");
        sendJsonResponse(false, 'No se pudo obtener la información de la compra');
    } else if ($compra === false) {
        error_log("Error: La función obtenerCompra devolvió false");
        sendJsonResponse(false, 'Error al procesar la información de la compra');
    }

    // Verificar si la compra pertenece al usuario actual
    if ($compra['id_usuario'] != $_SESSION['usuario_id']) {
        error_log("Error: El usuario no tiene permiso para ver esta compra");
        sendJsonResponse(false, 'No tienes permiso para ver esta compra');
    }

    // Verificar si la compra tiene detalles
    if (empty($compra['detalles'])) {
        error_log("Advertencia: La compra ID: $id_compra no tiene detalles");
        $compra['detalles'] = []; // Asegurar que detalles sea un array vacío
    }
    
} catch (Exception $e) {
    error_log("Excepción en obtener_detalle_compra.php: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    sendJsonResponse(false, 'Error interno del servidor al obtener los detalles de la compra');
}

// Separar citas y productos
$citas = [];
$productos = [];
    
foreach ($compra['detalles'] as $detalle) {
    if (isset($detalle['es_cita']) && $detalle['es_cita']) {
        $citas[] = $detalle;
    } else {
        $productos[] = $detalle;
    }
}

// Registrar información para depuración
error_log("Detalles de compra para mostrar: " . json_encode($compra['detalles']));
error_log("Citas encontradas: " . count($citas) . ", Productos encontrados: " . count($productos));

// Generar el HTML de la respuesta
ob_start();
?>
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Detalles de la Compra #<?php echo htmlspecialchars($compra['id_compra']); ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong>Fecha:</strong> <?php echo !empty($compra['fecha_compra']) ? date('d/m/Y H:i', strtotime($compra['fecha_compra'])) : 'No disponible'; ?></p>
                            <p><strong>Estado:</strong> <span class="badge bg-<?php echo getBadgeColor($compra['estado'] ?? 'Pendiente'); ?>"><?php echo !empty($compra['estado']) ? ucfirst($compra['estado']) : 'Pendiente'; ?></span></p>
                            <?php if (!empty($compra['numero_seguimiento'])): ?>
                                <p><strong>Número de seguimiento:</strong> <?php echo htmlspecialchars($compra['numero_seguimiento']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Método de pago:</strong> <?php echo !empty($compra['metodo_pago']) ? htmlspecialchars($compra['metodo_pago']) : 'No especificado'; ?></p>
                            <p><strong>Total:</strong> <?php echo isset($compra['total']) ? number_format($compra['total'], 2, ',', '.') . ' €' : '0,00 €'; ?></p>
                        </div>
                    </div>

                    <?php if (!empty($citas)): ?>
                        <h5 class="mt-4">Sesiones de Fisioterapia</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Tipo de Sesión</th>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Fisioterapeuta</th>
                                        <th>Precio</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($citas as $cita): ?>
                                        <tr>
                                            <td><?php echo !empty($cita['tipo_sesion']) ? htmlspecialchars($cita['tipo_sesion']) : 'No especificado'; ?></td>
                                            <td><?php echo !empty($cita['fecha']) ? date('d/m/Y', strtotime($cita['fecha'])) : ''; ?></td>
                                            <td><?php echo !empty($cita['hora']) ? date('H:i', strtotime($cita['hora'])) : ''; ?></td>
                                            <td>
                                                <?php if (!empty($cita['nombre_fisioterapeuta']) || !empty($cita['apellidos_fisioterapeuta'])): ?>
                                                    <?php echo htmlspecialchars(trim($cita['nombre_fisioterapeuta'] . ' ' . ($cita['apellidos_fisioterapeuta'] ?? ''))); ?>
                                                <?php else: ?>
                                                    No asignado
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo isset($cita['precio']) ? number_format($cita['precio'], 2, ',', '.') . ' €' : '0,00 €'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($productos)): ?>
                        <h5 class="mt-4">Productos</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Cantidad</th>
                                        <th>Precio Unitario</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $subtotal = 0;
                                    foreach ($productos as $producto): 
                                        $precio = floatval($producto['precio'] ?? $producto['precio_unitario'] ?? 0);
                                        $cantidad = intval($producto['cantidad'] ?? 1);
                                        $nombreProducto = $producto['nombre_producto'] ?? 'Producto sin nombre';
                                        $imagen = !empty($producto['imagen_url']) ? $producto['imagen_url'] : 
                                                (!empty($producto['imagen']) ? $producto['imagen'] : '');
                                        $subtotalProducto = $precio * $cantidad;
                                        $subtotal += $subtotalProducto;
                                        
                                        // Depuración
                                        error_log("Mostrando producto: " . json_encode([
                                            'nombre' => $nombreProducto,
                                            'precio' => $precio,
                                            'cantidad' => $cantidad,
                                            'imagen' => $imagen
                                        ]));
                                    ?>
                                        <tr>
                                            <td>
                                                <?php if (!empty($imagen)): 
                                                    $rutaImagen = (strpos($imagen, 'http') === 0) ? $imagen : "/tfg/rehabfine/public/uploads/productos/$imagen";
                                                ?>
                                                    <img src="<?php echo htmlspecialchars($rutaImagen); ?>" 
                                                         alt="<?php echo htmlspecialchars($nombreProducto); ?>" 
                                                         style="width: 50px; height: 50px; object-fit: cover;" 
                                                         class="me-2">
                                                <?php endif; ?>
                                                <div class="d-inline-block">
                                                    <div><?php echo htmlspecialchars($nombreProducto); ?></div>
                                                    <?php if (!empty($producto['descripcion'])): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($producto['descripcion']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="align-middle"><?php echo $cantidad; ?></td>
                                            <td class="align-middle"><?php echo number_format($precio, 2, ',', '.'); ?> €</td>
                                            <td class="align-middle"><?php echo number_format($subtotalProducto, 2, ',', '.'); ?> €</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                        <td><?php echo number_format($subtotal, 2, ',', '.'); ?> €</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Envío:</strong></td>
                                        <td><?php echo isset($compra['costo_envio']) ? number_format(floatval($compra['costo_envio']), 2, ',', '.') . ' €' : 'Gratis'; ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                        <td><strong><?php echo isset($compra['total']) ? number_format($compra['total'], 2, ',', '.') . ' €' : '0,00 €'; ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($compra['direccion_envio'])): ?>
                        <div class="mt-4">
                            <h5>Dirección de Envío</h5>
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($compra['direccion_envio'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
$html = ob_get_clean();

// Enviar respuesta JSON
sendJsonResponse(true, '', ['html' => $html]);
?>
