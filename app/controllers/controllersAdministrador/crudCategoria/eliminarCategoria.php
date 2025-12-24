<?php
require_once __DIR__ . '../../../../config/conexion.php';

if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

$id_categoria = $_POST['id_categoria'] ?? null;

if ($id_categoria) {
    // Iniciar una transacción para asegurar la integridad de los datos
    $conexion->begin_transaction();

    try {
        // Eliminar los productos relacionados con la categoría
        $query_producto = "DELETE FROM PRODUCTO WHERE id_categoria = ?";
        $stmt_producto = $conexion->prepare($query_producto);
        $stmt_producto->bind_param("i", $id_categoria);
        $stmt_producto->execute();
        $stmt_producto->close();

        // Eliminar la categoría
        $query_categoria = "DELETE FROM CATEGORIA WHERE id_categoria = ?";
        $stmt_categoria = $conexion->prepare($query_categoria);
        $stmt_categoria->bind_param("i", $id_categoria);
        $stmt_categoria->execute();
        $stmt_categoria->close();

        // Confirmar la transacción
        $conexion->commit();

        header("Location: ../../../views/viewAdministrador/mostrarCategorias.php");
        exit;
    } catch (Exception $e) {
        // En caso de error, revertir la transacción
        $conexion->rollback();
        echo "Error en la eliminación: " . $e->getMessage();
    }
}

$conexion->close();
?>
