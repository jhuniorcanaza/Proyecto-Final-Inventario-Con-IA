<?php
require_once __DIR__ . '../../../config/checkSessionUsuario.php';
require_once __DIR__ . '../../../config/conexion.php';

// Inicialización de variables
$buscar = '';
$categoriaSeleccionada = '';

// Consulta para obtener productos con preparación segura
$sqlProductos = "SELECT P.id_producto, P.nombre, P.precio, P.stock, P.descripcion, P.imgURL, C.nombre AS nombre_categoria
                 FROM PRODUCTO P
                 JOIN CATEGORIA C ON P.id_categoria = C.id_categoria";

$params = [];
$types = '';
$whereClauses = [];

if (isset($_GET['buscar']) && !empty($_GET['buscar'])) {
    $buscar = $_GET['buscar'];
    $whereClauses[] = "P.nombre LIKE CONCAT('%', ?, '%')";
    $params[] = $buscar;
    $types .= 's';
}

if (isset($_GET['categoria']) && !empty($_GET['categoria'])) {
    $categoriaSeleccionada = $_GET['categoria'];
    $whereClauses[] = "P.id_categoria = ?";
    $params[] = $categoriaSeleccionada;
    $types .= 'i';
}

if (!empty($whereClauses)) {
    $sqlProductos .= " WHERE " . implode(" AND ", $whereClauses);
}

$sqlProductos .= " ORDER BY P.nombre";

// Preparar y ejecutar consulta de productos
$stmtProductos = $conexion->prepare($sqlProductos);
if ($stmtProductos === false) {
    die("Error en la preparación de la consulta: " . $conexion->error);
}

if (!empty($params)) {
    $stmtProductos->bind_param($types, ...$params);
}
$stmtProductos->execute();
$resultProductos = $stmtProductos->get_result();

// Obtener categorías
$sqlCategorias = "SELECT * FROM CATEGORIA";
$resultCategorias = $conexion->query($sqlCategorias);

