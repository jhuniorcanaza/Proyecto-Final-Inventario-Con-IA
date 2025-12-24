<?php
session_start();

header('Content-Type: application/json');

$totalItems = 0;

if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        $totalItems += $item['cantidad'];
    }
}

echo json_encode([
    'success' => true,
    'totalItems' => $totalItems,
    'cantidadProductos' => count($_SESSION['carrito'] ?? [])
]);
?>
