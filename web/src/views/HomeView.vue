<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AccessibilityBar from '@/components/AccessibilityBar.vue';
import { api } from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useTrilhasStore } from '@/stores/trilhas';
import { useEventosStore } from '@/stores/eventos';
import { useNoticiasStore, tipoNoticiaColor, formatarDataNoticia } from '@/stores/noticias';
import UserMenu from '@/components/UserMenu.vue';
import FeedbackModal from '@/components/FeedbackModal.vue';

const router = useRouter();
const auth = useAuthStore();
const trilhasStore = useTrilhasStore();
const eventosStore = useEventosStore();
const noticiasStore = useNoticiasStore();

const trilhas = computed(() => trilhasStore.trilhasHome);

const feedbackAberto = ref(false);

// Stats — trilhas/módulos do store, professores da API
const totalProfessores = ref<number | null>(null);

const stats = computed(() => [
  { value: String(trilhasStore.trilhasPublicadas.length || '—'), label: 'Trilhas ativas' },
  { value: totalProfessores.value !== null ? String(totalProfessores.value) : '—', label: 'Professores' },
  { value: String(trilhasStore.trilhasPublicadas.reduce((s, t) => s + (t.totalModulos ?? 0), 0) || '—'), label: 'Módulos' },
]);

// Notícias da API (4 mais recentes)
const noticias = computed(() => noticiasStore.noticias.slice(0, 4));
const noticiaDestaque = computed(() => noticiasStore.noticias.find((n) => n.destaque) ?? noticiasStore.noticias[0] ?? null);

interface FormadorPublico {
  hash: string
  nome: string
  avatar: string | null
  totalTrilhas: number
  areas: string[]
}

const formadores = ref<FormadorPublico[]>([]);

const gradientesFormador = [
  'from-emerald-400 to-teal-500',
  'from-blue-400 to-indigo-500',
  'from-violet-400 to-purple-500',
  'from-amber-400 to-orange-500',
  'from-rose-400 to-pink-500',
  'from-cyan-400 to-blue-500',
];

function iniciaisFormador(nome: string): string {
  const partes = nome.trim().split(' ');
  if (partes.length === 1) return (partes[0] ?? '').slice(0, 2).toUpperCase();
  return ((partes[0]?.[0] ?? '') + (partes[partes.length - 1]?.[0] ?? '')).toUpperCase();
}

function gradienteFormador(hash: string): string {
  let num = 0
  for (let i = 0; i < hash.length; i++) num = ((num << 5) - num + hash.charCodeAt(i)) | 0
  return gradientesFormador[Math.abs(num) % gradientesFormador.length]!
}

// ── Filtros ────────────────────────────────────────────────────────────────
const etapas = ['Todas as etapas', 'Educação Infantil', 'Anos Iniciais', 'Anos Finais', 'EJA'];
const etapaSelecionada = ref('Todas as etapas');
const termoBusca = ref('');

// ── Busca inteligente ──────────────────────────────────────────────────────
const mostrarDropdown = ref(false);
let blurTimer: ReturnType<typeof setTimeout> | null = null;

const resultadosBusca = computed(() => {
  const termo = termoBusca.value.toLowerCase().trim();
  if (termo.length < 2) return { trilhas: [], eventos: [], noticias: [] };

  const trilhasR = trilhasStore.trilhasPublicadas
    .filter(t =>
      t.titulo.toLowerCase().includes(termo) ||
      t.area.toLowerCase().includes(termo) ||
      t.descricao?.toLowerCase().includes(termo)
    ).slice(0, 4);

  const eventosR = eventosStore.eventosPublicados
    .filter(e =>
      e.titulo.toLowerCase().includes(termo) ||
      (e.descricao ?? '').toLowerCase().includes(termo)
    ).slice(0, 3);

  const noticiasR = noticiasStore.noticias
    .filter(n =>
      n.titulo.toLowerCase().includes(termo) ||
      (n.descricao ?? '').toLowerCase().includes(termo)
    ).slice(0, 2);

  return { trilhas: trilhasR, eventos: eventosR, noticias: noticiasR };
});

const temResultados = computed(() =>
  resultadosBusca.value.trilhas.length > 0 ||
  resultadosBusca.value.eventos.length > 0 ||
  resultadosBusca.value.noticias.length > 0
);

watch(termoBusca, v => { mostrarDropdown.value = v.trim().length >= 2; });

function aoFocarBusca() {
  if (termoBusca.value.trim().length >= 2) mostrarDropdown.value = true;
}

function aoBlurBusca() {
  blurTimer = setTimeout(() => { mostrarDropdown.value = false; }, 150);
}

function irPara(path: string) {
  if (blurTimer) clearTimeout(blurTimer);
  router.push(path);
  mostrarDropdown.value = false;
  termoBusca.value = '';
}

