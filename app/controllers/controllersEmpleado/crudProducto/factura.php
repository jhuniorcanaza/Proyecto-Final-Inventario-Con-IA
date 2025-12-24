<?php
session_start();
if (!isset($_SESSION['carrito']) || count($_SESSION['carrito']) === 0) {
    echo "<script>alert('Tu carrito está vacío.'); window.location.href = 'productos.php';</script>";
    exit;
}

$carrito = $_SESSION['carrito'];
$total = 0;

require_once __DIR__ . '../../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../../config/conexion.php';

require('../../../models/fpdf186/fpdf.php');

if (isset($_POST['generar_pdf'])) {
    // Validar que se haya seleccionado un cliente y un método de pago
    if (!isset($_POST['id_cliente']) || empty($_POST['id_cliente']) || !isset($_POST['metodo_pago']) || empty($_POST['metodo_pago'])) {
        echo "<script>alert('Por favor, selecciona un cliente y un método de pago antes de imprimir la factura.'); window.location.href = 'factura.php';</script>";
        exit;
    }

    $idCliente = intval($_POST['id_cliente']); // Obtener el cliente seleccionado
    $numPago = intval($_POST['metodo_pago']); // Obtener el método de pago seleccionado

    // Calcular el total antes de generar la factura
    foreach ($carrito as $productoId => $productoCarrito) {
        $sqlProductoDetalles = "SELECT * FROM PRODUCTO WHERE id_producto = $productoId";
        $resultProductoDetalles = $conexion->query($sqlProductoDetalles);
        $productoDetalles = $resultProductoDetalles->fetch_assoc();
        $subtotal = $productoDetalles['precio'] * $productoCarrito['cantidad'];
        $total += $subtotal;
    }

    // Insertar la factura en la base de datos
    $sqlInsertFactura = "INSERT INTO FACTURA (id_cliente, num_pago, fecha) VALUES ($idCliente, $numPago, NOW())";
    $conexion->query($sqlInsertFactura);
    $numFactura = $conexion->insert_id;

    // Insertar los detalles de la factura (corrección principal)
    foreach ($carrito as $productoId => $productoCarrito) {
        $sqlProductoDetalles = "SELECT * FROM PRODUCTO WHERE id_producto = $productoId";
        $resultProductoDetalles = $conexion->query($sqlProductoDetalles);
        $productoDetalles = $resultProductoDetalles->fetch_assoc();
        $precioUnitario = $productoDetalles['precio'];
        $cantidad = $productoCarrito['cantidad'];
        // Insertar en DETALLE usando el precio actual del producto
        $sqlInsertDetalle = "INSERT INTO DETALLE (id_factura, id_producto, cantidad, precio) VALUES ($numFactura, $productoId, $cantidad, $precioUnitario)";
        $conexion->query($sqlInsertDetalle);
    }

    // Obtener los datos del cliente
    $sqlCliente = "SELECT CONCAT(nombre, ' ', apellido) AS nombre_completo, direccion, telefono FROM CLIENTE WHERE id_cliente = $idCliente";
    $resultCliente = $conexion->query($sqlCliente);
    $cliente = $resultCliente->fetch_assoc();

    // Obtener el nombre del método de pago
    $sqlMetodoPago = "SELECT nombre FROM MODO_PAGO WHERE num_pago = $numPago";
    $resultMetodoPago = $conexion->query($sqlMetodoPago);
    $metodoPago = $resultMetodoPago->fetch_assoc();

    // Generar el PDF
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);

    $pdf->Cell(0, 10, utf8_decode('Factura de Compra'), 0, 1, 'C');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, utf8_decode('Factura No: ') . $numFactura, 0, 1, 'L');
    $pdf->Cell(0, 10, utf8_decode('Fecha: ') . date('d/m/Y'), 0, 1, 'R');
    $pdf->Ln(10);

    // Datos del cliente
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, utf8_decode('Datos del Cliente:'), 0, 1, 'L');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, utf8_decode('Nombre: ') . utf8_decode($cliente['nombre_completo']), 0, 1, 'L');
    $pdf->Cell(0, 10, utf8_decode('Dirección: ') . utf8_decode($cliente['direccion']), 0, 1, 'L');
    $pdf->Cell(0, 10, utf8_decode('Teléfono: ') . $cliente['telefono'], 0, 1, 'L');
    $pdf->Ln(5);

    // Método de pago
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, utf8_decode('Método de Pago:'), 0, 1, 'L');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, utf8_decode($metodoPago['nombre']), 0, 1, 'L');
    $pdf->Ln(10);

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(80, 10, utf8_decode('Producto'), 1);
    $pdf->Cell(30, 10, utf8_decode('Cantidad'), 1);
    $pdf->Cell(30, 10, utf8_decode('Precio'), 1);
    $pdf->Cell(40, 10, utf8_decode('Subtotal'), 1);
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 12);
    foreach ($carrito as $productoId => $productoCarrito) {
        $sqlProductoDetalles = "SELECT * FROM PRODUCTO WHERE id_producto = $productoId";
        $resultProductoDetalles = $conexion->query($sqlProductoDetalles);
        $productoDetalles = $resultProductoDetalles->fetch_assoc();
        $subtotal = $productoDetalles['precio'] * $productoCarrito['cantidad'];

        $pdf->Cell(80, 10, utf8_decode($productoDetalles['nombre']), 1);
        $pdf->Cell(30, 10, $productoCarrito['cantidad'], 1);
        $pdf->Cell(30, 10, '$' . number_format($productoDetalles['precio'], 2), 1);
        $pdf->Cell(40, 10, '$' . number_format($subtotal, 2), 1);
        $pdf->Ln();
    }

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(140, 10, utf8_decode('Total a Pagar:'), 1);
    $pdf->Cell(40, 10, '$' . number_format($total, 2), 1);
    $pdf->Ln(20);

    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 10, utf8_decode('Gracias por su compra.'), 0, 1, 'C');

    $pdf->Output('D', 'Factura_' . date('Ymd') . '.pdf');

    unset($_SESSION['carrito']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de la Compra</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.13/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Responsive adjustments */
        @media (max-width: 640px) {
            .p-8 {
                padding: 1rem !important;
            }

            .table-auto th,
            .table-auto td {
                padding-left: 0.25rem !important;
                padding-right: 0.25rem !important;
            }

            .max-w-xs {
                max-width: 100% !important;
            }

            .mb-4 {
                margin-bottom: 1rem !important;
            }

            h1.text-2xl {
                font-size: 1.25rem !important;
            }
        }

        @media (max-width: 400px) {
            .p-8 {
                padding: 0.5rem !important;
            }
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .table-auto {
            min-width: 500px;
        }
    </style>
</head>

<body>
    <div class="min-h-screen bg-base-100 text-base-content">
        <div class="container mx-auto p-2 sm:p-4">
            <!-- Incluir el header -->
            <?php include "../../../views/headerUsuario.php"; ?>

            <div class="p-8">
                <h1 class="text-2xl font-bold mb-4 text-center">Detalles de la Compra</h1>

                <!-- Formulario para seleccionar método de pago -->
                <form action="" method="post" class="mb-4">
                    <label for="buscar_cliente" class="block text-lg font-medium mt-4 mb-2">Buscar Cliente:</label>
                    <input type="text" id="buscar_cliente" onkeyup="filtrarClientes()" placeholder="Buscar por nombre o apellido" class="input input-bordered w-full max-w-xs mb-4">

                    <label for="id_cliente" class="block text-lg font-medium mt-4 mb-2">Seleccionar Cliente:</label>
                    <select name="id_cliente" id="id_cliente" class="select select-bordered w-full max-w-xs" required>
                        <option value="">-- Selecciona un cliente --</option>
                        <?php
                        $sqlClientes = "SELECT id_cliente, CONCAT(nombre, ' ', apellido) AS nombre_completo FROM CLIENTE";
                        $resultClientes = $conexion->query($sqlClientes);
                        while ($cliente = $resultClientes->fetch_assoc()) {
                            echo "<option value='{$cliente['id_cliente']}'>" . htmlspecialchars($cliente['nombre_completo'], ENT_QUOTES, 'UTF-8') . "</option>";
                        }
                        ?>
                    </select>

                    <label for="metodo_pago" class="block text-lg font-medium mt-4 mb-2">Método de Pago:</label>
                    <select name="metodo_pago" id="metodo_pago" class="select select-bordered w-full max-w-xs" required>
                        <option value="">-- Selecciona un método de pago --</option>
                        <?php
                        $sqlMetodosPago = "SELECT num_pago, nombre FROM MODO_PAGO";
                        $resultMetodosPago = $conexion->query($sqlMetodosPago);
                        while ($metodo = $resultMetodosPago->fetch_assoc()) {
                            echo "<option value='{$metodo['num_pago']}'>" . htmlspecialchars($metodo['nombre'], ENT_QUOTES, 'UTF-8') . "</option>";
                        }
                        ?>
                    </select>

                    <button type="submit" name="generar_pdf" class="btn btn-primary mt-4 w-full sm:w-auto">Imprimir Factura</button>
                </form>

                <div class="table-responsive">
                    <table class="table-auto w-full mb-4 border-collapse border border-gray-300">
                        <thead>
                            <tr>
                                <th class="border border-gray-300 px-4 py-2">Producto</th>
                                <th class="border border-gray-300 px-4 py-2">Cantidad</th>
                                <th class="border border-gray-300 px-4 py-2">Precio</th>
                                <th class="border border-gray-300 px-4 py-2">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($carrito as $productoId => $productoCarrito) {
                                $sqlProductoDetalles = "SELECT * FROM PRODUCTO WHERE id_producto = $productoId";
                                $resultProductoDetalles = $conexion->query($sqlProductoDetalles);
                                $productoDetalles = $resultProductoDetalles->fetch_assoc();
                                $subtotal = $productoDetalles['precio'] * $productoCarrito['cantidad'];
                                $total += $subtotal;
                            ?>
                                <tr>
                                    <td class="border border-gray-300 px-4 py-2"><?= utf8_decode($productoDetalles['nombre']) ?></td>
                                    <td class="border border-gray-300 px-4 py-2"><?= $productoCarrito['cantidad'] ?></td>
                                    <td class="border border-gray-300 px-4 py-2">$<?= number_format($productoDetalles['precio'], 2) ?></td>
                                    <td class="border border-gray-300 px-4 py-2">$<?= number_format($subtotal, 2) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col sm:flex-row justify-between items-center">
                    <h2 class="text-xl font-bold mb-2 sm:mb-0">Total a Pagar: $<?= number_format($total, 2) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <script>
        function filtrarClientes() {
            const input = document.getElementById('buscar_cliente').value.toLowerCase();
            const select = document.getElementById('id_cliente');
            for (let i = 0; i < select.options.length; i++) {
                const option = select.options[i];
                const text = option.text.toLowerCase();
                option.style.display = text.includes(input) ? '' : 'none';
            }
        }
    </script>
</body>

</html>