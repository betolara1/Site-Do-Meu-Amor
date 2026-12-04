<?php
declare(strict_types=1);

namespace App\Admin;

use RuntimeException;

/**
 * Recebe a foto enviada pelo painel, confere se é mesmo uma imagem,
 * corrige a rotação de fotos de celular e reduz para no máximo 1000 px.
 */
final class UploadImagem
{
    private const TAMANHO_MAXIMO = 10 * 1024 * 1024; // 10 MB
    private const LADO_MAXIMO = 1000;
    private const TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @return string caminho relativo, ex.: assets/img/produtos/cesto-a1b2c3.jpg */
    public static function salvar(array $arquivo, string $nomeBase): string
    {
        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('A foto é grande demais. Envie uma de até 10 MB.');
        }
        if ($erro !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
            throw new RuntimeException('Não consegui receber a foto. Tente de novo.');
        }
        if ($arquivo['size'] > self::TAMANHO_MAXIMO) {
            throw new RuntimeException('A foto é grande demais. Envie uma de até 10 MB.');
        }

        $tipo = (new \finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        if (!isset(self::TIPOS[$tipo]) || @getimagesize($arquivo['tmp_name']) === false) {
            throw new RuntimeException('Envie uma foto em JPG, PNG ou WEBP.');
        }

        $nome = slugificar($nomeBase, 40) . '-' . bin2hex(random_bytes(3));
        $pasta = BASE_PATH . '/assets/img/produtos';

        if (function_exists('imagecreatetruecolor')) {
            $imagem = self::abrir($arquivo['tmp_name'], $tipo);
            if ($imagem) {
                $imagem = self::corrigirRotacao($imagem, $arquivo['tmp_name'], $tipo);
                $imagem = self::reduzir($imagem);
                $destino = "$pasta/$nome.jpg";
                imagejpeg($imagem, $destino, 85);
                imagedestroy($imagem);
                return "assets/img/produtos/$nome.jpg";
            }
        }

        // Sem a extensão GD: guarda o arquivo original
        $extensao = self::TIPOS[$tipo];
        if (!move_uploaded_file($arquivo['tmp_name'], "$pasta/$nome.$extensao")) {
            throw new RuntimeException('Não consegui salvar a foto (permissão da pasta assets/img/produtos).');
        }
        return "assets/img/produtos/$nome.$extensao";
    }

    /** Apaga uma foto de produto, só se estiver dentro da pasta de produtos. */
    public static function apagar(string $caminhoRelativo): void
    {
        if (!preg_match('#^assets/img/produtos/[a-z0-9\-]+\.(jpg|jpeg|png|webp)$#', $caminhoRelativo)) {
            return;
        }
        $arquivo = BASE_PATH . '/' . $caminhoRelativo;
        if (is_file($arquivo)) {
            @unlink($arquivo);
        }
    }

    private static function abrir(string $caminho, string $tipo): \GdImage|false
    {
        return match ($tipo) {
            'image/jpeg' => @imagecreatefromjpeg($caminho),
            'image/png'  => self::semTransparencia(@imagecreatefrompng($caminho)),
            'image/webp' => function_exists('imagecreatefromwebp') ? self::semTransparencia(@imagecreatefromwebp($caminho)) : false,
            default      => false,
        };
    }

    /** PNG/WEBP com fundo transparente ganham fundo creme (vira JPG). */
    private static function semTransparencia(\GdImage|false $imagem): \GdImage|false
    {
        if (!$imagem) {
            return false;
        }
        $w = imagesx($imagem);
        $h = imagesy($imagem);
        $fundo = imagecreatetruecolor($w, $h);
        imagefill($fundo, 0, 0, imagecolorallocate($fundo, 253, 249, 246));
        imagecopy($fundo, $imagem, 0, 0, 0, 0, $w, $h);
        imagedestroy($imagem);
        return $fundo;
    }

    private static function corrigirRotacao(\GdImage $imagem, string $caminho, string $tipo): \GdImage
    {
        if ($tipo !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $imagem;
        }
        $exif = @exif_read_data($caminho);
        $angulo = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angulo === 0) {
            return $imagem;
        }
        $girada = imagerotate($imagem, $angulo, 0);
        if ($girada) {
            imagedestroy($imagem);
            return $girada;
        }
        return $imagem;
    }

    private static function reduzir(\GdImage $imagem): \GdImage
    {
        $w = imagesx($imagem);
        $h = imagesy($imagem);
        $escala = self::LADO_MAXIMO / max($w, $h);
        if ($escala >= 1) {
            return $imagem;
        }
        $novaW = (int) round($w * $escala);
        $novaH = (int) round($h * $escala);
        $nova = imagecreatetruecolor($novaW, $novaH);
        imagecopyresampled($nova, $imagem, 0, 0, 0, 0, $novaW, $novaH, $w, $h);
        imagedestroy($imagem);
        return $nova;
    }
}
