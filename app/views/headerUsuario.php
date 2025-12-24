<?php
require_once __DIR__ . '../../config/checkSessionUsuario.php';

// Comprobar el nivel de acceso del usuario
$nivelAcceso = $_SESSION['nivel_acceso'] ?? '';

// Opciones según el nivel de acceso
$opcionesMenu = [
    'empleado' => [
        ['href' => 'http://localhost/inventariopf/app/views/viewEmpleado/mostrarClientes.php', 'label' => 'Clientes'],
        ['href' => 'http://localhost/inventariopf/app/views/viewEmpleado/mostrarProductos.php', 'label' => 'Productos'],
    ],
    'administrador' => [
        ['href' => 'http://localhost/inventariopf/app/views/viewAdministrador/mostrarClientes.php', 'label' => 'Clientes'],
        ['href' => 'http://localhost/inventariopf/app/views/viewAdministrador/mostrarProductos.php', 'label' => 'Productos'],
        ['href' => 'http://localhost/inventariopf/app/views/viewAdministrador/mostrarCategorias.php', 'label' => 'Categorias'],
        ['href' => 'http://localhost/inventariopf/app/views/viewAdministrador/mostrarFacturas.php', 'label' => 'Facturas'],
        ['href' => 'http://localhost/inventariopf/app/views/viewAdministrador/mostrarDetalles.php', 'label' => 'Detalles'],
    ],
    'gerente' => [
        ['href' => 'http://localhost/inventariopf/app/views/viewGerente/mostrarClientes.php', 'label' => 'Clientes'],
        ['href' => 'http://localhost/inventariopf/app/views/viewGerente/mostrarProductos.php', 'label' => 'Productos'],
        ['href' => 'http://localhost/inventariopf/app/views/viewGerente/mostrarCategorias.php', 'label' => 'Categorias'],
    ],
];

