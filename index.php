<?php
/**
 * RehabFine - Punto de entrada principal
 * 
 * Este archivo inicializa la base de datos si es necesario y luego
 * redirige al punto de entrada principal de la aplicación
 * que se encuentra en app/views/paciente/inicio.php
 */

// Iniciar sesión
session_start();

// Inicializar la base de datos automáticamente
require_once 'app/models/Conexion.php';

// Intentar conectar a la base de datos para activar la creación automática si no existe
try {
    $db = Conexion::getInstance();
    $conn = $db->conectar();
    
    if ($conn) {
        // La base de datos existe o se ha creado correctamente
        $_SESSION['db_message'] = 'Base de datos conectada correctamente.';
    } else {
        // Hubo un problema con la conexión
        $_SESSION['db_message'] = 'Error al conectar con la base de datos. Revise los logs para más información.';
    }
} catch (Exception $e) {
    $_SESSION['db_message'] = 'Error: ' . $e->getMessage();
}

// Redirigir a la página principal
header('Location: /tfg/rehabfine/app/views/paciente/inicio.php');
exit();
?>
