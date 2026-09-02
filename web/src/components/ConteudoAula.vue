<script setup lang="ts">
import { ref, onMounted, watch, nextTick } from 'vue'
import hljs from 'highlight.js/lib/core'
import cpp from 'highlight.js/lib/languages/cpp'
import { safeHtml } from '@/composables/useSafeHtml'

hljs.registerLanguage('cpp', cpp)
hljs.registerLanguage('arduino', cpp)

const props = defineProps<{ html: string | null | undefined }>()

const root = ref<HTMLElement | null>(null)

function baixar(nome: string, conteudo: string) {
  const blob = new Blob([conteudo], { type: 'text/plain;charset=utf-8' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = nome
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

async function copiar(texto: string, btn: HTMLButtonElement) {
  try {
    await navigator.clipboard.writeText(texto)
    const antes = btn.textContent
    btn.textContent = 'Copiado!'
    btn.classList.add('cod-bar__btn--ok')
    setTimeout(() => {
      btn.textContent = antes
      btn.classList.remove('cod-bar__btn--ok')
    }, 1600)
  } catch {
    /* clipboard indisponível — silencioso */
  }
}

function realcar() {
  const el = root.value
  if (!el) return

  el.querySelectorAll<HTMLElement>('pre > code').forEach((code) => {
    const pre = code.parentElement as HTMLElement
    if (pre.dataset.enhanced === '1') return
    pre.dataset.enhanced = '1'

    // linguagem: da classe language-xxx, senão cpp
    const cand = code.className.match(/language-(\w+)/)?.[1]
    const lang = cand && hljs.getLanguage(cand) ? cand : 'cpp'
    code.classList.add('hljs')
    try {
      code.innerHTML = hljs.highlight(code.textContent ?? '', { language: lang }).value
    } catch {
      /* mantém texto puro */
    }

    const arquivo = pre.dataset.arquivo || 'codigo.ino'
    const fonte = code.textContent ?? ''

    const bar = document.createElement('div')
    bar.className = 'cod-bar'
    bar.innerHTML =
      `<span class="cod-bar__arquivo"><span class="cod-bar__dot"></span>${arquivo}</span>` +
      `<span class="cod-bar__acoes">` +
      `<button type="button" class="cod-bar__btn" data-acao="copiar">Copiar</button>` +
      `<button type="button" class="cod-bar__btn cod-bar__btn--baixar" data-acao="baixar">Baixar .ino</button>` +
      `</span>`

    bar.querySelector('[data-acao="copiar"]')!.addEventListener('click', (e) =>
      copiar(fonte, e.currentTarget as HTMLButtonElement),
    )
    bar.querySelector('[data-acao="baixar"]')!.addEventListener('click', () => baixar(arquivo, fonte))

    const wrap = document.createElement('div')
    wrap.className = 'cod'
    pre.replaceWith(wrap)
    wrap.appendChild(bar)
    wrap.appendChild(pre)
  })
}

onMounted(() => nextTick(realcar))
watch(() => props.html, () => nextTick(realcar))
</script>

<template>
  <div ref="root" class="prose-content" v-html="safeHtml(html)" />
</template>

<style scoped>
.prose-content { font-size: 15px; line-height: 1.8; color: var(--card-foreground, #3c3f41); }
.prose-content :deep(h2) { font-size: 20px; font-weight: 700; color: #0c0d0e; margin: 24px 0 10px; font-family: 'Poppins', sans-serif; }
.prose-content :deep(h3) { font-size: 16px; font-weight: 700; color: #0c0d0e; margin: 22px 0 8px; font-family: 'Poppins', sans-serif; }
.prose-content :deep(p) { margin-bottom: 16px; }
.prose-content :deep(ul), .prose-content :deep(ol) { margin: 12px 0 16px 24px; }
.prose-content :deep(li) { margin-bottom: 6px; }
.prose-content :deep(blockquote) {
  border-left: 3px solid var(--orbi-purple, #6a42c2);
  padding: 10px 16px; background: #f2effc; border-radius: 0 8px 8px 0;
  color: #4b2e8a; font-style: italic; margin: 16px 0;
}
.prose-content :deep(code:not(.hljs)) {
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 0.88em; background: #f2effc; color: #4b2e8a;
  padding: 1px 6px; border-radius: 5px;
}

/* ---- bloco de código ---- */
.prose-content :deep(.cod) {
  margin: 18px 0;
  border: 1px solid #e6e2f5;
  border-radius: 12px;
  overflow: hidden;
  background: #1b1b2e;
}
.prose-content :deep(.cod-bar) {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 8px 12px;
  background: #14142a;
  border-bottom: 1px solid #2a2a45;
}
.prose-content :deep(.cod-bar__arquivo) {
  display: inline-flex; align-items: center; gap: 8px;
  font-family: ui-monospace, Menlo, Consolas, monospace;
  font-size: 12px; font-weight: 600; color: #c9c6e6;
}
.prose-content :deep(.cod-bar__dot) {
  width: 9px; height: 9px; border-radius: 999px; background: var(--orbi-cyan, #00bcd4);
  box-shadow: 0 0 8px rgba(0, 188, 212, 0.6);
}
.prose-content :deep(.cod-bar__acoes) { display: flex; gap: 6px; }
.prose-content :deep(.cod-bar__btn) {
  border: 1px solid #34335a; background: transparent; color: #c9c6e6;
  font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 7px; cursor: pointer;
}
.prose-content :deep(.cod-bar__btn:hover) { background: #26264a; color: #fff; }
.prose-content :deep(.cod-bar__btn--baixar) {
  border-color: transparent; background: var(--orbi-purple, #6a42c2); color: #fff;
}
.prose-content :deep(.cod-bar__btn--baixar:hover) { background: #5a34ad; }
.prose-content :deep(.cod-bar__btn--ok) { background: #16a34a !important; color: #fff !important; border-color: transparent; }

.prose-content :deep(.cod pre) {
  margin: 0; padding: 14px 16px; overflow-x: auto;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 13px; line-height: 1.6;
}
.prose-content :deep(.cod pre code) {
  background: none; color: #e6e4f5; padding: 0; font-size: inherit;
}

/* highlight.js — tema escuro compacto (roxo/ciano Orbi) */
.prose-content :deep(.hljs-keyword),
.prose-content :deep(.hljs-built_in) { color: #c792ea; }
.prose-content :deep(.hljs-type) { color: #82aaff; }
.prose-content :deep(.hljs-number),
.prose-content :deep(.hljs-literal) { color: #f78c6c; }
.prose-content :deep(.hljs-string) { color: #c3e88d; }
.prose-content :deep(.hljs-comment) { color: #7b7ba3; font-style: italic; }
.prose-content :deep(.hljs-title),
.prose-content :deep(.hljs-title.function_) { color: #82e9de; }
.prose-content :deep(.hljs-params) { color: #e6e4f5; }
.prose-content :deep(.hljs-meta) { color: #ffcb6b; }
</style>
