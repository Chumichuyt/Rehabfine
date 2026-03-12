<?php
/**
 * Script de inicialización para RehabFine
 * Este script verifica si la base de datos existe y la crea si es necesario
 */

// Verificar si la base de datos ya existe
function verificarBaseDeDatos() {
    try {
        // Conectar solo al servidor MySQL
        $pdo = new PDO("mysql:host=localhost", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Verificar si la base de datos rehabfine_db existe
        $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = 'rehabfine_db'");
        $dbExists = $stmt->fetchColumn();
        
        if (!$dbExists) {
            // La base de datos no existe, ejecutar el script de creación
            require_once dirname(__DIR__) . '/app/models/baseDeDatosCreacion.php';
            return true; // Base de datos creada
        }
        
        return false; // Base de datos ya existía
    } catch (PDOException $e) {
        error_log("Error al verificar la base de datos: " . $e->getMessage());
        return false;
    }
}

// Verificar si las tablas existen
function verificarTablas() {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=rehabfine_db", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Verificar si la tabla usuarios existe
        $stmt = $pdo->query("SHOW TABLES LIKE 'usuarios'");
        $tableExists = $stmt->rowCount() > 0;
        
        if (!$tableExists) {
            // Las tablas no existen, ejecutar el script de creación
            require_once dirname(__DIR__) . '/app/models/baseDeDatosCreacion.php';
            return true; // Tablas creadas
        }
        
        return false; // Tablas ya existían
    } catch (PDOException $e) {
        error_log("Error al verificar las tablas: " . $e->getMessage());
        return false;
    }
}

// Verificar si la columna imagen_ejercicios existe en la tabla seguimientos
function verificarColumnaImagenEjercicios() {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=rehabfine_db", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Verificar si la tabla seguimientos existe
        $stmt = $pdo->query("SHOW TABLES LIKE 'seguimientos'");
        $tableExists = $stmt->rowCount() > 0;
        
        if ($tableExists) {
            // Verificar si la columna imagen_ejercicios existe
            $stmt = $pdo->query("SHOW COLUMNS FROM seguimientos LIKE 'imagen_ejercicios'");
            $columnExists = $stmt->rowCount() > 0;
            
            if (!$columnExists) {
                // Añadir la columna
                $pdo->exec("ALTER TABLE seguimientos ADD COLUMN imagen_ejercicios VARCHAR(255) AFTER proxima_sesion");
                return true; // Columna añadida
            }
        }
        
        return false; // Columna ya existía o tabla no existe
    } catch (PDOException $e) {
        error_log("Error al verificar la columna imagen_ejercicios: " . $e->getMessage());
        return false;
    }
}

// Inicializar tipos de productos
function inicializarTiposProductos() {
    try {
        require_once dirname(__DIR__) . '/app/init/TipoProductoInit.php';
        $tipoProductoInit = new TipoProductoInit();
        return $tipoProductoInit->inicializar();
    } catch (Exception $e) {
        error_log("Error al inicializar tipos de productos: " . $e->getMessage());
        return false;
    }
}

// Ejecutar las verificaciones
$dbCreated = verificarBaseDeDatos();
$tablesCreated = verificarTablas();
$columnAdded = verificarColumnaImagenEjercicios();

// Ejecutar inicialización de datos si es necesario
if ($dbCreated || $tablesCreated) {
    // La inicialización de tipos de productos ahora se realiza en crearDatosIniciales
}

// Almacenar información para mostrar al usuario
if ($dbCreated || $tablesCreated) {
    $_SESSION['db_installed'] = true;
    $_SESSION['db_message'] = "La base de datos se ha instalado correctamente.";
} elseif ($columnAdded) {
    $_SESSION['db_installed'] = true;
    $_SESSION['db_message'] = "La estructura de la base de datos se ha actualizado correctamente.";
}
?>
