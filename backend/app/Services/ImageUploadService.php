<?php

namespace App\Services;

use RuntimeException;

class ImageUploadService
{
    // Tipos MIME aceitos
    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    // Tamanho máximo: 5 MB
    private const MAX_SIZE_BYTES = 5 * 1024 * 1024;

    /**
     * Recebe um arquivo enviado via upload, converte para .webp com Imagick
     * e salva em FCPATH . 'uploads/{pasta}/'.
     *
     * @param \CodeIgniter\HTTP\Files\UploadedFile $arquivo
     * @param string $pasta  Subpasta dentro de public/uploads/ (ex: 'banners')
     * @param int    $larguraMax  Redimensiona se largura exceder este valor (px)
     * @return string  Nome do arquivo gerado (ex: banner_1744578000_a3f2.webp)
     *
     * @throws RuntimeException em caso de erro de validação ou conversão
     */
    public static function salvar($arquivo, string $pasta = 'geral', int $larguraMax = 1920): string
    {
        // ── Validações ─────────────────────────────────────────────────────
        if (! $arquivo->isValid()) {
            throw new RuntimeException('Arquivo inválido ou corrompido.');
        }

        if ($arquivo->hasMoved()) {
            throw new RuntimeException('Arquivo já foi processado.');
        }

        if (! in_array($arquivo->getMimeType(), self::ALLOWED_MIME, true)) {
            throw new RuntimeException('Formato não permitido. Use JPG, PNG, WebP ou GIF.');
        }

        if ($arquivo->getSizeByUnit('bytes') > self::MAX_SIZE_BYTES) {
            throw new RuntimeException('Imagem muito grande. Limite: 5 MB.');
        }

        // ── Destino ────────────────────────────────────────────────────────
        $destino = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $pasta . DIRECTORY_SEPARATOR;

        if (! is_dir($destino)) {
            mkdir($destino, 0755, true);
        }

        $nomeArquivo = $pasta . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.webp';
        $caminhoFinal = $destino . $nomeArquivo;

        // ── Conversão para WebP via GD ─────────────────────────────────────
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Extensão GD não instalada. Execute: sudo apt install php8.3-gd');
        }

        // GD descomprime a imagem inteira em memória; 256 MB é suficiente para imagens até ~4K
        $memoriaAnterior = ini_set('memory_limit', '256M');

        $tempPath = $arquivo->getTempName();
        $mime     = $arquivo->getMimeType();

        $img = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($tempPath),
            'image/png'  => imagecreatefrompng($tempPath),
            'image/webp' => imagecreatefromwebp($tempPath),
            'image/gif'  => imagecreatefromgif($tempPath),
            default      => false,
        };

        if ($img === false) {
            throw new RuntimeException('Falha ao ler a imagem.');
        }

        // Redimensiona mantendo proporção se necessário
        if (imagesx($img) > $larguraMax) {
            $redimensionado = imagescale($img, $larguraMax);
            imagedestroy($img);
            if ($redimensionado === false) {
                throw new RuntimeException('Falha ao redimensionar a imagem.');
            }
            $img = $redimensionado;
        }

        // Preserva canal alpha (PNG transparente → WebP transparente)
        imagesavealpha($img, true);

        // Converte para WebP com qualidade 82 (boa relação tamanho/qualidade)
        // GD remove EXIF automaticamente ao recriar a imagem
        if (! imagewebp($img, $caminhoFinal, 82)) {
            imagedestroy($img);
            ini_set('memory_limit', $memoriaAnterior);
            throw new RuntimeException('Falha ao salvar imagem WebP.');
        }

        imagedestroy($img);
        ini_set('memory_limit', $memoriaAnterior);

        return $nomeArquivo;
    }

    /**
     * Remove um arquivo de upload do servidor.
     */
    public static function remover(string $nomeArquivo, string $pasta = 'geral'): void
    {
        if (! $nomeArquivo) {
            return;
        }

        $caminho = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $pasta . DIRECTORY_SEPARATOR . $nomeArquivo;

        if (is_file($caminho)) {
            unlink($caminho);
        }
    }
}
