<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';
exigir_login($auth);

$produtos = produtos();
$total = count($produtos);

$tituloPagina = 'Meus produtos';
require __DIR__ . '/_topo.php';
?>
<div class="cabecalho">
    <div>
        <h1 class="titulo">Meus produtos</h1>
        <p class="subtitulo"><?= $total ?> produto<?= $total === 1 ? '' : 's' ?> na lojinha · a ordem aqui é a ordem do site</p>
    </div>
    <a class="botao botao--principal" href="produto.php">+ Novo produto</a>
</div>

<?php if (!$produtos): ?>
    <section class="cartao vazio">
        <p>Nenhum produto cadastrado ainda.</p>
        <a class="botao botao--principal" href="produto.php">Cadastrar o primeiro produto</a>
    </section>
<?php else: ?>
    <ul class="lista">
        <?php foreach ($produtos as $i => $p): ?>
            <?php $disponivel = (bool) ($p['disponivel'] ?? true); ?>
            <li class="item<?= $disponivel ? '' : ' item--pausado' ?>">
                <img class="item__foto" src="<?= e(img_admin($p['imagem'])) ?>" alt="" width="88" height="96" loading="lazy">

                <div class="item__info">
                    <h2 class="item__nome"><?= e($p['nome']) ?></h2>
                    <p class="item__preco"><?= e(formatar_reais(centavos((float) $p['preco']))) ?></p>
                    <span class="etiqueta etiqueta--<?= $disponivel ? 'ok' : 'pausado' ?>">
                        <?= $disponivel ? 'À venda' : 'Sob encomenda' ?>
                    </span>
                </div>

                <div class="item__acoes">
                    <a class="botao botao--secundario" href="produto.php?slug=<?= e(rawurlencode($p['slug'])) ?>">Editar</a>

                    <form method="post" action="acao.php">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
                        <button class="botao botao--secundario" name="acao" value="disponivel" type="submit">
                            <?= $disponivel ? 'Marcar sob encomenda' : 'Voltar a vender' ?>
                        </button>
                    </form>

                    <form method="post" action="acao.php" class="item__ordem">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
                        <button class="botao botao--icone" name="acao" value="subir" type="submit"
                                title="Mover para cima" aria-label="Mover <?= e($p['nome']) ?> para cima" <?= $i === 0 ? 'disabled' : '' ?>>↑</button>
                        <button class="botao botao--icone" name="acao" value="descer" type="submit"
                                title="Mover para baixo" aria-label="Mover <?= e($p['nome']) ?> para baixo" <?= $i === $total - 1 ? 'disabled' : '' ?>>↓</button>
                    </form>

                    <form method="post" action="acao.php" data-confirmar="Excluir “<?= e($p['nome']) ?>”? Isso não pode ser desfeito.">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
                        <button class="botao botao--perigo" name="acao" value="excluir" type="submit">Excluir</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/_fim.php'; ?>
