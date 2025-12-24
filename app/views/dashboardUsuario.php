<?php
require_once __DIR__ . '../../config/checkSessionUsuario.php';

$nivelAcceso = $_SESSION['nivel_acceso'] ?? '';
$nombreUsuario = $_SESSION['nombre_usuario'] ?? 'Usuario';

// Configuración de opciones del menú
$opcionesMenu = [
    'empleado' => [
        ['icon' => 'fas fa-users', 'href' => 'viewEmpleado/mostrarClientes.php', 'label' => 'Clientes', 'color' => 'bg-blue-500/90 dark:bg-blue-600/90'],
        ['icon' => 'fas fa-boxes', 'href' => 'viewEmpleado/mostrarProductos.php', 'label' => 'Productos', 'color' => 'bg-green-500/90 dark:bg-green-600/90'],
    ],
    'administrador' => [
        ['icon' => 'fas fa-users', 'href' => 'viewAdministrador/mostrarClientes.php', 'label' => 'Clientes', 'color' => 'bg-blue-500/90 dark:bg-blue-600/90'],
        ['icon' => 'fas fa-boxes', 'href' => 'viewAdministrador/mostrarProductos.php', 'label' => 'Productos', 'color' => 'bg-green-500/90 dark:bg-green-600/90'],
        ['icon' => 'fas fa-tags', 'href' => 'viewAdministrador/mostrarCategorias.php', 'label' => 'Categorías', 'color' => 'bg-purple-500/90 dark:bg-purple-600/90'],
        ['icon' => 'fas fa-file-invoice', 'href' => 'viewAdministrador/mostrarFacturas.php', 'label' => 'Facturas', 'color' => 'bg-amber-500/90 dark:bg-amber-600/90'],
        ['icon' => 'fas fa-list-ul', 'href' => 'viewAdministrador/mostrarDetalles.php', 'label' => 'Detalles', 'color' => 'bg-red-500/90 dark:bg-red-600/90'],
    ],
    'gerente' => [
        ['icon' => 'fas fa-users', 'href' => 'viewGerente/mostrarClientes.php', 'label' => 'Clientes', 'color' => 'bg-blue-500/90 dark:bg-blue-600/90'],
        ['icon' => 'fas fa-boxes', 'href' => 'viewGerente/mostrarProductos.php', 'label' => 'Productos', 'color' => 'bg-green-500/90 dark:bg-green-600/90'],
        ['icon' => 'fas fa-tags', 'href' => 'viewGerente/mostrarCategorias.php', 'label' => 'Categorías', 'color' => 'bg-purple-500/90 dark:bg-purple-600/90'],
    ],
];

$menuItems = $opcionesMenu[$nivelAcceso] ?? [];
?>
<!DOCTYPE html>
<html lang="es" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel - <?php echo ucfirst($nivelAcceso); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.13/dist/full.min.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        // Detectar preferencia de color del sistema
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        } else {
            document.documentElement.classList.remove('dark')
        }
    </script>
    <style>
        :root {
            --primary-light: #4f46e5;
            --primary-dark: #6366f1;
        }

        body {
            /* Elimina @apply y usa CSS estándar para compatibilidad */
            background-color: #f9fafb;
            color: #18181b;
            min-height: 100vh;
            transition: background 0.3s, color 0.3s;
        }

        .dark body {
            background-color: #18181b;
            color: #f3f4f6;
        }

        .option-card {
            transition: all 0.3s cubic-bezier(.4, 0, .2, 1);
            transform-style: preserve-3d;
            will-change: transform, box-shadow;
            border-radius: 1rem;
            box-shadow: 0 2px 8px 0 rgba(0, 0, 0, 0.07);
            cursor: pointer;
        }

        .option-card:hover {
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.18);
            transform: translateY(-8px) scale(1.03);
            z-index: 2;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.85);
            border-radius: 1rem;
            border: 1px solid rgba(200, 200, 200, 0.2);
            backdrop-filter: blur(6px);
            box-shadow: 0 2px 8px 0 rgba(0, 0, 0, 0.04);
        }

        .dark .glass-effect {
            background: rgba(31, 41, 55, 0.85);
            border: 1px solid rgba(55, 65, 81, 0.2);
        }

        .option-card .icon-bg {
            background: rgba(255, 255, 255, 0.25);
            border-radius: 50%;
            padding: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px 0 rgba(0, 0, 0, 0.07);
        }

        .option-card h2 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .option-card .access-btn {
            background: rgba(255, 255, 255, 0.18);
            border-radius: 9999px;
            padding: 0.5rem 1.25rem;
            font-size: 0.95rem;
            font-weight: 500;
            color: #fff;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
            transition: background 0.2s;
        }

        .option-card:hover .access-btn {
            background: rgba(255, 255, 255, 0.32);
        }

        @media (max-width: 640px) {
            .option-card {
                margin-bottom: 1rem;
            }
        }
    </style>
</head>

<body class="h-full">
    <div class="container mx-auto px-4 py-8 max-w-6xl">
        <!-- Header con toggle de modo oscuro -->
        <div class="glass-effect rounded-xl p-4 mb-8 flex justify-between items-center shadow-sm">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold">Bienvenido, <span class="text-primary"><?php echo htmlspecialchars($nombreUsuario); ?></span></h1>
                <p class="text-gray-500 dark:text-gray-400"><?php echo ucfirst($nivelAcceso); ?> del sistema</p>
            </div>
            <div class="flex items-center gap-4">
                <button id="theme-toggle" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-moon dark:hidden"></i>
                    <i class="fas fa-sun hidden dark:inline"></i>
                </button>
                <a href="../controllers/loginControllers/logout.php" class="btn btn-ghost">
                    <i class="fas fa-sign-out-alt mr-2"></i> Salir
                </a>
            </div>
        </div>

        <!-- Grid de opciones -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($menuItems as $item): ?>
                <a href="<?php echo htmlspecialchars($item['href']); ?>" class="option-card group <?php echo $item['color']; ?>">
                    <div class="h-full rounded-xl overflow-hidden shadow-md flex flex-col items-center justify-between py-8 px-6" style="min-height: 220px;">
                        <div class="icon-bg mb-2">
                            <i class="<?php echo $item['icon']; ?> text-3xl"></i>
                        </div>
                        <h2 class="text-center"><?php echo $item['label']; ?></h2>
                        <span class="access-btn mt-4">
                            Acceder <i class="fas fa-chevron-right ml-2 text-xs"></i>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        // Toggle de modo oscuro/claro
        const themeToggle = document.getElementById('theme-toggle');
        themeToggle.addEventListener('click', () => {
            document.documentElement.classList.toggle('dark');
            localStorage.theme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        });

        // Efecto 3D en tarjetas (más sutil y elegante)
        document.querySelectorAll('.option-card').forEach(card => {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                const angleY = (x - centerX) / 30;
                const angleX = (centerY - y) / 30;
                card.style.transform = `perspective(1000px) rotateX(${angleX}deg) rotateY(${angleY}deg) scale(1.03)`;
            });
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale(1)';
            });
        });
    </script>
</body>

</html>