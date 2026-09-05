<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useNoticiasStore, tipoNoticiaColor } from '@/stores/noticias'
import { useAdminJornadasStore } from '@/stores/adminJornadas'
import { api } from '@/services/api'

const store = useNoticiasStore()
const adminJornadasStore = useAdminJornadasStore()

const statsApi = ref({ professores: 0, formadores: 0, jornadas: 0, jornadasPublicadas: 0 })

onMounted(async () => {
  adminJornadasStore.carregarJornadas()
  store.carregarNoticiasAdmin()

  try {
    const data = await api.get<typeof statsApi.value>('/stats')
    statsApi.value = data
  } catch {
    // silencia — valores ficam em 0
  }
})

function formatarDataCurta(dt: string | null): string {
  if (!dt) return '—'
  return new Date(dt).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

const stats = computed(() => [
  {
    label: 'Jornadas',
    value: statsApi.value.jornadas,
    subtitle: `${statsApi.value.jornadasPublicadas} publicadas`,
    borderColor: '#6366F1',
    iconBg: '#EEF2FF',
    iconColor: '#6366F1',
    icon: 'pi pi-bookmark',
    linkLabel: 'Ver jornadas',
    linkTo: '/dashboard/jornadas',
  },
  {
    label: 'Professores',
    value: statsApi.value.professores,
    subtitle: 'professores ativos',
    borderColor: '#10B981',
    iconBg: '#ECFDF5',
    iconColor: '#10B981',
    icon: 'pi pi-users',
    linkLabel: 'Ver professores',
    linkTo: '/dashboard/usuarios',
  },
  {
    label: 'Notícias',
    value: store.noticias.length,
    subtitle: `${store.noticias.filter(n => n.publicada).length} publicadas`,
    borderColor: '#6A42C2',
    iconBg: '#FFF4EC',
    iconColor: '#6A42C2',
    icon: 'pi pi-file-edit',
    linkLabel: 'Ver notícias',
    linkTo: '/dashboard/noticias',
  },
  {
    label: 'Formadores',
    value: statsApi.value.formadores,
    subtitle: 'formadores ativos',
    borderColor: '#8B5CF6',
    iconBg: '#F5F3FF',
    iconColor: '#8B5CF6',
    icon: 'pi pi-graduation-cap',
    linkLabel: 'Ver formadores',
    linkTo: '/dashboard/usuarios',
  },
])

/* ── Recent news ── */
const ultimasNoticias = computed(() => store.noticias.slice(0, 5))

const tipoColorMap: Record<string, string> = {
  orange: '#6A42C2',
  green: '#10B981',
  amber: '#F59E0B',
  blue: '#3B82F6',
  purple: '#8B5CF6',
}

/* ── Jornadas recentes (dados reais) ── */
const jornadasRecentes = computed(() =>
  adminJornadasStore.jornadas.slice(0, 4).map(t => ({
    hash:        t.hash,
    nome:        t.titulo,
    missoes:     t.totalMissoes   ?? 0,
    professores: t.totalInscritos ?? 0,
    progresso:   t.progressoMedio ?? 0,
  }))
)
</script>

<template>
  <div>
    <!-- Page header -->
    <div class="home-header">
      <h1 class="home-title">Dashboard</h1>
      <p class="home-subtitle">Visão geral do AVA · Orbi Maker.</p>
    </div>

    <!-- Stat cards -->
    <div class="stats-grid">
      <div
        v-for="stat in stats"
        :key="stat.label"
        class="stat-card"
      >
        <div class="stat-card__top">
          <div
            class="stat-card__icon"
            :style="{ background: stat.iconBg, color: stat.iconColor }"
          >
            <i :class="stat.icon" />
          </div>
          <span class="stat-card__label">{{ stat.label }}</span>
        </div>
        <p class="stat-card__value">{{ stat.value }}</p>
        <p class="stat-card__subtitle">{{ stat.subtitle }}</p>
        <RouterLink :to="stat.linkTo" class="stat-card__link">
          {{ stat.linkLabel }} <span>→</span>
        </RouterLink>
      </div>
    </div>

    <!-- Two-column section: Jornadas + Noticias -->
    <div class="dashboard-grid">
      <!-- Jornadas Recentes -->
      <div class="section-card">
        <div class="section-header">
          <h2 class="section-title">Jornadas em Andamento</h2>
          <RouterLink to="/dashboard/jornadas" class="section-link">Ver todas →</RouterLink>
        </div>
        <div class="jornada-list">
          <div v-for="jornada in jornadasRecentes" :key="jornada.hash" class="jornada-item">
            <div class="jornada-item__info">
              <p class="jornada-item__name">{{ jornada.nome }}</p>
              <p class="jornada-item__meta">{{ jornada.missoes }} missões · {{ jornada.professores }} professores</p>
            </div>
            <div class="jornada-item__progress">
              <div class="progress-bar">
                <div class="progress-bar__fill" :style="{ width: jornada.progresso + '%' }" />
              </div>
              <span class="progress-bar__label">{{ jornada.progresso }}%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Últimas Notícias -->
      <div class="section-card">
        <div class="section-header">
          <h2 class="section-title">Últimas Notícias</h2>
          <RouterLink to="/dashboard/noticias" class="section-link">Ver todas →</RouterLink>
        </div>
        <div class="news-list">
          <div v-for="noticia in ultimasNoticias" :key="noticia.hash" class="news-item">
            <div class="news-item__left">
              <span
                class="news-item__dot"
                :style="{ background: tipoColorMap[tipoNoticiaColor(noticia.tipo)] ?? '#6B7280' }"
              />
              <div class="news-item__info">
                <p class="news-item__title">{{ noticia.titulo }}</p>
                <p class="news-item__meta">{{ noticia.tipo }} · {{ formatarDataCurta(noticia.data_publicacao) }}</p>
              </div>
            </div>
            <span
              class="news-item__status"
              :class="noticia.publicada ? 'is-published' : 'is-draft'"
            >
              {{ noticia.publicada ? 'Publicada' : 'Rascunho' }}
            </span>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<style scoped>
/* Header */
.home-header {
  margin-bottom: 28px;
}

.home-title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
}

