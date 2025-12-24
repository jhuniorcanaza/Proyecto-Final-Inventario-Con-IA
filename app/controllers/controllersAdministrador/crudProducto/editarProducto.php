<?php
require_once __DIR__ . '../../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../../config/conexion.php';

// Verificar que la conexión se estableció correctamente
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Verificar si se ha recibido el ID del producto
$id_producto = $_GET['id_producto'] ?? null;
if (!$id_producto) {
    die("Error: No se proporcionó el ID del producto.");
}

// Obtener el producto a editar
$query_producto = "SELECT id_producto, nombre, precio, stock, descripcion, imgURL, id_categoria FROM PRODUCTO WHERE id_producto = ?";
$stmt = $conexion->prepare($query_producto);
$stmt->bind_param("i", $id_producto);
$stmt->execute();
$result_producto = $stmt->get_result();

if ($result_producto->num_rows === 0) {
    die("Error: Producto no encontrado.");
}

$producto = $result_producto->fetch_assoc();
$stmt->close();

// Obtener las categorías disponibles
$query_categorias = "SELECT id_categoria, nombre FROM CATEGORIA";
$result_categorias = $conexion->query($query_categorias);
$categorias = $result_categorias->fetch_all(MYSQLI_ASSOC);

// Procesar la actualización del producto
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $precio = $_POST['precio'] ?? '';
    $stock = $_POST['stock'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $imgURL = $_POST['imgURL'] ?? '';
    $id_categoria = $_POST['id_categoria'] ?? '';

    // Validar los datos recibidos
    if (!$nombre || !$precio || !$stock || !$descripcion || !$imgURL || !$id_categoria) {
        $error = "Por favor, completa todos los campos.";
    } else {
        // Actualizar el producto
        $query_update = "UPDATE PRODUCTO SET nombre = ?, precio = ?, stock = ?, descripcion = ?, imgURL = ?, id_categoria = ? WHERE id_producto = ?";
        $stmt_update = $conexion->prepare($query_update);
        $stmt_update->bind_param("sdissii", $nombre, $precio, $stock, $descripcion, $imgURL, $id_categoria, $id_producto);

        if ($stmt_update->execute()) {
            header("Location: ../../../views/viewAdministrador/mostrarProductos.php");
            exit;
        } else {
            $error = "Error al actualizar el producto.";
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
    <title>Editar Producto</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
    <div class="min-h-screen bg-base-100 text-base-content">
        <div class="container mx-auto p-4">
            <?php include "../../../views/headerUsuario.php"; ?>

            <h1 class="text-3xl font-bold mb-4">Editar Producto</h1>
            
            <?php if (isset($error)): ?>
                <p class="text-red-500"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div class="form-control">
                    <label for="nombre" class="label">Nombre del Producto</label>
                    <input type="text" name="nombre" id="nombre" value="<?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full">
                </div>

                <div class="form-control">
                    <label for="precio" class="label">Precio</label>
                    <input type="number" name="precio" id="precio" value="<?php echo htmlspecialchars($producto['precio'], ENT_QUOTES, 'UTF-8'); ?>" step="0.01" class="input input-bordered w-full">
                </div>

                <div class="form-control">
                    <label for="stock" class="label">Stock</label>
                    <input type="number" name="stock" id="stock" value="<?php echo htmlspecialchars($producto['stock'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full">
                </div>

                <div class="form-control">
                    <label for="descripcion" class="label">Descripción</label>
                    <textarea name="descripcion" id="descripcion" class="textarea textarea-bordered w-full"><?php echo htmlspecialchars($producto['descripcion'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="form-control">
                    <label for="imgURL" class="label">URL de la Imagen</label>
                    <input type="text" name="imgURL" id="imgURL" value="<?php echo htmlspecialchars($producto['imgURL'], ENT_QUOTES, 'UTF-8'); ?>" class="input input-bordered w-full">
                </div>

                <div class="form-control">
                    <label for="id_categoria" class="label">Categoría</label>
                    <select name="id_categoria" id="id_categoria" class="select select-bordered w-full">
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo $categoria['id_categoria']; ?>" <?php echo ($producto['id_categoria'] == $categoria['id_categoria']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Actualizar Producto</button>
            </form>
        </div>
    </div>
</body>
</html>
