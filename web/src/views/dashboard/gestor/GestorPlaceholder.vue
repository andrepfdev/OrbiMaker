<script setup lang="ts">
defineProps<{
  icon: string
  titulo: string
  descricao: string
}>()
</script>

<template>
  <div class="flex flex-col items-center justify-center text-center py-24 px-6 bg-white rounded-2xl shadow-sm">
    <div class="rounded-full flex items-center justify-center h-16 w-16 mb-4 bg-amber-50">
      <i :class="[icon, 'text-2xl text-amber-500']" />
    </div>
    <h2 class="text-lg font-bold text-[#3C3F41] mb-2">{{ titulo }}</h2>
    <p class="text-sm text-[#6A737C] max-w-md mb-3">{{ descricao }}</p>
    <span class="text-xs font-semibold uppercase tracking-wide text-amber-600 bg-amber-50 px-3 py-1 rounded-full">
      Em construção
    </span>
  </div>
</template>
