<?php
require_once __DIR__ . '/../models/Conexion.php';

class SeguimientosController {
    private $db;
    private $uploadDir;

    public function __construct() {
        $this->db = Conexion::getInstance();
        // Usar la ruta estándar para imágenes de ejercicios
        $this->uploadDir = __DIR__ . '/../../public/assets/img_ejercicios/';
        
        // Crear directorio de uploads si no existe
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
        
        // Crear imagen por defecto si no existe
        $defaultImage = $this->uploadDir . 'default.jpg';
        if (!file_exists($defaultImage)) {
            $this->createDefaultImage($defaultImage);
        }
    }

    public function index() {
        $conexion = $this->db->conectar();
        $query = "SELECT s.*, u.nombre as nombre_cliente 
                 FROM seguimientos s 
                 JOIN usuarios u ON s.id_usuario_cliente = u.id_usuario 
                 ORDER BY s.fecha DESC";
        
        $stmt = $conexion->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerSeguimiento($id) {
        $conexion = $this->db->conectar();
        $query = "SELECT s.*, u.nombre as nombre_cliente 
                 FROM seguimientos s 
                 JOIN usuarios u ON s.id_usuario_cliente = u.id_usuario 
                 WHERE s.id_seguimiento = ?";
        
        $stmt = $conexion->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerPorCliente($clienteId) {
        $conexion = $this->db->conectar();
        $query = "SELECT s.*, u.nombre as nombre_cliente 
                 FROM seguimientos s 
                 JOIN usuarios u ON s.id_usuario_cliente = u.id_usuario 
                 WHERE s.id_usuario_cliente = ? 
                 ORDER BY s.fecha DESC";
        
        $stmt = $conexion->prepare($query);
        $stmt->execute([$clienteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function subirImagen($file) {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Parámetros de archivo inválidos.');
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException('El archivo excede el tamaño máximo permitido.');
            case UPLOAD_ERR_PARTIAL:
                throw new RuntimeException('El archivo se subió parcialmente.');
            case UPLOAD_ERR_NO_FILE:
                return null;
            case UPLOAD_ERR_NO_TMP_DIR:
                throw new RuntimeException('Falta la carpeta temporal.');
            case UPLOAD_ERR_CANT_WRITE:
                throw new RuntimeException('Error al escribir el archivo.');
            case UPLOAD_ERR_EXTENSION:
                throw new RuntimeException('Una extensión de PHP detuvo la subida del archivo.');
            default:
                throw new RuntimeException('Error desconocido.');
        }

        if ($file['size'] > 5242880) { // 5MB
            throw new RuntimeException('El archivo excede el tamaño máximo permitido de 5MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];

        if (!in_array($mimeType, $allowedTypes)) {
            throw new RuntimeException('Tipo de archivo no permitido. Solo se permiten imágenes JPG, PNG y GIF.');
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $newFilename = uniqid() . '.' . $extension;
        $uploadPath = $this->uploadDir . $newFilename;

        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new RuntimeException('Error al mover el archivo subido.');
        }

        return $newFilename;
    }

    public function crear($datos) {
        $conexion = $this->db->conectar();
        
        try {
            // Verificar si la sesión está iniciada
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Verificar si existe el ID del fisioterapeuta en la sesión
            if (!isset($_SESSION['usuario_id']) || empty($_SESSION['usuario_id'])) {
                error_log("Error: No se encontró el ID del fisioterapeuta en la sesión. Variables de sesión disponibles: " . print_r($_SESSION, true));
                return false;
            }
            
            $imagenNombre = null;
            if (isset($_FILES['imagen_ejercicios']) && $_FILES['imagen_ejercicios']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imagenNombre = $this->subirImagen($_FILES['imagen_ejercicios']);
            }

            // Registrar los datos que se están intentando insertar para depuración
            error_log("Datos de seguimiento a insertar: " . print_r($datos, true));
            error_log("ID del fisioterapeuta: " . $_SESSION['usuario_id']);
            error_log("Nombre de la imagen: " . ($imagenNombre ?? 'ninguna'));

            $query = "INSERT INTO seguimientos (id_usuario_cliente, id_usuario_fisio, fecha, semana_tratamiento, 
                                              ejercicios_asignados, dolor_reportado, notas_fisio, proxima_sesion, 
                                              imagen_ejercicios) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conexion->prepare($query);
            $result = $stmt->execute([
                $datos['id_usuario_cliente'],
                $_SESSION['usuario_id'],
                $datos['fecha'],
                $datos['semana_tratamiento'],
                $datos['ejercicios_asignados'],
                $datos['dolor_reportado'] ?? '',
                $datos['notas_fisio'] ?? '',
                $datos['proxima_sesion'] ?? null,
                $imagenNombre
            ]);
            
            if (!$result) {
                error_log("Error al ejecutar la consulta SQL: " . print_r($stmt->errorInfo(), true));
            }
            
            return $result;
        } catch (RuntimeException $e) {
            error_log("Error en crear seguimiento: " . $e->getMessage());
            return false;
        } catch (Exception $e) {
            error_log("Excepción general en crear seguimiento: " . $e->getMessage());
            return false;
        }
    }

    public function actualizar($id, $datos) {
        $conexion = $this->db->conectar();
        
        try {
            $imagenNombre = null;
            if (isset($_FILES['imagen_ejercicios']) && $_FILES['imagen_ejercicios']['error'] !== UPLOAD_ERR_NO_FILE) {
                // Obtener imagen actual
                $stmt = $conexion->prepare("SELECT imagen_ejercicios FROM seguimientos WHERE id_seguimiento = ?");
                $stmt->execute([$id]);
                $imagenActual = $stmt->fetchColumn();

                // Eliminar imagen anterior si existe
                if ($imagenActual && file_exists($this->uploadDir . $imagenActual)) {
                    unlink($this->uploadDir . $imagenActual);
                }

                // Subir nueva imagen
                $imagenNombre = $this->subirImagen($_FILES['imagen_ejercicios']);
            }

            $query = "UPDATE seguimientos 
                     SET ejercicios_asignados = ?, 
                         dolor_reportado = ?, 
                         notas_fisio = ?, 
                         proxima_sesion = ?";
            
            $params = [
                $datos['ejercicios_asignados'],
                $datos['dolor_reportado'],
                $datos['notas_fisio'],
                $datos['proxima_sesion']
            ];

            if ($imagenNombre) {
                $query .= ", imagen_ejercicios = ?";
                $params[] = $imagenNombre;
            }

            $query .= " WHERE id_seguimiento = ?";
            $params[] = $id;
            
            $stmt = $conexion->prepare($query);
            return $stmt->execute($params);
        } catch (RuntimeException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function obtenerClientes() {
        $conexion = $this->db->conectar();
        $query = "SELECT id_usuario, nombre 
                 FROM usuarios 
                 WHERE tipo_usuario = 'cliente' 
                 ORDER BY nombre";
        
        $stmt = $conexion->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Crea una imagen por defecto para ejercicios
     * @param string $path Ruta completa donde crear la imagen
     * @return bool True si se creó correctamente, False en caso contrario
     */
    private function createDefaultImage($path) {
        try {
            // Crear una imagen de 400x300 píxeles
            $image = imagecreatetruecolor(400, 300);
            
            // Definir colores
            $background = imagecolorallocate($image, 240, 240, 240); // Gris claro
            $textColor = imagecolorallocate($image, 50, 50, 50);     // Gris oscuro
            $accentColor = imagecolorallocate($image, 0, 123, 255);  // Azul
            
            // Rellenar el fondo
            imagefill($image, 0, 0, $background);
            
            // Dibujar un borde
            imagerectangle($image, 0, 0, 399, 299, $accentColor);
            
            // Añadir texto
            $text = "Imagen no disponible";
            $font = 5; // Fuente incorporada
            
            // Centrar el texto
            $textWidth = imagefontwidth($font) * strlen($text);
            $textHeight = imagefontheight($font);
            $centerX = (400 - $textWidth) / 2;
            $centerY = (300 - $textHeight) / 2;
            
            // Escribir el texto
            imagestring($image, $font, $centerX, $centerY, $text, $textColor);
            
            // Guardar la imagen
            imagejpeg($image, $path, 90);
            
            // Liberar memoria
            imagedestroy($image);
            
            return true;
        } catch (Exception $e) {
            error_log("Error al crear imagen por defecto: " . $e->getMessage());
            return false;
        }
    }
}
?> 