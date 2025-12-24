<?php
require_once __DIR__ . '../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../config/conexion.php';

// Verificar conexión
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Obtener parámetros de búsqueda
$search = $_GET['search'] ?? '';

// Consulta para categorías
$categorias = [];
$query = "SELECT id_categoria, nombre, descripcion 
          FROM CATEGORIA 
          WHERE nombre LIKE ? OR descripcion LIKE ?";

$stmt = $conexion->prepare($query);
$searchParam = '%' . $search . '%';
$stmt->bind_param("ss", $searchParam, $searchParam);

if ($stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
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
    <title>Gestión de Categorías</title>
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DaisyUI y Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .category-card {
            transition: all 0.3s ease;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body class="bg-base-100 text-base-content">
    <?php include "../headerUsuario.php"; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Header y buscador -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold">Categorías disponibles</h1>
                <p class="text-gray-600 dark:text-gray-300">Administración completa del listado de Categorías</p>
            </div>

            <form method="GET" action="mostrarCategorias.php" class="w-full md:w-auto">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-grow">
                        <input type="text" name="search" placeholder="Buscar categorías..."
                            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="absolute right-2 top-2 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>

                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i> Buscar
                    </button>
                </div>
            </form>
        </div>

        <!-- Botón añadir categoría -->
        <div class="mb-6 flex justify-end">
            <a href="../../controllers/controllersAdministrador/crudCategoria/añadirCategoria.php"
                class="flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-plus mr-2"></i> Añadir Categoría
            </a>
        </div>

        <!-- Listado de categorías -->
        <?php if (!empty($categorias) && is_array($categorias)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($categorias as $categoria): ?>
                    <div class="category-card bg-base-200 text-base-content rounded-xl shadow-md overflow-hidden border border-base-300">
                        <!-- Contenido de la categoría -->
                        <div class="p-5">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-xl font-bold truncate">
                                    <?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                            </div>

                            <p class="text-gray-600 dark:text-gray-300 text-sm mb-4 line-clamp-3">
                                <?php echo htmlspecialchars($categoria['descripcion'] ?? 'Sin descripción', ENT_QUOTES, 'UTF-8'); ?>
                            </p>

                            <!-- Acciones -->
                            <div class="flex justify-between gap-2">
                                <a href="../../controllers/controllersAdministrador/crudCategoria/editarCategoria.php?id_categoria=<?php echo urlencode($categoria['id_categoria']); ?>"
                                    class="flex-1 flex items-center justify-center px-3 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition">
                                    <i class="fas fa-edit mr-2"></i> Editar
                                </a>
                                <form action="../../controllers/controllersAdministrador/crudCategoria/eliminarCategoria.php" method="POST" class="flex-1">
                                    <input type="hidden" name="id_categoria" value="<?php echo urlencode($categoria['id_categoria']); ?>">
                                    <button type="submit"
                                        class="w-full flex items-center justify-center px-3 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition"
                                        onclick="return confirm('¿Estás seguro de eliminar esta categoría?')">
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
                <i class="fas fa-tags text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-medium">No se encontraron categorías</h3>
                <p class="text-gray-500 mt-2">Intenta con otros términos de búsqueda</p>
                <a href="mostrarCategorias.php" class="mt-4 inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Ver todas las categorías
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

    <script>
        // Efecto hover para las tarjetas
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-5px)';
                card.style.boxShadow = '0 10px 20px rgba(0, 0, 0, 0.1)';
            });
            card.addEventListener('mouseleave', () => {
                card.style.transform = '';
                card.style.boxShadow = '';
            });
        });
    </script>
</body>

</html>