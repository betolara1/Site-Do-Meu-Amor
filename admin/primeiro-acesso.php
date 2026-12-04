<?php
declare(strict_types=1);

/**
 * Cria o usuário do painel (só existe um). Liberado apenas:
 *  - no próprio computador (localhost), ou
 *  - com o código de config('admin.codigo_primeiro_acesso'), se configurado.
 * Depois de criado, esta página só redireciona para o login.
 */

require __DIR__ . '/_inicio.php';

if ($auth->existeAdmin()) {
    redirecionar('login.php');
}

$codigoConfigurado = trim((string) config('admin.codigo_primeiro_acesso', ''));
$local = in_array(ip_cliente(), ['127.0.0.1', '::1'], true);
$precisaCodigo = !$local;
$permitido = $local || $codigoConfigurado !== '';

$erro = null;
$usuario = '';

if ($permitido && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if (!csrf_valido()) {
        $erro = 'A página ficou aberta muito tempo. Tente de novo.';
    } elseif ($precisaCodigo && !hash_equals($codigoConfigurado, (string) ($_POST['codigo'] ?? ''))) {
        $erro = 'Código de primeiro acesso incorreto.';
    } elseif (!preg_match('/^[\p{L}0-9._@-]{3,40}$/u', $usuario)) {
        $erro = 'O usuário precisa ter de 3 a 40 letras ou números (sem espaços).';
    } elseif (mb_strlen($senha) < 8) {
        $erro = 'A senha precisa ter pelo menos 8 caracteres.';
    } elseif ($senha !== (string) ($_POST['confirmar'] ?? '')) {
        $erro = 'As duas senhas não estão iguais.';
    } else {
        $auth->criarAdmin($usuario, $senha);
        $auth->entrar($usuario, $senha, ip_cliente());
        flash('Acesso criado! Bem-vinda ao seu painel 🤎');
        redirecionar('./');
    }
}

$tituloPagina = 'Primeiro acesso';
$mostrarMenu = false;
require __DIR__ . '/_topo.php';
?>
<section class="cartao cartao--estreito">
    <h1 class="titulo">Criar seu acesso</h1>

    <?php if (!$permitido): ?>
        <p class="aviso aviso--erro">
            O primeiro acesso só pode ser criado no computador onde o site está instalado
            (http://localhost/...) ou com um código definido em <code>config/config.local.php</code>
            (<code>'admin' => ['codigo_primeiro_acesso' => '...']</code>).
        </p>
    <?php else: ?>
        <p class="subtitulo">Escolha o usuário e a senha que você vai usar para entrar no painel.</p>
        <?php if ($erro): ?><p class="aviso aviso--erro" role="alert"><?= e($erro) ?></p><?php endif; ?>

        <form method="post" class="formulario">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <?php if ($precisaCodigo): ?>
                <label class="campo">
                    <span>Código de primeiro acesso</span>
                    <input type="password" name="codigo" required>
                </label>
            <?php endif; ?>
            <label class="campo">
                <span>Usuário</span>
                <input type="text" name="usuario" value="<?= e($usuario) ?>" autocomplete="username" autocapitalize="none"
                       placeholder="ex.: alice" required>
            </label>
            <label class="campo">
                <span>Senha <small>(mínimo 8 caracteres)</small></span>
                <input type="password" name="senha" autocomplete="new-password" minlength="8" required>
            </label>
            <label class="campo">
                <span>Repita a senha</span>
                <input type="password" name="confirmar" autocomplete="new-password" minlength="8" required>
            </label>
            <button class="botao botao--principal botao--largo" type="submit">Criar acesso</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_fim.php'; ?>