$carrito = $_SESSION['carrito'] ?? [];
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
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
        
        .stock-low {
            color: #ef4444;
            font-weight: bold;
        }
        
        /* Estilos para notificaciones toast */
        .toast-notification {
            position: fixed;
            top: 100px;
            right: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInRight 0.4s ease-out, fadeOut 0.4s ease-in 2.6s;
            min-width: 300px;
        }
        
        .toast-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        
        .toast-error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .toast-notification i {
            font-size: 24px;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: translateX(400px);
            }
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
                <p class="text-gray-600 dark:text-gray-300">Explora nuestro catálogo de productos</p>
            </div>

            <form method="GET" action="" class="w-full md:w-auto">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-grow">
                        <input type="text" name="buscar" placeholder="Buscar productos..."
                            value="<?php echo htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="absolute right-2 top-2 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>

                    <select name="categoria" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" onchange="this.form.submit()">
                        <option value="">Todas las categorías</option>
                        <?php while ($categoria = $resultCategorias->fetch_assoc()) { ?>
                            <option value="<?php echo htmlspecialchars($categoria['id_categoria'], ENT_QUOTES, 'UTF-8'); ?>" 
                                <?php echo ($categoria['id_categoria'] == $categoriaSeleccionada) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php } ?>
                    </select>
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
                <?php 
                $resultCategorias->data_seek(0); // Reiniciar el puntero del resultado
                while ($categoria = $resultCategorias->fetch_assoc()) { ?>
                    <a href="mostrarProductos.php?categoria=<?php echo $categoria['id_categoria']; ?>"
                        class="category-chip px-4 py-1 bg-base-200 text-base-content rounded-full text-sm hover:bg-base-300">
                        <?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php } ?>
            </div>
        </div>

        <!-- Listado de productos -->
        <?php if ($resultProductos->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php while ($producto = $resultProductos->fetch_assoc()): ?>
                    <div class="product-card bg-base-200 text-base-content rounded-xl shadow-md overflow-hidden border border-base-300">
                        <!-- Imagen del producto -->
                        <div class="h-48 overflow-hidden">
                            <img src="<?php echo htmlspecialchars($producto['imgURL'] ?? 'https://via.placeholder.com/400x300?text=Producto', ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-full h-full object-cover">
                        </div>

                        <!-- Contenido del producto -->
                        <div class="p-5">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-xl font-bold truncate">
                                    <?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 text-xs font-medium rounded">
                                    <?php echo htmlspecialchars($producto['nombre_categoria'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>

                            <p class="text-gray-600 dark:text-gray-300 text-sm mb-4 line-clamp-2">
                                <?php echo htmlspecialchars($producto['descripcion'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>

                            <div class="mb-4">
                                <span class="text-2xl font-bold">
                                    $<?php echo number_format($producto['precio'], 2); ?>
                                </span>
                            </div>

                            <!-- Formulario para añadir al carrito -->
                            <form class="mt-4 form-agregar-carrito">
                                <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">
                                <div class="flex items-center gap-2">
                                    <label for="cantidad" class="text-sm">Cantidad:</label>
                                    <input type="number" name="cantidad" value="1" min="1" max="<?php echo $producto['stock']; ?>" 
                                        class="w-16 px-2 py-1 border rounded cantidad-input">
                                </div>
                                <button type="submit" 
                                    class="w-full mt-2 flex items-center justify-center px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition"
                                    data-producto-id="<?php echo $producto['id_producto']; ?>"
                                    data-stock="<?php echo $producto['stock']; ?>">
                                    <i class="fas fa-cart-plus mr-2"></i> Añadir al carrito
                                </button>
                            </form>
                            <div class="stock-info mt-2" data-producto-id="<?php echo $producto['id_producto']; ?>">
                                <span class="text-sm <?php echo ($producto['stock'] <= 5) ? 'stock-low' : 'text-green-600'; ?>">
                                    <i class="fas <?php echo ($producto['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle'); ?> mr-1"></i>
                                    <span class="stock-cantidad"><?php echo ($producto['stock'] > 0 ? 'Disponible: ' . $producto['stock'] : 'Agotado'); ?></span>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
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
        
        // Función para mostrar notificaciones toast
        function mostrarToast(mensaje, tipo = 'success') {
            // Eliminar toast anterior si existe
            const toastExistente = document.querySelector('.toast-notification');
            if (toastExistente) {
                toastExistente.remove();
            }
            
            // Crear nuevo toast
            const toast = document.createElement('div');
            toast.className = `toast-notification toast-${tipo}`;
            
            const icono = tipo === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            toast.innerHTML = `
                <i class="fas ${icono}"></i>
                <div>
                    <div style="font-weight: 600; font-size: 15px;">${tipo === 'success' ? '¡Éxito!' : 'Error'}</div>
                    <div style="font-size: 14px; opacity: 0.95;">${mensaje}</div>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            // Eliminar después de 3 segundos
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 3000);
        }

        // AJAX para añadir productos al carrito
        $(document).ready(function() {
            $('.form-agregar-carrito').on('submit', function(e) {
                e.preventDefault();
                
                const form = $(this);
                const button = form.find('button[type="submit"]');
                const productId = form.find('input[name="id_producto"]').val();
                const cantidad = parseInt(form.find('input[name="cantidad"]').val());
                const stockInfo = $(`.stock-info[data-producto-id="${productId}"]`);
                
                // Deshabilitar botón durante la petición
                button.prop('disabled', true);
                button.html('<i class="fas fa-spinner fa-spin mr-2"></i> Añadiendo...');
                
                $.ajax({
                    url: '../../controllers/controllersEmpleado/crudProducto/añadirCarrito.php',
                    type: 'POST',
                    data: {
                        id_producto: productId,
                        cantidad: cantidad
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Mostrar notificación de éxito
                            mostrarToast(response.message, 'success');
                            
                            // Actualizar el contador del carrito en el header
                            if (typeof actualizarContadorCarrito === 'function' && response.totalItems) {
                                actualizarContadorCarrito(response.totalItems);
                            }
                            
                            // Actualizar el stock en la UI
                            const stockSpan = stockInfo.find('.stock-cantidad');
                            const stockParent = stockInfo.find('span');
                            
                            if (response.nuevoStock > 0) {
                                stockSpan.text('Disponible: ' + response.nuevoStock);
                                stockParent.removeClass('stock-low').addClass('text-green-600');
                                stockParent.find('i').removeClass('fa-times-circle').addClass('fa-check-circle');
                                
                                // Actualizar el max del input cantidad
                                form.find('input[name="cantidad"]').attr('max', response.nuevoStock);
                                
                                if (response.nuevoStock <= 5) {
                                    stockParent.removeClass('text-green-600').addClass('stock-low');
                                }
                            } else {
                                stockSpan.text('Agotado');
                                stockParent.removeClass('text-green-600').addClass('stock-low');
                                stockParent.find('i').removeClass('fa-check-circle').addClass('fa-times-circle');
                                button.prop('disabled', true);
                            }
                            
                            // Resetear cantidad a 1
                            form.find('input[name="cantidad"]').val(1);
                        } else {
                            mostrarToast(response.message, 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error:', error);
                        mostrarToast('Ocurrió un error al añadir el producto al carrito', 'error');
                    },
                    complete: function() {
                        // Rehabilitar botón
                        button.prop('disabled', false);
                        button.html('<i class="fas fa-cart-plus mr-2"></i> Añadir al carrito');
                    }
                });
            });
        });
    </script>
</body>
</html>