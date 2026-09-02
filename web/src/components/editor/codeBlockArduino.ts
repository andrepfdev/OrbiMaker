import CodeBlockLowlight from '@tiptap/extension-code-block-lowlight'
import { VueNodeViewRenderer } from '@tiptap/vue-3'
import CodeBlockView from './CodeBlockView.vue'

/**
 * Bloco de código do Orbi Maker: CodeBlockLowlight (realce via lowlight/highlight.js)
 * + o atributo `arquivo` que faz round-trip com `data-arquivo` no <pre>, batendo
 * com o markup do conteúdo semeado e com o que o ConteudoAula (visão do aluno) lê:
 *
 *   <pre data-arquivo="piscar.ino"><code class="language-cpp">…</code></pre>
 *
 * A barrinha com o nome do arquivo é renderizada por CodeBlockView.vue (NodeView).
 */
export const CodeBlockArduino = CodeBlockLowlight.extend({
  addAttributes() {
    return {
      ...this.parent?.(),
      arquivo: {
        default: null,
        parseHTML: (el: HTMLElement) => el.getAttribute('data-arquivo'),
        renderHTML: (attrs: Record<string, unknown>) =>
          attrs.arquivo ? { 'data-arquivo': attrs.arquivo as string } : {},
      },
    }
  },

  addNodeView() {
    return VueNodeViewRenderer(CodeBlockView)
  },
})
