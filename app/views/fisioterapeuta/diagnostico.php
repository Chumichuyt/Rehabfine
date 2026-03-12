<?php
// Activar la visualización de errores para depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Corregir rutas de inclusión
$appRoot = dirname(dirname(dirname(__FILE__)));
$configPath = dirname($appRoot) . '/config/config.php';
require_once $configPath;

// Iniciar sesión después de cargar la configuración
session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/models/Conexion.php';

// Incluir la cabecera
include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <h1 class="mb-4">Diagnóstico de la Base de Datos</h1>
    
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Conexión a la Base de Datos</h5>
        </div>
        <div class="card-body">
            <?php
            try {
                $db = Conexion::getInstance()->conectar();
                echo '<div class="alert alert-success">Conexión a la base de datos establecida correctamente.</div>';
                
                // Verificar tablas importantes
                $tablas = ['usuarios', 'seguimientos', 'citas'];
                
                echo '<h6 class="mt-4">Estructura de tablas:</h6>';
                echo '<div class="list-group">';
                
                foreach ($tablas as $tabla) {
                    echo '<div class="list-group-item">';
                    echo '<h6>' . htmlspecialchars($tabla) . '</h6>';
                    
                    try {
                        $query = "DESCRIBE " . $tabla;
                        $stmt = $db->prepare($query);
                        $stmt->execute();
                        $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (count($columnas) > 0) {
                            echo '<div class="table-responsive">';
                            echo '<table class="table table-sm table-striped">';
                            echo '<thead><tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th></tr></thead>';
                            echo '<tbody>';
                            
                            foreach ($columnas as $columna) {
                                echo '<tr>';
                                echo '<td>' . htmlspecialchars($columna['Field']) . '</td>';
                                echo '<td>' . htmlspecialchars($columna['Type']) . '</td>';
                                echo '<td>' . htmlspecialchars($columna['Null']) . '</td>';
                                echo '<td>' . htmlspecialchars($columna['Key']) . '</td>';
                                echo '</tr>';
                            }
                            
                            echo '</tbody></table></div>';
                            
                            // Mostrar cantidad de registros
                            $query = "SELECT COUNT(*) as total FROM " . $tabla;
                            $stmt = $db->prepare($query);
                            $stmt->execute();
                            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                            
                            echo '<div class="alert alert-info mt-2">Total de registros: ' . $total . '</div>';
                            
                            // Si hay registros, mostrar una muestra
                            if ($total > 0) {
                                $query = "SELECT * FROM " . $tabla . " LIMIT 3";
                                $stmt = $db->prepare($query);
                                $stmt->execute();
                                $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                echo '<h6 class="mt-3">Muestra de registros:</h6>';
                                echo '<div class="accordion" id="accordion' . $tabla . '">';
                                
                                foreach ($registros as $index => $registro) {
                                    echo '<div class="accordion-item">';
                                    echo '<h2 class="accordion-header" id="heading' . $tabla . $index . '">';
                                    echo '<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse' . $tabla . $index . '" aria-expanded="false" aria-controls="collapse' . $tabla . $index . '">';
                                    echo 'Registro #' . ($index + 1);
                                    echo '</button></h2>';
                                    
                                    echo '<div id="collapse' . $tabla . $index . '" class="accordion-collapse collapse" aria-labelledby="heading' . $tabla . $index . '" data-bs-parent="#accordion' . $tabla . '">';
                                    echo '<div class="accordion-body">';
                                    echo '<pre>' . print_r($registro, true) . '</pre>';
                                    echo '</div></div></div>';
                                }
                                
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="alert alert-warning">La tabla está vacía o no tiene columnas.</div>';
                        }
                    } catch (PDOException $e) {
                        echo '<div class="alert alert-danger">Error al consultar la estructura de la tabla: ' . htmlspecialchars($e->getMessage()) . '</div>';
                    }
                    
                    echo '</div>';
                }
                
                echo '</div>';
                
            } catch (PDOException $e) {
                echo '<div class="alert alert-danger">Error de conexión a la base de datos: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
            ?>
        </div>
    </div>
    
    <div class="d-flex justify-content-between">
        <a href="/tfg/rehabfine/app/views/fisioterapeuta/ver_pacientes.php" class="btn btn-primary">
            Ir a Ver Pacientes
        </a>
        <a href="/tfg/rehabfine/app/views/fisioterapeuta/gestion_seguimientos.php" class="btn btn-primary">
            Ir a Gestión de Seguimientos
        </a>
        <a href="/tfg/rehabfine/app/views/fisioterapeuta/index.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Volver al Panel
        </a>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>
