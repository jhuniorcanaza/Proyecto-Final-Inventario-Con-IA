<?php
session_start();
require_once __DIR__ . '../../../../config/conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto = isset($_POST['id_producto']) ? (int)$_POST['id_producto'] : 0;
    $cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 0;
    
    if ($id_producto <= 0 || $cantidad <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Datos inválidos'
        ]);
        exit;
    }
    
    // Verificar stock del producto
    $stmtStock = $conexion->prepare("SELECT stock, nombre FROM PRODUCTO WHERE id_producto = ?");
    $stmtStock->bind_param("i", $id_producto);
    $stmtStock->execute();
    $resultStock = $stmtStock->get_result();
    $productoStock = $resultStock->fetch_assoc();
    
    if (!$productoStock) {
        echo json_encode([
            'success' => false,
            'message' => 'Producto no encontrado'
        ]);
        exit;
    }
    
    if ($productoStock['stock'] >= $cantidad) {
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }
        
        if (isset($_SESSION['carrito'][$id_producto])) {
            $_SESSION['carrito'][$id_producto]['cantidad'] += $cantidad;
        } else {
            $_SESSION['carrito'][$id_producto] = [
                'id_producto' => $id_producto,
                'cantidad' => $cantidad
            ];
        }
        
        // Actualizar stock
        $nuevoStock = $productoStock['stock'] - $cantidad;
        $stmtUpdate = $conexion->prepare("UPDATE PRODUCTO SET stock = ? WHERE id_producto = ?");
        $stmtUpdate->bind_param("ii", $nuevoStock, $id_producto);
        $stmtUpdate->execute();
        
        // Contar items en el carrito
        $totalItems = 0;
        foreach ($_SESSION['carrito'] as $item) {
            $totalItems += $item['cantidad'];
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Producto añadido al carrito correctamente',
            'nuevoStock' => $nuevoStock,
            'totalItems' => $totalItems
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No hay suficiente stock disponible. Solo quedan ' . $productoStock['stock'] . ' unidades.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido'
    ]);
}
?>
