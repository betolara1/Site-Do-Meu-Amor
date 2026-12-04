<?php
/** Variáveis: $tituloPagina, $mostrarMenu (bool) */
$mostrarMenu = $mostrarMenu ?? true;
$aviso = flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($tituloPagina ?? 'Painel') ?> · <?= e(config('site.nome')) ?></title>
    <link rel="icon" href="../<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="../<?= e(asset('css/admin.css')) ?>">
</head>
<body>
<header class="barra">
    <a class="barra__marca" href="<?= $mostrarMenu ? './' : '../' ?>"><?= e(config('site.nome')) ?> <span>painel</span></a>
    <?php if ($mostrarMenu): ?>
        <nav class="barra__menu">
            <a href="../" target="_blank" rel="noopener">Ver site</a>
            <a href="senha.php">Senha</a>
            <form method="post" action="sair.php">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <button type="submit">Sair</button>
            </form>
        </nav>
    <?php endif; ?>
</header>
<main class="conteudo">
<?php if ($aviso): ?>
    <p class="aviso aviso--<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['mensagem']) ?></p>
<?php endif; ?>
