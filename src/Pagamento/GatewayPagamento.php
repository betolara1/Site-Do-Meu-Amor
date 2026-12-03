<?php
declare(strict_types=1);

namespace App\Pagamento;

/**
 * Contrato que toda forma de pagamento precisa seguir.
 *
 * Hoje existe o PixEstatico (PIX direto na chave). Para usar Mercado Pago,
 * Stripe ou outro, basta criar uma classe que implemente esta interface e
 * registrá-la em FabricaGateway — as páginas não precisam mudar.
 */
interface GatewayPagamento
{
    /** Identificador curto (ex.: 'pix_estatico', 'mercado_pago'). */
    public function nome(): string;

    /** false quando faltam dados (chave, token...) — a loja mostra o WhatsApp no lugar. */
    public function configurado(): bool;

    /** Gera a cobrança PIX do pedido (QR Code / copia e cola). */
    public function criarCobranca(Pedido $pedido): Cobranca;
}
