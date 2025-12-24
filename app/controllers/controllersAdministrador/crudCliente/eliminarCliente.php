<?php
require_once __DIR__ . '../../../../config/conexion.php';

if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

$id_cliente = $_POST['id_cliente'] ?? null;

if ($id_cliente) {
    // Iniciar una transacción para asegurar la integridad de los datos
    $conexion->begin_transaction();

    try {
        // Eliminar los detalles relacionados con las facturas del cliente
        $query_detalle = "
            DELETE DETALLE
            FROM DETALLE
            INNER JOIN FACTURA ON DETALLE.id_factura = FACTURA.num_factura
            WHERE FACTURA.id_cliente = ?";
        $stmt_detalle = $conexion->prepare($query_detalle);
        $stmt_detalle->bind_param("i", $id_cliente);
        $stmt_detalle->execute();
        $stmt_detalle->close();

        // Eliminar las facturas relacionadas con el cliente
        $query_factura = "DELETE FROM FACTURA WHERE id_cliente = ?";
        $stmt_factura = $conexion->prepare($query_factura);
        $stmt_factura->bind_param("i", $id_cliente);
        $stmt_factura->execute();
        $stmt_factura->close();

        // Eliminar el cliente
        $query_cliente = "DELETE FROM CLIENTE WHERE id_cliente = ?";
        $stmt_cliente = $conexion->prepare($query_cliente);
        $stmt_cliente->bind_param("i", $id_cliente);
        $stmt_cliente->execute();
        $stmt_cliente->close();

        // Confirmar la transacción
        $conexion->commit();

        header("Location: ../../../views/viewAdministrador/mostrarClientes.php");
        exit;
    } catch (Exception $e) {
        // En caso de error, revertir la transacción
        $conexion->rollback();
        echo "Error en la eliminación: " . $e->getMessage();
    }
}

$conexion->close();
?>
