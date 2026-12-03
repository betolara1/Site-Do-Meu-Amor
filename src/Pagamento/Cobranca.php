<?php
declare(strict_types=1);

namespace App\Pagamento;

/**
 * Resultado de uma cobrança PIX, no formato que a página de pagamento exibe.
 *
 * Os campos foram pensados para cobrir os gateways mais comuns:
 *  - Mercado Pago: point_of_interaction.transaction_data.qr_code       → $copiaECola
 *                  point_of_interaction.transaction_data.qr_code_base64 → $qrCodeImagem
 *  - Stripe:       next_action.pix_display_qr_code.data                 → $copiaECola
 *                  next_action.pix_display_qr_code.image_url_png        → $qrCodeImagem
 */
final class Cobranca
{
    public function __construct(
        public string $gateway,
        /** Código "PIX copia e cola" (BR Code). */
        public string $copiaECola,
        /** Imagem pronta do QR Code (URL ou data:image/png;base64,...). Se null, o QR é desenhado no navegador. */
        public ?string $qrCodeImagem = null,
        /** true quando o gateway confirma o pagamento sozinho (webhook); false = cliente envia comprovante. */
        public bool $confirmacaoAutomatica = false,
        /** ID da cobrança no gateway (para consultar status / webhook). */
        public ?string $idExterno = null,
    ) {
    }

    public function paraArray(): array
    {
        return get_object_vars($this);
    }

    public static function deArray(array $d): self
    {
        return new self(
            (string) $d['gateway'],
            (string) $d['copiaECola'],
            isset($d['qrCodeImagem']) ? (string) $d['qrCodeImagem'] : null,
            (bool) ($d['confirmacaoAutomatica'] ?? false),
            isset($d['idExterno']) ? (string) $d['idExterno'] : null,
        );
    }
}
