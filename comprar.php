<?php
declare(strict_types=1);

/**
 * Compra via PIX em duas etapas:
 *   1. comprar.php?produto=slug  → resumo do produto + quantidade → [Gerar código PIX] (POST)
 *   2. comprar.php?pedido=CODIGO → QR Code + copia e cola + envio do comprovante
 *
 * A forma de pagamento vem de config('pagamento.gateway'); esta página não precisa
 * mudar quando trocarem o PIX direto por Mercado Pago, Stripe etc.
 */

require __DIR__ . '/src/bootstrap.php';

use App\Pagamento\Cobranca;
use App\Pagamento\FabricaGateway;
use App\Pagamento\Pedido;

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

$gateway       = FabricaGateway::criar((array) config('pagamento', []));
$qtdMaxima     = max(1, (int) config('loja.quantidade_maxima', 10));
$etapa         = 'nao_encontrado';
$erro          = null;
$produto       = null;
$pedido        = null;
$cobranca      = null;

$codigoPedido = (string) ($_GET['pedido'] ?? '');

if ($codigoPedido !== '') {
    // ---------- Etapa 2: mostrar o PIX de um pedido já gerado ----------
    $registro = $_SESSION['pedidos'][$codigoPedido] ?? null;
    if (is_array($registro)) {
        $pedido   = Pedido::deArray($registro['pedido']);
        $cobranca = Cobranca::deArray($registro['cobranca']);
        $produto  = produto($pedido->produtoSlug);
        $etapa    = 'pagamento';
    }
} else {
    // ---------- Etapa 1: resumo do produto ----------
    $slug    = (string) ($_POST['produto'] ?? $_GET['produto'] ?? '');
    $produto = produto($slug);

    if ($produto !== null) {
        $etapa = 'resumo';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $quantidade = filter_var($_POST['quantidade'] ?? 1, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => $qtdMaxima],
            ]);

            if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
                $erro = 'Sua sessão expirou. Tenta gerar o PIX de novo, por favor.';
            } elseif (!($produto['disponivel'] ?? true)) {
                $erro = 'Esse produto está sob encomenda no momento.';
            } elseif (!$gateway->configurado()) {
                $erro = 'O pagamento por PIX ainda está sendo configurado.';
            } elseif ($quantidade === false) {
                $erro = "Escolha uma quantidade entre 1 e {$qtdMaxima}.";
            } else {
                try {
                    $pedido   = Pedido::novo($produto, $quantidade);
                    $cobranca = $gateway->criarCobranca($pedido);

                    $_SESSION['pedidos'][$pedido->codigo] = [
                        'pedido'   => $pedido->paraArray(),
                        'cobranca' => $cobranca->paraArray(),
                    ];
                    // guarda só os últimos 10 pedidos na sessão
                    $_SESSION['pedidos'] = array_slice($_SESSION['pedidos'], -10, null, true);

                    registrar_pedido([
                        'codigo'     => $pedido->codigo,
                        'produto'    => $pedido->produtoNome,
                        'quantidade' => $pedido->quantidade,
                        'total'      => $pedido->total() / 100,
                        'gateway'    => $gateway->nome(),
                    ]);

                    header('Location: comprar.php?pedido=' . rawurlencode($pedido->codigo), true, 303);
                    exit;
                } catch (Throwable $falha) {
                    error_log('[Alice Lara] Falha ao gerar PIX: ' . $falha->getMessage());
                    $erro = 'Não consegui gerar o PIX agora. Me chama no WhatsApp que eu te ajudo!';
                }
            }
        }
    }
}

if ($etapa === 'nao_encontrado') {
    http_response_code(404);
}

$titulo = match ($etapa) {
    'pagamento' => 'Pagamento do pedido #' . $pedido->codigo . ' — ' . config('site.nome'),
    'resumo'    => 'Comprar ' . $produto['nome'] . ' — ' . config('site.nome'),
    default     => 'Não encontrado — ' . config('site.nome'),
};
$classePagina = 'pagina-compra';
$scripts      = ['vendor/qrcode.js', 'main.js'];

require BASE_PATH . '/partials/cabecalho.php';
?>

<header class="topo topo--compacto">
    <a href="./" class="marca" aria-label="Voltar para a página inicial">
        <span class="marca__nome"><?= e(config('site.nome')) ?></span>
    </a>
</header>

