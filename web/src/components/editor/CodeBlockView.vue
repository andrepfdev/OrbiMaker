<script setup lang="ts">
import { computed } from 'vue'
import { NodeViewWrapper, NodeViewContent, nodeViewProps } from '@tiptap/vue-3'

const props = defineProps(nodeViewProps)

const arquivo = computed<string>({
  get: () => (props.node.attrs.arquivo as string | null) ?? '',
  set: (v: string) => props.updateAttributes({ arquivo: v.trim() || null }),
})

const lang = computed(() => (props.node.attrs.language as string) || 'cpp')
</script>

<template>
  <NodeViewWrapper class="cod cod--editor">
    <div class="cod-bar" contenteditable="false">
      <span class="cod-bar__arquivo">
        <span class="cod-bar__dot" />
        <input
          v-model="arquivo"
          class="cod-bar__input"
          type="text"
          spellcheck="false"
          autocomplete="off"
          placeholder="arquivo.ino"
          @mousedown.stop
          @keydown.stop
        />
      </span>
      <span class="cod-bar__lang">{{ lang }}</span>
    </div>
    <pre><NodeViewContent as="code" :class="`language-${lang} hljs`" /></pre>
  </NodeViewWrapper>
</template>

<style scoped>
.cod--editor {
  margin: 18px 0;
  border: 1px solid #e6e2f5;
  border-radius: 12px;
  overflow: hidden;
  background: #1b1b2e;
}
.cod--editor .cod-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 7px 12px;
  background: #14142a;
  border-bottom: 1px solid #2a2a45;
  user-select: none;
}
.cod--editor .cod-bar__arquivo {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  flex: 1;
  min-width: 0;
}
.cod--editor .cod-bar__dot {
  width: 9px;
  height: 9px;
  border-radius: 999px;
  background: var(--orbi-cyan, #00bcd4);
  box-shadow: 0 0 8px rgba(0, 188, 212, 0.6);
  flex: none;
}
.cod--editor .cod-bar__input {
  flex: 1;
  min-width: 0;
  background: transparent;
  border: 0;
  outline: none;
  color: #c9c6e6;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 12px;
  font-weight: 600;
}
.cod--editor .cod-bar__input::placeholder {
  color: #5b5b82;
}
.cod--editor .cod-bar__lang {
  font-family: ui-monospace, Menlo, Consolas, monospace;
  font-size: 11px;
  color: #7b7ba3;
  flex: none;
}
.cod--editor pre {
  margin: 0;
  padding: 14px 16px;
  overflow-x: auto;
}
.cod--editor pre :deep(code) {
  background: none;
  color: #e6e4f5;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 13px;
  line-height: 1.6;
  white-space: pre;
}
</style>
