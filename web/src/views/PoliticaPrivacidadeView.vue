<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import UserMenu from '@/components/UserMenu.vue'
import AccessibilityBar from '@/components/AccessibilityBar.vue'

const auth = useAuthStore()
</script>

<template>
    <div class="min-h-screen bg-[#F8F9F9] text-[#3C3F41] font-[Inter,sans-serif] antialiased flex flex-col">

        <!-- HEADER -->
        <header class="bg-[#14532D] text-white sticky top-0 z-[100] border-b border-white/5" role="banner">
            <div class="max-w-7xl mx-auto px-6 h-[60px] flex items-center justify-between gap-4">
                <RouterLink to="/" class="flex items-center gap-2 text-white font-semibold text-lg no-underline">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                    <span class="hidden sm:inline">AVA SEMED</span>
                </RouterLink>

                <nav class="hidden md:flex items-center gap-1" aria-label="Navegação principal">
                    <RouterLink to="/trilhas"    class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Trilhas</RouterLink>
                    <RouterLink to="/eventos"    class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Eventos</RouterLink>
                    <RouterLink to="/noticias"   class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Notícias</RouterLink>
                    <RouterLink to="/formadores" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Formadores</RouterLink>
                </nav>

                <div class="hidden md:block">
                    <UserMenu v-if="auth.isAuthenticated" />
                    <RouterLink v-else to="/login" class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#DA6B0F] transition-colors">
                        Entrar
                    </RouterLink>
                </div>
            </div>
        </header>

        <!-- CONTEÚDO -->
        <main class="flex-1 max-w-3xl mx-auto w-full px-6 py-10" id="main-content">

            <RouterLink to="/" class="inline-flex items-center gap-1.5 text-sm text-[#6A737C] hover:text-[#3C3F41] transition-colors mb-6">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                Voltar ao início
            </RouterLink>

            <h1 class="text-2xl font-bold text-[#1A1A2E] mb-2">Política de Privacidade</h1>
            <p class="text-sm text-[#6A737C] mb-8">
                Secretaria Municipal de Educação de Grajaú (MA) · Última atualização: junho de 2025
            </p>

            <div class="prose prose-sm max-w-none space-y-8 text-[#3C3F41]">

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">1. Quem somos</h2>
                    <p>
                        O <strong>AVA SEMED</strong> (Ambiente Virtual de Aprendizagem) é um serviço digital oferecido pela
                        <strong>Secretaria Municipal de Educação de Grajaú (MA)</strong>, responsável pelo tratamento dos dados
                        pessoais coletados neste portal.
                    </p>
                    <div class="bg-white border border-[#E3E6E8] rounded-lg p-4 mt-3 text-sm space-y-1">
                        <p><strong>Controlador:</strong> Secretaria Municipal de Educação de Grajaú (MA)</p>
                        <p><strong>Encarregado (DPO):</strong> A ser designado pelo município</p>
                        <p><strong>Contato:</strong> Ouvidoria municipal ou setor de TI da SEMED</p>
                    </div>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">2. Base legal (LGPD)</h2>
                    <p>
                        O tratamento de dados neste portal é realizado com base na
                        <strong>Lei nº 13.709/2018 (LGPD)</strong>, especificamente:
                    </p>
                    <ul class="list-disc list-inside space-y-1 mt-2">
                        <li><strong>Art. 7º, III</strong> — Obrigação legal: cadastros vinculados à matrícula e à atividade pública de ensino.</li>
                        <li><strong>Art. 7º, VI</strong> — Interesse público: estatísticas de uso, progresso em trilhas formativas.</li>
                        <li><strong>Art. 7º, I</strong> — Consentimento: formulários voluntários (feedback, contato), revogável a qualquer momento.</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">3. Dados coletados e finalidade</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm border border-[#E3E6E8] rounded-lg overflow-hidden">
                            <thead class="bg-[#F0F2F5]">
                                <tr>
                                    <th class="text-left px-4 py-2 font-semibold text-[#1A1A2E]">Dado</th>
                                    <th class="text-left px-4 py-2 font-semibold text-[#1A1A2E]">Finalidade</th>
                                    <th class="text-left px-4 py-2 font-semibold text-[#1A1A2E]">Base legal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E3E6E8]">
                                <tr class="bg-white">
                                    <td class="px-4 py-2">Nome e e-mail</td>
                                    <td class="px-4 py-2">Autenticação e identificação</td>
                                    <td class="px-4 py-2">Art. 7º, III</td>
                                </tr>
                                <tr class="bg-[#F8F9F9]">
                                    <td class="px-4 py-2">Progresso em trilhas</td>
                                    <td class="px-4 py-2">Registro de formação continuada</td>
                                    <td class="px-4 py-2">Art. 7º, VI</td>
                                </tr>
                                <tr class="bg-white">
                                    <td class="px-4 py-2">Inscrições em eventos</td>
                                    <td class="px-4 py-2">Controle de vagas e presença</td>
                                    <td class="px-4 py-2">Art. 7º, VI</td>
                                </tr>
                                <tr class="bg-[#F8F9F9]">
                                    <td class="px-4 py-2">Feedback voluntário</td>
                                    <td class="px-4 py-2">Melhoria do portal</td>
                                    <td class="px-4 py-2">Art. 7º, I (consentimento)</td>
                                </tr>
                                <tr class="bg-white">
                                    <td class="px-4 py-2">Hash do endereço IP</td>
                                    <td class="px-4 py-2">Segurança e prevenção de abusos</td>
                                    <td class="px-4 py-2">Art. 7º, VI</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">4. Armazenamento local (cookies)</h2>
                    <p>
                        Este portal utiliza <strong>armazenamento local do navegador</strong> (localStorage) e cookies
                        exclusivamente para funcionalidades essenciais:
                    </p>
                    <ul class="list-disc list-inside space-y-1 mt-2">
                        <li><strong>Token de sessão:</strong> mantém sua sessão autenticada durante o uso.</li>
                        <li><strong>Preferências de acessibilidade:</strong> tamanho de fonte e modo de alto contraste.</li>
                    </ul>
                    <p class="mt-3">
                        Nenhum cookie de rastreamento, publicidade ou analytics é utilizado.
                        Nenhum dado armazenado localmente é transmitido a terceiros.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">5. Compartilhamento de dados</h2>
                    <p>
                        Os dados coletados <strong>não são compartilhados com terceiros</strong> para fins comerciais.
                        O acesso interno é restrito aos servidores da SEMED com necessidade operacional justificada.
                        Eventuais compartilhamentos com outros órgãos públicos seguem o art. 26 da LGPD,
                        mediante instrumento formal e finalidade determinada.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">6. Seus direitos (art. 18 da LGPD)</h2>
                    <p>Como titular de dados, você tem direito a:</p>
                    <ul class="list-disc list-inside space-y-1 mt-2">
                        <li>Confirmar a existência de tratamento dos seus dados</li>
                        <li>Acessar os dados que possuímos sobre você</li>
                        <li>Corrigir dados incompletos, inexatos ou desatualizados</li>
                        <li>Solicitar a exclusão dos dados tratados com base em consentimento</li>
                        <li>Revogar o consentimento a qualquer momento</li>
                        <li>Receber informações sobre compartilhamentos realizados</li>
                    </ul>
                    <p class="mt-3">
                        Para exercer seus direitos, entre em contato com a ouvidoria municipal ou o setor de TI da SEMED.
                        O prazo de resposta é de <strong>até 15 dias</strong>.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">7. Retenção dos dados</h2>
                    <p>
                        Os dados são retidos pelo tempo necessário à finalidade que motivou a coleta:
                    </p>
                    <ul class="list-disc list-inside space-y-1 mt-2">
                        <li>Dados de cadastro: enquanto o vínculo com a rede municipal estiver ativo, acrescido de 5 anos.</li>
                        <li>Registros de acesso (hash de IP): até 6 meses.</li>
                        <li>Feedback voluntário: até 2 anos, ou mediante solicitação de exclusão.</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">8. Segurança</h2>
                    <p>
                        Adotamos medidas técnicas para proteger os dados, incluindo:
                        transmissão via HTTPS, armazenamento de senhas com hash bcrypt,
                        endereços IP registrados apenas em formato anonimizado (hash SHA-256)
                        e acesso restrito por autenticação JWT com expiração de sessão.
                    </p>
                </section>

                <section>
                    <h2 class="text-lg font-semibold text-[#1A1A2E] mb-3">9. Contato e reclamações</h2>
                    <p>
                        Em caso de dúvidas ou para exercer seus direitos, acesse a ouvidoria da Prefeitura de Grajaú (MA)
                        ou o setor de Tecnologia da Secretaria Municipal de Educação.
                    </p>
                    <p class="mt-2">
                        Se considerar que seus direitos não foram atendidos, você pode contatar a
                        <strong>Autoridade Nacional de Proteção de Dados (ANPD)</strong> em
                        <a href="https://www.gov.br/anpd" target="_blank" rel="noopener noreferrer" class="text-[#F48024] hover:underline">gov.br/anpd</a>.
                    </p>
                </section>

            </div>
        </main>

        <!-- FOOTER -->
        <footer class="bg-[#0C0D0E] text-white/55 pt-6 pb-5 mt-8 border-t border-white/5">
            <div class="max-w-7xl mx-auto px-6 flex flex-wrap justify-between gap-4 text-xs text-white/30">
                <span>© 2025 Secretaria Municipal de Educação de Grajaú (MA)</span>
                <span>Desenvolvido para a rede municipal de ensino</span>
            </div>
        </footer>

        <AccessibilityBar />
    </div>
</template>
