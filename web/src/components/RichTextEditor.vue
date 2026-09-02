<script setup lang="ts">
import { watch, onBeforeUnmount } from 'vue'
import { useEditor, EditorContent } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import TextAlign from '@tiptap/extension-text-align'
import Underline from '@tiptap/extension-underline'
import Link from '@tiptap/extension-link'
import Placeholder from '@tiptap/extension-placeholder'
import Image from '@tiptap/extension-image'
import { createLowlight } from 'lowlight'
import cpp from 'highlight.js/lib/languages/cpp'
import { CodeBlockArduino } from './editor/codeBlockArduino'

const lowlight = createLowlight()
lowlight.register('cpp', cpp)
lowlight.register('arduino', cpp)

const props = defineProps<{
  modelValue: string
  placeholder?: string
  disabled?: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const editor = useEditor({
  content: props.modelValue,
  editable: !props.disabled,
  extensions: [
    StarterKit.configure({
      heading: { levels: [2, 3] },
      link: false,
      underline: false,
      codeBlock: false,
    }),
    CodeBlockArduino.configure({
      lowlight,
      defaultLanguage: 'cpp',
    }),
    TextAlign.configure({
      types: ['heading', 'paragraph'],
    }),
    Underline,
    Link.configure({
      openOnClick: false,
      HTMLAttributes: { class: 'editor-link' },
    }),
    Placeholder.configure({
      placeholder: props.placeholder ?? 'Escreva o conteúdo aqui...',
    }),
    Image.configure({
      inline: true,
      allowBase64: true,
    }),
  ],
  onUpdate: ({ editor: e }) => {
    emit('update:modelValue', e.getHTML())
  },
})

watch(() => props.modelValue, (val) => {
  if (editor.value && editor.value.getHTML() !== val) {
    editor.value.commands.setContent(val, { emitUpdate: false })
  }
})

watch(() => props.disabled, (val) => {
  editor.value?.setEditable(!val)
})

onBeforeUnmount(() => {
  editor.value?.destroy()
})

function setLink() {
  if (!editor.value) return
  const previousUrl = editor.value.getAttributes('link').href
  const url = window.prompt('URL do link:', previousUrl)
  if (url === null) return
  if (url === '') {
    editor.value.chain().focus().extendMarkRange('link').unsetLink().run()
    return
  }
  editor.value.chain().focus().extendMarkRange('link').setLink({ href: url }).run()
}

function addImage() {
  if (!editor.value) return
  const input = document.createElement('input')
  input.type = 'file'
  input.accept = 'image/*'
  input.onchange = () => {
    const file = input.files?.[0]
    if (!file) return
    const reader = new FileReader()
    reader.onload = () => {
      const src = reader.result as string
      editor.value?.chain().focus().setImage({ src }).run()
    }
    reader.readAsDataURL(file)
  }
  input.click()
}
</script>

<template>
  <div class="rich-editor" :class="{ 'is-disabled': disabled }">
    <!-- Toolbar -->
    <div v-if="editor" class="rich-editor__toolbar">
      <!-- Text style group -->
      <div class="toolbar-group">
        <button
          type="button"
          class="toolbar-btn text-btn"
          :class="{ active: editor.isActive('bold') }"
          title="Negrito"
          @click="editor.chain().focus().toggleBold().run()"
          style="font-weight: 800"
        >
          N
        </button>
        <button
          type="button"
          class="toolbar-btn text-btn"
          :class="{ active: editor.isActive('italic') }"
          title="Itálico"
          @click="editor.chain().focus().toggleItalic().run()"
          style="font-style: italic"
        >
          I
        </button>
        <button
          type="button"
          class="toolbar-btn text-btn"
          :class="{ active: editor.isActive('underline') }"
          title="Sublinhado"
          @click="editor.chain().focus().toggleUnderline().run()"
          style="text-decoration: underline"
        >
          U
        </button>
        <button
          type="button"
          class="toolbar-btn text-btn"
          :class="{ active: editor.isActive('strike') }"
          title="Tachado"
          @click="editor.chain().focus().toggleStrike().run()"
          style="text-decoration: line-through"
        >
          S
        </button>
      </div>

      <span class="toolbar-divider" />

      <!-- Headings -->
      <div class="toolbar-group">
        <button
          type="button"
          class="toolbar-btn text-btn"
          :class="{ active: editor.isActive('heading', { level: 2 }) }"
          title="Título"
          @click="editor.chain().focus().toggleHeading({ level: 2 }).run()"
        >
          H2
        </button>
        <button
          type="button"
          class="toolbar-btn text-btn"
          :class="{ active: editor.isActive('heading', { level: 3 }) }"
          title="Subtítulo"
          @click="editor.chain().focus().toggleHeading({ level: 3 }).run()"
        >
          H3
        </button>
      </div>

      <span class="toolbar-divider" />

      <!-- Lists -->
      <div class="toolbar-group">
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive('bulletList') }"
          title="Lista com marcadores"
          @click="editor.chain().focus().toggleBulletList().run()"
        >
          <i class="pi pi-list" />
        </button>
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive('orderedList') }"
          title="Lista numerada"
          @click="editor.chain().focus().toggleOrderedList().run()"
        >
          <i class="pi pi-list-check" />
        </button>
      </div>

      <span class="toolbar-divider" />

      <!-- Alignment -->
      <div class="toolbar-group">
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive({ textAlign: 'left' }) }"
          title="Alinhar à esquerda"
          @click="editor.chain().focus().setTextAlign('left').run()"
        >
          <i class="pi pi-align-left" />
        </button>
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive({ textAlign: 'center' }) }"
          title="Centralizar"
          @click="editor.chain().focus().setTextAlign('center').run()"
        >
          <i class="pi pi-align-center" />
        </button>
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive({ textAlign: 'right' }) }"
          title="Alinhar à direita"
          @click="editor.chain().focus().setTextAlign('right').run()"
        >
          <i class="pi pi-align-right" />
        </button>
      </div>

      <span class="toolbar-divider" />

      <!-- Extras -->
      <div class="toolbar-group">
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive('blockquote') }"
          title="Citação"
          @click="editor.chain().focus().toggleBlockquote().run()"
        >
          <i class="pi pi-comment" />
        </button>
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive('link') }"
          title="Link"
          @click="setLink"
        >
          <i class="pi pi-link" />
        </button>
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive('image') }"
          title="Imagem"
          @click="addImage"
        >
          <i class="pi pi-image" />
        </button>
        <button
          type="button"
          class="toolbar-btn"
          title="Linha horizontal"
          @click="editor.chain().focus().setHorizontalRule().run()"
        >
          <i class="pi pi-minus" />
        </button>
      </div>

      <span class="toolbar-divider" />

      <!-- Código -->
      <div class="toolbar-group">
        <button
          type="button"
          class="toolbar-btn text-btn"
          :class="{ active: editor.isActive('code') }"
          title="Código em linha"
          @click="editor.chain().focus().toggleCode().run()"
        >
          &lt;/&gt;
        </button>
        <button
          type="button"
          class="toolbar-btn"
          :class="{ active: editor.isActive('codeBlock') }"
          title="Bloco de código"
          @click="editor.chain().focus().toggleCodeBlock().run()"
        >
          <i class="pi pi-code" />
        </button>
      </div>

      <span class="toolbar-divider" />

      <!-- Undo / Redo -->
      <div class="toolbar-group">
        <button
          type="button"
          class="toolbar-btn"
          title="Desfazer"
          :disabled="!editor.can().undo()"
          @click="editor.chain().focus().undo().run()"
        >
          <i class="pi pi-undo" />
        </button>
        <button
          type="button"
          class="toolbar-btn"
          title="Refazer"
          :disabled="!editor.can().redo()"
          @click="editor.chain().focus().redo().run()"
        >
          <i class="pi pi-replay" />
        </button>
      </div>
    </div>

    <!-- Editor content -->
    <EditorContent :editor="editor" class="rich-editor__content" />
  </div>