<main id="conteudo" class="compra">
    <a class="voltar" href="./#produtos"><?= icone('arrow-left') ?> Voltar para a loja</a>

    <?php if ($etapa === 'resumo'): ?>
        <?php
        $precoCentavos = centavos((float) $produto['preco']);
        $disponivel    = (bool) ($produto['disponivel'] ?? true);
        ?>
        <section class="compra__cartao" aria-labelledby="nome-produto">
            <div class="compra__foto">
                <img src="<?= e($produto['imagem']) ?>" alt="<?= e($produto['nome']) ?>" width="420" height="458">
            </div>
            <div class="compra__conteudo">
                <span class="compra__etiqueta">Comprar via PIX</span>
                <h1 class="compra__nome" id="nome-produto"><?= e($produto['nome']) ?></h1>
                <?php if (!empty($produto['descricao'])): ?>
                    <p class="compra__descricao"><?= e($produto['descricao']) ?></p>
                <?php endif; ?>
                <p class="compra__preco"><?= e(formatar_reais($precoCentavos)) ?></p>

                <?php if ($erro): ?>
                    <p class="alerta" role="alert"><?= e($erro) ?></p>
                <?php endif; ?>

                <?php if (!$disponivel || !$gateway->configurado()): ?>
                    <?php if (!$erro): ?>
                        <p class="alerta">
                            <?= $disponivel
                                ? 'O pagamento por PIX pelo site está quase pronto. Enquanto isso, me chama no WhatsApp que eu te passo tudo!'
                                : 'Esse produto está sob encomenda. Me chama no WhatsApp pra gente combinar!' ?>
                        </p>
                    <?php endif; ?>
                    <a class="botao botao--whatsapp botao--grande"
                       href="<?= e(link_whatsapp('Olá, Alice! Tenho interesse em: ' . $produto['nome'])) ?>"
                       target="_blank" rel="noopener">
                        <?= icone('whatsapp') ?> Chamar no WhatsApp
                    </a>
                <?php else: ?>
                    <form method="post" action="comprar.php" class="compra__form">
                        <input type="hidden" name="produto" value="<?= e($produto['slug']) ?>">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

                        <div class="campo-quantidade">
                            <label for="quantidade">Quantidade</label>
                            <div class="seletor" data-seletor>
                                <button type="button" data-diminuir aria-label="Diminuir quantidade">−</button>
                                <input id="quantidade" name="quantidade" type="number" inputmode="numeric"
                                       min="1" max="<?= $qtdMaxima ?>" value="1"
                                       data-preco-centavos="<?= $precoCentavos ?>">
                                <button type="button" data-aumentar aria-label="Aumentar quantidade">+</button>
                            </div>
                        </div>

                        <div class="total">
                            <span>Total</span>
                            <strong data-total aria-live="polite"><?= e(formatar_reais($precoCentavos)) ?></strong>
                        </div>

                        <button class="botao botao--pix botao--grande" type="submit">
                            <?= icone('pix') ?> Gerar código PIX
                        </button>
                    </form>
                    <?php if ($obs = trim((string) config('loja.observacao_compra', ''))): ?>
                        <p class="compra__obs"><?= e($obs) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>

    <?php elseif ($etapa === 'pagamento'): ?>
        <?php
        $total = formatar_reais($pedido->total());
        $mensagemComprovante = sprintf(
            'Olá, Alice! Fiz o pedido #%s pelo site: %dx %s — total %s. Segue o comprovante do PIX!',
            $pedido->codigo,
            $pedido->quantidade,
            $pedido->produtoNome,
            $total
        );
        ?>
        <section class="compra__cartao compra__cartao--simples" aria-labelledby="titulo-pagamento">
            <div class="compra__conteudo pix">
                <h1 class="compra__etiqueta" id="titulo-pagamento">Pagamento via PIX</h1>
                <div class="pix__resumo">
                    <img src="<?= e($pedido->produtoImagem) ?>" alt="" width="72" height="78">
                    <div>
                        <p class="pix__pedido">Pedido <strong>#<?= e($pedido->codigo) ?></strong></p>
                        <p class="pix__item"><?= (int) $pedido->quantidade ?>× <?= e($pedido->produtoNome) ?></p>
                        <p class="compra__preco"><?= e($total) ?></p>
                    </div>
                </div>

                <div class="pix__qr" role="img" aria-label="QR Code para pagar <?= e($total) ?> via PIX"
                     data-pix-qrcode="<?= e($cobranca->copiaECola) ?>">
                    <?php if ($cobranca->qrCodeImagem): ?>
                        <img src="<?= e($cobranca->qrCodeImagem) ?>" alt="">
                    <?php else: ?>
                        <noscript>Use o código PIX copia e cola abaixo.</noscript>
                    <?php endif; ?>
                </div>

                <div class="pix__copia">
                    <label for="pix-copia">PIX copia e cola</label>
                    <textarea id="pix-copia" readonly rows="4"><?= e($cobranca->copiaECola) ?></textarea>
                    <button class="botao botao--pix" type="button" data-copiar="#pix-copia">
                        <?= icone('copy') ?> <span>Copiar código</span>
                    </button>
                </div>

                <ol class="passos">
                    <li><span>Abra o app do seu banco e escolha <strong>Pix</strong>.</span></li>
                    <li><span>Escaneie o QR Code ou cole o código em <strong>Pix copia e cola</strong>.</span></li>
                    <li><span>Confira o valor de <strong><?= e($total) ?></strong> e confirme.</span></li>
                </ol>

                <?php if (!$cobranca->confirmacaoAutomatica): ?>
                    <div class="pix__comprovante">
                        <p>Depois de pagar, me manda o comprovante no WhatsApp pra eu separar seu pedido 🤎</p>
                        <a class="botao botao--whatsapp" href="<?= e(link_whatsapp($mensagemComprovante)) ?>"
                           target="_blank" rel="noopener">
                            <?= icone('whatsapp') ?> Enviar comprovante
                        </a>
                    </div>
                <?php else: ?>
                    <p class="compra__obs">Assim que o pagamento for confirmado, eu entro em contato pra combinar a entrega 🤎</p>
                <?php endif; ?>
            </div>
        </section>

    <?php else: ?>
        <section class="compra__cartao compra__cartao--simples">
            <div class="compra__conteudo pix">
                <h1 class="compra__nome">Ops! Não encontrei isso por aqui.</h1>
                <p class="compra__descricao">
                    O produto ou pedido pode ter saído do catálogo, ou o link expirou.
                    Dá uma olhadinha na loja ou me chama no WhatsApp 🤎
                </p>
                <div class="contato__botoes">
                    <a class="botao botao--pix" href="./#produtos">Ver produtos</a>
                    <a class="botao botao--whatsapp" href="<?= e(link_whatsapp()) ?>" target="_blank" rel="noopener">
                        <?= icone('whatsapp') ?> WhatsApp
                    </a>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require BASE_PATH . '/partials/rodape.php'; ?>
