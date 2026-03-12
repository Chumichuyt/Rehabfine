<?php
// Asegurarse de que no haya salida antes del script
ob_start();

session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/cita_Controller.php';

// Activar la visualización de errores solo en el log, no en la salida
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Preparar la respuesta
$response = [];

try {
    // Verificar si el usuario está logueado
    if (!isset($_SESSION['usuario_id'])) {
        throw new Exception('Debes iniciar sesión para realizar esta acción');
    }

    // Verificar que se hayan enviado todos los campos requeridos
    if (empty($_POST['fecha']) || empty($_POST['hora']) || empty($_POST['tipo_sesion'])) {
        throw new Exception('Faltan campos requeridos para la cita');
    }

    // Registrar los datos recibidos
    error_log("POST recibido en crear_cita.php: " . print_r($_POST, true));

    // Crear la cita
    $citaController = new Cita_Controller();
    $resultado = $citaController->crearCita(
        $_SESSION['usuario_id'],
        $_POST['fecha'],
        $_POST['hora'],
        $_POST['tipo_sesion'],
        isset($_POST['notas']) ? $_POST['notas'] : null,
        isset($_POST['nombre']) ? $_POST['nombre'] : (isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Cliente'),
        isset($_POST['apellidos']) ? $_POST['apellidos'] : (isset($_SESSION['apellidos']) ? $_SESSION['apellidos'] : ''),
        isset($_POST['email']) ? $_POST['email'] : (isset($_SESSION['email']) ? $_SESSION['email'] : ''),
        isset($_POST['telefono']) ? $_POST['telefono'] : (isset($_SESSION['telefono']) ? $_SESSION['telefono'] : '')
    );

    // Verificar el resultado
    if (!is_array($resultado)) {
        throw new Exception('Error interno al crear la cita');
    }

    // Registrar el resultado
    error_log("Resultado de crear_cita.php: " . print_r($resultado, true));
    
    // Usar el resultado como respuesta
    $response = $resultado;
    
} catch (Exception $e) {
    // Capturar cualquier error y devolverlo como JSON
    error_log("Error en crear_cita.php: " . $e->getMessage());
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

// Limpiar cualquier salida anterior
ob_clean();

// Enviar la respuesta JSON
header('Content-Type: application/json');
echo json_encode($response);
exit();
?>