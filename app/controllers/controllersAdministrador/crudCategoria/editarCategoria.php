<?php
require_once __DIR__ . '../../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../../config/conexion.php';

// Verificar que la conexión se estableció correctamente
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Verificar si se ha recibido el ID de la categoría
$id_categoria = $_GET['id_categoria'] ?? null;
if (!$id_categoria) {
    die("Error: No se proporcionó el ID de la categoría.");
}

// Obtener la categoría a editar
$query_categoria = "SELECT id_categoria, nombre, descripcion FROM CATEGORIA WHERE id_categoria = ?";
$stmt = $conexion->prepare($query_categoria);
$stmt->bind_param("i", $id_categoria);
$stmt->execute();
$result_categoria = $stmt->get_result();

if ($result_categoria->num_rows === 0) {
    die("Error: Categoría no encontrada.");
}

$categoria = $result_categoria->fetch_assoc();
$stmt->close();

// Procesar la actualización de la categoría
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';

    // Validar los datos recibidos
    if (!$nombre) {
        $error = "Por favor, completa todos los campos obligatorios.";
    } else {
        // Actualizar la categoría
        $query_update = "UPDATE CATEGORIA SET nombre = ?, descripcion = ? WHERE id_categoria = ?";
        $stmt_update = $conexion->prepare($query_update);
        $stmt_update->bind_param("ssi", $nombre, $descripcion, $id_categoria);

        if ($stmt_update->execute()) {
            header("Location: ../../../views/viewAdministrador/mostrarCategorias.php");
            exit;
        } else {
            $error = "Error al actualizar la categoría.";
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
    <title>Editar Categoría</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
    <div class="min-h-screen bg-base-100 text-base-content">
        <div class="container mx-auto p-4">
            <?php include "../../../views/headerUsuario.php"; ?>

            <h1 class="text-3xl font-bold mb-4">Editar Categoría</h1>

            <?php if (isset($error)): ?>
                <p class="text-red-500"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div class="form-control">
                    <label for="nombre" class="label">Nombre</label>
                    <input type="text" name="nombre" id="nombre" value="<?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full" required>
                </div>

                <div class="form-control">
                    <label for="descripcion" class="label">Descripción</label>
                    <textarea name="descripcion" id="descripcion" class="textarea textarea-bordered w-full"><?php echo htmlspecialchars($categoria['descripcion'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Actualizar Categoría</button>
            </form>
        </div>
    </div>
</body>
</html>
