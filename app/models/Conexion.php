<?php
class Conexion {
    private static $instance = null;
    private $host = "localhost";
    private $db_name = "rehabfine_db";
    private $username = "root";
    private $password = "";    // XAMPP por defecto no tiene contraseña
    private $conn = null;

    private function __construct() {
        // Constructor privado para el patrón Singleton
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function conectar() {
        try {
            // Primero intentamos conectar a la base de datos
            try {
                $this->conn = new PDO(
                    "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                    $this->username,
                    $this->password
                );
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                return $this->conn;
            } catch(PDOException $e) {
                // Si el error es que la base de datos no existe, la creamos
                if ($e->getCode() == 1049) { // 1049 es el código de error para "Unknown database"
                    error_log("Base de datos no encontrada. Intentando crearla...");
                    $this->crearBaseDatos();
                    return $this->conectar(); // Intentamos conectar de nuevo
                } else {
                    throw $e; // Si es otro error, lo propagamos
                }
            }
        } catch(PDOException $e) {
            error_log("Error de conexión: " . $e->getMessage());
            return null;
        }
    }
    
    private function crearBaseDatos() {
        try {
            // Conectar a MySQL sin seleccionar una base de datos
            $tempConn = new PDO(
                "mysql:host=" . $this->host,
                $this->username,
                $this->password
            );
            $tempConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Crear la base de datos
            $sql = "CREATE DATABASE IF NOT EXISTS " . $this->db_name . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            $tempConn->exec($sql);
            error_log("Base de datos creada exitosamente");
            
            // Seleccionar la base de datos
            $tempConn->exec("USE " . $this->db_name);
            
            // Crear las tablas necesarias
            $this->crearTablas($tempConn);
            
            // Crear datos iniciales
            $this->crearDatosIniciales($tempConn);
            
            return true;
        } catch(PDOException $e) {
            error_log("Error al crear la base de datos: " . $e->getMessage());
            return false;
        }
    }
    
    private function crearTablas($conn) {
        try {
            // Crear tabla de tipo_producto
            $sql = "CREATE TABLE IF NOT EXISTS tipo_producto (
                id_tipo INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion TEXT
            )";
            $conn->exec($sql);
            
            // Crear tabla de usuarios
            $sql = "CREATE TABLE IF NOT EXISTS usuarios (
                id_usuario INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL UNIQUE,
                contraseña VARCHAR(255) NOT NULL,
                tipo_usuario ENUM('cliente', 'fisio', 'admin', 'paciente') NOT NULL,
                telefono VARCHAR(20),
                fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP
            )";
            $conn->exec($sql);
            
            // Crear tabla de productos
            $sql = "CREATE TABLE IF NOT EXISTS productos (
                id_producto INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                descripcion TEXT,
                precio DECIMAL(10,2) NOT NULL,
                stock INT NOT NULL DEFAULT 0,
                imagen VARCHAR(255),
                categoria VARCHAR(50),
                id_tipo INT,
                imagen_url TEXT,
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_tipo) REFERENCES tipo_producto(id_tipo) ON DELETE SET NULL
            )";
            $conn->exec($sql);
            
            // Crear tabla de citas
            $sql = "CREATE TABLE IF NOT EXISTS citas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                nombre VARCHAR(100) NOT NULL,
                apellidos VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                telefono VARCHAR(20) NOT NULL,
                fisioterapeuta_id INT,
                fecha DATE NOT NULL,
                hora TIME NOT NULL,
                tipo_sesion VARCHAR(50) NOT NULL,
                notas TEXT,
                estado ENUM('Pendiente', 'Completada', 'Cancelada') DEFAULT 'Pendiente',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (fisioterapeuta_id) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
            )";
            $conn->exec($sql);
            
            // Crear tabla de carrito
            $sql = "CREATE TABLE IF NOT EXISTS carrito (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                cita_id INT,
                producto_id INT,
                cantidad INT NOT NULL DEFAULT 1,
                precio DECIMAL(10,2) NOT NULL,
                tipo ENUM('cita', 'producto') NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE CASCADE,
                FOREIGN KEY (producto_id) REFERENCES productos(id_producto) ON DELETE CASCADE
            )";
            $conn->exec($sql);
            
            // Crear tabla de pedidos
            $sql = "CREATE TABLE IF NOT EXISTS pedidos (
                id_pedido INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT,
                fecha_pedido DATETIME DEFAULT CURRENT_TIMESTAMP,
                estado VARCHAR(50) DEFAULT 'pendiente',
                total DECIMAL(10,2) NOT NULL,
                FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
            )";
            $conn->exec($sql);
            
            // Crear tabla de detalle_pedido
            $sql = "CREATE TABLE IF NOT EXISTS detalle_pedido (
                id_detalle INT AUTO_INCREMENT PRIMARY KEY,
                id_pedido INT,
                id_producto INT,
                cantidad INT NOT NULL,
                precio_unitario DECIMAL(10,2) NOT NULL,
                FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
                FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE SET NULL
            )";
            $conn->exec($sql);
            
            // Crear tabla de sesiones_virtuales
            $sql = "CREATE TABLE IF NOT EXISTS sesiones_virtuales (
                id_sesion INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario_cliente INT,
                id_usuario_fisio INT,
                fecha_hora DATETIME NOT NULL,
                estado VARCHAR(50) DEFAULT 'pendiente',
                FOREIGN KEY (id_usuario_cliente) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (id_usuario_fisio) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
            )";
            $conn->exec($sql);
            
            // Crear tabla de seguimientos
            $sql = "CREATE TABLE IF NOT EXISTS seguimientos (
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
                FOREIGN KEY (id_usuario_cliente) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (id_usuario_fisio) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
            )";
            $conn->exec($sql);
            
            // Crear tabla de ejercicios
            $sql = "CREATE TABLE IF NOT EXISTS ejercicios (
                id_ejercicio INT AUTO_INCREMENT PRIMARY KEY,
                seguimiento_id INT,
                nombre VARCHAR(100) NOT NULL,
                descripcion TEXT,
                imagen VARCHAR(255),
                video VARCHAR(255),
                repeticiones VARCHAR(50),
                fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (seguimiento_id) REFERENCES seguimientos(id_seguimiento) ON DELETE CASCADE
            )";
            $conn->exec($sql);
            
            // Crear tabla de llamadas
            $sql = "CREATE TABLE IF NOT EXISTS llamadas (
                id_llamada INT AUTO_INCREMENT PRIMARY KEY,
                cliente_id INT,
                fisioterapeuta_id INT,
                fecha_hora DATETIME NOT NULL,
                url_sala VARCHAR(255) NOT NULL,
                estado ENUM('pendiente', 'activa', 'finalizada', 'cancelada') DEFAULT 'pendiente',
                notas TEXT,
                FOREIGN KEY (cliente_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (fisioterapeuta_id) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
            )";
            $conn->exec($sql);
            
            // Crear tabla de mensajes
            $sql = "CREATE TABLE IF NOT EXISTS mensajes (
                id_mensaje INT AUTO_INCREMENT PRIMARY KEY,
                emisor_id INT,
                receptor_id INT,
                contenido TEXT NOT NULL,
                fecha_envio DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (emisor_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (receptor_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
            )";
            $conn->exec($sql);
            
            // Crear tabla de compras_realizadas
            $sql = "CREATE TABLE IF NOT EXISTS compras_realizadas (
                id_compra INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT NOT NULL,
                fecha_compra DATETIME DEFAULT CURRENT_TIMESTAMP,
                total DECIMAL(10,2) NOT NULL,
                estado ENUM('Pendiente', 'Completada', 'Cancelada', 'Enviada', 'Entregada') DEFAULT 'Pendiente',
                metodo_pago VARCHAR(50),
                direccion_envio TEXT,
                numero_seguimiento VARCHAR(100),
                FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
            )";
            $conn->exec($sql);
            
            // Crear tabla de detalle_compra
            $sql = "CREATE TABLE IF NOT EXISTS detalle_compra (
                id_detalle INT AUTO_INCREMENT PRIMARY KEY,
                id_compra INT NOT NULL,
                id_producto INT NOT NULL,
                cantidad INT NOT NULL,
                precio_unitario DECIMAL(10,2) NOT NULL,
                subtotal DECIMAL(10,2) NOT NULL,
                FOREIGN KEY (id_compra) REFERENCES compras_realizadas(id_compra) ON DELETE CASCADE,
                FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE
            )";
            $conn->exec($sql);
            
            error_log("Todas las tablas creadas exitosamente");
            return true;
        } catch(PDOException $e) {
            error_log("Error al crear las tablas: " . $e->getMessage());
            return false;
        }
    }
    
    private function crearDatosIniciales($conn) {
        try {
            // Verificar si ya existen usuarios
            $stmt = $conn->query("SELECT COUNT(*) FROM usuarios");
            $count = $stmt->fetchColumn();
            
            if ($count == 0) {
                // Insertar usuario administrador
                $sql = "INSERT INTO usuarios (nombre, email, contraseña, tipo_usuario) VALUES (?, ?, ?, ?)"; 
                $stmt = $conn->prepare($sql);
                $stmt->execute(['Administrador', 'admin@rehabfine.com', password_hash('admin', PASSWORD_DEFAULT), 'admin']);
                
                // Insertar fisioterapeuta de ejemplo
                $stmt->execute(['Fisioterapeuta', 'fisio@rehabfine.com', password_hash('fisio', PASSWORD_DEFAULT), 'fisio']);
                
                // Insertar paciente de ejemplo
                $stmt->execute(['Paciente', 'paciente@rehabfine.com', password_hash('paciente', PASSWORD_DEFAULT), 'cliente']);
                
                error_log("Usuarios iniciales creados");
            }
            
            // Verificar si ya existen tipos de productos
            $stmt = $conn->query("SELECT COUNT(*) FROM tipo_producto");
            $countTipos = $stmt->fetchColumn();

            if ($countTipos == 0) {
                $tiposIniciales = [
                    [
                        'nombre' => 'Equipamiento de Rehabilitación',
                        'descripcion' => 'Equipos y dispositivos especializados para rehabilitación física'
                    ],
                    [
                        'nombre' => 'Productos Ortopédicos',
                        'descripcion' => 'Productos de apoyo y corrección ortopédica'
                    ],
                    [
                        'nombre' => 'Material Terapéutico',
                        'descripcion' => 'Materiales y herramientas para terapia física'
                    ],
                    [
                        'nombre' => 'Productos de Bienestar',
                        'descripcion' => 'Productos para el cuidado y bienestar general'
                    ],
                    [
                        'nombre' => 'Accesorios de Fisioterapia',
                        'descripcion' => 'Accesorios y complementos para sesiones de fisioterapia'
                    ]
                ];

                $sql = "INSERT INTO tipo_producto (nombre, descripcion) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);

                foreach ($tiposIniciales as $tipo) {
                    $stmt->execute([$tipo['nombre'], $tipo['descripcion']]);
                }
                error_log("Tipos de productos inicializados correctamente");
            }

            error_log("Datos iniciales creados exitosamente");
            return true;
        } catch(PDOException $e) {
            error_log("Error al crear datos iniciales: " . $e->getMessage());
            return false;
        }
    }
}