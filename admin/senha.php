<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';
exigir_login($auth);

$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nova = (string) ($_POST['nova'] ?? '');
    if (!csrf_valido()) {
        $erro = 'A página ficou aberta muito tempo. Tente de novo.';
    } elseif (mb_strlen($nova) < 8) {
        $erro = 'A nova senha precisa ter pelo menos 8 caracteres.';
    } elseif ($nova !== (string) ($_POST['confirmar'] ?? '')) {
        $erro = 'As duas senhas novas não estão iguais.';
    } elseif (!$auth->alterarSenha((string) ($_POST['atual'] ?? ''), $nova)) {
        $erro = 'A senha atual está incorreta.';
    } else {
        flash('Senha alterada!');
        redirecionar('./');
    }
}

$tituloPagina = 'Alterar senha';
require __DIR__ . '/_topo.php';
?>
<a class="voltar" href="./">← Voltar para os produtos</a>
<section class="cartao cartao--estreito">
    <h1 class="titulo">Alterar senha</h1>
    <p class="subtitulo">Usuário: <strong><?= e($auth->usuario()) ?></strong></p>
    <?php if ($erro): ?><p class="aviso aviso--erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
    <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label class="campo"><span>Senha atual</span>
            <input type="password" name="atual" autocomplete="current-password" required></label>
        <label class="campo"><span>Nova senha <small>(mínimo 8 caracteres)</small></span>
            <input type="password" name="nova" autocomplete="new-password" minlength="8" required></label>
        <label class="campo"><span>Repita a nova senha</span>
            <input type="password" name="confirmar" autocomplete="new-password" minlength="8" required></label>
        <button class="botao botao--principal botao--largo" type="submit">Salvar nova senha</button>
    </form>
</section>
<?php require __DIR__ . '/_fim.php'; ?>
