<?php
require_once __DIR__ . '../../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../../config/conexion.php';

$error_message = ''; // Variable para almacenar el mensaje de error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar y capturar los datos del formulario
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';

    if ($nombre) {
        // Verificar si la característica ya existe
        $query_verificar_caracteristica = "SELECT id_categoria FROM CATEGORIA WHERE nombre = ?";
        $stmt_verificar = $conexion->prepare($query_verificar_caracteristica);
        $stmt_verificar->bind_param("s", $nombre);
        $stmt_verificar->execute();
        $stmt_verificar->store_result();

        if ($stmt_verificar->num_rows > 0) {
            // La característica ya existe
            $error_message = "Error: La característica con el nombre '$nombre' ya existe.";
        } else {
            // Insertar la característica en la base de datos
            $query_insertar_caracteristica = "INSERT INTO CATEGORIA (nombre, descripcion) VALUES (?, ?)";
            $stmt_insertar = $conexion->prepare($query_insertar_caracteristica);
            $stmt_insertar->bind_param("ss", $nombre, $descripcion);

            if ($stmt_insertar->execute()) {
                echo "Categoría añadida exitosamente.";
                header("Location: ../../../views/viewAdministrador/mostrarCategorias.php");
                exit; // Asegúrate de salir después de la redirección
            } else {
                echo "Error al añadir la categoría: " . $conexion->error;
            }
            $stmt_insertar->close();
        }

        $stmt_verificar->close();
    } else {
        $error_message = "Por favor, complete todos los campos obligatorios.";
    }
}
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Añadir Categoría</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
    <div class="min-h-screen bg-base-100 text-base-content">
        <div class="container mx-auto p-4">
            <?php include "../../../views/headerUsuario.php"; ?>
            
            <h1 class="text-3xl font-bold mb-4">Añadir Categoría</h1>

            <!-- Mostrar el mensaje de error si existe -->
            <?php if ($error_message): ?>
                <div class="bg-red-500 text-white p-3 rounded mb-4">
                    <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="añadirCategoria.php" class="space-y-4">
                <!-- Nombre de la Categoría -->
                <div>
                    <label for="nombre" class="block text-lg font-medium">Nombre</label>
                    <input type="text" id="nombre" name="nombre" class="input input-bordered w-full" required>
                </div>

                <!-- Descripción de la Categoría -->
                <div>
                    <label for="descripcion" class="block text-lg font-medium">Descripción</label>
                    <textarea id="descripcion" name="descripcion" class="textarea textarea-bordered w-full"></textarea>
                </div>

                <!-- Botón para añadir la categoría -->
                <div>
                    <button type="submit" class="btn btn-success w-full">Añadir Categoría</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
