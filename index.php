<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

$slogan = (array) config('site.slogan', []);
$titulo = config('site.nome') . ($slogan ? ' — ' . implode(' • ', $slogan) : '');
$classePagina = 'pagina-inicio';

require BASE_PATH . '/partials/cabecalho.php';
?>

<header class="topo">
    <img class="topo__arco" src="assets/img/arco-iris.svg" alt="" width="260" height="190">

    <div class="marca">
        <h1 class="marca__nome"><?= e(config('site.nome')) ?></h1>
        <img class="marca__assinatura" src="assets/img/assinatura.svg" alt="" width="320" height="120">
    </div>

    <?php if ($slogan): ?>
        <p class="slogan">
            <?php foreach ($slogan as $i => $frase): ?>
                <?php if ($i > 0): ?><span class="slogan__ponto" aria-hidden="true">•</span><?php endif; ?>
                <span><?= e($frase) ?></span>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>

    <div class="ornamento" aria-hidden="true"><?= icone('coracao') ?></div>
</header>

<main id="conteudo">

    <!-- 1. Apresentação + 2. Redes -->
    <section class="apresentacao">
        <h2 class="apresentacao__titulo"><?= e(config('site.boas_vindas')) ?></h2>
        <p class="apresentacao__texto">
            <?= e(config('site.apresentacao')) ?>
            <?= icone('coracao', 'icone icone--texto') ?>
        </p>

        <?php if ($redes = redes()): ?>
            <nav class="redes" aria-label="Minhas redes sociais">
                <span class="brilho brilho--esquerda" aria-hidden="true"><?= icone('brilho') ?></span>
                <ul class="redes__lista">
                    <?php foreach ($redes as $rede): ?>
                        <li>
                            <a class="rede rede--<?= e($rede['chave']) ?>" href="<?= e($rede['url']) ?>"
                               target="_blank" rel="noopener">
                                <span class="rede__icone"><?= icone($rede['chave']) ?></span>
                                <?= e($rede['rotulo']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <span class="brilho brilho--direita" aria-hidden="true"><?= icone('brilho') ?></span>
            </nav>
        <?php endif; ?>
    </section>

    <!-- 3. Produtos -->
    <section class="produtos" id="produtos" aria-labelledby="titulo-produtos">
        <h2 class="titulo-secao" id="titulo-produtos"><span>Meus produtos</span></h2>
        <p class="produtos__subtitulo">Confira meu catálogo e garanta já o seu!</p>
        <div class="ornamento ornamento--simples" aria-hidden="true"><?= icone('coracao') ?></div>

        <ul class="grade-produtos">
            <?php foreach (produtos() as $produto): ?>
                <?php $disponivel = (bool) ($produto['disponivel'] ?? true); ?>
                <li>
                    <article class="produto<?= $disponivel ? '' : ' produto--indisponivel' ?>">
                        <div class="produto__foto">
                            <img src="<?= e($produto['imagem']) ?>" alt="<?= e($produto['nome']) ?>"
                                 width="420" height="458" loading="lazy" decoding="async">
                            <?php if (!$disponivel): ?>
                                <span class="produto__selo">Sob encomenda</span>
                            <?php endif; ?>
                        </div>
                        <div class="produto__corpo">
                            <h3 class="produto__nome"><?= e($produto['nome']) ?></h3>
                            <?php if (!empty($produto['descricao'])): ?>
                                <p class="produto__descricao"><?= e($produto['descricao']) ?></p>
                            <?php endif; ?>
                            <p class="produto__preco"><?= e(formatar_reais(centavos((float) $produto['preco']))) ?></p>

                            <?php if ($disponivel): ?>
                                <a class="botao botao--pix" href="comprar.php?produto=<?= e(rawurlencode($produto['slug'])) ?>">
                                    <?= icone('pix') ?> Comprar via PIX
                                </a>
                            <?php else: ?>
                                <a class="botao botao--contorno"
                                   href="<?= e(link_whatsapp('Olá, Alice! Quero encomendar: ' . $produto['nome'])) ?>"
                                   target="_blank" rel="noopener">
                                    <?= icone('whatsapp') ?> Encomendar
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <!-- 4. Contato -->
    <section class="contato" id="contato" aria-labelledby="titulo-contato">
        <div class="contato__caixa">
            <span class="contato__laco" aria-hidden="true"><?= icone('coracao-laco') ?></span>
            <div class="contato__texto">
                <h2 class="contato__titulo" id="titulo-contato">Dúvidas ou pedidos especiais?</h2>
                <p>Me chama no Instagram ou pelo WhatsApp!</p>
                <div class="contato__botoes">
                    <a class="botao botao--whatsapp" href="<?= e(link_whatsapp()) ?>" target="_blank" rel="noopener">
                        <?= icone('whatsapp') ?> Chamar no WhatsApp
                    </a>
                    <?php if ($instagram = trim((string) config('redes.instagram', ''))): ?>
                        <a class="botao botao--contorno" href="<?= e($instagram) ?>" target="_blank" rel="noopener">
                            <?= icone('instagram') ?> Instagram
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <span class="brilho brilho--contato" aria-hidden="true"><?= icone('brilho') ?></span>
        </div>
    </section>

</main>

<?php require BASE_PATH . '/partials/rodape.php'; ?>
