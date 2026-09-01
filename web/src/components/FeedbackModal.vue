<script setup lang="ts">
import { ref, watch } from 'vue'
import Dialog from 'primevue/dialog'
import Select from 'primevue/select'
import Textarea from 'primevue/textarea'
import InputText from 'primevue/inputtext'
import Button from 'primevue/button'
import { useToast } from 'primevue/usetoast'
import { api } from '@/services/api'

const props = defineProps<{ visible: boolean }>()
const emit = defineEmits<{
    (e: 'update:visible', v: boolean): void
}>()

const toast = useToast()

const tiposOptions = [
    { label: 'Sugestão', value: 'sugestao' },
    { label: 'Elogio',   value: 'elogio'   },
    { label: 'Crítica',  value: 'critica'  },
    { label: 'Outro',    value: 'outro'    },
]

const tipo       = ref('sugestao')
const mensagem   = ref('')
const nome       = ref('')
const email      = ref('')
const aceiteLgpd = ref(false)
const enviando   = ref(false)
const erros      = ref<Record<string, string>>({})

watch(() => props.visible, (v) => {
    if (v) resetForm()
})

function resetForm() {
    tipo.value       = 'sugestao'
    mensagem.value   = ''
    nome.value       = ''
    email.value      = ''
    aceiteLgpd.value = false
    enviando.value   = false
    erros.value      = {}
}

async function enviar() {
    erros.value = {}

    if (!mensagem.value.trim()) {
        erros.value.mensagem = 'A mensagem é obrigatória.'
        return
    }
    if (mensagem.value.trim().length < 10) {
        erros.value.mensagem = 'A mensagem deve ter pelo menos 10 caracteres.'
        return
    }
    if (!aceiteLgpd.value) {
        erros.value.aceite_lgpd = 'Você precisa aceitar os termos antes de enviar.'
        return
    }

    enviando.value = true
    try {
        await api.post('/feedback', {
            tipo:        tipo.value,
            mensagem:    mensagem.value.trim(),
            nome:        nome.value.trim() || null,
            email:       email.value.trim() || null,
            aceite_lgpd: 1,
        })

        toast.add({
            severity: 'success',
            summary:  'Feedback enviado!',
            detail:   'Obrigado pela sua contribuição. Analisaremos em breve.',
            life:     5000,
        })
        emit('update:visible', false)
    } catch (err: unknown) {
        const e = err as Error & { errors?: Record<string, string> }
        if (e.errors) {
            erros.value = e.errors
        } else {
            toast.add({
                severity: 'error',
                summary:  'Erro ao enviar',
                detail:   e.message ?? 'Tente novamente mais tarde.',
                life:     5000,
            })
        }
    } finally {
        enviando.value = false
    }
}
</script>

<template>
    <Dialog
        :visible="props.visible"
        @update:visible="emit('update:visible', $event)"
        modal
        header="Fale conosco"
        :style="{ width: '32rem', maxWidth: '95vw' }"
        :draggable="false"
    >
        <div class="flex flex-col gap-4 pt-1">
            <!-- Tipo -->
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-foreground">Tipo de feedback</label>
                <Select
                    v-model="tipo"
                    :options="tiposOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Selecione"
                    class="w-full"
                />
            </div>

            <!-- Mensagem -->
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-foreground">
                    Mensagem <span class="text-destructive">*</span>
                </label>
                <Textarea
                    v-model="mensagem"
                    rows="4"
                    :maxlength="1000"
                    placeholder="Descreva sua sugestão, elogio ou crítica..."
                    class="w-full resize-none"
                    :class="{ 'border-destructive': erros.mensagem }"
                />
                <div class="flex justify-between">
                    <span v-if="erros.mensagem" class="text-xs text-destructive">{{ erros.mensagem }}</span>
                    <span class="text-xs text-muted-foreground ml-auto">{{ mensagem.length }}/1000</span>
                </div>
            </div>

            <!-- Nome (opcional) -->
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-foreground">Nome</label>
                <InputText
                    v-model="nome"
                    placeholder="Opcional — pode ser anônimo"
                    class="w-full"
                    :maxlength="150"
                />
            </div>

            <!-- E-mail (opcional) -->
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-foreground">E-mail</label>
                <InputText
                    v-model="email"
                    type="email"
                    placeholder="Opcional — apenas se desejar resposta"
                    class="w-full"
                    :maxlength="200"
                    :class="{ 'border-destructive': erros.email }"
                />
                <span v-if="erros.email" class="text-xs text-destructive">{{ erros.email }}</span>
            </div>

            <!-- Consentimento LGPD -->
            <div
                class="rounded-lg border border-border bg-muted/40 p-3 flex flex-col gap-2"
                :class="{ 'border-destructive': erros.aceite_lgpd }"
            >
                <label class="flex items-start gap-2.5 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        v-model="aceiteLgpd"
                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-border accent-primary cursor-pointer"
                    />
                    <span class="text-xs text-muted-foreground leading-relaxed">
                        Li e concordo com o uso dos dados fornecidos <strong>exclusivamente para melhoria do AVA SEMED</strong>.
                        Os dados poderão ser excluídos mediante solicitação ao
                        <strong>responsável pelo tratamento: Secretaria Municipal de Educação de Grajaú (MA)</strong>.
                        Consulte nossa
                        <a href="/politica-de-privacidade" target="_blank" class="underline text-primary hover:text-primary/80 transition-colors">
                            Política de Privacidade
                        </a>.
                    </span>
                </label>
                <span v-if="erros.aceite_lgpd" class="text-xs text-destructive">{{ erros.aceite_lgpd }}</span>
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 pt-1">
                <Button
                    label="Cancelar"
                    severity="secondary"
                    text
                    @click="emit('update:visible', false)"
                    :disabled="enviando"
                />
                <Button
                    label="Enviar feedback"
                    :loading="enviando"
                    :disabled="!aceiteLgpd || enviando"
                    @click="enviar"
                />
            </div>
        </template>
    </Dialog>
</template>
