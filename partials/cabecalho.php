<?php
/**
 * Início do HTML (head). Variáveis opcionais antes do require:
 *   $titulo, $descricao, $classePagina
 */
$titulo       = $titulo ?? config('site.nome');
$descricao    = $descricao ?? config('site.descricao_seo');
$classePagina = $classePagina ?? '';
$urlSite      = rtrim((string) config('site.url'), '/');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?></title>
    <meta name="description" content="<?= e($descricao) ?>">
    <meta name="theme-color" content="#f9f0eb">

    <!-- Prévia do link ao compartilhar (WhatsApp, Instagram, Facebook) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($titulo) ?>">
    <meta property="og:description" content="<?= e($descricao) ?>">
    <meta property="og:url" content="<?= e($urlSite) ?>/">
    <meta property="og:image" content="<?= e($urlSite) ?>/assets/img/produtos/jogo-americano-croche.jpg">
    <meta property="og:locale" content="pt_BR">

    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preload" href="assets/fonts/sacramento-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/quicksand-latin-500-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= e($classePagina) ?>">
<a class="pular-conteudo" href="#conteudo">Pular para o conteúdo</a>
<?php if (eh_localhost() && ($pendencias = pendencias_configuracao())): ?>
    <aside class="aviso-dev" role="note">
        <strong>Falta configurar:</strong> <?= e(implode(', ', $pendencias)) ?> — edite <code>config/config.php</code>.
        <small>(Este aviso só aparece no localhost.)</small>
    </aside>
<?php endif; ?>
