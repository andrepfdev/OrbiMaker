<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import InputText from 'primevue/inputtext'
import Password from 'primevue/password'
import Button from 'primevue/button'
import Message from 'primevue/message'
import AuthShell from '@/components/auth/AuthShell.vue'
import { useAuthStore } from '@/stores/auth'
import { useConfiguracoesStore } from '@/stores/configuracoes'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const confStore = useConfiguracoesStore()

onMounted(() => {
  confStore.carregarPublico()
})

const email = ref('')
const senha = ref('')
const carregando = ref(false)
const erro = ref('')

async function entrar() {
    if (!email.value || !senha.value) {
        erro.value = 'Preencha o e-mail e a senha.'
        return
    }

    carregando.value = true
    erro.value = ''

    try {
        await auth.login(email.value, senha.value)
        const destino = ['admin', 'gestor'].includes(auth.user?.role ?? '') ? '/dashboard' : '/ava'
        const redirect = route.query.redirect as string
        router.push(redirect || destino)
    } catch (e: any) {
        erro.value = e.message ?? 'E-mail ou senha inválidos.'
    } finally {
        carregando.value = false
    }
}
</script>

<template>
    <AuthShell :max-width="400" frase="Pouse no planeta.">

                <!-- Card -->
                <div class="bg-white rounded-xl border border-[#E3E6E8] px-8 py-10">

                    <!-- Cabeçalho do card -->
                    <div class="mb-8 text-center">
                        <h1 class="font-bold text-2xl text-[#1b1b4b] mb-3">
                            Acesse sua conta
                        </h1>
                        <p class="text-sm text-[#6A737C]">
                            Portal de formação continuada Orbi Maker
                        </p>
                    </div>

                    <!-- Mensagem de erro -->
                    <Message
                        v-if="erro"
                        severity="error"
                        :closable="false"
                        class="mb-5 w-full"
                    >
                        {{ erro }}
                    </Message>

                    <!-- Formulário -->
                    <form @submit.prevent="entrar" novalidate class="flex flex-col gap-5">

                        <div class="flex flex-col gap-1.5">
                            <label for="email" class="text-sm font-medium text-[#3C3F41]">
                                E-mail
                            </label>
                            <InputText
                                id="email"
                                v-model="email"
                                type="email"
                                placeholder="seu@email.com"
                                autocomplete="email"
                                class="w-full"
                                :invalid="!!erro"
                            />
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between">
                                <label for="senha" class="text-sm font-medium text-[#3C3F41]">
                                    Senha
                                </label>
                                <RouterLink
                                    to="/forgot-password"
                                    class="text-xs text-[#6A42C2] hover:underline"
                                >
                                    Esqueci minha senha
                                </RouterLink>
                            </div>
                            <Password
                                id="senha"
                                v-model="senha"
                                placeholder="••••••••"
                                :feedback="false"
                                toggle-mask
                                autocomplete="current-password"
                                input-class="w-full"
                                class="w-full"
                                :invalid="!!erro"
                            />
                        </div>

                        <Button
                            type="submit"
                            label="Entrar"
                            :loading="carregando"
                            class="w-full mt-1"
                            :style="{
                                background: '#6A42C2',
                                borderColor: '#6A42C2',
                            }"
                        />

                        <div class="flex items-center gap-3 my-1">
                            <span class="flex-1 h-px bg-[#E3E6E8]" />
                            <span class="text-xs text-[#9199A1]">ou</span>
                            <span class="flex-1 h-px bg-[#E3E6E8]" />
                        </div>

                        <RouterLink
                            to="/register"
                            class="w-full flex items-center justify-center border border-[#BABFC4] rounded text-sm font-medium text-[#3C3F41] py-2 hover:border-[#9199A1] hover:bg-[#F8F9F9] transition-colors"
                        >
                            Cadastrar-se
                        </RouterLink>
                    </form>
                </div>

        <template #rodape>
            <p class="text-center text-xs text-[#9199A1] mt-6">
                Problemas para acessar?
                <a href="#" class="text-[#6A42C2] hover:underline">Fale com a Orbi Maker</a>
            </p>
        </template>
    </AuthShell>
</template>
