<?php
// Activar visualización de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Iniciar sesión solo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cargar configuración principal sin las configuraciones de sesión
$configPath = $_SERVER['DOCUMENT_ROOT'] . '/tfg/rehabfine/config/config.php';
if (!file_exists($configPath)) {
    die('Error: No se pudo encontrar el archivo de configuración en: ' . $configPath);
}

// Cargar configuración sin ejecutar las líneas de sesión
$configContent = file_get_contents($configPath);
$configContent = preg_replace('/ini_set\(\'session\./i', '// ini_set(\'session.', $configContent);
eval('?>' . $configContent);

// Cargar controladores y modelos
$basePath = dirname(dirname(dirname(__FILE__)));
$filesToInclude = [
    $basePath . '/models/Conexion.php',
    $basePath . '/models/Compra.php',
    $basePath . '/controllers/carrito_Controller.php',
    $basePath . '/controllers/compra_Controller.php',
    $basePath . '/controllers/solicitud_servicio_Controller.php'
];

foreach ($filesToInclude as $file) {
    if (!file_exists($file)) {
        die('Error: No se pudo encontrar el archivo: ' . $file);
    }
    require_once $file;
}

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/app/views/auth/login.php');
    exit();
}

// Verificar si se ha enviado el formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /tfg/rehabfine/app/views/tienda/carrito.php');
    exit();
}

// Obtener los datos del carrito
$carritoController = new CarritoController();
$resultado = $carritoController->obtenerCarrito($_SESSION['usuario_id']);

if (!$resultado['success'] || empty($resultado['items'])) {
    // Si no hay items en el carrito, redirigir al carrito
    header('Location: /tfg/rehabfine/app/views/tienda/carrito.php');
    exit();
}

$items = $resultado['items'];
$total = $resultado['total'];

// En un sistema real, aquí procesaríamos el pago con una pasarela de pago
// Para este ejemplo, simplemente simularemos un pago exitoso

// Crear una compra usando el nuevo sistema
$compraController = new Compra_Controller();

// Preparar los productos para la compra
$productos = [];

// Registrar información para depuración
error_log("Items en el carrito: " . json_encode($items));

// Preparar arrays para productos, citas y servicios
$citas = [];
$servicios = [];
$serviciosEnCarrito = [];

foreach ($items as $item) {
    // Procesar productos
    if ((isset($item['tipo_item']) && $item['tipo_item'] === 'producto') || 
        (isset($item['tipo']) && $item['tipo'] === 'producto')) {
        $productos[] = [
            'id_producto' => $item['producto_id'] ?? $item['id'],
            'cantidad' => $item['cantidad'],
            'precio_unitario' => $item['precio']
        ];
        error_log("Añadiendo producto a la compra: " . json_encode($productos[count($productos)-1]));
    } 
    // Procesar citas
    elseif ((isset($item['tipo_item']) && $item['tipo_item'] === 'cita') || 
            (isset($item['tipo']) && $item['tipo'] === 'cita')) {
        $citas[] = [
            'id_cita' => $item['cita_id'],
            'precio' => $item['precio']
        ];
        error_log("Añadiendo cita a la compra: " . json_encode($citas[count($citas)-1]));
        
        // Actualizar el estado de la cita a 'Confirmada'
        try {
            // Asegurar que tenemos una conexión a la base de datos
            $db = Conexion::getInstance()->conectar();
            $query = "UPDATE citas SET estado = 'Confirmada' WHERE id_cita = ?"; 
            $stmt = $db->prepare($query);
            $stmt->execute([$item['cita_id']]);
            error_log("Cita ID: " . $item['cita_id'] . " actualizada a estado Confirmada");
        } catch (Exception $e) {
            error_log("Error al actualizar estado de cita: " . $e->getMessage());
        }
    }
    // Procesar servicios
    elseif ((isset($item['tipo_item']) && $item['tipo_item'] === 'servicio') || 
            (isset($item['tipo']) && $item['tipo'] === 'servicio')) {
        $servicioInfo = [
            'tipo_servicio' => isset($item['nombre_servicio']) ? $item['nombre_servicio'] : 'Servicio',
            'precio' => $item['precio'],
            'fecha_servicio' => $item['fecha_servicio'] ?? null,
            'hora_servicio' => $item['hora_servicio'] ?? null
        ];
        $servicios[] = $servicioInfo;
        $serviciosEnCarrito[] = $servicioInfo;
        error_log("Añadiendo servicio a la compra: " . json_encode($servicioInfo));
    }
}

// Datos para la compra
$datosCompra = [
    'id_usuario' => $_SESSION['usuario_id'],
    'total' => $total,
    'estado' => 'Pendiente',
    'metodo_pago' => 'Tarjeta',
    'direccion_envio' => $_POST['direccion'] ?? '',
    'productos' => $productos,
    'citas' => $citas,
    'servicios' => $servicios
];

