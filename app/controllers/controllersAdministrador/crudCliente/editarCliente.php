<?php
require_once __DIR__ . '../../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../../config/conexion.php';

// Verificar que la conexión se estableció correctamente
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Verificar si se ha recibido el ID del cliente
$id_cliente = $_GET['id_cliente'] ?? null;
if (!$id_cliente) {
    die("Error: No se proporcionó el ID del cliente.");
}

// Obtener el cliente a editar
$query_cliente = "SELECT id_cliente, nombre, apellido, direccion, fecha_nacimiento, telefono, email FROM CLIENTE WHERE id_cliente = ?";
$stmt = $conexion->prepare($query_cliente);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$result_cliente = $stmt->get_result();

if ($result_cliente->num_rows === 0) {
    die("Error: Cliente no encontrado.");
}

$cliente = $result_cliente->fetch_assoc();
$stmt->close();

// Procesar la actualización del cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $email = $_POST['email'] ?? '';

    // Validar los datos recibidos
    if (!$nombre || !$apellido || !$fecha_nacimiento || !$telefono || !$email) {
        $error = "Por favor, completa todos los campos obligatorios.";
    } else {
        // Actualizar el cliente
        $query_update = "UPDATE CLIENTE SET nombre = ?, apellido = ?, direccion = ?, fecha_nacimiento = ?, telefono = ?, email = ? WHERE id_cliente = ?";
        $stmt_update = $conexion->prepare($query_update);
        $stmt_update->bind_param("ssssssi", $nombre, $apellido, $direccion, $fecha_nacimiento, $telefono, $email, $id_cliente);

        if ($stmt_update->execute()) {
            header("Location: ../../../views/viewAdministrador/mostrarClientes.php");
            exit;
        } else {
            $error = "Error al actualizar el cliente.";
        }

        $stmt_update->close();
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cliente</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
    <div class="min-h-screen bg-base-100 text-base-content">
        <div class="container mx-auto p-4">
            <?php include "../../../views/headerUsuario.php"; ?>

            <h1 class="text-3xl font-bold mb-4">Editar Cliente</h1>

            <?php if (isset($error)): ?>
                <p class="text-red-500"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div class="form-control">
                    <label for="nombre" class="label">Nombre</label>
                    <input type="text" name="nombre" id="nombre" value="<?php echo htmlspecialchars($cliente['nombre'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full" required>
                </div>

                <div class="form-control">
                    <label for="apellido" class="label">Apellido</label>
                    <input type="text" name="apellido" id="apellido" value="<?php echo htmlspecialchars($cliente['apellido'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full" required>
                </div>

                <div class="form-control">
                    <label for="direccion" class="label">Dirección</label>
                    <textarea name="direccion" id="direccion" class="textarea textarea-bordered w-full"><?php echo htmlspecialchars($cliente['direccion'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="form-control">
                    <label for="fecha_nacimiento" class="label">Fecha de Nacimiento</label>
                    <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" value="<?php echo htmlspecialchars($cliente['fecha_nacimiento'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full" required>
                </div>

                <div class="form-control">
                    <label for="telefono" class="label">Teléfono</label>
                    <input type="text" name="telefono" id="telefono" value="<?php echo htmlspecialchars($cliente['telefono'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full" required>
                </div>

                <div class="form-control">
                    <label for="email" class="label">Correo Electrónico</label>
                    <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($cliente['email'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full" required>
                </div>

                <button type="submit" class="btn btn-primary">Actualizar Cliente</button>
            </form>
        </div>
    </div>
</body>
</html>
