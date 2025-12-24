<?php
require_once __DIR__ . '../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../config/conexion.php';

// Verificar conexión
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Obtener parámetros de búsqueda
$search = $_GET['search'] ?? '';
$payment_method = $_GET['payment_method'] ?? '';

// Consulta para métodos de pago
$query_pago = "SELECT num_pago, nombre FROM MODO_PAGO";
$result_pago = $conexion->query($query_pago);
$pago_metodos = $result_pago->fetch_all(MYSQLI_ASSOC);

// Consulta para facturas
$facturas = [];
$query = "SELECT F.num_factura, F.fecha, C.nombre AS nombre_cliente, C.apellido, P.nombre AS nombre_pago
          FROM FACTURA F
          JOIN CLIENTE C ON F.id_cliente = C.id_cliente
          JOIN MODO_PAGO P ON F.num_pago = P.num_pago
          WHERE (C.nombre LIKE ? OR C.apellido LIKE ? OR P.nombre LIKE ?)";

if ($payment_method) {
    $query .= " AND F.num_pago = ?";
}

// Ordenar del más reciente al más antiguo
$query .= " ORDER BY F.fecha DESC";

$stmt = $conexion->prepare($query);
$searchParam = '%' . $search . '%';

if ($payment_method) {
    $stmt->bind_param("sssi", $searchParam, $searchParam, $searchParam, $payment_method);
} else {
    $stmt->bind_param("sss", $searchParam, $searchParam, $searchParam);
}

if ($stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $facturas[] = $row;
    }
    $result->free();
} else {
    echo "Error en la consulta: " . $conexion->error;
}
$stmt->close();
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facturas de Ventas</title>
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DaisyUI y Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .invoice-card {
            transition: all 0.3s ease;
        }

        .invoice-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .payment-method-chip {
            transition: all 0.2s ease;
        }

        .payment-method-chip:hover {
            background-color: #3b82f6;
            color: white;
        }
    </style>
</head>

<body class="bg-base-100 text-base-content">
    <?php include "../headerUsuario.php"; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header y buscador -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold">Facturas registradas</h1>
                <p class="text-gray-600 dark:text-gray-300">Historial completo de facturas de ventas</p>
            </div>

            <form method="GET" action="mostrarFacturas.php" class="w-full md:w-auto">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-grow">
                        <input type="text" name="search" placeholder="Buscar facturas..."
                            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="absolute right-2 top-2 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>

                    <select name="payment_method" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Todos los métodos</option>
                        <?php foreach ($pago_metodos as $pago): ?>
                            <option value="<?php echo $pago['num_pago']; ?>" <?php echo ($pago['num_pago'] == $payment_method) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pago['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>

        <!-- Filtros rápidos por método de pago -->
        <div class="mb-8">
            <h2 class="text-lg font-semibold mb-3">Métodos de pago:</h2>
            <div class="flex flex-wrap gap-2">
                <a href="mostrarFacturas.php" class="payment-method-chip px-4 py-1 bg-base-200 text-base-content rounded-full text-sm hover:bg-base-300">
                    Todos
                </a>
                <?php foreach ($pago_metodos as $pago): ?>
                    <a href="mostrarFacturas.php?payment_method=<?php echo $pago['num_pago']; ?>"
                        class="payment-method-chip px-4 py-1 bg-base-200 text-base-content rounded-full text-sm hover:bg-base-300">
                        <?php echo htmlspecialchars($pago['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Listado de facturas -->
        <?php if (!empty($facturas) && is_array($facturas)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($facturas as $factura): ?>
                    <div class="invoice-card bg-base-200 text-base-content rounded-xl shadow-md overflow-hidden border border-base-300">
                        <!-- Contenido de la factura -->
                        <div class="p-5">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-xl font-bold">
                                    <i class="fas fa-file-invoice mr-2 text-blue-500"></i>
                                    Factura #<?php echo htmlspecialchars($factura['num_factura'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 text-xs font-medium rounded">
                                    <?php echo htmlspecialchars($factura['nombre_pago'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>

                            <div class="space-y-2 text-sm mb-4">
                                <p class="flex items-center text-gray-600 dark:text-gray-300">
                                    <i class="fas fa-user mr-2"></i>
                                    <?php echo htmlspecialchars($factura['nombre_cliente'] . ' ' . $factura['apellido'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                                <p class="flex items-center text-gray-600 dark:text-gray-300">
                                    <i class="fas fa-calendar-day mr-2"></i>
                                    <?php echo htmlspecialchars($factura['fecha'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            </div>

                            <!-- Acciones -->
                            <div class="flex justify-end">
                                <a href="verDetalles.php?num_factura=<?php echo urlencode($factura['num_factura']); ?>"
                                    class="flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                                    <i class="fas fa-eye mr-2"></i> Ver Detalles
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-file-invoice text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-medium">No se encontraron facturas</h3>
                <p class="text-gray-500 mt-2">Intenta con otros términos de búsqueda</p>
                <a href="mostrarFacturas.php" class="mt-4 inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Ver todas las facturas
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-base-200 text-base-content py-8 mt-12">
        <div class="container mx-auto px-4">
            <div class="text-center">
                <p>© 2023 Tienda Online. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <script>
        // Efecto hover para las tarjetas
        document.querySelectorAll('.invoice-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.querySelector('img').style.transform = 'scale(1.05)';
            });
            card.addEventListener('mouseleave', () => {
                card.querySelector('img').style.transform = 'scale(1)';
            });
        });
    </script>
</body>

</html>