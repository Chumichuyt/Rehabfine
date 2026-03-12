<?php
// Mostrar todos los errores para depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once dirname(dirname(dirname(__FILE__))) . '/controllers/login_Controller.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("Login.php: Iniciando proceso de login");
    
    $loginController = new Login_Controller();
    $resultado = $loginController->login($_POST['email'], $_POST['password']);

    if (is_array($resultado) && $resultado['success']) {
        error_log("Login.php: Login exitoso, redirigiendo a: " . $resultado['redirect']);
        header('Location: ' . $resultado['redirect']);
        exit();
    } else {
        $error = is_array($resultado) ? $resultado['message'] : "Error al iniciar sesión";
    }
}

include dirname(dirname(__FILE__)) . '/components/cabecera.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h2 class="text-center mb-4">Iniciar Sesión</h2>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Iniciar Sesión</button>
                    </form>

                    <div class="text-center mt-3">
                        <p>¿No tienes una cuenta? <a href="register.php">Regístrate aquí</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(dirname(__FILE__)) . '/components/pie.php'; ?>