<?php
declare(strict_types=1);

namespace App\Pagamento;

use InvalidArgumentException;

/**
 * Escolhe a forma de pagamento a partir de config('pagamento.gateway').
 */
final class FabricaGateway
{
    public static function criar(array $config): GatewayPagamento
    {
        $nome = (string) ($config['gateway'] ?? 'pix_estatico');

        return match ($nome) {
            'pix_estatico' => new PixEstatico($config['pix_estatico'] ?? []),
            // Quando decidirem o gateway, é só criar a classe e liberar a linha:
            // 'mercado_pago' => new MercadoPagoPix($config['mercado_pago'] ?? []),
            // 'stripe'       => new StripePix($config['stripe'] ?? []),
            default => throw new InvalidArgumentException("Forma de pagamento desconhecida: {$nome}"),
        };
    }
}
