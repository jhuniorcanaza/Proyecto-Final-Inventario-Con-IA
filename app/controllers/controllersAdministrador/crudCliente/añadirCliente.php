<?php
require_once __DIR__ . '../../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../../config/conexion.php';

$error_message = ''; // Variable para almacenar el mensaje de error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar y capturar los datos del formulario
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $email = $_POST['email'] ?? '';

    if ($nombre && $apellido && $email) {
        // Verificar si el cliente ya existe
        $query_verificar_cliente = "SELECT id_cliente FROM CLIENTE WHERE email = ?";
        $stmt_verificar = $conexion->prepare($query_verificar_cliente);
        $stmt_verificar->bind_param("s", $email);
        $stmt_verificar->execute();
        $stmt_verificar->store_result();

        if ($stmt_verificar->num_rows > 0) {
            // El cliente ya existe
            $error_message = "Error: El cliente con el email '$email' ya existe.";
        } else {
            // Insertar el cliente en la base de datos
            $query_insertar_cliente = "INSERT INTO CLIENTE (nombre, apellido, direccion, fecha_nacimiento, telefono, email) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insertar = $conexion->prepare($query_insertar_cliente);
            $stmt_insertar->bind_param("ssssss", $nombre, $apellido, $direccion, $fecha_nacimiento, $telefono, $email);

            if ($stmt_insertar->execute()) {
                echo "Cliente añadido exitosamente.";
                header("Location: ../../../views/viewAdministrador/mostrarClientes.php");
                exit; // Asegúrate de salir después de la redirección
            } else {
                echo "Error al añadir el cliente: " . $conexion->error;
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
    <title>Añadir Cliente</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
    <div class="min-h-screen bg-base-100 text-base-content">
        <div class="container mx-auto p-4">
            <?php include "../../../views/headerUsuario.php"; ?>
            
            <h1 class="text-3xl font-bold mb-4">Añadir Cliente</h1>

            <!-- Mostrar el mensaje de error si existe -->
            <?php if ($error_message): ?>
                <div class="bg-red-500 text-white p-3 rounded mb-4">
                    <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="añadirCliente.php" class="space-y-4">
                <!-- Nombre del Cliente -->
                <div>
                    <label for="nombre" class="block text-lg font-medium">Nombre</label>
                    <input type="text" id="nombre" name="nombre" class="input input-bordered w-full" required>
                </div>

                <!-- Apellido del Cliente -->
                <div>
                    <label for="apellido" class="block text-lg font-medium">Apellido</label>
                    <input type="text" id="apellido" name="apellido" class="input input-bordered w-full" required>
                </div>

                <!-- Dirección del Cliente -->
                <div>
                    <label for="direccion" class="block text-lg font-medium">Dirección</label>
                    <input type="text" id="direccion" name="direccion" class="input input-bordered w-full">
                </div>

                <!-- Fecha de Nacimiento -->
                <div>
                    <label for="fecha_nacimiento" class="block text-lg font-medium">Fecha de Nacimiento</label>
                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="input input-bordered w-full">
                </div>

                <!-- Teléfono -->
                <div>
                    <label for="telefono" class="block text-lg font-medium">Teléfono</label>
                    <input type="text" id="telefono" name="telefono" class="input input-bordered w-full">
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-lg font-medium">Email</label>
                    <input type="email" id="email" name="email" class="input input-bordered w-full" required>
                </div>

                <!-- Botón para añadir el cliente -->
                <div>
                    <button type="submit" class="btn btn-success w-full">Añadir Cliente</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
