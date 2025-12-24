<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar que el usuario haya iniciado sesión
if (!isset($_SESSION['correo'])) {
    header("Location: ../../views/loginViews/loginEmpleado.php");
    exit();
}

// Verificar que la información del usuario esté presente en la sesión
if (!isset($_SESSION['id_usuario'])) {
    echo "Error: No se ha encontrado la información del usuario en la sesión.";
    exit();
}
?>
