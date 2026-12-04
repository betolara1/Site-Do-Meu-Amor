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

/** Catálogo (storage/produtos.json, editado pelo painel /admin). */
function repositorio_produtos(): \App\Produtos\RepositorioProdutos
{
    static $repositorio = null;
    return $repositorio ??= new \App\Produtos\RepositorioProdutos();
}

/** @return array<int, array<string, mixed>> */
function produtos(): array
{
    return repositorio_produtos()->todos();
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

/** Inicia a sessão com cookies seguros e gera o token CSRF. */
function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_token(): string
{
    return (string) ($_SESSION['csrf'] ?? '');
}

function csrf_valido(): bool
{
    return csrf_token() !== '' && hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''));
}

/** Mensagem que aparece uma vez na próxima página (ex.: "Produto salvo!"). */
function flash(?string $mensagem = null, string $tipo = 'sucesso'): ?array
{
    if ($mensagem !== null) {
        $_SESSION['flash'] = ['mensagem' => $mensagem, 'tipo' => $tipo];
        return null;
    }
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function redirecionar(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function ip_cliente(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** Converte "39,90", "R$ 1.234,50" ou "39.90" em float. Retorna null se inválido. */
function ler_preco(string $texto): ?float
{
    $texto = trim(str_replace(['R$', ' ', "\u{00A0}"], '', $texto));
    if (str_contains($texto, ',')) {
        $texto = str_replace(['.', ','], ['', '.'], $texto);
    }
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $texto)) {
        return null;
    }
    $valor = (float) $texto;
    return $valor > 0 ? $valor : null;
}

/** "Bolsa de Crochê Lilás" → "bolsa-de-croche-lilas" */
function slugificar(string $texto, int $maximo = 60): string
{
    $mapa = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
    ];
    $texto = strtr(mb_strtolower($texto), $mapa);
    $texto = trim((string) preg_replace('/[^a-z0-9]+/', '-', $texto), '-');
    return trim(substr($texto, 0, $maximo), '-') ?: 'produto';
}
