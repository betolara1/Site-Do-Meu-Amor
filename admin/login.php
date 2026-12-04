<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';

if (!$auth->existeAdmin()) {
    redirecionar('primeiro-acesso.php');
}
if ($auth->logado()) {
    redirecionar('./');
}

$erro = null;
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $bloqueio = $auth->segundosBloqueado(ip_cliente());

    if (!csrf_valido()) {
        $erro = 'A página ficou aberta muito tempo. Tente entrar de novo.';
    } elseif ($bloqueio > 0) {
        $erro = 'Muitas tentativas erradas. Aguarde ' . ceil($bloqueio / 60) . ' minuto(s) e tente de novo.';
    } elseif ($auth->entrar($usuario, (string) ($_POST['senha'] ?? ''), ip_cliente())) {
        redirecionar('./');
    } else {
        $erro = 'Usuário ou senha incorretos.';
    }
}

$tituloPagina = 'Entrar';
$mostrarMenu = false;
require __DIR__ . '/_topo.php';
?>
<section class="cartao cartao--estreito">
    <h1 class="titulo">Oi! Que bom te ver 🤎</h1>
    <p class="subtitulo">Entre para cuidar dos seus produtos.</p>

    <?php if ($erro): ?><p class="aviso aviso--erro" role="alert"><?= e($erro) ?></p><?php endif; ?>

    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label class="campo">
            <span>Usuário</span>
            <input type="text" name="usuario" value="<?= e($usuario) ?>" autocomplete="username" autocapitalize="none" required autofocus>
        </label>
        <label class="campo">
            <span>Senha</span>
            <input type="password" name="senha" autocomplete="current-password" required>
        </label>
        <button class="botao botao--principal botao--largo" type="submit">Entrar</button>
    </form>
</section>
<?php require __DIR__ . '/_fim.php'; ?>
