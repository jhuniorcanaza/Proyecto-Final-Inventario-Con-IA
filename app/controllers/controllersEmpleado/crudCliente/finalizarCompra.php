<?php
require_once __DIR__ . '../../../config/conexion.php';

// Establecer el tipo de contenido como JSON
header('Content-Type: application/json');

// Verificar si el cuerpo de la solicitud es válido
$data = json_decode(file_get_contents('php://input'), true);

// Verificar si los datos se han recibido correctamente
if (!isset($data['productos']) || !is_array($data['productos'])) {
    echo json_encode(['success' => false, 'message' => 'Datos no válidos.']);
    exit;
}

$productos = $data['productos'];
$conexion->begin_transaction();

try {
    foreach ($productos as $producto) {
        $id_producto = $producto['id_producto'];
        $cantidad = $producto['cantidad'];

        // Verificamos si el stock es suficiente
        $query = "SELECT stock FROM PRODUCTO WHERE id_producto = ?";
        $stmt = $conexion->prepare($query);
        $stmt->bind_param("i", $id_producto);
        $stmt->execute();
        $stmt->bind_result($stock_actual);
        $stmt->fetch();
        $stmt->close();

        if ($stock_actual >= $cantidad) {
            $nuevo_stock = $stock_actual - $cantidad;
            $updateQuery = "UPDATE PRODUCTO SET stock = ? WHERE id_producto = ?";
            $updateStmt = $conexion->prepare($updateQuery);
            $updateStmt->bind_param("ii", $nuevo_stock, $id_producto);
            $updateStmt->execute();
            $updateStmt->close();
        } else {
            throw new Exception("Stock insuficiente para el producto: " . $producto['nombre']);
        }
    }

    $conexion->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conexion->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conexion->close();
