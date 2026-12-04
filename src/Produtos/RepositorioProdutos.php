<?php
declare(strict_types=1);

namespace App\Produtos;

use RuntimeException;

/**
 * Guarda o catálogo em storage/produtos.json (editado pelo painel /admin).
 * Na primeira vez, importa os produtos de config/produtos.php.
 */
final class RepositorioProdutos
{
    private string $arquivo;

    public function __construct(?string $arquivo = null)
    {
        $this->arquivo = $arquivo ?? BASE_PATH . '/storage/produtos.json';
    }

    /** @return array<int, array<string, mixed>> */
    public function todos(): array
    {
        if (!is_file($this->arquivo)) {
            $iniciais = require BASE_PATH . '/config/produtos.php';
            $this->gravar(array_values((array) $iniciais));
            return array_values((array) $iniciais);
        }
        $dados = json_decode((string) file_get_contents($this->arquivo), true);
        return is_array($dados) ? array_values($dados) : [];
    }

    public function buscar(string $slug): ?array
    {
        foreach ($this->todos() as $produto) {
            if ($produto['slug'] === $slug) {
                return $produto;
            }
        }
        return null;
    }

    /**
     * Cria ou atualiza. Em produto novo, o slug é gerado a partir do nome.
     * @return array<string, mixed> produto salvo
     */
    public function salvar(array $dados, ?string $slugOriginal = null): array
    {
        $produtos = $this->todos();
        $produto = [
            'slug'       => $slugOriginal ?? $this->gerarSlug((string) $dados['nome'], $produtos),
            'nome'       => (string) $dados['nome'],
            'descricao'  => (string) ($dados['descricao'] ?? ''),
            'preco'      => (float) $dados['preco'],
            'imagem'     => (string) $dados['imagem'],
            'disponivel' => (bool) ($dados['disponivel'] ?? true),
        ];

        $atualizado = false;
        foreach ($produtos as $i => $existente) {
            if ($existente['slug'] === $slugOriginal) {
                $produtos[$i] = $produto;
                $atualizado = true;
                break;
            }
        }
        if (!$atualizado) {
            $produtos[] = $produto;
        }
        $this->gravar($produtos);
        return $produto;
    }

    public function excluir(string $slug): ?array
    {
        $produtos = $this->todos();
        foreach ($produtos as $i => $produto) {
            if ($produto['slug'] === $slug) {
                unset($produtos[$i]);
                $this->gravar(array_values($produtos));
                return $produto;
            }
        }
        return null;
    }

    /** Sobe (-1) ou desce (+1) o produto na ordem do site. */
    public function mover(string $slug, int $direcao): void
    {
        $produtos = $this->todos();
        foreach ($produtos as $i => $produto) {
            if ($produto['slug'] === $slug) {
                $j = $i + ($direcao < 0 ? -1 : 1);
                if (isset($produtos[$j])) {
                    [$produtos[$i], $produtos[$j]] = [$produtos[$j], $produtos[$i]];
                    $this->gravar($produtos);
                }
                return;
            }
        }
    }

    public function alternarDisponivel(string $slug): void
    {
        $produtos = $this->todos();
        foreach ($produtos as $i => $produto) {
            if ($produto['slug'] === $slug) {
                $produtos[$i]['disponivel'] = !($produto['disponivel'] ?? true);
                $this->gravar($produtos);
                return;
            }
        }
    }

    /** Quantos produtos usam esta imagem (para não apagar foto compartilhada). */
    public function usosDaImagem(string $imagem): int
    {
        return count(array_filter($this->todos(), static fn ($p) => $p['imagem'] === $imagem));
    }

    private function gerarSlug(string $nome, array $produtos): string
    {
        $base = slugificar($nome);

        $usados = array_column($produtos, 'slug');
        $slug = $base;
        for ($n = 2; in_array($slug, $usados, true); $n++) {
            $slug = $base . '-' . $n;
        }
        return $slug;
    }

    private function gravar(array $produtos): void
    {
        $json = json_encode(array_values($produtos), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $temporario = $this->arquivo . '.tmp';
        if (file_put_contents($temporario, $json, LOCK_EX) === false || !rename($temporario, $this->arquivo)) {
            throw new RuntimeException('Não foi possível salvar storage/produtos.json (verifique a permissão da pasta storage).');
        }
    }
}