// ── Helpers ────────────────────────────────────────────────────────────────
const areaColorMap: Record<string, { badge: string; bar: string; cover: string }> = {
  green: { badge: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200', bar: 'bg-emerald-500', cover: 'from-emerald-50 to-emerald-100' },
  blue: { badge: 'bg-blue-50 text-blue-700 ring-1 ring-blue-200', bar: 'bg-blue-500', cover: 'from-blue-50 to-blue-100' },
  teal: { badge: 'bg-teal-50 text-teal-700 ring-1 ring-teal-200', bar: 'bg-teal-500', cover: 'from-teal-50 to-teal-100' },
  amber: { badge: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200', bar: 'bg-amber-500', cover: 'from-amber-50 to-amber-100' },
  red: { badge: 'bg-red-50 text-red-700 ring-1 ring-red-200', bar: 'bg-red-500', cover: 'from-red-50 to-red-100' },
  purple: { badge: 'bg-purple-50 text-purple-700 ring-1 ring-purple-200', bar: 'bg-purple-500', cover: 'from-purple-50 to-purple-100' },
};

function progressoLabel(p: number): string {
  if (p === 0) { return 'Não iniciado'; }
  return `${p}% concluído`;
}

function areaClass(color: string, key: 'badge' | 'bar' | 'cover'): string {
  return areaColorMap[color]?.[key] ?? '';
}

// ── Hero carousel ─────────────────────────────────────────────────────────
interface HeroSlide {
  id: number
  badge: string
  titulo_linha1: string
  titulo_destaque: string
  titulo_linha3: string
  descricao: string
  imagem: string | null
  imagem_url: string | null
  gradient_overlay: string
  ctas: { label: string; href: string; primary: boolean }[]
}

const heroSlides = ref<HeroSlide[]>([]);
const heroCarregando = ref(true);

async function carregarBanners() {
  try {
    const dados = await api.get<HeroSlide[]>('/banners');
    heroSlides.value = dados;
  } catch {
    // falha silenciosa — carrossel simplesmente não exibe slides
  } finally {
    heroCarregando.value = false;
  }
}

const heroIndex = ref(0);
const heroPausado = ref(false);
const slideAtual = computed(() => heroSlides.value[heroIndex.value] ?? null);

/** Converte gradient_overlay (Tailwind) para CSS inline */
function gradientOverlayStyle(overlay: string): Record<string, string> {
  const map: Record<string, string> = {
    'from-black/95 to-black/35': 'linear-gradient(to right, rgba(0,0,0,0.95), rgba(0,0,0,0.35))',
    'from-black/80 to-black/20': 'linear-gradient(to right, rgba(0,0,0,0.80), rgba(0,0,0,0.20))',
    'from-black/90 to-black/60': 'linear-gradient(to right, rgba(0,0,0,0.90), rgba(0,0,0,0.60))',
    'from-blue-950/90 to-blue-900/40': 'linear-gradient(to right, rgba(23,37,84,0.90), rgba(30,58,138,0.40))',
    'from-emerald-950/90 to-emerald-900/40': 'linear-gradient(to right, rgba(2,44,34,0.90), rgba(6,78,59,0.40))',
    'from-orange-950/85 to-orange-600/30': 'linear-gradient(to right, rgba(67,20,7,0.85), rgba(234,88,12,0.30))',
    'from-purple-950/90 to-purple-800/35': 'linear-gradient(to right, rgba(59,7,100,0.90), rgba(107,33,168,0.35))',
    'from-slate-900/90 to-slate-700/30': 'linear-gradient(to right, rgba(15,23,42,0.90), rgba(51,65,85,0.30))',
    'from-black/50 to-black/10': 'linear-gradient(to right, rgba(0,0,0,0.50), rgba(0,0,0,0.10))',
    'from-black/95 via-black/60 to-transparent': 'linear-gradient(to right, rgba(0,0,0,0.95), rgba(0,0,0,0.60), transparent)',
  }
  return { background: (map[overlay] ?? map['from-black/95 to-black/35'])! }
}

function irParaHero(index: number) {
  const len = heroSlides.value.length;
  heroIndex.value = len ? ((index % len) + len) % len : 0;
}
function avancarHero() { irParaHero(heroIndex.value + 1); }
function recuarHero() { irParaHero(heroIndex.value - 1); }

let heroTimer: ReturnType<typeof setInterval>;
async function carregarFormadores() {
  try {
    const res = await fetch('/api/formadores?per_page=4');
    formadores.value = await res.json();
  } catch { /* silencioso */ }
}

function formatarDataEvento(dt: string | null): string {
  if (!dt) return '—'
  return new Date(dt).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const modalidadeEvento: Record<string, { label: string; color: string; bg: string }> = {
  presencial: { label: 'Presencial', color: '#065F46', bg: '#D1FAE5' },
  online: { label: 'Online', color: '#1D4ED8', bg: '#EFF6FF' },
  hibrido: { label: 'Híbrido', color: '#92400E', bg: '#FEF3C7' },
}

// variável mantida para referência futura (usada em outros componentes); evitar erro de "unused"
// eslint-disable-next-line @typescript-eslint/no-unused-vars
const corModalidadeStripe: Record<string, string> = {
  presencial: '#10B981',
  online: '#3B82F6',
  hibrido: '#F59E0B',
}

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function buscarTrilhasHome() {
  const etapa = etapaSelecionada.value !== 'Todas as etapas' ? etapaSelecionada.value : undefined;
  const termo = termoBusca.value.trim() || undefined;
  trilhasStore.carregarTrilhasHome({ per_page: 6, etapa, termo });
}

watch(etapaSelecionada, () => buscarTrilhasHome());

watch(termoBusca, () => {
  if (searchTimer) clearTimeout(searchTimer);
  searchTimer = setTimeout(() => buscarTrilhasHome(), 400);
});

onMounted(async () => {
  await Promise.all([
    carregarBanners(),
    trilhasStore.carregarTrilhasHome({ per_page: 6 }),
    carregarFormadores(),
    eventosStore.carregarEventos({ periodo: 'proximos', per_page: '4' }),
    noticiasStore.carregarNoticias({ per_page: '4' }),
    api.get<{ professores: number }>('/stats').then((r) => { totalProfessores.value = r.professores }).catch(() => { }),
  ]);
  // Carrega lista completa em background para stats e busca inteligente
  trilhasStore.carregarTrilhas();
  heroTimer = setInterval(() => {
    if (!heroPausado.value) { avancarHero(); }
  }, 5000);
});
onUnmounted(() => clearInterval(heroTimer));

// ── Menu mobile ───────────────────────────────────────────────────────────
const menuAberto = ref(false);
</script>

<template>
  <div class="min-h-screen font-[Inter,sans-serif] antialiased bg-[#F8F9F9] text-[#3C3F41]">
    <!-- SKIP LINK -->
    <a href="#conteudo"
      class="sr-only focus:not-sr-only focus:fixed focus:top-0 focus:left-0 focus:z-[9999] focus:bg-[#F48024] focus:text-white focus:px-4 focus:py-2 focus:rounded-br-lg focus:font-medium">
      Ir para o conteúdo principal
    </a>

    <!-- BARRA DE ACESSIBILIDADE -->
    <AccessibilityBar />

    <!-- HEADER -->
    <!-- BG do header: bg-[#14532D] -->
    <header class="bg-[#14532D] text-white sticky top-0 z-[100] border-b border-white/5" role="banner">
      <div class="max-w-7xl mx-auto px-6 h-[60px] flex items-center justify-between gap-4">
        <a href="/" class="flex items-center no-underline" aria-label="Portal da Educação de Grajaú – página inicial">
          <img src="/images/logo-colors.svg" alt="AVA Grajaú" class="h-8" />
        </a>

        <!-- Nav desktop -->
        <nav class="hidden md:flex gap-0.5" role="navigation" aria-label="Menu principal">
          <RouterLink to="/trilhas"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">
            Trilhas</RouterLink>
          <RouterLink to="/eventos"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">
            Eventos</RouterLink>
          <!-- Não existe e não precisa de link para Materiais -->
          <RouterLink to="/noticias"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">
            Notícias</RouterLink>
          <RouterLink to="/formadores"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">
            Formadores</RouterLink>
        </nav>

        <!-- Busca desktop -->
        <!-- <div class="hidden md:flex items-center gap-2 bg-white/6 border border-white/12 rounded px-3 flex-1 max-w-[240px]" role="search">
                    <svg class="flex-shrink-0 opacity-40" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <circle cx="6.5" cy="6.5" r="5" stroke="white" stroke-width="1.5" />
                        <path d="M10.5 10.5L14 14" stroke="white" stroke-width="1.5" stroke-linecap="round" />
                    </svg>
                    <input
                        v-model="termoBusca"
                        type="search"
                        placeholder="Buscar…"
                        aria-label="Campo de busca"
                        class="bg-transparent border-none outline-none text-white text-sm w-full py-2 placeholder:text-white/35"
                    />
                </div> -->

        <!-- Autenticado: menu do usuário -->
        <div class="hidden md:block">
          <UserMenu v-if="auth.isAuthenticated" />
          <RouterLink v-else to="/login"
            class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#DA6B0F] transition-colors">
            Entrar
          </RouterLink>
        </div>

        <!-- Menu mobile toggle -->
        <button class="md:hidden flex border border-white/20 rounded px-2.5 py-1.5 text-white/80 text-sm"
          :aria-expanded="menuAberto" aria-label="Abrir menu" @click="menuAberto = !menuAberto">
          ☰
        </button>
      </div>

      <!-- Menu mobile expandido -->
      <div v-if="menuAberto" class="md:hidden bg-[#1A1B1E] border-t border-white/8 px-6 py-4 flex flex-col gap-1">
        <RouterLink to="/trilhas"
          class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white transition-colors"
          @click="menuAberto = false">Trilhas</RouterLink>
        <RouterLink to="/eventos"
          class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white transition-colors"
          @click="menuAberto = false">Eventos</RouterLink>
        <RouterLink to="/noticias"
          class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white transition-colors"
          @click="menuAberto = false">Notícias</RouterLink>
        <RouterLink to="/formadores"
          class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white transition-colors"
          @click="menuAberto = false">Formadores</RouterLink>
        <RouterLink to="/login" v-if="!auth.isAuthenticated"
          class="mt-3 bg-[#F48024] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#DA6B0F] transition-colors"
          @click="menuAberto = false">
          Entrar
        </RouterLink>
        <RouterLink to="/ava" v-else class="mt-3 flex items-center gap-2 text-white/80 text-sm py-2 font-medium"
          @click="menuAberto = false">
          <i class="pi pi-home" /> Ir para o AVA
        </RouterLink>
      </div>
    </header>

    <!-- HERO -->
    <section v-if="slideAtual" class="text-white py-16 px-6 relative overflow-hidden" aria-labelledby="hero-heading"
      @mouseenter="heroPausado = true" @mouseleave="heroPausado = false" :style="slideAtual.imagem_url ? {
        backgroundImage: `url('${slideAtual.imagem_url}')`,
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      } : {}">
      <div class="absolute inset-0" :style="slideAtual ? gradientOverlayStyle(slideAtual.gradient_overlay) : {}"
        aria-hidden="true" />
      <div class="absolute top-0 right-0 w-[500px] h-[500px] rounded-full bg-[#F48024]/[0.03] blur-3xl"
        aria-hidden="true" />

      <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-[1fr_auto] items-center gap-10 relative z-10">
        <!-- Conteúdo do slide -->
        <div class="relative h-[480px] flex flex-col justify-center overflow-hidden">
          <Transition name="hero-fade" mode="out-in">
            <div :key="heroIndex">
              <div
                class="inline-flex items-center gap-2 bg-[#F48024]/10 border border-[#F48024]/20 text-[#F48024] text-xs tracking-wider uppercase font-medium px-3 py-1.5 rounded-full mb-5"
                aria-hidden="true">
                <span class="w-1.5 h-1.5 rounded-full bg-[#F48024] inline-block"></span>
                {{ slideAtual.badge }}
              </div>

              <h1 id="hero-heading"
                class="font-[Fraunces,serif] font-bold text-[clamp(1.9rem,4vw,3rem)] leading-[1.15] mb-5 text-white">
                {{ slideAtual.titulo_linha1 }}<br />
                <em class="text-[#F48024] not-italic">{{ slideAtual.titulo_destaque }}</em><br />
                {{ slideAtual.titulo_linha3 }}
              </h1>

              <p class="text-base text-white/60 max-w-[480px] mb-8 leading-relaxed">
                {{ slideAtual.descricao }}
              </p>

              <div class="flex flex-wrap gap-3">
                <a v-for="cta in slideAtual.ctas" :key="cta.label" :href="cta.href"
                  :class="cta.primary
                    ? 'bg-[#F48024] text-white hover:bg-[#DA6B0F] hover:-translate-y-px'
                    : 'bg-transparent text-white border border-white hover:border-white/80 hover:text-white'"
                  class="font-medium py-2.5 px-6 rounded text-sm inline-flex items-center gap-2 transition-all">
                  {{ cta.label }}
                  <svg v-if="cta.primary" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                      stroke-linejoin="round" />
                  </svg>
                </a>
              </div>
            </div>
          </Transition>

          <!-- Controles de navegação -->
          <div class="flex items-center gap-4 mt-8">
            <button @click="recuarHero"
              class="w-7 h-7 rounded-full border border-white/20 flex items-center justify-center text-white/50 hover:border-white/50 hover:text-white transition-all"
              aria-label="Slide anterior">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
              </svg>
            </button>

            <!-- Dots -->
            <div class="flex gap-1.5" role="tablist" aria-label="Slides do hero">
              <button v-for="(_, i) in heroSlides" :key="i" @click="irParaHero(i)" role="tab"
                :aria-selected="heroIndex === i" :aria-label="`Ir para slide ${i + 1}`"
                class="h-1 rounded-full transition-all duration-300"
                :class="heroIndex === i ? 'w-6 bg-[#F48024]' : 'w-1 bg-white/30 hover:bg-white/50'" />
            </div>

            <button @click="avancarHero"
              class="w-7 h-7 rounded-full border border-white/20 flex items-center justify-center text-white/50 hover:border-white/50 hover:text-white transition-all"
              aria-label="Próximo slide">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Estatísticas -->
        <div class="flex flex-row md:flex-col gap-3" role="region" aria-label="Estatísticas do portal">
          <div v-for="stat in stats" :key="stat.label"
            class="bg-white/85 border border-white rounded-lg p-4 text-center min-w-[100px]">
            <div class="font-[Fraunces,serif] text-2xl font-semibold text-[#F48024] leading-none">{{ stat.value }}</div>
            <div class="text-xs text-[#6A737C] mt-1.5">{{ stat.label }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- FILTROS -->
    <div class="bg-white border-b border-[#E3E6E8]" role="search" aria-label="Filtros de conteúdo">
      <div class="max-w-7xl mx-auto px-6 py-3 flex flex-col md:flex-row gap-2 md:gap-4 md:items-center">
        <!-- Busca: largura total em mobile, limitada no desktop -->
        <div class="relative w-full md:flex-1 md:max-w-sm">
          <div class="flex items-center gap-2.5 border rounded px-3 bg-white h-10 w-full transition-colors"
               :class="mostrarDropdown ? 'border-[#F48024]' : 'border-[#BABFC4]'">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" class="shrink-0">
              <circle cx="6.5" cy="6.5" r="5" stroke="#9199A1" stroke-width="1.5" />
              <path d="M10.5 10.5L14 14" stroke="#9199A1" stroke-width="1.5" stroke-linecap="round" />
            </svg>
            <input
              v-model="termoBusca"
              type="search"
              placeholder="Buscar por palavra-chave, etapa ou área…"
              aria-label="Busca por palavra-chave"
              class="flex-1 border-none bg-transparent outline-none text-sm text-[#3C3F41]"
              @focus="aoFocarBusca"
              @blur="aoBlurBusca"
              @keydown.escape="mostrarDropdown = false"
            />
          </div>

          <!-- Dropdown de busca inteligente -->
          <Transition
            enter-active-class="transition-all duration-150"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
          >
            <div
              v-if="mostrarDropdown"
              class="absolute top-full left-0 mt-1.5 w-full min-w-[360px] bg-white border border-[#E3E6E8] rounded-xl shadow-2xl z-50 overflow-hidden"
            >
              <!-- Trilhas -->
              <div v-if="resultadosBusca.trilhas.length > 0">
                <p class="text-[10px] font-bold uppercase tracking-widest text-[#9199A1] px-4 pt-3 pb-1.5 m-0">Trilhas</p>
                <button
                  v-for="t in resultadosBusca.trilhas" :key="t.hash"
                  class="flex items-center gap-3 w-full px-4 py-2.5 text-left bg-transparent border-none cursor-pointer hover:bg-[#F8F9F9] transition-colors"
                  @mousedown.prevent
                  @click="irPara(`/ava/trilhas/${t.hash}`)"
                >
                  <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600 text-[13px] shrink-0">
                    <i class="pi pi-bookmark" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-medium text-[#0C0D0E] m-0 truncate">{{ t.titulo }}</p>
                    <p class="text-[11px] text-[#9199A1] m-0">{{ t.area }} · {{ t.etapa }}</p>
                  </div>
                  <i class="pi pi-arrow-right text-[11px] text-[#BABFC4] shrink-0" />
                </button>
              </div>

              <!-- Eventos -->
              <div v-if="resultadosBusca.eventos.length > 0" :class="resultadosBusca.trilhas.length ? 'border-t border-[#F0F2F3]' : ''">
                <p class="text-[10px] font-bold uppercase tracking-widest text-[#9199A1] px-4 pt-3 pb-1.5 m-0">Eventos</p>
                <button
                  v-for="e in resultadosBusca.eventos" :key="e.hash"
                  class="flex items-center gap-3 w-full px-4 py-2.5 text-left bg-transparent border-none cursor-pointer hover:bg-[#F8F9F9] transition-colors"
                  @mousedown.prevent
                  @click="irPara(`/ava/eventos/${e.hash}`)"
                >
                  <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-500 text-[13px] shrink-0">
                    <i class="pi pi-calendar" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-medium text-[#0C0D0E] m-0 truncate">{{ e.titulo }}</p>
                    <p class="text-[11px] text-[#9199A1] m-0 capitalize">{{ e.modalidade }}</p>
                  </div>
                  <i class="pi pi-arrow-right text-[11px] text-[#BABFC4] shrink-0" />
                </button>
              </div>

              <!-- Notícias -->
              <div v-if="resultadosBusca.noticias.length > 0" :class="(resultadosBusca.trilhas.length || resultadosBusca.eventos.length) ? 'border-t border-[#F0F2F3]' : ''">
                <p class="text-[10px] font-bold uppercase tracking-widest text-[#9199A1] px-4 pt-3 pb-1.5 m-0">Notícias</p>
                <button
                  v-for="n in resultadosBusca.noticias" :key="n.hash"
                  class="flex items-center gap-3 w-full px-4 py-2.5 text-left bg-transparent border-none cursor-pointer hover:bg-[#F8F9F9] transition-colors"
                  @mousedown.prevent
                  @click="irPara(`/noticia/${n.hash}`)"
                >
                  <div class="w-8 h-8 rounded-lg bg-amber-50 flex items-center justify-center text-amber-500 text-[13px] shrink-0">
                    <i class="pi pi-megaphone" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-medium text-[#0C0D0E] m-0 truncate">{{ n.titulo }}</p>
                    <p class="text-[11px] text-[#9199A1] m-0">{{ n.tipo }}</p>
                  </div>
                  <i class="pi pi-arrow-right text-[11px] text-[#BABFC4] shrink-0" />
                </button>
              </div>

              <!-- Nenhum resultado -->
              <div v-if="!temResultados" class="px-4 py-6 text-center">
                <i class="pi pi-search text-[20px] text-[#BABFC4] mb-2 block" />
                <p class="text-[13px] text-[#9199A1] m-0">Nenhum resultado para "<strong>{{ termoBusca }}</strong>"</p>
              </div>

              <!-- Footer: atalhos rápidos -->
              <div class="border-t border-[#F0F2F3] px-4 py-2.5 flex gap-4 flex-wrap">
                <button
                  class="flex items-center gap-1.5 text-[12px] text-[#F48024] bg-transparent border-none cursor-pointer hover:opacity-75 transition-opacity"
                  @mousedown.prevent
                  @click="irPara('/ava/trilhas')"
                >
                  <i class="pi pi-bookmark text-[11px]" /> Todas as trilhas
                </button>
                <button
                  class="flex items-center gap-1.5 text-[12px] text-[#6A737C] bg-transparent border-none cursor-pointer hover:opacity-75 transition-opacity"
                  @mousedown.prevent
                  @click="irPara('/ava/eventos')"
                >
                  <i class="pi pi-calendar text-[11px]" /> Todos os eventos
                </button>
              </div>
            </div>
          </Transition>
        </div>

        <!-- Strip de chips com scroll horizontal (mobile-first) -->
        <div class="relative -mx-6 px-6 md:mx-0 md:px-0 md:flex-1 overflow-hidden" role="group"
          aria-label="Filtrar por etapa">
          <div class="flex gap-2 overflow-x-auto pb-0.5 scrollbar-hide pl-4"
            style="-webkit-mask-image: linear-gradient(to right, transparent, black 16px, black calc(100% - 16px), transparent); mask-image: linear-gradient(to right, transparent, black 16px, black calc(100% - 16px), transparent);">
            <button v-for="etapa in etapas" :key="etapa"
              class="shrink-0 border px-3 py-1.5 rounded text-xs cursor-pointer whitespace-nowrap transition-all font-medium"
              :class="etapaSelecionada === etapa
                ? 'border-[#F48024] bg-[#FFF4EC] text-[#C05B0C]'
                : 'border-[#BABFC4] bg-white text-[#6A737C] hover:border-[#9199A1] hover:text-[#3C3F41]'"
              @click="etapaSelecionada = etapa">
              {{ etapa }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- CONTEÚDO PRINCIPAL -->
    <main id="conteudo" class="max-w-7xl mx-auto px-6 py-10 md:py-14">

      <!-- TRILHAS DE APRENDIZAGEM -->
      <section id="trilhas" aria-labelledby="sec-trilhas" class="mb-14">
        <div class="flex items-end justify-between gap-4 flex-wrap mb-7">
          <div>
            <h2 id="sec-trilhas" class="font-[Fraunces,serif] font-semibold text-2xl md:text-3xl text-[#0C0D0E]">
              Trilhas de Aprendizagem
            </h2>
            <p class="text-[#6A737C] text-sm mt-1">Percursos formativos organizados por área do conhecimento</p>
          </div>
          <RouterLink to="/trilhas" class="text-[#F48024] text-sm font-medium whitespace-nowrap hover:underline">Ver
            todas →</RouterLink>
        </div>

        <div v-if="trilhas.length === 0" class="flex flex-col items-center justify-center py-12 gap-3 text-center">
          <p class="text-[15px] text-[#6A737C]">Nenhuma trilha encontrada para "<strong>{{ etapaSelecionada !== 'Todas as etapas' ? etapaSelecionada : termoBusca }}</strong>".</p>
          <button
            class="text-[13px] text-[#F48024] bg-transparent border-none cursor-pointer hover:underline"
            @click="etapaSelecionada = 'Todas as etapas'; termoBusca = ''"
          >Limpar filtros</button>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" role="list">
          <RouterLink v-for="trilha in trilhas" :key="trilha.hash" :to="`/ava/trilhas/${trilha.hash}`"
            class="bg-white rounded-lg border border-[#E3E6E8] overflow-hidden hover:border-[#BABFC4] hover:shadow-md hover:-translate-y-0.5 transition-all cursor-pointer block no-underline"
            role="listitem" :aria-label="trilha.titulo">
            <!-- Capa da trilha -->
            <div class="h-32 w-full flex items-center justify-center bg-gradient-to-br relative overflow-hidden"
              :class="areaClass(trilha.areaColor, 'cover')" aria-hidden="true">
              <img v-if="trilha.capa" :src="trilha.capa" loading="lazy" decoding="async"
                class="absolute inset-0 w-full h-full object-cover" alt="" />
              <svg v-else class="w-12 h-12 opacity-20 text-[#3C3F41]" fill="none" stroke="currentColor" stroke-width="1"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
              </svg>
              <span
                class="absolute bottom-2 left-2 flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full"
                :class="trilha.restrita
                  ? 'bg-amber-50 text-amber-700 border border-amber-200'
                  : 'bg-emerald-50 text-emerald-700 border border-emerald-200'">
                <i :class="trilha.restrita ? 'pi pi-lock' : 'pi pi-lock-open'" class="text-[10px]" />
                {{ trilha.restrita ? 'Restrito' : 'Livre' }}
              </span>
            </div>

            <div class="p-5">
              <span class="text-xs font-medium uppercase tracking-wide px-2 py-0.5 rounded-full"
                :class="areaClass(trilha.areaColor, 'badge')">
                {{ trilha.area }}
              </span>

              <h3 class="font-semibold text-sm mt-2.5 mb-1.5 text-[#0C0D0E] leading-snug">
                {{ trilha.titulo }}
              </h3>
              <p class="text-xs text-[#6A737C] mb-4 leading-relaxed">{{ trilha.descricao }}</p>

              <!-- Barra de progresso -->
              <div class="h-1 bg-[#E3E6E8] rounded-full mb-1.5 overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500" :class="areaClass(trilha.areaColor, 'bar')"
                  :style="{ width: `${trilha.progresso ?? 0}%` }" role="progressbar"
                  :aria-valuenow="trilha.progresso ?? 0" aria-valuemin="0" aria-valuemax="100" />
              </div>
              <div class="flex items-center justify-between text-xs text-[#9199A1]">
                <span>{{ progressoLabel(trilha.progresso ?? 0) }}</span>
                <span>{{ trilha.totalModulos ?? 0 }} módulos</span>
              </div>
            </div>
          </RouterLink>
        </div>
      </section>

      <!-- PRÓXIMOS EVENTOS -->
      <section v-if="eventosStore.eventos.length > 0" aria-labelledby="sec-eventos" class="mb-14">
        <div class="flex items-end justify-between gap-4 flex-wrap mb-7">
          <div>
            <p class="text-xs font-bold text-[#F48024] uppercase tracking-widest mb-1 flex items-center gap-1.5">
              <i class="pi pi-calendar" /> Agenda
            </p>
            <h2 id="sec-eventos" class="font-[Fraunces,serif] font-semibold text-2xl md:text-3xl text-[#0C0D0E]">
              Próximos Eventos
            </h2>
          </div>
          <RouterLink to="/eventos"
            class="text-sm font-medium text-[#F48024] hover:text-[#DA6B0F] transition-colors flex items-center gap-1 no-underline">
            Ver todos <i class="pi pi-arrow-right text-[11px]" />
          </RouterLink>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          <RouterLink v-for="ev in eventosStore.eventos.slice(0, 4)" :key="ev.hash" :to="`/eventos/${ev.hash}`"
            class="bg-white rounded-xl border border-[#E3E6E8] overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 flex flex-col no-underline">
            <!-- Capa ou placeholder com ícone -->
            <img v-if="ev.capa_url_publica" :src="ev.capa_url_publica" :alt="ev.titulo"
              class="w-full h-[110px] object-cover" />
            <div v-else class="h-[110px] flex items-center justify-center"
              :style="{ background: modalidadeEvento[ev.modalidade]?.bg ?? '#F3F4F6' }">
              <i class="pi pi-calendar text-[36px] opacity-20"
                :style="{ color: modalidadeEvento[ev.modalidade]?.color ?? '#6B7280' }" />
            </div>

            <div class="p-4 flex flex-col gap-2 flex-1">
              <!-- Badge modalidade -->
              <span class="self-start text-[10px] font-bold px-2 py-0.5 rounded-full" :style="{
                color: modalidadeEvento[ev.modalidade]?.color,
                background: modalidadeEvento[ev.modalidade]?.bg,
              }">
                {{ modalidadeEvento[ev.modalidade]?.label ?? ev.modalidade }}
              </span>

              <!-- Título -->
              <p class="text-[13px] font-semibold text-[#0C0D0E] leading-snug line-clamp-2 m-0">
                {{ ev.titulo }}
              </p>

              <!-- Data -->
              <p v-if="ev.data_inicio" class="text-[11px] text-[#9199A1] flex items-center gap-1 m-0">
                <i class="pi pi-calendar text-[10px]" />
                {{ formatarDataEvento(ev.data_inicio) }}
              </p>

              <!-- Local -->
              <p v-if="ev.local" class="text-[11px] text-[#9199A1] flex items-center gap-1 m-0 line-clamp-1">
                <i class="pi pi-map-marker text-[10px]" />
                {{ ev.local }}
              </p>
            </div>
          </RouterLink>
        </div>
      </section>

      <!-- DESTAQUES E NOTÍCIAS -->
      <section id="noticias" aria-labelledby="sec-destaques" class="mb-14">
        <div class="flex items-end justify-between gap-4 flex-wrap mb-7">
          <div>
            <h2 id="sec-destaques" class="font-[Fraunces,serif] font-semibold text-2xl md:text-3xl text-[#0C0D0E]">
              Destaques
            </h2>
            <p class="text-[#6A737C] text-sm mt-1">Novidades e avisos importantes da secretaria</p>
          </div>
          <RouterLink to="/noticias" class="text-[#F48024] text-sm font-medium whitespace-nowrap hover:underline">Ver
            todas →</RouterLink>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[2fr_1fr] gap-5">
          <!-- Destaque principal -->
          <RouterLink v-if="noticiaDestaque" :to="`/noticia/${noticiaDestaque.hash}`"
            class="bg-[#1A1B1E] text-white rounded-lg overflow-hidden hover:shadow-xl transition-shadow border border-white/5 no-underline block"
            role="article">
            <div
              class="w-full h-44 bg-gradient-to-br from-[#2A2B2E] to-[#1A1B1E] flex items-center justify-center overflow-hidden"
              aria-hidden="true">
              <img v-if="noticiaDestaque.capa_url_publica" :src="noticiaDestaque.capa_url_publica"
                :alt="noticiaDestaque.titulo" class="w-full h-full object-cover" />
              <svg v-else class="w-16 h-16 text-white/10" fill="none" stroke="currentColor" stroke-width="1"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
              </svg>
            </div>
            <div class="p-6">
              <p class="text-xs uppercase tracking-wider text-[#F48024] font-medium mb-2">{{ noticiaDestaque.tipo }}</p>
              <h3 class="font-[Fraunces,serif] font-semibold text-xl mb-2.5 leading-tight">
                {{ noticiaDestaque.titulo }}
              </h3>
              <p v-if="noticiaDestaque.descricao" class="text-sm text-white/55 mb-5 leading-relaxed line-clamp-2">
                {{ noticiaDestaque.descricao }}
              </p>
              <div class="flex items-center justify-between text-xs">
                <span class="text-white/40">{{ formatarDataNoticia(noticiaDestaque.data_publicacao) }}</span>
                <span class="bg-[#F48024] text-white font-medium py-1.5 px-4 rounded">
                  Ver publicação
                </span>
              </div>
            </div>
          </RouterLink>

          <!-- Sem destaque ainda -->
          <div v-else
            class="bg-[#1A1B1E] text-white rounded-lg overflow-hidden border border-white/5 flex items-center justify-center h-48">
            <p class="text-white/30 text-sm">Nenhum destaque publicado</p>
          </div>

          <!-- Lista de notícias -->
          <div class="flex flex-col gap-3" role="list" aria-label="Lista de notícias">
            <RouterLink v-for="noticia in noticias.filter((n) => n.hash !== noticiaDestaque?.hash).slice(0, 3)"
              :key="noticia.hash" :to="`/noticia/${noticia.hash}`"
              class="bg-white rounded-lg border border-[#E3E6E8] p-4 hover:border-[#BABFC4] hover:shadow-sm transition-all no-underline block"
              role="listitem">
              <p class="text-xs uppercase tracking-wider font-medium mb-1"
                :style="{ color: { orange: '#F48024', green: '#059669', amber: '#D97706', blue: '#2563EB', purple: '#7C3AED' }[tipoNoticiaColor(noticia.tipo)] ?? '#6A737C' }">
                {{ noticia.tipo }}
              </p>
              <h4 class="text-sm font-medium text-[#0C0D0E] mb-1 leading-snug">{{ noticia.titulo }}</h4>
              <p class="text-xs text-[#9199A1]">{{ formatarDataNoticia(noticia.data_publicacao) }}</p>
            </RouterLink>
          </div>
        </div>
      </section>

      <!-- FORMADORES -->
      <section id="formadores" aria-labelledby="sec-form" class="mb-14">
        <div class="flex items-end justify-between gap-4 flex-wrap mb-7">
          <div>
            <h2 id="sec-form" class="font-[Fraunces,serif] font-semibold text-2xl md:text-3xl text-[#0C0D0E]">
              Equipe de Formadores
            </h2>
            <p class="text-[#6A737C] text-sm mt-1">Profissionais responsáveis pelas trilhas do portal</p>
          </div>
          <RouterLink to="/formadores"
            class="text-sm font-medium text-[#F48024] hover:text-[#DA6B0F] transition-colors flex items-center gap-1 no-underline">
            Ver todos
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
              aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </RouterLink>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4" role="list">
          <div v-for="formador in formadores" :key="formador.hash"
            class="bg-white rounded-lg border border-[#E3E6E8] p-5 text-center hover:border-[#BABFC4] hover:shadow-sm transition-all"
            role="listitem">
            <div class="w-12 h-12 rounded-full mx-auto mb-3 overflow-hidden flex items-center justify-center">
              <img v-if="formador.avatar" :src="formador.avatar" :alt="formador.nome"
                class="w-full h-full object-cover" />
              <div v-else
                class="w-full h-full flex items-center justify-center bg-gradient-to-br text-white text-sm font-bold"
                :class="gradienteFormador(formador.hash)">
                {{ iniciaisFormador(formador.nome) }}
              </div>
            </div>
            <p class="font-medium text-sm mb-0.5 text-[#0C0D0E]">{{ formador.nome }}</p>
            <p class="text-xs text-[#6A737C]">{{ formador.areas[0] ?? '—' }}</p>
          </div>
        </div>
      </section>
    </main>

    <!-- FOOTER -->
    <footer class="bg-[#0C0D0E] text-white/55 pt-10 pb-6 mt-6 border-t border-white/5">
      <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-[2fr_1fr_1fr] gap-8 mb-8">
        <div>
          <img src="/images/logo-footer.png" alt="AVA Grajaú" class="h-32 -mb-2" />
          <p class="text-sm leading-relaxed">
            Secretaria Municipal de Educação de Grajaú, comprometida com a formação continuada e a valorização
            dos profissionais da educação da rede pública municipal.
          </p>
        </div>
        <div>
          <h4 class="text-[#F48024] text-xs uppercase tracking-wider font-medium mb-4">Acesso rápido</h4>
          <ul class="space-y-2 list-none p-0 m-0">
            <li><RouterLink to="/trilhas" class="text-white/50 text-sm hover:text-white transition-colors">Trilhas de
                aprendizagem</RouterLink></li>
            <li><RouterLink to="/noticias" class="text-white/50 text-sm hover:text-white transition-colors">Notícias e
                avisos</RouterLink></li>
            <li><RouterLink to="/formadores" class="text-white/50 text-sm hover:text-white transition-colors">Equipe de
                formadores</RouterLink></li>
            <li><a href="#" class="text-white/50 text-sm hover:text-white transition-colors">Calendário de eventos</a>
            </li>
          </ul>
        </div>
        <div>
          <h4 class="text-[#F48024] text-xs uppercase tracking-wider font-medium mb-4">Institucional</h4>
          <ul class="space-y-2 list-none p-0 m-0">
            <li>
              <a href="https://www.grajau.ma.gov.br" target="_blank" rel="noopener noreferrer"
                class="text-white/50 text-sm hover:text-white transition-colors">
                Prefeitura de Grajaú
              </a>
            </li>
            <li><a href="#" class="text-white/50 text-sm hover:text-white transition-colors">SEMED – Secretaria</a></li>
            <li><RouterLink to="/politica-de-privacidade" class="text-white/50 text-sm hover:text-white transition-colors">Política de privacidade</RouterLink>
            </li>
            <li>
                <button
                    class="text-white/50 text-sm hover:text-white transition-colors bg-transparent border-none p-0 cursor-pointer"
                    @click="feedbackAberto = true"
                >
                    Fale conosco
                </button>
            </li>
          </ul>
        </div>
      </div>

      <div
        class="max-w-7xl mx-auto px-6 border-t border-white/8 pt-5 flex flex-wrap justify-between gap-4 text-xs text-white/30">
        <span>© 2025 Secretaria Municipal de Educação de Grajaú (MA)</span>
        <span>Desenvolvido para a rede municipal de ensino.</span>
      </div>
    </footer>

    <FeedbackModal v-model:visible="feedbackAberto" />
  </div>
</template>

<style scoped>
.hero-fade-enter-active,
.hero-fade-leave-active {
  transition: opacity 0.4s ease, transform 0.4s ease;
}

.hero-fade-enter-from {
  opacity: 0;
  transform: translateY(10px);
}

.hero-fade-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}
</style>
