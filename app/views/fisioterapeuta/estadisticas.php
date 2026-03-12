<?php
require_once 'app/controllers/EstadisticasController.php';
$estadisticasController = new EstadisticasController();
$estadisticasGenerales = $estadisticasController->obtenerEstadisticasGenerales();
$estadisticasCitas = $estadisticasController->obtenerEstadisticasCitas();
$estadisticasSeguimientos = $estadisticasController->obtenerEstadisticasSeguimientos();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estadísticas - RehabFine</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.css" rel="stylesheet">
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body>
    <?php include 'app/views/includes/header.php'; ?>

    <div class="container mt-4">
        <h2>Estadísticas</h2>
        
        <!-- Tarjetas de resumen -->
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total de Clientes</h5>
                        <h2 class="card-text"><?php echo $estadisticasGenerales['total_clientes']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Citas este Mes</h5>
                        <h2 class="card-text"><?php echo $estadisticasGenerales['total_citas_mes']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Seguimientos este Mes</h5>
                        <h2 class="card-text"><?php echo $estadisticasGenerales['total_seguimientos_mes']; ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Gráficos -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Citas por Día de la Semana</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="graficoCitasDia"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Citas por Tipo de Sesión</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="graficoCitasTipo"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Seguimientos por Mes</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="graficoSeguimientos"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Gráfico de citas por día
            new Chart(document.getElementById('graficoCitasDia'), {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_column($estadisticasCitas['citas_por_dia'], 'dia')); ?>,
                    datasets: [{
                        label: 'Número de Citas',
                        data: <?php echo json_encode(array_column($estadisticasCitas['citas_por_dia'], 'total')); ?>,
                        backgroundColor: 'rgba(54, 162, 235, 0.5)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
            
            // Gráfico de citas por tipo
            new Chart(document.getElementById('graficoCitasTipo'), {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode(array_column($estadisticasCitas['citas_por_tipo'], 'tipo_sesion')); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_column($estadisticasCitas['citas_por_tipo'], 'total')); ?>,
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.5)',
                            'rgba(54, 162, 235, 0.5)',
                            'rgba(255, 206, 86, 0.5)'
                        ],
                        borderColor: [
                            'rgba(255, 99, 132, 1)',
                            'rgba(54, 162, 235, 1)',
                            'rgba(255, 206, 86, 1)'
                        ],
                        borderWidth: 1
                    }]
                }
            });
            
            // Gráfico de seguimientos por mes
            new Chart(document.getElementById('graficoSeguimientos'), {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_column($estadisticasSeguimientos['seguimientos_por_mes'], 'mes')); ?>,
                    datasets: [{
                        label: 'Número de Seguimientos',
                        data: <?php echo json_encode(array_column($estadisticasSeguimientos['seguimientos_por_mes'], 'total')); ?>,
                        fill: false,
                        borderColor: 'rgb(75, 192, 192)',
                        tension: 0.1
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html> 