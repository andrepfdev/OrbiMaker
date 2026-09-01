#!/usr/bin/env bash
# Gera o PDF da apresentação Orbi Maker a partir de index.html usando o Chrome headless.
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
OUT="$DIR/Orbi-Maker-Apresentacao.pdf"

google-chrome \
  --headless=new \
  --disable-gpu \
  --no-sandbox \
  --no-pdf-header-footer \
  --print-to-pdf="$OUT" \
  --virtual-time-budget=10000 \
  "file://$DIR/index.html"

echo "PDF gerado em: $OUT"
