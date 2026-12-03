<?php
declare(strict_types=1);

namespace App\Pagamento;

/**
 * PIX direto na chave da Alice, sem intermediário e sem taxa.
 * Gera QR Code + copia e cola com o valor e o código do pedido.
 * Como não há confirmação automática, a cliente envia o comprovante no WhatsApp.
 */
final class PixEstatico implements GatewayPagamento
{
    /** @param array{chave?: string, recebedor?: string, cidade?: string} $config */
    public function __construct(private array $config)
    {
    }

    public function nome(): string
    {
        return 'pix_estatico';
    }

    public function configurado(): bool
    {
        return trim($this->config['chave'] ?? '') !== ''
            && trim($this->config['cidade'] ?? '') !== '';
    }

    public function criarCobranca(Pedido $pedido): Cobranca
    {
        $copiaECola = PixBrCode::gerar(
            chave: (string) $this->config['chave'],
            recebedor: (string) ($this->config['recebedor'] ?? ''),
            cidade: (string) $this->config['cidade'],
            valorCentavos: $pedido->total(),
            txid: $pedido->codigo,
            descricao: 'Pedido ' . $pedido->codigo,
        );

        return new Cobranca(
            gateway: $this->nome(),
            copiaECola: $copiaECola,
            confirmacaoAutomatica: false,
        );
    }
}
