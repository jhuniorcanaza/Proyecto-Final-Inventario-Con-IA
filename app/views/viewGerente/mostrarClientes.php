<?php
require_once __DIR__ . '../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../config/conexion.php';

// Verificar conexión
if (!isset($conexion)) {
    die("Error: No se pudo establecer la conexión con la base de datos.");
}

// Obtener parámetro de búsqueda
$search = $_GET['search'] ?? '';

// Consulta para clientes
$clientes = [];
$query = "SELECT id_cliente, nombre, apellido, direccion, fecha_nacimiento, telefono, email
          FROM CLIENTE
          WHERE nombre LIKE ? OR apellido LIKE ? OR email LIKE ?";

$stmt = $conexion->prepare($query);
$searchParam = '%' . $search . '%';
$stmt->bind_param("sss", $searchParam, $searchParam, $searchParam);

if ($stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $clientes[] = $row;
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
    <title>Gestión de Clientes</title>
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DaisyUI y Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .cliente-card {
            transition: all 0.3s ease;
        }
        .cliente-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .info-label {
            font-weight: 500;
            color: #4b5563;
        }
        .dark .info-label {
            color: #d1d5db;
        }
    </style>
</head>
<body class="bg-base-100 text-base-content">
    <?php include "../headerUsuario.php"; ?>
    
    <div class="container mx-auto px-4 py-8">
        <!-- Header y buscador -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold">Gestión de Clientes</h1>
                <p class="text-gray-600 dark:text-gray-300">Administración completa del listado de clientes</p>
            </div>
            
            <form method="GET" action="mostrarClientes.php" class="w-full md:w-auto">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-grow">
                        <input type="text" name="search" placeholder="Buscar clientes..." 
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
        
        <!-- Botón añadir cliente -->
        <div class="mb-6 flex justify-end">
            <a href="../../controllers/controllersGerente/crudCliente/añadirCliente.php" 
               class="flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-plus mr-2"></i> Añadir Cliente
            </a>
        </div>
        
        <!-- Listado de clientes -->
        <?php if (!empty($clientes) && is_array($clientes)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($clientes as $cliente): ?>
                    <div class="cliente-card bg-base-200 rounded-xl shadow-md overflow-hidden border border-base-300">
                        <!-- Encabezado con nombre -->
                        <div class="bg-base-300 px-5 py-3">
                            <h2 class="text-xl font-bold truncate">
                                <?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido'], ENT_QUOTES, 'UTF-8'); ?>
                            </h2>
                        </div>
                        
                        <!-- Información del cliente -->
                        <div class="p-5">
                            <div class="space-y-3">
                                <div>
                                    <span class="info-label">Email:</span>
                                    <p class="font-medium"><?php echo htmlspecialchars($cliente['email'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                
                                <div>
                                    <span class="info-label">Teléfono:</span>
                                    <p><?php echo htmlspecialchars($cliente['telefono'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                
                                <div>
                                    <span class="info-label">Dirección:</span>
                                    <p><?php echo htmlspecialchars($cliente['direccion'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                
                                <div>
                                    <span class="info-label">Fecha Nacimiento:</span>
                                    <p><?php echo htmlspecialchars($cliente['fecha_nacimiento'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                            </div>
                            
                            <!-- Acciones -->
                            <div class="flex justify-between gap-2 mt-4">
                                <a href="../../controllers/controllersGerente/crudCliente/editarCliente.php?id_cliente=<?php echo urlencode($cliente['id_cliente']); ?>" 
                                   class="flex-1 flex items-center justify-center px-3 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition">
                                    <i class="fas fa-edit mr-2"></i> Editar
                                </a>
                                <form action="../../controllers/controllersGerente/crudCliente/eliminarCliente.php" method="POST" class="flex-1">
                                    <input type="hidden" name="id_cliente" value="<?php echo urlencode($cliente['id_cliente']); ?>">
                                    <button type="submit" 
                                            class="w-full flex items-center justify-center px-3 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition"
                                            onclick="return confirm('¿Estás seguro de eliminar este cliente?')">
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
                <i class="fas fa-users-slash text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-medium">No se encontraron clientes</h3>
                <p class="text-gray-500 mt-2">Intenta con otros términos de búsqueda</p>
                <a href="mostrarClientes.php" class="mt-4 inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Ver todos los clientes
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
        document.querySelectorAll('.cliente-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-5px)';
                card.style.boxShadow = '0 10px 20px rgba(0,0,0,0.1)';
            });
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0)';
                card.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
            });
        });
    </script>
</body>
</html>