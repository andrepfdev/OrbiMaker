<?php

namespace App\Services;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Dompdf\Options;

class CertificadoPdfService
{
    /**
     * Gera o HTML do certificado a partir dos dados fornecidos.
     *
     * @param array $dados {
     *   nomeParticipante: string,
     *   titulo: string,
     *   tipo: 'evento'|'jornada',
     *   cargaHoraria: int|null,
     *   dataEmissaoFormatada: string,
     *   codigoCertificado: string,
     *   urlVerificacao: string,
     *   municipio: string,
     *   secretaria: string,
     *   assinante1Nome: string|null,
     *   assinante1Cargo: string|null,
     *   assinante2Nome: string|null,
     *   assinante2Cargo: string|null,
     * }
     */
    public static function gerarHtml(array $dados): string
    {
        $logoCaminho   = $dados['logoCaminho']   ?? FCPATH . 'images/logo.svg';
        $brasaoCaminho = $dados['brasaoCaminho'] ?? FCPATH . 'images/brasao.png';
        $dados['logoBase64']   = self::imagemParaBase64($logoCaminho,   'image/svg+xml');
        $dados['brasaoBase64'] = self::imagemParaBase64($brasaoCaminho, 'image/png');
        $dados['qrCodeSvg']    = self::gerarQrCodeSvg($dados['urlVerificacao']);

        extract($dados);

        ob_start();
        include APPPATH . 'Views/certificados/template.php';
        return ob_get_clean();
    }

    /**
     * Gera o PDF do certificado e retorna o conteúdo binário.
     */
    public static function gerarPdf(array $dados): string
    {
        $html = self::gerarHtml($dados);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');
        $options->set('dpi', 150);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    private static function gerarQrCodeSvg(string $url): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(120),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        return $writer->writeString($url);
    }

    private static function imagemParaBase64(string $caminho, string $mimeType): ?string
    {
        if (! file_exists($caminho)) {
            return null;
        }
        $conteudo = file_get_contents($caminho);
        if ($conteudo === false) {
            return null;
        }
        return 'data:' . $mimeType . ';base64,' . base64_encode($conteudo);
    }
}
