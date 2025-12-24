<?php
require_once __DIR__ . '../../../models/loginModels/loginModelUsuario.php';

class LoginController
{
    private $model;

    public function __construct()
    {
        $this->model = new LoginModel();
    }

    public function login($correo, $password)
    {
        return $this->model->login($correo, $password);
    }
}
?>
