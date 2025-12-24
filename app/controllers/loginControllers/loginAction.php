<?php
require_once __DIR__ . '/loginController.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = filter_input(INPUT_POST, 'usuario', FILTER_SANITIZE_EMAIL);
    $password = filter_input(INPUT_POST, 'password', FILTER_SANITIZE_STRING);

    if ($correo && $password) {
        $controller = new LoginController();
        $user = $controller->login($correo, $password);

        if ($user) {
            session_start();
            $_SESSION['correo'] = $user['correo'];
            $_SESSION['nivel_acceso'] = $user['nivel_acceso'];
            $_SESSION['id_usuario'] = $user['id_usuario'];

            header("Location: ../../views/dashboardUsuario.php");
            exit();
        } else {
            header("Location: ../../views/loginViews/loginUsuario.php?error=1");
            exit();
        }
    } else {
        header("Location: ../../views/loginViews/loginUsuario.php?error=1");
        exit();
    }
}
