<?php
require_once 'Conexion.php';

try {
    // Primero conectamos solo al servidor MySQL
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Crear la base de datos si no existe
    $sql = "CREATE DATABASE IF NOT EXISTS rehabfine_db";
    $pdo->exec($sql);
    
    // Conectar a la base de datos
    $db = Conexion::getInstance();
    $conexion = $db->conectar();
    
    if ($conexion) {
        // Crear las tablas si no existen
        $queries = [
            "CREATE TABLE IF NOT EXISTS tipo_producto (
                id_tipo INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion TEXT
            )",
            
            "CREATE TABLE IF NOT EXISTS usuarios (
                id_usuario INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                apellidos VARCHAR(100),
                email VARCHAR(100) NOT NULL UNIQUE,
                contraseña VARCHAR(255) NOT NULL,
                tipo_usuario ENUM('admin', 'fisioterapeuta', 'cliente') NOT NULL DEFAULT 'cliente',
                servicio_activo TINYINT(1) NOT NULL DEFAULT 0,
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            
            "CREATE TABLE IF NOT EXISTS productos (
                id_producto INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion TEXT,
                precio DECIMAL(6,2) NOT NULL,
                stock INT DEFAULT 0,
                id_tipo INT,
                imagen_url TEXT,
                FOREIGN KEY (id_tipo) REFERENCES tipo_producto(id_tipo)
            )",
            
            /* Tabla carrito definida más abajo con estructura actualizada */
            
            "CREATE TABLE IF NOT EXISTS pedidos (
                id_pedido INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT,
                fecha_pedido DATETIME DEFAULT CURRENT_TIMESTAMP,
                estado VARCHAR(50) DEFAULT 'pendiente',
                total DECIMAL(8,2),
                FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
            )",
            
            "CREATE TABLE IF NOT EXISTS detalle_pedido (
                id_detalle INT AUTO_INCREMENT PRIMARY KEY,
                id_pedido INT,
                id_producto INT,
                cantidad INT NOT NULL,
                precio_unitario DECIMAL(6,2) NOT NULL,
                FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido),
                FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
            )",
            
            "CREATE TABLE IF NOT EXISTS sesiones_virtuales (
                id_sesion INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario_cliente INT,
                id_usuario_fisio INT,
                fecha_hora DATETIME NOT NULL,
                estado VARCHAR(50) DEFAULT 'pendiente',
                FOREIGN KEY (id_usuario_cliente) REFERENCES usuarios(id_usuario),
                FOREIGN KEY (id_usuario_fisio) REFERENCES usuarios(id_usuario)
            )",
            
            "CREATE TABLE IF NOT EXISTS seguimientos (
                id_seguimiento INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario_cliente INT,
                id_usuario_fisio INT,
                fecha DATE NOT NULL,
                semana_tratamiento INT,
                ejercicios_asignados TEXT,
                dolor_reportado TEXT,
                notas_fisio TEXT,
                proxima_sesion DATETIME,
                imagen_ejercicios VARCHAR(255),
                FOREIGN KEY (id_usuario_cliente) REFERENCES usuarios(id_usuario),
                FOREIGN KEY (id_usuario_fisio) REFERENCES usuarios(id_usuario)
            )",
            
            "CREATE TABLE IF NOT EXISTS mensajes (
                id_mensaje INT AUTO_INCREMENT PRIMARY KEY,
                emisor_id INT,
                receptor_id INT,
                contenido TEXT NOT NULL,
                fecha_envio DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (emisor_id) REFERENCES usuarios(id_usuario),
                FOREIGN KEY (receptor_id) REFERENCES usuarios(id_usuario)
            )",

            "CREATE TABLE IF NOT EXISTS citas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                nombre VARCHAR(100) NOT NULL,
                apellidos VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                telefono VARCHAR(20) NOT NULL,
                fecha DATE NOT NULL,
                hora TIME NOT NULL,
                tipo_sesion VARCHAR(50) NOT NULL,
                notas TEXT,
                enlace VARCHAR(255) NULL COMMENT 'Enlace para la sesión virtual',
                estado ENUM('Pendiente', 'Completada', 'Cancelada') DEFAULT 'Pendiente',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
            )",

            "CREATE TABLE IF NOT EXISTS carrito (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                cita_id INT,
                producto_id INT,
                cantidad INT NOT NULL DEFAULT 1,
                precio DECIMAL(10,2) NOT NULL,
                tipo ENUM('cita', 'producto', 'servicio') NOT NULL,
                fecha DATE,
                hora TIME,
                descripcion TEXT,
                tipo_servicio VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE CASCADE,
                FOREIGN KEY (producto_id) REFERENCES productos(id_producto) ON DELETE CASCADE
            )",
            
            "CREATE TABLE IF NOT EXISTS llamadas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                fisioterapeuta_id INT NOT NULL,
                cliente_id INT NOT NULL,
                enlace VARCHAR(255) NOT NULL,
                titulo VARCHAR(100) NOT NULL,
                descripcion TEXT,
                fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
                estado ENUM('Pendiente', 'Completada', 'Cancelada') DEFAULT 'Pendiente',
                FOREIGN KEY (fisioterapeuta_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (cliente_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
            )",
            
            "CREATE TABLE IF NOT EXISTS compras_realizadas (
                id_compra INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT NOT NULL,
                fecha_compra DATETIME DEFAULT CURRENT_TIMESTAMP,
                total DECIMAL(10,2) NOT NULL,
                estado ENUM('Pendiente', 'Completada', 'Cancelada', 'Enviada', 'Entregada') DEFAULT 'Pendiente',
                metodo_pago VARCHAR(50),
                direccion_envio TEXT,
                numero_seguimiento VARCHAR(100),
                FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
            )",
            
            "CREATE TABLE IF NOT EXISTS detalle_compra (
                id_detalle INT AUTO_INCREMENT PRIMARY KEY,
                id_compra INT NOT NULL,
                id_producto INT NOT NULL,
                cantidad INT NOT NULL,
                precio_unitario DECIMAL(10,2) NOT NULL,
                subtotal DECIMAL(10,2) NOT NULL,
                FOREIGN KEY (id_compra) REFERENCES compras_realizadas(id_compra) ON DELETE CASCADE,
                FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE
            )"
        ];
        
        // Ejecutar cada consulta
        foreach ($queries as $query) {
            $conexion->exec($query);
        }
        
        // Verificar si el usuario admin ya existe
        $checkAdmin = $conexion->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ?");
        $checkAdmin->execute(['admin@rehabfine.com']);
        $adminExists = $checkAdmin->fetchColumn();
        
        if ($adminExists == 0) {
            // Crear usuario administrador por defecto
            $nombre = "admin";
            $email = "admin@rehabfine.com";
            $password = password_hash("admin", PASSWORD_DEFAULT);
            $tipo_usuario = "admin";
            
            // Insertar usuario admin
            $insertAdmin = $conexion->prepare("INSERT INTO usuarios (nombre, email, contraseña, tipo_usuario) VALUES (?, ?, ?, ?)");
            $insertAdmin->execute([$nombre, $email, $password, $tipo_usuario]);
            echo "\nUsuario administrador creado correctamente";
        }
        
        // Verificar si ya existen tipos de productos
        $checkTipos = $conexion->prepare("SELECT COUNT(*) FROM tipo_producto");
        $checkTipos->execute();
        $tiposExist = $checkTipos->fetchColumn();
        
        if ($tiposExist == 0) {
            // Crear tipos de productos por defecto
            $tipos_productos = [
                ['Equipamiento', 'Equipamiento y material para fisioterapia'],
                ['Suplementos', 'Suplementos nutricionales y productos de salud'],
                ['Ropa', 'Ropa deportiva y de fisioterapia']
            ];
            
            // Insertar tipos de productos
            $insertTipo = $conexion->prepare("INSERT INTO tipo_producto (nombre, descripcion) VALUES (?, ?)");
            
            foreach ($tipos_productos as $tipo) {
                $insertTipo->execute([$tipo[0], $tipo[1]]);
            }
            
            echo "\nTipos de productos creados correctamente";
            
            // Crear productos de ejemplo para cada tipo
            $productos = [
                // Equipamiento
                ['Rodillo de Espuma', 'Rodillo de espuma para automasaje', 19.99, 50, 1, 'img/productos/rodillo.jpg'],
                ['Pelota de Ejercicio', 'Pelota de ejercicio 65cm', 24.99, 30, 1, 'img/productos/pelota.jpg'],
                ['Bandas Elásticas', 'Set de 5 bandas elásticas de resistencia', 15.99, 100, 1, 'img/productos/bandas.jpg'],
                
                // Suplementos
                ['Proteína Whey', 'Proteína en polvo 1kg', 29.99, 40, 2, 'img/productos/proteina.jpg'],
                ['BCAA', 'Aminoácidos ramificados 300g', 24.99, 35, 2, 'img/productos/bcaa.jpg'],
                ['Magnesio', 'Suplemento de magnesio 100 cápsulas', 12.99, 60, 2, 'img/productos/magnesio.jpg'],
                
                // Ropa
                ['Camiseta Deportiva', 'Camiseta transpirable talla M', 19.99, 25, 3, 'img/productos/camiseta.jpg'],
                ['Pantalón Deportivo', 'Pantalón deportivo talla M', 29.99, 20, 3, 'img/productos/pantalon.jpg'],
                ['Calcetines Técnicos', 'Pack de 3 pares de calcetines técnicos', 14.99, 40, 3, 'img/productos/calcetines.jpg']
            ];
            
            // Insertar productos
            $insertProducto = $conexion->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, id_tipo, imagen_url) VALUES (?, ?, ?, ?, ?, ?)");
            
            foreach ($productos as $producto) {
                $insertProducto->execute([$producto[0], $producto[1], $producto[2], $producto[3], $producto[4], $producto[5]]);
            }
            
            echo "\nProductos de ejemplo creados correctamente";
        }
        
        echo "Base de datos y tablas creadas correctamente";
    }
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>