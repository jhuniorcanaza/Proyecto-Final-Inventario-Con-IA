<?php
require_once __DIR__ . '../../../../config/conexion.php';
// Verificar que la conexión se estableció correctamente
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Obtener el ID del producto desde el formulario
$id_producto = $_POST['id_producto'] ?? null;

if ($id_producto) {
    // Iniciar transacción para asegurar la integridad de las operaciones
    $conexion->begin_transaction();

    try {
        // Eliminar los registros de detalle que tienen el producto
        $query_detalle = "DELETE FROM DETALLE WHERE id_producto = ?";
        $stmt_detalle = $conexion->prepare($query_detalle);
        $stmt_detalle->bind_param("i", $id_producto);
        $stmt_detalle->execute();
        $stmt_detalle->close();

        // Ahora eliminar el producto
        $query_producto = "DELETE FROM PRODUCTO WHERE id_producto = ?";
        $stmt_producto = $conexion->prepare($query_producto);
        $stmt_producto->bind_param("i", $id_producto);
        $stmt_producto->execute();
        $stmt_producto->close();

        // Si todo ha ido bien, hacer commit de la transacción
        $conexion->commit();

        header("Location: ../../../views/viewAdministrador/mostrarProductos.php");
        exit;
    } catch (Exception $e) {
        // Si hay algún error, hacer rollback de la transacción
        $conexion->rollback();
        echo "Error en la eliminación: " . $e->getMessage();
    }
}

$conexion->close();
?>
