<script setup lang="ts">
import { ref, computed } from 'vue'
import InputText from 'primevue/inputtext'
import Password from 'primevue/password'
import Button from 'primevue/button'
import Message from 'primevue/message'
import { api } from '@/services/api'

const nome = ref('')
const email = ref('')
const matricula = ref('')
const senha = ref('')
const confirmaSenha = ref('')
const carregando = ref(false)
const erro = ref('')
const enviado = ref(false)

const senhasNaoBatem = computed(
    () => confirmaSenha.value.length > 0 && senha.value !== confirmaSenha.value
)

async function cadastrar() {
    if (!nome.value || !email.value || !matricula.value || !senha.value || !confirmaSenha.value) {
        erro.value = 'Preencha todos os campos obrigatórios.'
        return
    }
    if (senhasNaoBatem.value) {
        erro.value = 'As senhas não coincidem.'
        return
    }
    if (senha.value.length < 8) {
        erro.value = 'A senha deve ter no mínimo 8 caracteres.'
        return
    }

    carregando.value = true
    erro.value = ''

    try {
        await api.post('/register', {
            name: nome.value,
            email: email.value,
            matricula: matricula.value,
            password: senha.value,
        })
        enviado.value = true
    } catch (err: unknown) {
        const message = err instanceof Error ? err.message : null
        erro.value = message || 'Não foi possível realizar o cadastro. Tente novamente.'
    } finally {
        carregando.value = false
    }
}
</script>

<template>
    <div class="min-h-screen bg-[#F8F9F9] flex flex-col">

        <!-- Topo com logo -->
        <header class="bg-[#14532D] px-6 h-[60px] flex items-center">
            <RouterLink
                to="/"
                class="flex items-center gap-2 text-white font-semibold text-lg no-underline"
                aria-label="Voltar à página inicial"
            >
                <img src="/images/logo-colors.svg" alt="AVA Grajaú" class="h-8" />
            </RouterLink>
        </header>

        <!-- Área central -->
        <main class="flex-1 flex items-center justify-center px-4 py-12">
            <div class="w-full max-w-[460px]">

                <!-- Sucesso -->
                <div
                    v-if="enviado"
                    class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-12 text-center"
                >
                    <div class="w-14 h-14 rounded-full bg-emerald-50 flex items-center justify-center mx-auto mb-5">
                        <svg class="w-7 h-7 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h2 class="font-['Fraunces',serif] font-bold text-xl text-[#0C0D0E] mb-2">
                        Cadastro enviado!
                    </h2>
                    <p class="text-sm text-[#6A737C] mb-7 leading-relaxed">
                        Seu cadastro foi recebido e será analisado pela equipe da SEMED.
                        Você receberá um e-mail quando o acesso for liberado.
                    </p>
                    <RouterLink
                        to="/login"
                        class="text-sm font-medium text-[#F48024] hover:underline"
                    >
                        Ir para o login
                    </RouterLink>
                </div>

                <!-- Formulário -->
                <div v-else class="bg-white rounded-xl border border-[#E3E6E8] shadow-sm px-8 py-10">

                    <!-- Cabeçalho -->
                    <div class="mb-8 text-center">
                        <h1 class="font-['Fraunces',serif] font-bold text-2xl text-[#0C0D0E] mb-3">
                            Criar conta
                        </h1>
                        <p class="text-sm text-[#6A737C]">
                            Acesso para profissionais da rede municipal de Grajaú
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

                    <form @submit.prevent="cadastrar" novalidate class="flex flex-col gap-5">

                        <!-- Nome completo -->
                        <div class="flex flex-col gap-1.5">
                            <label for="nome" class="text-sm font-medium text-[#3C3F41]">
                                Nome completo <span class="text-red-500">*</span>
                            </label>
                            <InputText
                                id="nome"
                                v-model="nome"
                                type="text"
                                placeholder="Seu nome completo"
                                autocomplete="name"
                                class="w-full"
                            />
                        </div>

                        <!-- E-mail -->
                        <div class="flex flex-col gap-1.5">
                            <label for="email" class="text-sm font-medium text-[#3C3F41]">
                                E-mail institucional <span class="text-red-500">*</span>
                            </label>
                            <InputText
                                id="email"
                                v-model="email"
                                type="email"
                                placeholder="seu@email.com"
                                autocomplete="email"
                                class="w-full"
                            />
                        </div>

                        <!-- Matrícula -->
                        <div class="flex flex-col gap-1.5">
                            <label for="matricula" class="text-sm font-medium text-[#3C3F41]">
                                Matrícula <span class="text-red-500">*</span>
                            </label>
                            <InputText
                                id="matricula"
                                v-model="matricula"
                                type="text"
                                placeholder="Ex.: 123456"
                                class="w-full"
                            />
                        </div>

                        <!-- Senha -->
                        <div class="flex flex-col gap-1.5">
                            <label for="senha" class="text-sm font-medium text-[#3C3F41]">
                                Senha <span class="text-red-500">*</span>
                            </label>
                            <Password
                                id="senha"
                                v-model="senha"
                                placeholder="Mínimo 8 caracteres"
                                toggle-mask
                                :feedback="true"
                                autocomplete="new-password"
                                input-class="w-full"
                                class="w-full"
                            />
                        </div>

                        <!-- Confirmar senha -->
                        <div class="flex flex-col gap-1.5">
                            <label for="confirma-senha" class="text-sm font-medium text-[#3C3F41]">
                                Confirmar senha <span class="text-red-500">*</span>
                            </label>
                            <Password
                                id="confirma-senha"
                                v-model="confirmaSenha"
                                placeholder="Repita a senha"
                                :feedback="false"
                                toggle-mask
                                autocomplete="new-password"
                                input-class="w-full"
                                class="w-full"
                                :invalid="senhasNaoBatem"
                            />
                            <p v-if="senhasNaoBatem" class="text-xs text-red-500">
                                As senhas não coincidem.
                            </p>
                        </div>

                        <Button
                            type="submit"
                            label="Criar conta"
                            :loading="carregando"
                            class="w-full mt-1"
                            :style="{
                                background: '#F48024',
                                borderColor: '#F48024',
                            }"
                        />
                    </form>

                    <p class="text-center text-sm text-[#6A737C] mt-6">
                        Já tem conta?
                        <RouterLink to="/login" class="text-[#F48024] font-medium hover:underline">
                            Entrar
                        </RouterLink>
                    </p>
                </div>

            </div>
        </main>

        <!-- Footer mínimo -->
        <footer class="text-center text-xs text-[#9199A1] py-5 border-t border-[#E3E6E8]">
            © 2025 Secretaria Municipal de Educação de Grajaú (MA)
        </footer>
    </div>
</template>
