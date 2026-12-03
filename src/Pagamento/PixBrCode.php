<?php
declare(strict_types=1);

namespace App\Pagamento;

use InvalidArgumentException;

/**
 * Monta o "PIX copia e cola" (BR Code estático) seguindo o padrão EMV do Banco Central.
 * É o mesmo texto que vira QR Code — qualquer app de banco consegue ler.
 */
final class PixBrCode
{
    public static function gerar(
        string $chave,
        string $recebedor,
        string $cidade,
        ?int $valorCentavos = null,
        string $txid = '***',
        string $descricao = ''
    ): string {
        $chave = self::normalizarChave($chave);
        if ($chave === '') {
            throw new InvalidArgumentException('Chave PIX não informada.');
        }

        $contaPix = self::campo('00', 'br.gov.bcb.pix') . self::campo('01', $chave);
        $descricao = self::limparTexto($descricao, 72);
        if ($descricao !== '' && strlen($contaPix) + 4 + strlen($descricao) <= 99) {
            $contaPix .= self::campo('02', $descricao);
        }

        $txid = preg_replace('/[^A-Za-z0-9]/', '', $txid) ?? '';
        $txid = $txid === '' ? '***' : substr($txid, 0, 25);

        $payload = self::campo('00', '01')
            . self::campo('26', $contaPix)
            . self::campo('52', '0000')
            . self::campo('53', '986')
            . ($valorCentavos !== null && $valorCentavos > 0
                ? self::campo('54', number_format($valorCentavos / 100, 2, '.', ''))
                : '')
            . self::campo('58', 'BR')
            . self::campo('59', self::limparTexto($recebedor, 25) ?: 'RECEBEDOR')
            . self::campo('60', self::limparTexto($cidade, 15) ?: 'BRASIL')
            . self::campo('62', self::campo('05', $txid))
            . '6304';

        return $payload . self::crc16($payload);
    }

    /** CRC16-CCITT (polinômio 0x1021, valor inicial 0xFFFF), exigido no campo 63. */
    public static function crc16(string $dados): string
    {
        $crc = 0xFFFF;
        $tamanho = strlen($dados);
        for ($i = 0; $i < $tamanho; $i++) {
            $crc ^= ord($dados[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }
        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    private static function campo(string $id, string $valor): string
    {
        $tamanho = strlen($valor);
        if ($tamanho > 99) {
            throw new InvalidArgumentException("Campo PIX $id muito longo ($tamanho caracteres).");
        }
        return $id . str_pad((string) $tamanho, 2, '0', STR_PAD_LEFT) . $valor;
    }

    /** Ajusta a chave ao formato aceito pelos bancos. */
    private static function normalizarChave(string $chave): string
    {
        $chave = trim($chave);
        if (str_contains($chave, '@')) {                       // e-mail
            return strtolower($chave);
        }
        if (str_starts_with($chave, '+')) {                    // celular +55...
            return '+' . preg_replace('/\D/', '', $chave);
        }
        if (preg_match('/^[\d.\-\/\s]+$/', $chave)) {          // CPF / CNPJ com pontuação
            return preg_replace('/\D/', '', $chave) ?? '';
        }
        return strtolower($chave);                             // chave aleatória
    }

    /** Remove acentos e caracteres especiais (nome/cidade do recebedor só aceitam ASCII). */
    private static function limparTexto(string $texto, int $maximo): string
    {
        $mapa = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ç' => 'C', 'Ñ' => 'N',
        ];
        $texto = strtr($texto, $mapa);
        $texto = preg_replace('/[^A-Za-z0-9 ]/', '', $texto) ?? '';
        $texto = trim(preg_replace('/\s+/', ' ', $texto) ?? '');
        return trim(substr($texto, 0, $maximo));
    }
}
