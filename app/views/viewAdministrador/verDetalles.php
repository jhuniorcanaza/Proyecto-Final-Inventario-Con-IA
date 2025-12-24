<?php
require_once __DIR__ . '../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../config/conexion.php';

// Verificar que la conexión se estableció correctamente
if (!$conexion) {
    die("<p class='text-red-500'>Error: No se pudo establecer la conexión con la base de datos.</p>");
}

// Obtener el parámetro num_factura de la URL
$num_factura = $_GET['num_factura'] ?? '';

// Si no se recibe un número de factura, redirigir o mostrar un error
if (empty($num_factura)) {
    die("<p class='text-red-500'>Error: No se proporcionó un número de factura válido.</p>");
}

// Consulta para obtener los detalles de la factura
$query = "SELECT F.num_factura, F.fecha, C.nombre AS nombre_cliente, C.apellido, P.nombre AS nombre_pago
          FROM FACTURA F
          JOIN CLIENTE C ON F.id_cliente = C.id_cliente
          JOIN MODO_PAGO P ON F.num_pago = P.num_pago
          WHERE F.num_factura = ?";
$stmt = $conexion->prepare($query);
if (!$stmt) {
    die("<p class='text-red-500'>Error en la preparación de la consulta: " . $conexion->error . "</p>");
}
$stmt->bind_param("i", $num_factura);

$factura = [];
if ($stmt->execute()) {
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $factura = $row;
    } else {
        die("<p class='text-red-500'>Error: No se encontró la factura con el número proporcionado.</p>");
    }
    $result->free();
} else {
    die("<p class='text-red-500'>Error en la ejecución de la consulta: " . $stmt->error . "</p>");
}
$stmt->close();

// Consulta para obtener los productos de la factura
$productos = [];
$query_detalle = "SELECT D.id_producto, P.nombre AS nombre_producto, D.cantidad, D.precio, (D.cantidad * D.precio) AS total
                  FROM DETALLE D
                  JOIN PRODUCTO P ON D.id_producto = P.id_producto
                  WHERE D.id_factura = ?";

$stmt = $conexion->prepare($query_detalle);
if (!$stmt) {
    die("<p class='text-red-500'>Error en la preparación de la consulta de productos: " . $conexion->error . "</p>");
}
$stmt->bind_param("i", $num_factura);

if ($stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
    $result->free();
} else {
    die("<p class='text-red-500'>Error en la ejecución de la consulta de productos: " . $stmt->error . "</p>");
}
$stmt->close();
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Factura</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body>
    <div class="min-h-screen bg-base-100 text-base-content">
        <div class="container mx-auto p-4">
            <?php include "../headerUsuario.php"; ?>

            <h1 class="text-3xl font-bold mb-4">Detalles de la Factura #<?php echo htmlspecialchars($factura['num_factura'], ENT_QUOTES, 'UTF-8'); ?></h1>

            <!-- Información de la factura -->
            <div class="card bg-base-100 shadow-xl mb-6">
                <div class="card-body">
                    <p><strong>Cliente:</strong> <?php echo htmlspecialchars($factura['nombre_cliente'] . ' ' . $factura['apellido'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Fecha:</strong> <?php echo htmlspecialchars($factura['fecha'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>Método de Pago:</strong> <?php echo htmlspecialchars($factura['nombre_pago'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>

            <!-- Productos vendidos en la factura -->
            <div class="card bg-base-100 shadow-xl">
                <div class="card-body">
                    <h2 class="text-xl font-bold mb-4">Productos Vendidos</h2>
                    <table class="table table-zebra w-full">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cantidad</th>
                                <th>Precio Unitario</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($productos) && is_array($productos)): ?>
                                <?php foreach ($productos as $producto): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($producto['nombre_producto'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo intval($producto['cantidad']); ?></td>
                                        <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                                        <td>$<?php echo number_format($producto['total'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="font-bold">
                                    <td colspan="3" class="text-right">Total</td>
                                    <td>
                                        $<?php
                                            // Sumar el total de la factura
                                            $total_factura = array_sum(array_column($productos, 'total'));
                                            echo number_format($total_factura, 2);
                                            ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No se encontraron productos para esta factura.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>

</html>