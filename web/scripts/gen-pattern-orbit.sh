#!/usr/bin/env bash
#
# gen-pattern-orbit.sh — regenera web/public/orbi/pattern-orbit.svg com o Codex CLI.
#
# O pattern-orbit.svg é a marca d'água decorativa das faixas de cabeçalho do AVA
# (AvaTrilhasView, AvaHomeView, AvaPerfilView, AvaEventos…). Ele entra como
#   background-image: url('/orbi/pattern-orbit.svg')
#   background-size: cover;  mix-blend-mode: multiply;  opacity: .1 (mobile) / .3 (desktop)
#   -webkit-mask-image: linear-gradient(to right, transparent, black)   ← some pela esquerda
#
# Ou seja: precisa funcionar MUITO apagado, esticado em "cover" atrás de texto,
# aparecendo só no terço direito da faixa. Detalhe fino some — poucas formas
# limpas rendem mais.
#
# Uso:
#   ./scripts/gen-pattern-orbit.sh                     # regenera com o brief padrão
#   ./scripts/gen-pattern-orbit.sh "mais minimalista, só os anéis, sem estrelas"
#   DRY_RUN=1 ./scripts/gen-pattern-orbit.sh           # só mostra o prompt e sai
#
# Requer: codex CLI (https://github.com/openai/codex) no PATH.
# O Codex escreve SVG (é código) — não gera raster. Se você quiser uma arte
# PINTADA (PNG/WebP), leve o mesmo brief abaixo para um modelo de imagem e salve
# como /orbi/pattern-orbit.webp, depois troque a extensão nos .vue que usam o arquivo.

set -euo pipefail

# ── Caminhos ──────────────────────────────────────────────────────────────────
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
WEB_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
TARGET="public/orbi/pattern-orbit.svg"           # relativo a WEB_DIR
ABS_TARGET="$WEB_DIR/$TARGET"

EXTRA_DIRECTION="${*:-}"

# ── Brief de arte ────────────────────────────────────────────────────────────
read -r -d '' PROMPT <<PROMPT_EOF || true
Reescreva o arquivo ${TARGET} (um único SVG, sem assets externos) com uma nova
marca d'água decorativa "campo orbital" para as faixas de cabeçalho do AVA Orbi Maker.

CONTEXTO DE USO (não mude o CSS, só o arquivo):
- Entra como background-image com background-size: cover numa faixa de ~1100x280px.
- Renderiza com mix-blend-mode: multiply e opacity entre 0.1 e 0.3.
- Uma máscara linear-gradient(to right, transparent, black) faz o desenho surgir
  só a partir do meio para a direita. Então concentre o peso visual à DIREITA;
  o lado esquerdo pode ser quase vazio.
- Fica ATRÁS de texto — precisa ser legível a 10% de opacidade. Poucas formas
  grandes e limpas > muitos detalhes finos.

DIREÇÃO VISUAL:
- Motivo: órbitas. 2 ou 3 anéis concêntricos (stroke, não preenchidos) formando
  um sistema orbital deslocado para o canto direito, um nó "planeta" sólido sobre
  um dos anéis, e um punhado (5 a 8) de estrelinhas (círculos pequenos) espalhadas.
  Opcional: 1 ou 2 arcos de trajetória finíssimos cruzando a arte.
- Geometria vetorial nítida e intencional. Nada de linha "desenhada à mão",
  nada de turbulência/grão, nada de filtros que dependam de referência externa,
  nada de <image>, nada de fontes.
- PALETA — estritamente a marca (o produto é roxo + amarelo; NÃO use ciano):
    roxo   #6a42c2   (anéis e traços principais)
    amarelo #ffc107  (o nó "planeta" e 1 ou 2 estrelas de destaque)
    navy   #1b1b4b   (estrelas secundárias / tom de apoio, bem sutil)
  Use opacidades internas (0.15–0.6) para dar profundidade — o multiply + opacity
  externos vão apagar tudo de novo, então pode ousar aqui.
- viewBox="0 0 480 480", sem width/height fixos (deixa o cover escalar).
- stroke-width entre 1.2 e 2.2. Sem stroke pontilhado.
- Arquivo final abaixo de 3 KB, indentado, um elemento por linha.

Antes de sobrescrever, salve o atual como ${TARGET}.bak (só se ainda não existir).
Entregue só o arquivo novo — sem comentários no SVG, sem explicação em prosa.
${EXTRA_DIRECTION:+DIREÇÃO EXTRA DO USUÁRIO: ${EXTRA_DIRECTION}}
PROMPT_EOF

# ── Execução ────────────────────────────────────────────────────────────────
if [[ "${DRY_RUN:-0}" == "1" ]]; then
  printf '%s\n' "$PROMPT"
  exit 0
fi

if ! command -v codex >/dev/null 2>&1; then
  echo "erro: 'codex' não está no PATH. Instale o Codex CLI ou rode com DRY_RUN=1 para copiar o prompt." >&2
  exit 1
fi

echo "▶ Gerando $TARGET com o Codex (cwd: $WEB_DIR)…"
[[ -n "$EXTRA_DIRECTION" ]] && echo "  direção extra: $EXTRA_DIRECTION"

cd "$WEB_DIR"
codex exec \
  --cd "$WEB_DIR" \
  --sandbox workspace-write \
  "$PROMPT"

# ── Pós-checagem ────────────────────────────────────────────────────────────
echo
if [[ -f "$ABS_TARGET" ]] && head -c 5 "$ABS_TARGET" | grep -q "<svg\|<?xml"; then
  echo "✓ $TARGET atualizado ($(wc -c < "$ABS_TARGET") bytes)."
  [[ -f "$ABS_TARGET.bak" ]] && echo "  backup do anterior em $TARGET.bak"
  echo "  confira no navegador: qualquer página do AVA (a faixa do topo)."
  echo "  git diff -- $TARGET   para revisar."
else
  echo "⚠ $TARGET não parece um SVG válido — revise a saída do Codex acima." >&2
  exit 1
fi
