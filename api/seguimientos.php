<?php
require_once __DIR__ . '/../app/controllers/SeguimientosController.php';
header('Content-Type: application/json');

$seguimientosController = new SeguimientosController();

// Obtener el método de la petición
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            // Obtener un seguimiento específico
            $seguimiento = $seguimientosController->obtenerSeguimiento($_GET['id']);
            echo json_encode($seguimiento);
        } else if (isset($_GET['cliente_id'])) {
            // Obtener seguimientos de un cliente específico
            $seguimientos = $seguimientosController->obtenerPorCliente($_GET['cliente_id']);
            echo json_encode($seguimientos);
        } else {
            // Obtener todos los seguimientos
            $seguimientos = $seguimientosController->index();
            echo json_encode($seguimientos);
        }
        break;
        
    case 'POST':
        // Crear nuevo seguimiento
        $datos = [
            'id_usuario_cliente' => $_POST['id_usuario_cliente'],
            'fecha' => $_POST['fecha'],
            'semana_tratamiento' => $_POST['semana_tratamiento'],
            'ejercicios_asignados' => $_POST['ejercicios_asignados'],
            'dolor_reportado' => $_POST['dolor_reportado'] ?? null,
            'notas_fisio' => $_POST['notas_fisio'] ?? null,
            'proxima_sesion' => $_POST['proxima_sesion'] ?? null
        ];
        
        $resultado = $seguimientosController->crear($datos);
        
        // Verificar si la solicitud es AJAX o un envío de formulario normal
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
        
        if ($isAjax) {
            // Si es una solicitud AJAX, devolver JSON
            echo json_encode(['success' => $resultado]);
        } else {
            // Si es un envío de formulario normal, establecer mensaje en sesión y redirigir
            session_start();
            if ($resultado) {
                $_SESSION['mensaje'] = 'Seguimiento creado correctamente';
                $_SESSION['mensaje_tipo'] = 'success';
            } else {
                $_SESSION['mensaje'] = 'Error al crear el seguimiento. Por favor, verifica los logs del servidor.';
                $_SESSION['mensaje_tipo'] = 'danger';
            }
            header('Location: /tfg/rehabfine/app/views/fisioterapeuta/seguimientos.php');
            exit();
        }
        break;
        
    case 'PUT':
        // Actualizar seguimiento existente
        parse_str(file_get_contents("php://input"), $_PUT);
        $datos = [
            'ejercicios_asignados' => $_PUT['ejercicios_asignados'],
            'dolor_reportado' => $_PUT['dolor_reportado'] ?? null,
            'notas_fisio' => $_PUT['notas_fisio'] ?? null,
            'proxima_sesion' => $_PUT['proxima_sesion'] ?? null
        ];
        
        $resultado = $seguimientosController->actualizar($_PUT['id_seguimiento'], $datos);
        echo json_encode(['success' => $resultado]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
?> 