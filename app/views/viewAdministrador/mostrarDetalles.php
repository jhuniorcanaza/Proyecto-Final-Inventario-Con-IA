<?php
require_once __DIR__ . '../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../config/conexion.php';

// Verificar conexión
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Obtener datos de ventas totales
$query_total = "SELECT COUNT(DISTINCT F.num_factura) as total_facturas, 
                       IFNULL(SUM(D.precio * D.cantidad), 0) as total_ventas 
                FROM FACTURA F
                LEFT JOIN DETALLE D ON F.num_factura = D.id_factura";
$result_total = $conexion->query($query_total);
$total_data = $result_total ? $result_total->fetch_assoc() : ['total_facturas' => 0, 'total_ventas' => 0];

// Rango de fechas seleccionado
$default_desde = date('Y-m-d', strtotime('-6 days'));
$default_hasta = date('Y-m-d');
$desde = isset($_GET['desde']) ? $_GET['desde'] : $default_desde;
$hasta = isset($_GET['hasta']) ? $_GET['hasta'] : $default_hasta;

// Validaciones del rango
$isValidDate = function($d) { return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); };
if (!$isValidDate($desde) || !$isValidDate($hasta)) {
    $desde = $default_desde;
    $hasta = $default_hasta;
}
if (strtotime($desde) > strtotime($hasta)) {
    // Intercambiar si están invertidas
    $tmp = $desde; $desde = $hasta; $hasta = $tmp;
}

// Limitar rango a 180 días para rendimiento
$diffDays = (int)floor((strtotime($hasta) - strtotime($desde)) / 86400);
if ($diffDays > 180) {
    $desde = date('Y-m-d', strtotime($hasta . ' -180 days'));
    $diffDays = 180;
}

// Obtener ventas por día en el rango seleccionado
$ventas_diarias = [];
$query_agg = "SELECT DATE(F.fecha) AS fecha, IFNULL(SUM(D.precio * D.cantidad), 0) AS total_dia
              FROM FACTURA F
              LEFT JOIN DETALLE D ON F.num_factura = D.id_factura
              WHERE DATE(F.fecha) BETWEEN ? AND ?
              GROUP BY DATE(F.fecha)
              ORDER BY DATE(F.fecha) ASC";
$stmtAgg = $conexion->prepare($query_agg);
$stmtAgg->bind_param('ss', $desde, $hasta);
$stmtAgg->execute();
$resAgg = $stmtAgg->get_result();
$aggData = $resAgg ? $resAgg->fetch_all(MYSQLI_ASSOC) : [];

// Mapear por fecha para rellenar días sin ventas
$map = [];
foreach ($aggData as $row) { $map[$row['fecha']] = (float)$row['total_dia']; }

$current = strtotime($desde);
$end = strtotime($hasta);
while ($current <= $end) {
    $f = date('Y-m-d', $current);
    $ventas_diarias[] = ['fecha' => $f, 'total_dia' => isset($map[$f]) ? $map[$f] : 0];
    $current = strtotime('+1 day', $current);
}

// Nueva consulta: obtener las 10 ventas (facturas) más recientes con su total
$query_ventas_recientes = "
    SELECT F.num_factura, DATE(F.fecha) as fecha, IFNULL(SUM(D.precio * D.cantidad), 0) as total_venta
    FROM FACTURA F
    LEFT JOIN DETALLE D ON F.num_factura = D.id_factura
    GROUP BY F.num_factura, DATE(F.fecha)
    ORDER BY F.fecha DESC
    LIMIT 10
";
$result_ventas_recientes = $conexion->query($query_ventas_recientes);
$ventas_recientes = $result_ventas_recientes ? $result_ventas_recientes->fetch_all(MYSQLI_ASSOC) : [];

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Ventas</title>
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DaisyUI y Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-card {
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>

<body class="bg-base-100 text-base-content">
    <?php include "../headerUsuario.php"; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold">Panel de Ventas</h1>
                <p class="text-gray-600 dark:text-gray-300">Resumen completo de las ventas del sistema</p>
            </div>
        </div>

        <!-- Estadísticas principales -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="stat-card bg-blue-600 text-white rounded-xl shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-bold mb-2">Total de Facturas</h2>
                        <p class="text-3xl font-semibold"><?php echo number_format($total_data['total_facturas']); ?></p>
                    </div>
                    <i class="fas fa-file-invoice text-4xl opacity-30"></i>
                </div>
            </div>

            <div class="stat-card bg-green-600 text-white rounded-xl shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-bold mb-2">Total de Ventas</h2>
                        <p class="text-3xl font-semibold">$<?php echo number_format($total_data['total_ventas'], 2); ?></p>
                    </div>
                    <i class="fas fa-dollar-sign text-4xl opacity-30"></i>
                </div>
            </div>
        </div>

        <!-- Gráfico de ventas -->
        <div class="card bg-base-100 shadow-xl p-6 mb-8">
            <div class="flex flex-col lg:flex-row justify-between gap-4 items-start lg:items-center mb-4">
                <div>
                    <h2 class="text-2xl font-bold">Ventas por Rango de Fechas</h2>
                    <p class="text-sm text-gray-500">Mostrando desde <span class="font-semibold"><?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?></span> hasta <span class="font-semibold"><?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?></span></p>
                </div>
                <form class="flex flex-wrap items-end gap-2" method="get" action="">
                    <div>
                        <label class="block text-sm mb-1">Desde</label>
                        <input type="date" name="desde" value="<?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered input-sm" />
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Hasta</label>
                        <input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered input-sm" />
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter mr-2"></i>Aplicar
                    </button>
                    <a href="?desde=<?php echo $default_desde; ?>&hasta=<?php echo $default_hasta; ?>" class="btn btn-ghost btn-sm">
                        Últimos 7 días
                    </a>
                </form>
            </div>

            <?php if (!empty($ventas_diarias)): ?>
                <div class="h-80">
                    <canvas id="ventasChart"></canvas>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <i class="fas fa-chart-line text-5xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-medium">No hay datos de ventas recientes</h3>
                    <p class="text-gray-500 mt-2">No se han registrado ventas en los últimos días</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tabla de ventas recientes -->
        <div class="card bg-base-100 shadow-xl p-6">
            <h2 class="text-2xl font-bold mb-4">Ventas Recientes</h2>
            <?php if (!empty($ventas_recientes)): ?>
                <div class="overflow-x-auto">
                    <table class="table w-full">
                        <thead>
                            <tr>
                                <th>Factura</th>
                                <th>Fecha</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ventas_recientes as $venta): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($venta['num_factura'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($venta['fecha'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-right">$<?php echo number_format($venta['total_venta'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <div class="flex-1">
                        <i class="fas fa-info-circle mr-2"></i>
                        <label>No hay registros de ventas recientes</label>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const ctx = document.getElementById("ventasChart")?.getContext("2d");
            if (ctx) {
                const ventasData = {
                    labels: [<?php foreach ($ventas_diarias as $venta) { echo "'" . $venta['fecha'] . "',"; } ?>],
                    datasets: [{
                        label: "Ventas en $",
                        data: [<?php foreach ($ventas_diarias as $venta) { echo $venta['total_dia'] . ","; } ?>],
                        backgroundColor: "rgba(59, 130, 246, 0.5)",
                        borderColor: "rgba(59, 130, 246, 1)",
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true
                    }]
                };

                new Chart(ctx, {
                    type: "line",
                    data: ventasData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '$' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>

</html>