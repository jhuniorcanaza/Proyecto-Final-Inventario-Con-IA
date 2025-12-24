<?php
// Inicia la sesión si no está ya iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Destruir todas las variables de sesión
$_SESSION = [];

// Destruir la cookie de la sesión si está habilitada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destruir la sesión
session_destroy();

// Enviar una pequeña página que limpia el almacenamiento del chatbot y redirige
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cerrando sesión...</title>
    <script>
        try {
            // Limpiar estado del chatbot en el navegador
            localStorage.removeItem('chatbotHistory');
            localStorage.removeItem('chatbotOpen');
        } catch (e) {}
        // Redirigir al login
        window.location.href = 'http://localhost/inventariopf/app/views/loginViews/loginUsuario.php';
    </script>
</head>
<body>
    Cerrando sesión...
</body>
</html>
<?php
exit();
