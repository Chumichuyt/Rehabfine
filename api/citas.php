<?php
require_once '../app/controllers/CitasController.php';
header('Content-Type: application/json');

$citasController = new CitasController();

// Obtener el método de la petición
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            // Obtener una cita específica
            $cita = $citasController->obtenerCita($_GET['id']);
            echo json_encode($cita);
        } else {
            // Obtener todas las citas para el calendario
            $citas = $citasController->index();
            $eventos = array_map(function($cita) {
                return [
                    'id' => $cita['id'],
                    'title' => $cita['nombre_cliente'] . ' - ' . $cita['tipo_sesion'],
                    'start' => $cita['fecha'] . 'T' . $cita['hora'],
                    'extendedProps' => [
                        'tipo_sesion' => $cita['tipo_sesion'],
                        'estado' => $cita['estado'],
                        'notas' => $cita['notas']
                    ]
                ];
            }, $citas);
            echo json_encode($eventos);
        }
        break;
        
    case 'POST':
        // Crear nueva cita
        $datos = [
            'usuario_id' => $_POST['usuario_id'],
            'fecha' => $_POST['fecha'],
            'hora' => $_POST['hora'],
            'tipo_sesion' => $_POST['tipo_sesion'],
            'notas' => $_POST['notas'] ?? null
        ];
        
        $resultado = $citasController->crear($datos);
        echo json_encode(['success' => $resultado]);
        break;
        
    case 'PUT':
        // Actualizar cita existente
        parse_str(file_get_contents("php://input"), $_PUT);
        $datos = [
            'fecha' => $_PUT['fecha'],
            'hora' => $_PUT['hora'],
            'tipo_sesion' => $_PUT['tipo_sesion'],
            'estado' => $_PUT['estado'],
            'notas' => $_PUT['notas'] ?? null
        ];
        
        $resultado = $citasController->actualizar($_PUT['id'], $datos);
        echo json_encode(['success' => $resultado]);
        break;
        
    case 'DELETE':
        // Eliminar cita
        parse_str(file_get_contents("php://input"), $_DELETE);
        $resultado = $citasController->eliminar($_GET['id']);
        echo json_encode(['success' => $resultado]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
?> 