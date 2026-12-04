<?php
declare(strict_types=1);

/** Carregado no começo de toda página do painel. */

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Admin\Autenticacao;

iniciar_sessao();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$auth = new Autenticacao();

/** Manda para o login (ou para o primeiro acesso) quem não estiver logado. */
function exigir_login(Autenticacao $auth): void
{
    if (!$auth->existeAdmin()) {
        redirecionar('primeiro-acesso.php');
    }
    if (!$auth->logado()) {
        redirecionar('login.php');
    }
}

/** Caminho de imagem do site visto de dentro de /admin. */
function img_admin(string $caminho): string
{
    return '../' . ltrim($caminho, '/');
}