</template>

<style scoped>
.rich-editor {
  border: 1px solid #E5E7EB;
  border-radius: 10px;
  overflow: hidden;
  background: #fff;
  transition: border-color 0.15s;
}

.rich-editor:focus-within {
  border-color: var(--ring, #6a42c2);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--ring, #6a42c2) 22%, transparent);
}

.rich-editor.is-disabled {
  opacity: 0.6;
  pointer-events: none;
}

.rich-editor__toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 2px;
  padding: 8px 12px;
  border-bottom: 1px solid #F3F4F6;
  background: #FAFAFA;
}

.toolbar-group {
  display: flex;
  align-items: center;
  gap: 1px;
}

.toolbar-divider {
  width: 1px;
  height: 20px;
  background: #E5E7EB;
  margin: 0 6px;
  flex-shrink: 0;
}

.toolbar-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: none;
  background: transparent;
  border-radius: 6px;
  cursor: pointer;
  color: #6B7280;
  font-size: 13px;
  transition: all 0.12s;
}

.toolbar-btn:hover {
  background: #E5E7EB;
  color: #111827;
}

.toolbar-btn.active {
  background: var(--secondary, #f2effc);
  color: var(--secondary-foreground, #4b2e8a);
}

.toolbar-btn:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.toolbar-btn.text-btn {
  font-weight: 700;
  font-size: 12px;
  font-family: 'Inter', sans-serif;
  letter-spacing: -0.02em;
}

.rich-editor__content {
  min-height: 280px;
}

.rich-editor__content :deep(.tiptap) {
  padding: 16px 20px;
  min-height: 280px;
  outline: none;
  font-size: 14px;
  line-height: 1.7;
  color: #374151;
}

.rich-editor__content :deep(.tiptap p.is-editor-empty:first-child::before) {
  content: attr(data-placeholder);
  float: left;
  color: #9CA3AF;
  pointer-events: none;
  height: 0;
}

.rich-editor__content :deep(.tiptap h2) {
  font-size: 1.35em;
  font-weight: 700;
  color: #111827;
  margin: 1em 0 0.4em;
}

.rich-editor__content :deep(.tiptap h3) {
  font-size: 1.15em;
  font-weight: 600;
  color: #1F2937;
  margin: 0.8em 0 0.3em;
}

.rich-editor__content :deep(.tiptap ul) {
  list-style-type: disc;
  padding-left: 1.5em;
  margin: 0.5em 0;
}

.rich-editor__content :deep(.tiptap ol) {
  list-style-type: decimal;
  padding-left: 1.5em;
  margin: 0.5em 0;
}

.rich-editor__content :deep(.tiptap li) {
  margin: 0.2em 0;
}

.rich-editor__content :deep(.tiptap blockquote) {
  border-left: 3px solid #6A42C2;
  padding-left: 1em;
  margin: 0.8em 0;
  color: #6B7280;
  font-style: italic;
}

.rich-editor__content :deep(.tiptap hr) {
  border: none;
  border-top: 1px solid #E5E7EB;
  margin: 1.2em 0;
}

.rich-editor__content :deep(.tiptap a),
.rich-editor__content :deep(.tiptap .editor-link) {
  color: #6A42C2;
  text-decoration: underline;
  cursor: pointer;
}

.rich-editor__content :deep(.tiptap p) {
  margin: 0.4em 0;
}

.rich-editor__content :deep(.tiptap img) {
  max-width: 100%;
  height: auto;
  border-radius: 8px;
  margin: 1em 0;
}

/* Código em linha (mark `code`) */
.rich-editor__content :deep(.tiptap code:not(.hljs)) {
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 0.88em;
  background: #f2effc;
  color: #4b2e8a;
  padding: 1px 6px;
  border-radius: 5px;
}

/* Bloco de código — realce (mesmo tema do ConteudoAula do aluno) */
.rich-editor__content :deep(.hljs-keyword),
.rich-editor__content :deep(.hljs-built_in) { color: #c792ea; }
.rich-editor__content :deep(.hljs-type) { color: #82aaff; }
.rich-editor__content :deep(.hljs-number),
.rich-editor__content :deep(.hljs-literal) { color: #f78c6c; }
.rich-editor__content :deep(.hljs-string) { color: #c3e88d; }
.rich-editor__content :deep(.hljs-comment) { color: #7b7ba3; font-style: italic; }
.rich-editor__content :deep(.hljs-title),
.rich-editor__content :deep(.hljs-title.function_) { color: #82e9de; }
.rich-editor__content :deep(.hljs-params) { color: #e6e4f5; }
.rich-editor__content :deep(.hljs-meta) { color: #ffcb6b; }
</style>
