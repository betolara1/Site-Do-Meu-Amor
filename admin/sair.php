<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $auth->sair();
}
redirecionar('login.php');
