<?php
// Permitir acceso desde el mismo origen
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');

// Activar reporte de errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Script simplificado al máximo
session_start();

// Corregir las rutas de los archivos requeridos
$base_path = dirname(dirname(dirname(dirname(__FILE__))));
require_once $base_path . '/config/config.php';
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/usuario_Controller.php';

// Preparar respuesta por defecto
$respuesta = ['success' => false, 'error' => 'Error desconocido'];

try {
    // Verificar usuario logueado
    if (!isset($_SESSION['usuario_id'])) {
        $respuesta = ['success' => false, 'error' => 'No tienes permisos'];
    } 
    // Verificar datos necesarios
    else if (!isset($_POST['password_actual']) || !isset($_POST['password_nueva']) || !isset($_POST['password_confirmar'])) {
        $respuesta = ['success' => false, 'error' => 'Faltan datos requeridos'];
    }
    // Verificar que las contraseñas coincidan
    else if ($_POST['password_nueva'] !== $_POST['password_confirmar']) {
        $respuesta = ['success' => false, 'error' => 'Las contraseñas nuevas no coinciden'];
    }
    else {
        // Procesar cambio de contraseña
        $usuarioController = new Usuario_Controller();
        
        $resultado = $usuarioController->cambiarPassword(
            $_SESSION['usuario_id'],
            $_POST['password_actual'],
            $_POST['password_nueva']
        );
        
        if (is_array($resultado)) {
            $respuesta = $resultado;
        } else {
            $respuesta = ['success' => true, 'message' => 'Contraseña actualizada'];
        }
    }
} catch (Exception $e) {
    error_log("Error en cambiar_password.php: " . $e->getMessage());
    $respuesta = ['success' => false, 'error' => 'Error interno del servidor: ' . $e->getMessage()];
}

// Asegurarse de que no hay salida antes del JSON
ob_clean();

// Garantizar que siempre se devuelva un JSON válido
echo json_encode($respuesta);
exit;
?>
