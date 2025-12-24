<?php
require_once __DIR__ . '../../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../../config/conexion.php';

// Obtener las categorías para el dropdown
$query_categorias = "SELECT id_categoria, nombre FROM CATEGORIA";
$result_categorias = $conexion->query($query_categorias);
$categorias = $result_categorias->fetch_all(MYSQLI_ASSOC);

$error_message = ''; // Variable para almacenar el mensaje de error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar y capturar los datos del formulario
    $nombre = $_POST['nombre'] ?? '';
    $precio = $_POST['precio'] ?? '';
    $stock = $_POST['stock'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $imgURL = $_POST['imgURL'] ?? '';
    $id_categoria = $_POST['id_categoria'] ?? '';

    if ($nombre && $precio && $stock && $descripcion && $imgURL && $id_categoria) {
        // Verificar si el producto ya existe
        $query_verificar_producto = "SELECT id_producto FROM PRODUCTO WHERE nombre = ?";
        $stmt_verificar = $conexion->prepare($query_verificar_producto);
        $stmt_verificar->bind_param("s", $nombre);
        $stmt_verificar->execute();
        $stmt_verificar->store_result();

        if ($stmt_verificar->num_rows > 0) {
            // El producto ya existe
            $error_message = "Error: El producto con el nombre '$nombre' ya existe.";
        } else {
            // Insertar el producto en la base de datos
            $query_insertar_producto = "INSERT INTO PRODUCTO (nombre, precio, stock, descripcion, imgURL, id_categoria) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insertar = $conexion->prepare($query_insertar_producto);
            $stmt_insertar->bind_param("sdisss", $nombre, $precio, $stock, $descripcion, $imgURL, $id_categoria);

            if ($stmt_insertar->execute()) {
                echo "Producto añadido exitosamente.";
                header("Location: ../../../views/viewAdministrador/mostrarProductos.php");
                exit; // Asegúrate de salir después de la redirección
            } else {
                echo "Error al añadir el producto: " . $conexion->error;
            }
            $stmt_insertar->close();
        }

        $stmt_verificar->close();
    } else {
        $error_message = "Por favor, complete todos los campos.";
    }
}
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Añadir Producto</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
    <div class="min-h-screen bg-base-100 text-base-content">
        <div class="container mx-auto p-4">
            <?php include "../../../views/headerUsuario.php"; ?>
            
            <h1 class="text-3xl font-bold mb-4">Añadir Producto</h1>

            <!-- Mostrar el mensaje de error si existe -->
            <?php if ($error_message): ?>
                <div class="bg-red-500 text-white p-3 rounded mb-4">
                    <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="añadirProducto.php" class="space-y-4">
                <!-- Nombre del Producto -->
                <div>
                    <label for="nombre" class="block text-lg font-medium">Nombre del Producto</label>
                    <input type="text" id="nombre" name="nombre" class="input input-bordered w-full" required>
                </div>

                <!-- Precio del Producto -->
                <div>
                    <label for="precio" class="block text-lg font-medium">Precio</label>
                    <input type="number" step="0.01" id="precio" name="precio" class="input input-bordered w-full" required>
                </div>

                <!-- Stock del Producto -->
                <div>
                    <label for="stock" class="block text-lg font-medium">Stock</label>
                    <input type="number" id="stock" name="stock" class="input input-bordered w-full" required>
                </div>

                <!-- Descripción del Producto -->
                <div>
                    <label for="descripcion" class="block text-lg font-medium">Descripción</label>
                    <textarea id="descripcion" name="descripcion" class="textarea textarea-bordered w-full" required></textarea>
                </div>

                <!-- URL de la Imagen -->
                <div>
                    <label for="imgURL" class="block text-lg font-medium">URL de la Imagen</label>
                    <input type="url" id="imgURL" name="imgURL" class="input input-bordered w-full" required>
                </div>

                <!-- Categoría del Producto -->
                <div>
                    <label for="id_categoria" class="block text-lg font-medium">Categoría</label>
                    <select name="id_categoria" id="id_categoria" class="select select-bordered w-full" required>
                        <option value="">Selecciona una categoría</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo $categoria['id_categoria']; ?>">
                                <?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Botón para añadir el producto -->
                <div>
                    <button type="submit" class="btn btn-success w-full">Añadir Producto</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
