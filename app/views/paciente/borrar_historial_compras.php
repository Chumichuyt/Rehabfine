<?php
// Desactivar completamente todos los mensajes de error
error_reporting(0);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

// Asegurar que la respuesta sea siempre JSON
header('Content-Type: application/json; charset=utf-8');

// Iniciar buffer de salida para capturar cualquier salida no deseada
ob_start();

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Importar configuración y controladores necesarios
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/pedido_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/compra_Controller.php';
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';

// Preparar respuesta por defecto
$respuesta = ['success' => false, 'message' => 'Error desconocido'];

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    $respuesta = ['success' => false, 'message' => 'No tienes permisos para realizar esta acción'];
    // Limpiar buffer antes de salir
    ob_end_clean();
    echo json_encode($respuesta);
    exit();
}

// Obtener los datos de la solicitud
$data = json_decode(file_get_contents('php://input'), true);
$usuarioId = isset($data['usuario_id']) ? intval($data['usuario_id']) : $_SESSION['usuario_id'];

// Verificar que el usuario que hace la solicitud es el mismo que está logueado
if ($usuarioId !== $_SESSION['usuario_id']) {
    $respuesta = ['success' => false, 'message' => 'No puedes borrar el historial de otro usuario'];
    // Limpiar buffer antes de salir
    ob_end_clean();
    echo json_encode($respuesta);
    exit();
}

