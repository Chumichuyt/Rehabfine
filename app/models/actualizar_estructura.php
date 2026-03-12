<?php
require_once 'Conexion.php';

try {
    echo "Conectando a la base de datos...\n";
    $db = Conexion::getInstance()->conectar();
    echo "Conexión establecida.\n";
    
    // Verificar si la columna servicio_activo existe
    echo "Verificando si la columna servicio_activo existe...\n";
    $query = "SHOW COLUMNS FROM usuarios LIKE 'servicio_activo'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $columnaExiste = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$columnaExiste) {
        echo "La columna no existe. Añadiendo columna servicio_activo...\n";
        // Añadir la columna servicio_activo
        $query = "ALTER TABLE usuarios ADD COLUMN servicio_activo TINYINT(1) NOT NULL DEFAULT 0";
        $db->exec($query);
        echo "Columna servicio_activo añadida correctamente.\n";
    } else {
        echo "La columna servicio_activo ya existe.\n";
    }
    
    // Mostrar la estructura actual de la tabla
    echo "\nEstructura actual de la tabla usuarios:\n";
    $query = "DESCRIBE usuarios";
    $stmt = $db->prepare($query);
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?> 