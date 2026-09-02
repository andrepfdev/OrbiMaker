<?php
/**
 * CERTIFICADO A4 PAISAGEM – ESTILO CORPORATIVO MODERNO
 *
 * Variáveis esperadas:
 *   $municipio, $municipioUf, $secretaria, $tipo, $nomeParticipante,
 *   $titulo, $cargaHoraria, $dataEmissaoFormatada, $codigoCertificado,
 *   $urlVerificacao, $logoBase64, $brasaoBase64, $qrCodeSvg
 */
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <title>Certificado</title>
  <style>
    @page {
      size: A4 landscape;
      margin: 0;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: Helvetica, Arial, sans-serif;
      background: #f5f5f5;
      width: 297mm;
      height: 210mm;
    }

    .page {
      position: relative;
      width: 297mm;
      height: 210mm;
      background: #ffffff;
    }

    /* Borda externa fina */
    .border-page {
      position: absolute;
      top: 5mm;
      left: 5mm;
      right: 5mm;
      bottom: 5mm;
      border: 1px solid #d0d0d0;
      z-index: 1;
    }

    /* Marca d'água */
    .watermark {
      position: absolute;
      top: 40mm;
      left: 93.5mm;
      width: 90mm;
      height: 90mm;
      opacity: 0.03;
      z-index: 0;
    }

    .watermark img,
    .watermark svg {
      width: 90mm;
      height: 90mm;
    }

    /*
     * TABELA PRINCIPAL — alturas controladas por padding das células
     * Estimativa (Dompdf 150dpi, A4 landscape = 210mm total):
     *   TR header      : ~28mm
     *   TR título      : ~22mm
     *   TR separador   :  ~6mm
     *   TR conteúdo    : ~100mm
     *   TR verificação : ~28mm
     *   TR rodapé      :  ~8mm
     *   TOTAL          : ~192mm ✓
     */
    .cert-layout {
      position: relative;
      z-index: 3;
      width: 287mm;
      margin-left: 5mm;
      border-collapse: collapse;
      table-layout: fixed;
    }

    /* ── Header ── */
    .header-row>td {
      background: #ffffff;
      vertical-align: middle;
      text-align: center;
      padding: 5mm 18mm 4mm;
      border-bottom: 2px solid #1a2b4c;
    }

    .header-municipio {
      font-size: 8pt;
      font-weight: 300;
      color: #666;
      letter-spacing: 2.5px;
      text-transform: uppercase;
    }

    .header-secretaria {
      font-size: 13pt;
      font-weight: 700;
      color: #1a2b4c;
      letter-spacing: 0.3px;
      margin-top: 1.5mm;
    }

    .header-divider {
      width: 40mm;
      height: 2px;
      background: #1a2b4c;
      margin: 2mm auto 0;
    }

    /* ── Título ── */
    .title-row>td {
      text-align: center;
      padding: 4mm 18mm 1.5mm;
      background: #ffffff;
    }

    .title-word {
      font-family: Times, "Times New Roman", serif;
      font-size: 38pt;
      font-weight: 700;
      color: #1a2b4c;
      letter-spacing: 10px;
      text-transform: uppercase;
      line-height: 1.1;
    }

    .title-sub {
      font-size: 9.5pt;
      font-weight: 300;
      color: #777;
      letter-spacing: 4px;
      text-transform: uppercase;
      margin-top: 1.5mm;
    }

    /* ── Separador ── */
    .orn-row>td {
      text-align: center;
      padding: 1mm 18mm 2mm;
    }

    .orn-line {
      width: 80mm;
      height: 1px;
      background: #ccc;
      margin: 0 auto;
    }

    /* ── Conteúdo principal ── */
    .main-row>td {
      vertical-align: middle;
      text-align: center;
      padding: 18mm 18mm 16mm;
      background: #ffffff;
    }

    .certifica-text {
      font-size: 9.5pt;
      font-weight: 300;
      color: #888;
      letter-spacing: 2.5px;
      text-transform: uppercase;
      margin-bottom: 3mm;
    }

    .banner-name {
      font-family: Times, "Times New Roman", serif;
      font-size: 32pt;
      font-weight: 700;
      color: #1a2b4c;
      letter-spacing: 1px;
      margin-bottom: 3mm;
      border-bottom: 2px solid #1a2b4c;
      padding-bottom: 2mm;
      display: inline-block;
    }

    .participou-text {
      font-size: 10pt;
      font-weight: 300;
      color: #555;
      margin-bottom: 2.5mm;
    }

    .evento-titulo {
      font-size: 14pt;
      font-weight: 600;
      color: #1a2b4c;
      margin-bottom: 4mm;
      line-height: 1.4;
    }

    /* Detalhes (carga horária / data) */
    .detalhes-wrap {
      margin-bottom: 5mm;
    }

    .detalhes-table {
      border-collapse: collapse;
      margin: 0 auto;
    }

    .detalhes-table td {
      vertical-align: middle;
      padding: 0 2mm;
    }

    .det-icon {
      width: 16px;
      text-align: center;
    }

    .det-text {
      font-size: 9.5pt;
      color: #444;
    }

    .det-text strong {
      color: #1a2b4c;
    }

    .det-sep {
      color: #bbb;
      padding: 0 2mm;
      font-size: 12pt;
    }

    .reconhece-wrap {
      width: 180mm;
      border-collapse: collapse;
      margin: 0 auto;
    }

    .reconhece-wrap td {
      border-top: 1px solid #eee;
      padding-top: 2mm;
      text-align: center;
    }

    .reconhecimento-text {
      font-size: 9pt;
      font-style: italic;
      color: #777;
      line-height: 1.6;
    }

    /* ── Verificação de autenticidade ── */
    .verif-row>td {
      background: #f9f9f9;
      vertical-align: middle;
      padding: 4mm 18mm;
      border-top: 1px solid #e0e0e0;
      text-align: center;
    }

    .verif-outer {
      width: 100%;
      border-collapse: collapse;
    }

    .verif-outer>tr>td {
      padding: 0;
      text-align: center;
    }

    .verif-box {
      display: inline-table;
      width: 110mm;
      border-collapse: collapse;
      margin: 0 auto;
      border: 1px solid #c8d0dc;
      background: #ffffff;
    }

    .verif-header {
      background: #1a2b4c;
      padding: 1.5mm 3mm;
    }

    .verif-header-text {
      font-size: 7.5pt;
      font-weight: 600;
      color: #ffffff;
      text-transform: uppercase;
      letter-spacing: 1px;
      text-align: center;
    }

    .verif-body td {
      vertical-align: middle;
    }

    .verif-info {
      padding: 2.5mm 3mm;
      vertical-align: top;
    }

    .verif-label {
      font-size: 5.5pt;
      color: #999;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      margin-bottom: 0.5mm;
    }

    .verif-code {
      font-family: Courier, "Courier New", monospace;
      font-size: 7pt;
      font-weight: 600;
      color: #1a2b4c;
      word-break: break-all;
      margin-bottom: 1.5mm;
      letter-spacing: 0.5px;
    }

    .verif-url {
      font-size: 5.5pt;
      color: #777;
      word-break: break-all;
    }

    .verif-qr {
      width: 24mm;
      text-align: center;
      padding: 2.5mm 2mm;
      vertical-align: middle;
      border-left: 1px solid #e0e0e0;
    }

    .verif-qr svg {
      width: 65px;
      height: 65px;
    }

    .verif-qr-label {
      font-size: 5.5pt;
      color: #999;
      margin-top: 1mm;
    }

    /* ── Rodapé ── */
    .footer-row>td {
      background: #ffffff;
      vertical-align: middle;
      padding: 2.5mm 18mm;
      border-top: 1px solid #e0e0e0;
    }

    .footer-table {
      width: 100%;
      border-collapse: collapse;
    }

    .footer-table td {
      font-size: 6.5pt;
      color: #aaa;
      vertical-align: middle;
    }

    .footer-left {
      text-align: left;
    }

    .footer-right {
      text-align: right;
    }
  </style>
