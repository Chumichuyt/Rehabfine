<?php
require_once 'Conexion.php';

try {
    $db = Conexion::getInstance();
    $conexion = $db->conectar();
    
    if ($conexion) {
        // Actualizar la tabla carrito
        $sql = "ALTER TABLE carrito 
                MODIFY COLUMN tipo ENUM('cita', 'producto', 'servicio') NOT NULL,
                ADD COLUMN fecha DATE AFTER precio,
                ADD COLUMN hora TIME AFTER fecha,
                ADD COLUMN descripcion TEXT AFTER hora,
                ADD COLUMN tipo_servicio VARCHAR(50) AFTER descripcion";
        
        $conexion->exec($sql);
        echo "Base de datos actualizada correctamente";
    } else {
        echo "Error al conectar con la base de datos";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 