// Verificar si 'carrito' está definido en $_SESSION
$cantidadProductosCarrito = isset($_SESSION['carrito']) ? count($_SESSION['carrito']) : 0;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <!-- Script para aplicar el tema antes de cargar el CSS y evitar parpadeo blanco -->
    <script>
        (function() {
            try {
                var savedTheme = localStorage.getItem('theme');
                var theme = savedTheme || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
                if (theme === 'dark') {
                    document.body.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 1rem;
            box-shadow: 0 4px 24px 0 rgba(0, 0, 0, 0.09);
            padding: 0.5rem 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .dark .navbar {
            background: rgba(31, 41, 55, 0.95);
        }

        .navbar .text-xl {
            letter-spacing: 1px;
        }

        .navbar .btn,
        .navbar .btn-ghost {
            border-radius: 9999px;
            transition: background 0.2s, color 0.2s;
        }

        .navbar .btn-ghost:hover,
        .navbar .btn:hover {
            background: rgba(59, 130, 246, 0.08);
            color: #2563eb;
        }

        .menu-horizontal>li>a {
            font-weight: 500;
            padding: 0.5rem 1.25rem;
            border-radius: 9999px;
            transition: background 0.2s, color 0.2s;
        }

        .menu-horizontal>li>a:hover {
            background: #2563eb;
            color: #fff;
        }

        .badge-primary {
            background: linear-gradient(90deg, #2563eb 60%, #6366f1 100%);
            color: #fff;
            font-weight: 600;
            border-radius: 9999px;
            padding: 0.25em 0.7em;
            font-size: 0.85em;
        }

        .dark .menu-horizontal>li>a:hover {
            background: #6366f1;
            color: #fff;
        }

        .dark .badge-primary {
            background: linear-gradient(90deg, #6366f1 60%, #2563eb 100%);
        }

        .btn-ghost {
            background: transparent;
        }

        /* Animación para el contador del carrito */
        #cart-count, #cart-count-mobile {
            transition: transform 0.3s ease;
        }

        .scale-125 {
            transform: scale(1.25);
        }

        @media (max-width: 1024px) {
            .navbar {
                padding: 0.5rem 0.5rem;
            }
        }
    </style>
</head>

<body class="bg-gray-100 dark:bg-gray-900 transition-colors duration-300">
    <div class="navbar bg-base-200 rounded-box shadow-lg mb-4">
        <div class="flex-1">
            <a class="text-xl font-bold tracking-wide">Proyecto Final - INDIVIDUAL</a>
        </div>

        <!-- Botón para retroceder -->
        <div class="flex-none">
            <button class="btn btn-ghost" onclick="window.history.back()" title="Retroceder">
                <i class="fas fa-arrow-left"></i>
            </button>
        </div>

        <!-- Botón hamburguesa para pantallas pequeñas -->
        <div class="flex-none lg:hidden">
            <button class="btn btn-square btn-ghost" onclick="toggleMenu()" title="Menú">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <!-- Menú completo para pantallas grandes -->
        <div id="menuContent" class="hidden lg:flex flex-none items-center">
            <ul class="menu menu-horizontal px-1">
                <?php
                // Renderizar opciones del menú según el nivel de acceso
                if (isset($opcionesMenu[$nivelAcceso])) {
                    foreach ($opcionesMenu[$nivelAcceso] as $opcion) {
                        echo "<li><a href='{$opcion['href']}'>{$opcion['label']}</a></li>";
                    }
                }
                ?>
            </ul>

            <!-- Ícono de carrito de compras con contador (solo visible para empleados) -->
            <?php if ($nivelAcceso === 'empleado'): ?>
                <a href="http://localhost/INVENTARIOPF/app/views/viewEmpleado/mostrarCarrito.php" class="btn btn-ghost relative" title="Carrito">
                    <i class="fas fa-shopping-cart"></i>
                    <span id="cart-count" class="badge badge-sm badge-primary absolute -top-2 -right-2"><?php echo $cantidadProductosCarrito; ?></span>
                </a>
            <?php endif; ?>

            <button class="btn btn-ghost" onclick="toggleTheme()" title="Cambiar tema">
                <i class="fas fa-adjust"></i>
            </button>
            <a class="btn btn-ghost" href="http://localhost/inventariopf/app/controllers/loginControllers/logout.php" title="Cerrar sesión">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>

    <!-- Menú desplegable para pantallas pequeñas -->
    <div id="mobileMenu" class="lg:hidden hidden">
        <ul class="menu p-4 bg-base-100 rounded-box">
            <?php
            if (isset($opcionesMenu[$nivelAcceso])) {
                foreach ($opcionesMenu[$nivelAcceso] as $opcion) {
                    echo "<li><a href='{$opcion['href']}'>{$opcion['label']}</a></li>";
                }
            }
            ?>
            <?php if ($nivelAcceso === 'empleado'): ?>
                <li>
                    <a href="http://localhost/inventariopf/app/views/viewEmpleado/mostrarCarrito.php">
                        <i class="fas fa-shopping-cart"></i>
                        Carrito <span id="cart-count-mobile" class="badge badge-sm badge-primary"><?php echo $cantidadProductosCarrito; ?></span>
                    </a>
                </li>
            <?php endif; ?>
            <li>
                <button class="btn btn-ghost" onclick="toggleTheme()">
                    <i class="fas fa-adjust"></i> Cambiar tema
                </button>
            </li>
            <li>
                <a class="btn btn-ghost" href="http://localhost/inventariopf/app/controllers/loginControllers/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Cerrar sesión
                </a>
            </li>
        </ul>
    </div>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Función para cambiar el tema
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            document.body.classList.toggle('dark', newTheme === 'dark');
        }

        // Aplicar el tema guardado o el preferido del sistema
        document.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme');
            const theme = savedTheme || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
            document.body.classList.toggle('dark', theme === 'dark');
        });

        // Función para desplegar el menú en dispositivos móviles
        function toggleMenu() {
            const mobileMenu = document.getElementById('mobileMenu');
            mobileMenu.classList.toggle('hidden');
        }

        // Función global para actualizar el contador del carrito
        function actualizarContadorCarrito(cantidad) {
            const cartCount = document.getElementById('cart-count');
            const cartCountMobile = document.getElementById('cart-count-mobile');
            
            if (cartCount) {
                cartCount.textContent = cantidad;
                // Animación de actualización
                cartCount.classList.add('scale-125');
                setTimeout(() => {
                    cartCount.classList.remove('scale-125');
                }, 300);
            }
            
            if (cartCountMobile) {
                cartCountMobile.textContent = cantidad;
            }
        }
    </script>

    <?php
    // Incluir el chatbot globalmente para que esté presente en todas las vistas
    // Se incluye aquí para que persista entre navegación mientras se renderiza el header
    include __DIR__ . '/components/chatbot.php';
    ?>

</body>

</html>