.home-subtitle {
  font-size: 14px;
  color: #9CA3AF;
  margin-top: 4px;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 16px;
  margin-bottom: 28px;
}

@media (max-width: 1200px) {
  .stats-grid { grid-template-columns: repeat(3, 1fr); }
}

@media (max-width: 768px) {
  .stats-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 480px) {
  .stats-grid { grid-template-columns: 1fr; }
}

.stat-card {
  background: #fff;
  border: 1.5px solid #EAECF0;
  border-radius: 12px;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.stat-card__top {
  display: flex;
  align-items: center;
  gap: 10px;
}

.stat-card__icon {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  flex-shrink: 0;
}

.stat-card__label {
  font-size: 13px;
  color: #6B7280;
  font-weight: 500;
}

.stat-card__value {
  font-size: 32px;
  font-weight: 700;
  color: #111827;
  line-height: 1;
  margin: 6px 0 2px;
}

.stat-card__subtitle {
  font-size: 12px;
  color: #9CA3AF;
}

.stat-card__link {
  font-size: 13px;
  color: #9CA3AF;
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 4px;
  margin-top: 8px;
  transition: color 0.15s;
}

.stat-card__link:hover {
  color: #6A42C2;
}

/* Dashboard grid: Two columns */
.dashboard-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

@media (max-width: 900px) {
  .dashboard-grid { grid-template-columns: 1fr; }
}

/* Section card */
.section-card {
  background: #fff;
  border: 1px solid #EAECF0;
  border-radius: 12px;
  overflow: hidden;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px 24px;
  border-bottom: 1px solid #F3F4F6;
}

.section-title {
  font-size: 15px;
  font-weight: 600;
  color: #111827;
}

.section-link {
  font-size: 13px;
  color: #6A42C2;
  text-decoration: none;
  font-weight: 500;
}

.section-link:hover {
  text-decoration: underline;
}

/* Jornada list */
.jornada-list {
  padding: 4px 0;
}

.jornada-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 24px;
  border-bottom: 1px solid #F9FAFB;
}

.jornada-item:last-child {
  border-bottom: none;
}

.jornada-item:hover {
  background: #FAFAFA;
}

.jornada-item__info {
  flex: 1;
  min-width: 0;
}

.jornada-item__name {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.jornada-item__meta {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 2px;
}

.jornada-item__progress {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
}

.progress-bar {
  width: 80px;
  height: 6px;
  background: #F3F4F6;
  border-radius: 3px;
  overflow: hidden;
}

.progress-bar__fill {
  height: 100%;
  background: #10B981;
  border-radius: 3px;
  transition: width 0.3s ease;
}

.progress-bar__label {
  font-size: 12px;
  font-weight: 600;
  color: #374151;
  min-width: 32px;
  text-align: right;
}

/* News list */
.news-list {
  padding: 4px 0;
}

.news-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 24px;
  border-bottom: 1px solid #F9FAFB;
}

.news-item:last-child {
  border-bottom: none;
}

.news-item:hover {
  background: #FAFAFA;
}

.news-item__left {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  flex: 1;
  min-width: 0;
}

.news-item__dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
  margin-top: 6px;
}

.news-item__info {
  flex: 1;
  min-width: 0;
}

.news-item__title {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.news-item__meta {
  font-size: 12px;
  color: #9CA3AF;
  margin-top: 2px;
}

.news-item__status {
  font-size: 11px;
  font-weight: 600;
  padding: 3px 8px;
  border-radius: 12px;
  flex-shrink: 0;
}

.news-item__status.is-published {
  color: #10B981;
  background: #ECFDF5;
}

.news-item__status.is-draft {
  color: #F59E0B;
  background: #FFFBEB;
}

</style>
