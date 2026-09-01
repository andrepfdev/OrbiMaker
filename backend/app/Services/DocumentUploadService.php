<?php

namespace App\Services;

use RuntimeException;

class DocumentUploadService
{
    private const ALLOWED_MIME = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',   // .docx
        'application/vnd.openxmlformats-officedocument.presentationml.presentation', // .pptx
        'application/msword',             // .doc (legado)
        'application/vnd.ms-powerpoint',  // .ppt (legado)
    ];

    private const ALLOWED_EXT = ['pdf', 'docx', 'pptx', 'doc', 'ppt'];

    private const MAX_SIZE_BYTES = 20 * 1024 * 1024; // 20 MB

    /**
     * Salva o arquivo em FCPATH/uploads/{pasta}/ sem conversão.
     *
     * @param \CodeIgniter\HTTP\Files\UploadedFile $arquivo
     * @param string $pasta  Subpasta dentro de public/uploads/ (ex: 'materiais')
     * @return string  Nome do arquivo gerado (ex: mat_1715000000_a3f2e9d1.pdf)
     *
     * @throws RuntimeException em caso de erro de validação ou gravação
     */
    public static function salvar($arquivo, string $pasta = 'materiais'): string
    {
        if (!$arquivo->isValid()) {
            throw new RuntimeException('Arquivo inválido ou corrompido.');
        }

        if ($arquivo->hasMoved()) {
            throw new RuntimeException('Arquivo já foi processado.');
        }

        $mime = $arquivo->getMimeType();
        if (!in_array($mime, self::ALLOWED_MIME, true)) {
            throw new RuntimeException('Formato não permitido. Use PDF, DOCX ou PPTX.');
        }

        if ($arquivo->getSizeByUnit('bytes') > self::MAX_SIZE_BYTES) {
            throw new RuntimeException('Arquivo muito grande. Limite: 20 MB.');
        }

        $ext = strtolower($arquivo->getExtension());
        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            // Inferir extensão pelo MIME como fallback
            $ext = match ($mime) {
                'application/pdf'  => 'pdf',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'   => 'docx',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
                'application/msword'            => 'doc',
                'application/vnd.ms-powerpoint' => 'ppt',
                default => throw new RuntimeException('Extensão não reconhecida.'),
            };
        }

        $destino = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $pasta . DIRECTORY_SEPARATOR;

        if (!is_dir($destino)) {
            mkdir($destino, 0755, true);
        }

        $nomeArquivo = 'mat_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;

        $arquivo->move($destino, $nomeArquivo);

        if (!is_file($destino . $nomeArquivo)) {
            throw new RuntimeException('Falha ao salvar o arquivo no servidor.');
        }

        return $nomeArquivo;
    }

    /**
     * Remove um arquivo de upload do servidor.
     */
    public static function remover(string $nomeArquivo, string $pasta = 'materiais'): void
    {
        if (!$nomeArquivo) {
            return;
        }

        $caminho = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $pasta . DIRECTORY_SEPARATOR . $nomeArquivo;

        if (is_file($caminho)) {
            unlink($caminho);
        }
    }
}
