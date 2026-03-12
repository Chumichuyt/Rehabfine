<?php
require_once 'Conexion.php';

try {
    // Obtener conexión a la base de datos
    $db = Conexion::getInstance()->conectar();
    
    // Verificar si la columna id_cita ya existe
    $checkColumn = $db->query("SHOW COLUMNS FROM citas LIKE 'id_cita'");
    $columnExists = $checkColumn->rowCount() > 0;
    
    if (!$columnExists) {
        // Renombrar la columna id a id_cita
        $db->exec("ALTER TABLE citas CHANGE id id_cita INT AUTO_INCREMENT");
        
        // Actualizar las referencias en la tabla carrito
        $db->exec("ALTER TABLE carrito DROP FOREIGN KEY IF EXISTS carrito_ibfk_1");
        $db->exec("ALTER TABLE carrito ADD CONSTRAINT carrito_ibfk_1 FOREIGN KEY (cita_id) REFERENCES citas(id_cita)");
        
        echo "La estructura de la tabla citas ha sido actualizada correctamente.<br>";
        echo "La columna 'id' ha sido renombrada a 'id_cita'.<br>";
    } else {
        echo "La columna 'id_cita' ya existe en la tabla citas.<br>";
    }
    
    echo "Proceso completado con éxito.";
} catch (PDOException $e) {
    echo "Error al actualizar la estructura de la tabla: " . $e->getMessage();
}
?>
