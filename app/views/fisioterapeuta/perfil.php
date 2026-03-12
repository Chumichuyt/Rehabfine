<?php
require_once 'app/controllers/PerfilController.php';
$perfilController = new PerfilController();
$datos = $perfilController->obtenerDatos();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - RehabFine</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body>
    <?php include 'app/views/includes/header.php'; ?>

    <div class="container mt-4">
        <h2>Mi Perfil</h2>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Información Personal</h5>
                    </div>
                    <div class="card-body">
                        <form id="formPerfil">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($datos['nombre']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($datos['email']); ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Cambiar Contraseña</h5>
                    </div>
                    <div class="card-body">
                        <form id="formPassword">
                            <div class="mb-3">
                                <label for="contraseña_actual" class="form-label">Contraseña Actual</label>
                                <input type="password" class="form-control" id="contraseña_actual" 
                                       name="contraseña_actual" required>
                            </div>
                            <div class="mb-3">
                                <label for="nueva_contraseña" class="form-label">Nueva Contraseña</label>
                                <input type="password" class="form-control" id="nueva_contraseña" 
                                       name="nueva_contraseña" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirmar_contraseña" class="form-label">Confirmar Nueva Contraseña</label>
                                <input type="password" class="form-control" id="confirmar_contraseña" 
                                       name="confirmar_contraseña" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Cambiar Contraseña</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Formulario de perfil
            document.getElementById('formPerfil').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                
                fetch('api/perfil.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert('Perfil actualizado correctamente');
                    } else {
                        alert('Error al actualizar el perfil');
                    }
                });
            });
            
            // Formulario de contraseña
            document.getElementById('formPassword').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const nuevaContraseña = document.getElementById('nueva_contraseña').value;
                const confirmarContraseña = document.getElementById('confirmar_contraseña').value;
                
                if (nuevaContraseña !== confirmarContraseña) {
                    alert('Las contraseñas no coinciden');
                    return;
                }
                
                const formData = new FormData(this);
                
                fetch('api/cambiar-password.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert('Contraseña cambiada correctamente');
                        this.reset();
                    } else {
                        alert(result.message || 'Error al cambiar la contraseña');
                    }
                });
            });
        });
    </script>
</body>
</html> 