// Crear la compra
$resultadoCompra = $compraController->crearCompra($datosCompra);

// Si el resultado no es un array (es un ID de compra), convertirlo al formato esperado
if (!is_array($resultadoCompra)) {
    $id_compra = $resultadoCompra;
    $resultadoCompra = [
        'success' => ($id_compra !== false),
        'id_compra' => $id_compra,
        'message' => ($id_compra !== false) ? 'Compra creada correctamente' : 'Error al crear la compra'
    ];
}

// Registrar información para depuración
error_log('Resultado de crear compra: ' . json_encode($resultadoCompra));

// Verificar si existen las tablas necesarias y registrar información para depuración
try {
    $db = Conexion::getInstance()->conectar();
    
    // Verificar tabla compras_realizadas
    $query = "SHOW TABLES LIKE 'compras_realizadas'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $tabla_compras_existe = ($stmt->fetchColumn() !== false);
    error_log("Tabla compras_realizadas existe: " . ($tabla_compras_existe ? 'Sí' : 'No'));
    
    // Verificar tabla detalle_compra
    $query = "SHOW TABLES LIKE 'detalle_compra'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $tabla_detalle_existe = ($stmt->fetchColumn() !== false);
    error_log("Tabla detalle_compra existe: " . ($tabla_detalle_existe ? 'Sí' : 'No'));
    
    // Verificar si hay compras para este usuario
    $query = "SELECT COUNT(*) FROM compras_realizadas WHERE id_usuario = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['usuario_id']]);
    $compras_usuario = $stmt->fetchColumn();
    error_log("Compras del usuario {$_SESSION['usuario_id']}: $compras_usuario");
    
} catch (Exception $e) {
    error_log("Error al verificar tablas: " . $e->getMessage());
}

if ($resultadoCompra['success']) {
    // Procesar solicitudes de servicio si hay datos en la sesión
    if (isset($_SESSION['datos_solicitud_servicio']) && !empty($serviciosEnCarrito)) {
        error_log("Procesando solicitudes de servicio. Datos en sesión: " . json_encode($_SESSION['datos_solicitud_servicio']));
        error_log("Servicios en carrito: " . json_encode($serviciosEnCarrito));
        
        // Obtener datos de la solicitud de la sesión
        $datosSolicitud = $_SESSION['datos_solicitud_servicio'];
        
        // Procesar cada servicio en el carrito
        foreach ($serviciosEnCarrito as $servicio) {
            error_log("Procesando servicio: " . json_encode($servicio));
            // Combinar datos de la sesión con datos del servicio en el carrito
            $datosSolicitudCompleta = array_merge($datosSolicitud, [
                'tipo_servicio' => $servicio['tipo_servicio'],
                'fecha_preferida' => $servicio['fecha_servicio'],
                'hora_preferida' => $servicio['hora_servicio'],
                'precio' => $servicio['precio'],
                'estado' => 'Pendiente',
                'id_usuario' => $_SESSION['usuario_id'],
                'id_pedido' => $resultadoCompra['id_compra']
            ]);
            
            // Registrar la sesión virtual en la base de datos
            $solicitudController = new SolicitudServicioController();
            $resultadoSolicitud = $solicitudController->registrarSolicitud($datosSolicitudCompleta);
            
            error_log("Resultado de registrar sesión virtual: " . json_encode($resultadoSolicitud));
        }
        
        // Limpiar datos de solicitud de la sesión
        unset($_SESSION['datos_solicitud_servicio']);
    } else {
        error_log("No se encontraron datos de solicitud en la sesión o no hay servicios en el carrito");
    }
    
    // Vaciar el carrito
    $carritoController->vaciarCarrito($_SESSION['usuario_id']);
    
    // Mensaje de éxito
    $_SESSION['pago_exitoso'] = 'Tu compra ha sido procesada correctamente. Puedes ver el estado en "Mis Compras".';
    
    // Redirigir a la página de mis compras
    $redirectUrl = APP_URL . '/app/views/paciente/mis_compras.php';
    error_log("Redirigiendo a: " . $redirectUrl);
    
    // Usar JavaScript para asegurar la redirección
    echo "<script>
        console.log('Redirigiendo a: $redirectUrl');
        window.location.href = '$redirectUrl';
    </script>";
    // También mantener la redirección por si el JavaScript falla
    header("Location: $redirectUrl");
    exit();
} else {
    // Mensaje de error
    $_SESSION['error_pago'] = 'Ha ocurrido un error al procesar tu pedido. Por favor, inténtalo de nuevo.';
    
    // Redirigir de vuelta a la página de pago
    header('Location: /tfg/rehabfine/app/views/tienda/pago.php');
    exit();
}
?>
