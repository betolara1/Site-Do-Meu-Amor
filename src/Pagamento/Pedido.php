<?php
declare(strict_types=1);

namespace App\Pagamento;

/**
 * Pedido de um produto do catálogo. Valores sempre em centavos.
 */
final class Pedido
{
    public function __construct(
        public string $codigo,
        public string $produtoSlug,
        public string $produtoNome,
        public string $produtoImagem,
        public int $quantidade,
        public int $valorUnitario,
    ) {
    }

    /** @param array<string, mixed> $produto item de config/produtos.php */
    public static function novo(array $produto, int $quantidade): self
    {
        return new self(
            self::gerarCodigo(),
            (string) $produto['slug'],
            (string) $produto['nome'],
            (string) $produto['imagem'],
            $quantidade,
            centavos((float) $produto['preco']),
        );
    }

    /** Código curto e legível, ex.: AL7F3K9Q (sem 0/O e 1/I para não confundir). */
    private static function gerarCodigo(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $codigo = 'AL';
        for ($i = 0; $i < 6; $i++) {
            $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }
        return $codigo;
    }

    public function total(): int
    {
        return $this->valorUnitario * $this->quantidade;
    }

    public function paraArray(): array
    {
        return get_object_vars($this);
    }

    public static function deArray(array $d): self
    {
        return new self(
            (string) $d['codigo'],
            (string) $d['produtoSlug'],
            (string) $d['produtoNome'],
            (string) $d['produtoImagem'],
            (int) $d['quantidade'],
            (int) $d['valorUnitario'],
        );
    }
}
