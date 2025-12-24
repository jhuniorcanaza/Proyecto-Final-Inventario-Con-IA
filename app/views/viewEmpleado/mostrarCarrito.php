<?php
require_once __DIR__ . '../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../config/conexion.php';

// Verificar si hay productos en el carrito
$carrito = isset($_SESSION['carrito']) ? $_SESSION['carrito'] : array();
$detalles = [];
$total = 0;

if (!empty($carrito)) {
    $ids = implode(',', array_keys($carrito));
    $query = "SELECT id_producto, nombre, precio FROM PRODUCTO WHERE id_producto IN ($ids)";
    $result = $conexion->query($query);

    if ($result) {
        while ($producto = $result->fetch_assoc()) {
            $id = $producto['id_producto'];
            $cantidad = $carrito[$id]['cantidad'];
            $subtotal = $producto['precio'] * $cantidad;
            $detalles[] = [
                'id_producto' => $id,
                'producto' => $producto['nombre'],
                'cantidad' => $cantidad,
                'precio' => $producto['precio'],
                'subtotal' => $subtotal
            ];
            $total += $subtotal;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito de Compras</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Responsive table */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        @media (max-width: 640px) {
            .table-responsive table {
                min-width: 600px;
            }

            .btn {
                width: 100%;
                margin-top: 0.5rem;
            }

            .text-right {
                text-align: left !important;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-base-100 text-base-content">
    <div class="container mx-auto p-2 sm:p-4">
        <?php include "../headerUsuario.php"; ?>

        <div class="mb-8">
            <div class="p-4 rounded-lg shadow-md text-base-content bg-transparent">
                <h3 class="text-2xl font-semibold mb-4 text-center">Carrito de Compras</h3>
                <?php if (count($detalles) > 0) { ?>
                    <div class="p-2 sm:p-4 rounded-lg text-base-content bg-transparent">
                        <div class="table-responsive">
                            <table class="w-full bg-transparent text-base-content">
                                <thead>
                                    <tr>
                                        <th class="py-2 text-left">ID Producto</th>
                                        <th class="py-2 text-left">Producto</th>
                                        <th class="py-2 text-left">Cantidad</th>
                                        <th class="py-2 text-left">Precio Unitario</th>
                                        <th class="py-2 text-left">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($detalles as $detalle) { ?>
                                        <tr>
                                            <td class="py-2"><?php echo $detalle['id_producto']; ?></td>
                                            <td class="py-2"><?php echo $detalle['producto']; ?></td>
                                            <td class="py-2"><?php echo $detalle['cantidad']; ?></td>
                                            <td class="py-2">$<?php echo number_format($detalle['precio'], 2); ?></td>
                                            <td class="py-2">$<?php echo number_format($detalle['subtotal'], 2); ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4 text-right sm:text-right">
                            <p class="text-lg font-semibold">Total: $<?php echo number_format($total, 2); ?></p>
                        </div>
                        <div class="mt-4 text-right sm:text-right">
                            <a href="../../controllers/controllersEmpleado/crudProducto/factura.php" class="btn btn-primary">Proceder a Factura</a>
                        </div>
                    </div>
                <?php } else { ?>
                    <div class="p-4 rounded-lg text-base-content bg-transparent text-center">
                        <p>No se encontraron productos en el carrito de compras.</p>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</body>

</html>