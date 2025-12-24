<?php
require_once __DIR__ . '../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../config/conexion.php';

// Verificar conexión
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Obtener parámetros de búsqueda
$search = $_GET['search'] ?? '';
$category_id = $_GET['category'] ?? '';

// Consulta para categorías
$query_categorias = "SELECT id_categoria, nombre FROM CATEGORIA";
$result_categorias = $conexion->query($query_categorias);
$categorias = $result_categorias->fetch_all(MYSQLI_ASSOC);

// Consulta para productos
$productos = [];
$query = "SELECT P.id_producto, P.nombre, P.precio, P.stock, P.descripcion, P.imgURL, C.nombre AS nombre_categoria
          FROM PRODUCTO P
          JOIN CATEGORIA C ON P.id_categoria = C.id_categoria
          WHERE (P.nombre LIKE ? OR C.nombre LIKE ?)";

if ($category_id) {
    $query .= " AND P.id_categoria = ?";
}

$stmt = $conexion->prepare($query);
$searchParam = '%' . $search . '%';

if ($category_id) {
    $stmt->bind_param("ssi", $searchParam, $searchParam, $category_id);
} else {
    $stmt->bind_param("ss", $searchParam, $searchParam);
}

if ($stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
    $result->free();
} else {
    echo "Error en la consulta: " . $conexion->error;
}
$stmt->close();
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Productos</title>
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DaisyUI y Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .product-card {
            transition: all 0.3s ease;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .category-chip {
            transition: all 0.2s ease;
        }

        .category-chip:hover {
            background-color: #3b82f6;
            color: white;
        }
    </style>
</head>

<body class="bg-base-100 text-base-content">
    <?php include "../headerUsuario.php"; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header y buscador -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold">Productos disponibles</h1>
                <p class="text-gray-600 dark:text-gray-300">Administración completa del listado de Productos</p>
            </div>

            <form method="GET" action="mostrarProductos.php" class="w-full md:w-auto">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-grow">
                        <input type="text" name="search" placeholder="Buscar productos..."
                            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="absolute right-2 top-2 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>

                    <select name="category" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo $categoria['id_categoria']; ?>" <?php echo ($categoria['id_categoria'] == $category_id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>

        <!-- Filtros rápidos por categoría -->
        <div class="mb-8">
            <h2 class="text-lg font-semibold mb-3">Categorías:</h2>
            <div class="flex flex-wrap gap-2">
                <a href="mostrarProductos.php" class="category-chip px-4 py-1 bg-base-200 text-base-content rounded-full text-sm hover:bg-base-300">
                    Todas
                </a>
                <?php foreach ($categorias as $categoria): ?>
                    <a href="mostrarProductos.php?category=<?php echo $categoria['id_categoria']; ?>"
                        class="category-chip px-4 py-1 bg-base-200 text-base-content rounded-full text-sm hover:bg-base-300">
                        <?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Botón añadir producto -->
        <div class="mb-6 flex justify-end">
            <a href="../../controllers/controllersAdministrador/crudProducto/añadirProducto.php"
                class="flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-plus mr-2"></i> Añadir Producto
            </a>
        </div>

        <!-- Listado de productos -->
        <?php if (!empty($productos) && is_array($productos)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($productos as $producto): ?>
                    <div class="product-card bg-base-200 text-base-content rounded-xl shadow-md overflow-hidden border border-base-300">
                        <!-- Imagen del producto -->
                        <div class="h-48 overflow-hidden">
                            <img src="<?php echo htmlspecialchars($producto['imgURL'] ?? 'https://via.placeholder.com/400x300?text=Producto', ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-full h-full object-cover">
                        </div>

                        <!-- Contenido del producto -->
                        <div class="p-5">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-xl font-bold truncate">
                                    <?php echo htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 text-xs font-medium rounded">
                                    <?php echo htmlspecialchars($producto['nombre_categoria'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>

                            <p class="text-gray-600 dark:text-gray-300 text-sm mb-4 line-clamp-2">
                                <?php echo htmlspecialchars($producto['descripcion'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </p>

                            <div class="flex justify-between items-center mb-4">
                                <span class="text-2xl font-bold">
                                    $<?php echo number_format($producto['precio'] ?? 0, 2); ?>
                                </span>
                                <span class="text-sm <?php echo ($producto['stock'] > 0 ? 'text-green-600' : 'text-red-600'); ?>">
                                    <i class="fas <?php echo ($producto['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle'); ?> mr-1"></i>
                                    <?php echo ($producto['stock'] > 0 ? 'Disponible' : 'Agotado'); ?>
                                </span>
                            </div>

                            <!-- Acciones -->
                            <div class="flex justify-between gap-2">
                                <a href="../../controllers/controllersAdministrador/crudProducto/editarProducto.php?id_producto=<?php echo urlencode($producto['id_producto']); ?>"
                                    class="flex-1 flex items-center justify-center px-3 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition">
                                    <i class="fas fa-edit mr-2"></i> Editar
                                </a>
                                <form action="../../controllers/controllersAdministrador/crudProducto/eliminarProducto.php" method="POST" class="flex-1">
                                    <input type="hidden" name="id_producto" value="<?php echo urlencode($producto['id_producto']); ?>">
                                    <button type="submit"
                                        class="w-full flex items-center justify-center px-3 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition"
                                        onclick="return confirm('¿Estás seguro de eliminar este producto?')">
                                        <i class="fas fa-trash-alt mr-2"></i> Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-box-open text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-medium">No se encontraron productos</h3>
                <p class="text-gray-500 mt-2">Intenta con otros términos de búsqueda</p>
                <a href="mostrarProductos.php" class="mt-4 inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Ver todos los productos
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-base-200 text-base-content py-8 mt-12">
        <div class="container mx-auto px-4">
            <div class="text-center">
                <p>© 2023 Tienda Online. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <?php /* El chatbot ahora se incluye globalmente en headerUsuario.php */ ?>

    <script>
        // Efecto hover para las tarjetas
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.querySelector('img').style.transform = 'scale(1.05)';
            });
            card.addEventListener('mouseleave', () => {
                card.querySelector('img').style.transform = 'scale(1)';
            });
        });
    </script>
</body>

</html>