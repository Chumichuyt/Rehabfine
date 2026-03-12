<?php
// Habilitar todos los errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Registrar la solicitud POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('Datos del formulario POST: ' . print_r($_POST, true));
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Si ya está logueado, redirigir a inicio
if (isset($_SESSION['usuario_id'])) {
    header('Location: /tfg/rehabfine/app/views/tienda/index.php');
    exit();
}

require_once dirname(dirname(dirname(__FILE__))) . '/controllers/registro_Controller.php';

$mensaje = '';
$tipo_mensaje = '';
$nombre = '';
$email = '';
$telefono = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validaciones básicas
    if (empty($nombre) || empty($email) || empty($telefono) || empty($password) || empty($confirm_password)) {
        $mensaje = 'Por favor, complete todos los campos';
        $tipo_mensaje = 'danger';
    } elseif (strlen($nombre) < 3) {
        $mensaje = 'El nombre debe tener al menos 3 caracteres';
        $tipo_mensaje = 'danger';
    } elseif ($password !== $confirm_password) {
        $mensaje = 'Las contraseñas no coinciden';
        $tipo_mensaje = 'danger';
    } elseif (strlen($password) < 6) {
        $mensaje = 'La contraseña debe tener al menos 6 caracteres';
        $tipo_mensaje = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Por favor, ingrese un email válido';
        $tipo_mensaje = 'danger';
    } elseif (!preg_match('/^[0-9]{9}$/', $telefono)) {
        $mensaje = 'Por favor, ingrese un número de teléfono válido (9 dígitos)';
        $tipo_mensaje = 'danger';
    } else {
        // Depuración
        error_log("register.php: Intentando registrar usuario con datos: nombre=$nombre, email=$email, telefono=$telefono");
        
        // Procesar registro
        $registroController = new Registro_Controller();
        // Corregir el orden de los parámetros: nombre, email, telefono, password
        $resultado = $registroController->registrarUsuario($nombre, $email, $telefono, $password);
        
        // Depuración del resultado
        error_log("register.php: Resultado del registro: " . print_r($resultado, true));

        if (isset($resultado['success'])) {
            // Establecer mensaje de éxito en sesión para mostrarlo en la página de login
            $_SESSION['mensaje_exito'] = 'Usuario registrado correctamente. Inicia sesión con tus credenciales.';
            
            // Redirección inmediata a login
            header("Location: login.php");
            exit();
        } else {
            $mensaje = $resultado['error'] ?? 'Error desconocido';
            $tipo_mensaje = 'danger';
        }
    }
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-body p-5">
                    <h2 class="text-center mb-4">Registro</h2>
                    
                    <?php if ($mensaje): ?>
                        <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($mensaje); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                   value="<?php echo htmlspecialchars($nombre); ?>" 
                                   required minlength="3">
                            <div class="invalid-feedback">
                                Por favor, ingrese su nombre completo (mínimo 3 caracteres)
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($email); ?>" 
                                   required>
                            <div class="invalid-feedback">
                                Por favor, ingrese un email válido
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="telefono" name="telefono" 
                                   value="<?php echo htmlspecialchars($telefono ?? ''); ?>" 
                                   required pattern="[0-9]{9}">
                            <div class="invalid-feedback">
                                Por favor, ingrese un número de teléfono válido (9 dígitos)
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   required minlength="6">
                            <div class="invalid-feedback">
                                La contraseña debe tener al menos 6 caracteres
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmar contraseña</label>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" required>
                            <div class="invalid-feedback">
                                Las contraseñas deben coincidir
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary w-100">Registrarse</button>
                        </div>
                    </form>
                    
                    <!-- Script de depuración -->
                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const form = document.querySelector('form');
                        if (form) {
                            form.addEventListener('submit', function(e) {
                                console.log('Formulario enviado');
                                console.log('Datos del formulario:', new FormData(form));
                            });
                        } else {
                            console.error('No se encontró el formulario');
                        }
                        
                        // Verificar si hay errores de consola
                        if (typeof console === 'undefined') {
                            alert('La consola de desarrollo no está disponible. Presiona F12 para abrir las herramientas de desarrollo.');
                        }
                    });
                    </script>
                    
                    <div class="text-center mt-3">
                        <p>¿Ya tienes una cuenta? <a href="login.php">Iniciar sesión</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validación del formulario
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()
</script>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>