try {
    // Obtener conexión a la base de datos
    $db = Conexion::getInstance()->conectar();
    if (!$db) {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
    // Iniciar transacción
    $db->beginTransaction();
    
    // Variables para estadísticas
    $pedidosBorrados = 0;
    $comprasBorradas = 0;
    
    // Comprobar qué tablas existen realmente en la base de datos
    $tablasExistentes = [];
    $consultaTablas = $db->query("SHOW TABLES");
    while ($tabla = $consultaTablas->fetchColumn()) {
        $tablasExistentes[] = $tabla;
    }
    error_log("Tablas existentes: " . implode(", ", $tablasExistentes));
    
    // Borrar compras del nuevo sistema
    if (in_array('compras_realizadas', $tablasExistentes)) {
        // Primero borrar detalles de compras
        if (in_array('detalle_compra', $tablasExistentes)) {
            try {
                $stmtDetallesCompra = $db->prepare("DELETE FROM detalle_compra WHERE compra_id IN (SELECT id_compra FROM compras_realizadas WHERE id_usuario = ?)");
                $stmtDetallesCompra->execute([$usuarioId]);
                error_log("Borrados " . $stmtDetallesCompra->rowCount() . " detalles de compra");
            } catch (PDOException $e) {
                error_log("Error al borrar detalles de compras: " . $e->getMessage());
            }
        }
        
        // Actualizar citas asociadas a compras
        if (in_array('citas', $tablasExistentes)) {
            try {
                // Determinar qué columna existe: compra_id o id_compra
                $columnInfo = $db->query("SHOW COLUMNS FROM citas LIKE 'compra_id'");
                $compraIdExists = $columnInfo->fetch();
                
                if ($compraIdExists) {
                    $stmtCitasCompras = $db->prepare("UPDATE citas SET compra_id = NULL WHERE compra_id IN (SELECT id_compra FROM compras_realizadas WHERE id_usuario = ?)");
                    $stmtCitasCompras->execute([$usuarioId]);
                    error_log("Actualizadas " . $stmtCitasCompras->rowCount() . " citas (columna compra_id)");
                } else {
                    $stmtCitasCompras = $db->prepare("UPDATE citas SET id_compra = NULL WHERE id_compra IN (SELECT id_compra FROM compras_realizadas WHERE id_usuario = ?)");
                    $stmtCitasCompras->execute([$usuarioId]);
                    error_log("Actualizadas " . $stmtCitasCompras->rowCount() . " citas (columna id_compra)");
                }
            } catch (PDOException $e) {
                error_log("Error al actualizar citas de compras: " . $e->getMessage());
            }
        }
        
        // Borrar las compras realizadas
        try {
            $stmtCompras = $db->prepare("DELETE FROM compras_realizadas WHERE id_usuario = ?");
            $stmtCompras->execute([$usuarioId]);
            $comprasBorradas = $stmtCompras->rowCount();
            error_log("Borradas " . $comprasBorradas . " compras realizadas");
        } catch (PDOException $e) {
            error_log("Error al borrar compras: " . $e->getMessage());
        }
    }
    
    // Intentar borrar pedidos antiguos (si existen)
    if (in_array('pedidos', $tablasExistentes)) {
        // Intentar determinar el nombre correcto de la columna del usuario
        try {
            // Comprobar si existe la columna usuario_id
            $columnInfo = $db->query("SHOW COLUMNS FROM pedidos LIKE 'usuario_id'");
            $usuarioIdExists = $columnInfo->fetch();
            
            // Comprobar si existe la columna id_usuario como alternativa
            $columnInfo = $db->query("SHOW COLUMNS FROM pedidos LIKE 'id_usuario'");
            $idUsuarioExists = $columnInfo->fetch();
            
            $columnaUsuario = $usuarioIdExists ? 'usuario_id' : ($idUsuarioExists ? 'id_usuario' : null);
            error_log("Columna de usuario en pedidos: " . $columnaUsuario);
            
            if ($columnaUsuario) {
                // Verificar si existe detalle_pedido o detalles_pedido
                $tablaDetalles = in_array('detalle_pedido', $tablasExistentes) ? 'detalle_pedido' : 
                                 (in_array('detalles_pedido', $tablasExistentes) ? 'detalles_pedido' : null);
                
                if ($tablaDetalles) {
                    $stmtDetalles = $db->prepare("DELETE FROM {$tablaDetalles} WHERE pedido_id IN (SELECT id_pedido FROM pedidos WHERE {$columnaUsuario} = ?)");
                    $stmtDetalles->execute([$usuarioId]);
                    error_log("Borrados " . $stmtDetalles->rowCount() . " detalles de pedido de la tabla {$tablaDetalles}");
                }
                
                // Borrar los pedidos
                $stmtPedidos = $db->prepare("DELETE FROM pedidos WHERE {$columnaUsuario} = ?");
                $stmtPedidos->execute([$usuarioId]);
                $pedidosBorrados = $stmtPedidos->rowCount();
                error_log("Borrados " . $pedidosBorrados . " pedidos");
            }
        } catch (PDOException $e) {
            error_log("Error al borrar pedidos: " . $e->getMessage());
        }
    }
    
    // Confirmar la transacción
    $db->commit();
    
    if ($pedidosBorrados > 0 || $comprasBorradas > 0) {
        $respuesta = [
            'success' => true, 
            'message' => 'Historial de compras borrado correctamente',
            'stats' => [
                'pedidos_antiguos' => $pedidosBorrados,
                'compras_nuevas' => $comprasBorradas
            ]
        ];
    } else {
        $respuesta = ['success' => true, 'message' => 'No hay historial de compras para borrar'];
    }
} catch (PDOException $e) {
    // Si hay un error, revertir la transacción
    if (isset($db)) {
        $db->rollBack();
    }
    $errorMsg = "Error al borrar historial de compras: " . $e->getMessage();
    error_log($errorMsg);
    $respuesta = ['success' => false, 'message' => 'Error al borrar el historial: ' . $e->getMessage()];
} catch (Exception $e) {
    // Capturar cualquier otro tipo de excepción
    if (isset($db)) {
        $db->rollBack();
    }
    $errorMsg = "Error general al borrar historial de compras: " . $e->getMessage();
    error_log($errorMsg);
    $respuesta = ['success' => false, 'message' => 'Error general: ' . $e->getMessage()];
}

// Limpiar cualquier salida que se haya producido antes de enviar el JSON
$output = ob_get_clean();
if ($output) {
    error_log("Salida no deseada capturada: " . $output);
}

// Devolver respuesta como JSON limpio
echo json_encode($respuesta);
exit;
