<?php

use app\models\UsuarioDAO;
use app\core\ControllerHandler;

$id = $_GET['id'] ?? null;
$usuarioDao  = new UsuarioDAO();
(new ControllerHandler())->jsonEcho(  $usuarioDao->findById($id) );
