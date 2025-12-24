<?php
require_once __DIR__ . '/../../config/conexion.php';

class LoginModel
{
    private $conn;

    public function __construct()
    {
        global $conexion;
        $this->conn = $conexion;
    }

    public function login($correo, $password)
    {
        $sql = "SELECT id_usuario, correo, nivel_acceso FROM USUARIOS WHERE correo = ? AND contrasena = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $correo, $password);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        return $user;
    }
}
?>