</head>

<body>
  <div class="page">

    <div class="border-page"></div>

    <!-- Marca d'água -->
    <div class="watermark">
      <?php if (!empty($brasaoBase64)): ?>
        <img src="<?= $brasaoBase64 ?>" alt="">
      <?php else: ?>
        <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
          <circle cx="100" cy="100" r="92" fill="none" stroke="#1a2b4c" stroke-width="4" />
          <circle cx="100" cy="100" r="75" fill="none" stroke="#1a2b4c" stroke-width="1.5" />
          <text x="100" y="95" text-anchor="middle" font-size="28" fill="#1a2b4c" font-family="Helvetica"
            font-weight="bold">AVA</text>
          <text x="100" y="115" text-anchor="middle" font-size="10" fill="#1a2b4c" font-family="Helvetica"
            letter-spacing="3">EDUCACAO</text>
        </svg>
      <?php endif; ?>
    </div>

    <table class="cert-layout">

      <!-- HEADER -->
      <tr class="header-row">
        <td>
          <div class="header-secretaria pt-5"><?= htmlspecialchars($secretaria ?? 'Ambiente Virtual de Aprendizagem') ?>
          </div>
          <div class="header-municipio"><?= htmlspecialchars($municipio ?? '') ?></div>
          <!-- <div class="header-divider"></div> -->
        </td>
      </tr>

      <!-- TÍTULO -->
      <tr class="title-row">
        <td>
          <div class="title-word">Certificado</div>
          <div class="title-sub">
            <?= $tipo === 'jornada' ? 'de Conclus&#227;o de Jornada de Forma&#231;&#227;o' : 'de Participa&#231;&#227;o' ?>
          </div>
        </td>
      </tr>

      <!-- SEPARADOR -->
      <tr class="orn-row">
        <td>
          <div class="orn-line"></div>
        </td>
      </tr>

      <!-- CONTEÚDO PRINCIPAL -->
      <tr class="main-row">
        <td>
          <div class="certifica-text">Certificamos que</div>

          <div class="banner-name"><?= htmlspecialchars($nomeParticipante) ?></div>

          <div class="participou-text">
            <?= $tipo === 'jornada' ? 'concluiu com &#234;xito a jornada de forma&#231;&#227;o' : 'participou do evento' ?>
          </div>

          <div class="evento-titulo"><?= htmlspecialchars($titulo) ?></div>

          <?php if (!empty($cargaHoraria) || !empty($dataEmissaoFormatada)): ?>
            <div class="detalhes-wrap">
              <table class="detalhes-table">
                <tr>
                  <?php if (!empty($cargaHoraria)): ?>
                    <td class="det-icon">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#1a2b4c" stroke-width="2"
                        xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="6" x2="12" y2="13" stroke-linecap="round" />
                        <line x1="12" y1="13" x2="16" y2="15" stroke-linecap="round" />
                      </svg>
                    </td>
                    <td class="det-text">
                      carga hor&#225;ria de <strong><?= (int) $cargaHoraria ?>
                        hora<?= $cargaHoraria > 1 ? 's' : '' ?></strong>
                    </td>
                  <?php endif; ?>
                  <?php if (!empty($cargaHoraria) && !empty($dataEmissaoFormatada)): ?>
                    <td class="det-sep">|</td>
                  <?php endif; ?>
                  <?php if (!empty($dataEmissaoFormatada)): ?>
                    <td class="det-icon">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#1a2b4c" stroke-width="2"
                        xmlns="http://www.w3.org/2000/svg">
                        <rect x="3" y="4" width="18" height="17" rx="2" />
                        <line x1="3" y1="9" x2="21" y2="9" />
                        <line x1="8" y1="2" x2="8" y2="6" stroke-linecap="round" />
                        <line x1="16" y1="2" x2="16" y2="6" stroke-linecap="round" />
                      </svg>
                    </td>
                    <td class="det-text">emitido em <?= htmlspecialchars($dataEmissaoFormatada) ?></td>
                  <?php endif; ?>
                </tr>
              </table>
            </div>
          <?php endif; ?>

          <table class="reconhece-wrap">
            <tr>
              <td>
                <div class="reconhecimento-text">
                  Em reconhecimento ao seu compromisso com a valoriza&#231;&#227;o profissional<br>
                  e com a melhoria da qualidade da educa&#231;&#227;o no munic&#237;pio.
                </div>
              </td>
            </tr>
          </table>
        </td>
      </tr>

      <!-- VERIFICAÇÃO DE AUTENTICIDADE -->
      <tr class="verif-row">
        <td>
          <table class="verif-outer">
            <tr>
              <td>
                <table class="verif-box">
                  <tr>
                    <td colspan="2" class="verif-header">
                      <div class="verif-header-text">Verifica&#231;&#227;o de Autenticidade</div>
                    </td>
                  </tr>
                  <tr class="verif-body">
                    <td class="verif-info">
                      <div class="verif-label">C&#243;digo de Verifica&#231;&#227;o</div>
                      <div class="verif-code"><?= htmlspecialchars($codigoCertificado) ?></div>
                      <div class="verif-label">Acesse para validar</div>
                      <div class="verif-url"><?= htmlspecialchars($urlVerificacao) ?></div>
                    </td>
                    <td class="verif-qr">
                      <?php if (!empty($qrCodeSvg)): ?>
                        <img src="data:image/svg+xml;base64,<?= base64_encode($qrCodeSvg) ?>" width="65" height="65"
                          alt="QR Code">
                      <?php endif; ?>
                      <div class="verif-qr-label">Escanear</div>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>
          </table>
        </td>
      </tr>

      <!-- RODAPÉ -->
      <tr class="footer-row">
        <td>
          <table class="footer-table">
            <tr>
              <td class="footer-left">AVA &mdash; Ambiente Virtual de Aprendizagem</td>
              <td class="footer-right">Emitido em <?= htmlspecialchars($dataEmissaoFormatada ?? '') ?></td>
            </tr>
          </table>
        </td>
      </tr>

    </table>
  </div>
</body>

</html>