<?php
declare(strict_types=1);

/**
 * Funções auxiliares usadas pelas páginas e templates.
 */

/** Lê uma configuração usando "ponto" para descer nos níveis. Ex.: config('whatsapp.numero') */
function config(string $caminho, mixed $padrao = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require BASE_PATH . '/config/config.php';
        // config.local.php (opcional, fora do Git) sobrescreve valores — bom para chave PIX e tokens
        $local = BASE_PATH . '/config/config.local.php';
        if (is_file($local)) {
            $config = array_replace_recursive($config, (array) require $local);
        }
    }

    $valor = $config;
    foreach (explode('.', $caminho) as $chave) {
        if (!is_array($valor) || !array_key_exists($chave, $valor)) {
            return $padrao;
        }
        $valor = $valor[$chave];
    }
    return $valor;
}

/** @return array<int, array<string, mixed>> */
function produtos(): array
{
    static $produtos = null;
    $produtos ??= require BASE_PATH . '/config/produtos.php';
    return $produtos;
}

function produto(string $slug): ?array
{
    foreach (produtos() as $produto) {
        if ($produto['slug'] === $slug) {
            return $produto;
        }
    }
    return null;
}

/** Escapa texto para HTML (sempre use ao imprimir dados). */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Converte reais (float da configuração) em centavos (int) para evitar erro de arredondamento. */
function centavos(float|int $reais): int
{
    return (int) round($reais * 100);
}

function formatar_reais(int $centavos): string
{
    return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
}

/** Caminho de um arquivo em assets/ com versão (evita cache antigo após editar CSS/JS). */
function asset(string $caminho): string
{
    $arquivo = BASE_PATH . '/assets/' . ltrim($caminho, '/');
    $versao  = is_file($arquivo) ? filemtime($arquivo) : 0;
    return 'assets/' . ltrim($caminho, '/') . '?v=' . $versao;
}

/** SVG de assets/icons/ embutido no HTML (herda a cor do texto). */
function icone(string $nome, string $classe = 'icone'): string
{
    static $cache = [];
    if (!isset($cache[$nome])) {
        $arquivo = BASE_PATH . '/assets/icons/' . basename($nome) . '.svg';
        $svg = is_file($arquivo) ? (string) file_get_contents($arquivo) : '';
        // remove título/tamanho fixo e garante que o ícone seja decorativo
        $svg = preg_replace('#<title>.*?</title>#s', '', $svg) ?? '';
        $svg = preg_replace('#\s(width|height|class|role)="[^"]*"#', '', $svg) ?? '';
        $cache[$nome] = $svg;
    }
    if ($cache[$nome] === '') {
        return '';
    }
    return preg_replace(
        '#^<svg#',
        '<svg class="' . e($classe) . '" aria-hidden="true" focusable="false"',
        $cache[$nome],
        1
    ) ?? '';
}

/** Link do WhatsApp com mensagem já escrita. */
function link_whatsapp(?string $mensagem = null): string
{
    $numero   = preg_replace('/\D/', '', (string) config('whatsapp.numero', '')) ?? '';
    $mensagem ??= (string) config('whatsapp.mensagem_padrao', '');
    $url = 'https://wa.me/' . $numero;
    return $mensagem !== '' ? $url . '?text=' . rawurlencode($mensagem) : $url;
}

/** Redes preenchidas na configuração, na ordem em que aparecem. */
function redes(): array
{
    $nomes = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'];
    $lista = [];
    foreach ($nomes as $chave => $rotulo) {
        $url = trim((string) config("redes.$chave", ''));
        if ($url !== '') {
            $lista[] = ['chave' => $chave, 'rotulo' => $rotulo, 'url' => $url];
        }
    }
    return $lista;
}

function eh_localhost(): bool
{
    $host = strtolower($_SERVER['SERVER_NAME'] ?? '');
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.localhost');
}

/** Lista o que ainda falta configurar (aparece só no localhost, como lembrete). */
function pendencias_configuracao(): array
{
    $pendencias = [];
    foreach (redes() as $rede) {
        if (str_contains($rede['url'], 'SEU_')) {
            $pendencias[] = 'link do ' . $rede['rotulo'];
        }
    }
    $numero = preg_replace('/\D/', '', (string) config('whatsapp.numero', '')) ?? '';
    if ($numero === '' || preg_match('/^550+$/', $numero)) {
        $pendencias[] = 'número do WhatsApp';
    }
    if (config('pagamento.gateway') === 'pix_estatico'
        && (trim((string) config('pagamento.pix_estatico.chave', '')) === ''
            || trim((string) config('pagamento.pix_estatico.cidade', '')) === '')) {
        $pendencias[] = 'chave PIX e cidade';
    }
    return $pendencias;
}

/** Guarda um resumo do pedido em storage/pedidos.log (uma linha JSON por pedido). */
function registrar_pedido(array $dados): void
{
    $linha = json_encode(['data' => date('c')] + $dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @file_put_contents(BASE_PATH . '/storage/pedidos.log', $linha . PHP_EOL, FILE_APPEND | LOCK_EX);
}
