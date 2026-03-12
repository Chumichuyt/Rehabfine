<?php
// Configuración de sesión (debe ir antes de session_start())
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Cambiar a 1 en producción con HTTPS

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rehabfine_db');

// Configuración de la aplicación
define('APP_NAME', 'RehabFine');
define('APP_URL', 'http://localhost/tfg/rehabfine');

// Configuración de rutas
define('ROOT_PATH', dirname(__DIR__));
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('PRODUCTOS_PATH', UPLOADS_PATH . '/productos');

// Crear directorios necesarios si no existen
if (!file_exists(UPLOADS_PATH)) {
    mkdir(UPLOADS_PATH, 0777, true);
}
if (!file_exists(PRODUCTOS_PATH)) {
    mkdir(PRODUCTOS_PATH, 0777, true);
}

// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Función para conectar a la base de datos
function conectarDB() {
    try {
        $conexion = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $conexion;
    } catch (PDOException $e) {
        die("Error de conexión: " . $e->getMessage());
    }
}

// Función para redirigir
function redirigir($ruta) {
    header("Location: " . APP_URL . $ruta);
    exit();
}

// Función para sanitizar entradas
function sanitizar($dato) {
    return htmlspecialchars(trim($dato), ENT_QUOTES, 'UTF-8');
}

// Función para verificar si el usuario está logueado
function verificarLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        redirigir('/public/pages/login.php');
    }
}

// Función para verificar si el usuario es administrador
function verificarAdmin() {
    if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
        redirigir('/public/pages/login.php');
    }
} 