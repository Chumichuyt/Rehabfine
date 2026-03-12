<?php
require_once 'app/controllers/CitasController.php';
$citasController = new CitasController();
$citas = $citasController->index();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Citas - RehabFine</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.0/main.min.css" rel="stylesheet">
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body>
    <?php include 'app/views/includes/header.php'; ?>

    <div class="container mt-4">
        <h2>Gestión de Citas</h2>
        
        <div class="row mt-4">
            <div class="col-md-8">
                <div id="calendario"></div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5>Nueva Cita</h5>
                    </div>
                    <div class="card-body">
                        <form id="formCita">
                            <div class="mb-3">
                                <label for="cliente" class="form-label">Cliente</label>
                                <select class="form-select" id="cliente" name="usuario_id" required>
                                    <option value="">Seleccionar cliente...</option>
                                    <!-- Se llenará dinámicamente -->
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="fecha" class="form-label">Fecha</label>
                                <input type="date" class="form-control" id="fecha" name="fecha" required>
                            </div>
                            <div class="mb-3">
                                <label for="hora" class="form-label">Hora</label>
                                <input type="time" class="form-control" id="hora" name="hora" required>
                            </div>
                            <div class="mb-3">
                                <label for="tipo_sesion" class="form-label">Tipo de Sesión</label>
                                <select class="form-select" id="tipo_sesion" name="tipo_sesion" required>
                                    <option value="Evaluación">Evaluación</option>
                                    <option value="Tratamiento">Tratamiento</option>
                                    <option value="Seguimiento">Seguimiento</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="notas" class="form-label">Notas</label>
                                <textarea class="form-control" id="notas" name="notas" rows="3"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Crear Cita</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Próximas Citas</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Cliente</th>
                                        <th>Tipo de Sesión</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($citas as $cita): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></td>
                                        <td><?php echo date('H:i', strtotime($cita['hora'])); ?></td>
                                        <td><?php echo htmlspecialchars($cita['nombre_cliente']); ?></td>
                                        <td><?php echo htmlspecialchars($cita['tipo_sesion']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $cita['estado'] == 'Pendiente' ? 'warning' : 
                                                ($cita['estado'] == 'Completada' ? 'success' : 'danger'); ?>">
                                                <?php echo $cita['estado']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary editar-cita" data-id="<?php echo $cita['id']; ?>">
                                                Editar
                                            </button>
                                            <button class="btn btn-sm btn-danger eliminar-cita" data-id="<?php echo $cita['id']; ?>">
                                                Eliminar
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para editar cita -->
    <div class="modal fade" id="modalEditarCita" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarCita">
                        <input type="hidden" id="edit_id" name="id">
                        <div class="mb-3">
                            <label for="edit_fecha" class="form-label">Fecha</label>
                            <input type="date" class="form-control" id="edit_fecha" name="fecha" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_hora" class="form-label">Hora</label>
                            <input type="time" class="form-control" id="edit_hora" name="hora" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_tipo_sesion" class="form-label">Tipo de Sesión</label>
                            <select class="form-select" id="edit_tipo_sesion" name="tipo_sesion" required>
                                <option value="Evaluación">Evaluación</option>
                                <option value="Tratamiento">Tratamiento</option>
                                <option value="Seguimiento">Seguimiento</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_estado" class="form-label">Estado</label>
                            <select class="form-select" id="edit_estado" name="estado" required>
                                <option value="Pendiente">Pendiente</option>
                                <option value="Completada">Completada</option>
                                <option value="Cancelada">Cancelada</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_notas" class="form-label">Notas</label>
                            <textarea class="form-control" id="edit_notas" name="notas" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="guardarEdicion">Guardar Cambios</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.0/main.min.js"></script>
    <script src="assets/js/citas.js"></script>
</body>
</html> 