<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useCertificadosStore } from '@/stores/certificados'

const route  = useRoute()
const store  = useCertificadosStore()
const codigo = route.params.codigo as string

const carregando = ref(true)

function formatarData(dt: string | null | undefined): string {
  if (!dt) return '—'
  const d = new Date(dt)
  const meses = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro']
  return `${d.getDate()} de ${meses[d.getMonth()]} de ${d.getFullYear()}`
}

onMounted(async () => {
  try {
    await store.verificarCertificado(codigo)
  } finally {
    carregando.value = false
  }
})
</script>

<template>
  <div class="verificacao">
    <!-- Logo -->
    <div class="verificacao__topo">
      <img src="/images/logo-blue.svg" alt="AVA" class="verificacao__logo" />
      <span class="verificacao__plataforma">Ambiente Virtual de Aprendizagem</span>
    </div>

    <!-- Loading -->
    <div v-if="carregando" class="verificacao__loading">
      <i class="pi pi-spin pi-spinner verificacao__spinner" />
      <p>Verificando certificado...</p>
    </div>

    <!-- Válido -->
    <div v-else-if="store.verificacao?.valido" class="verificacao__card verificacao__card--valido">
      <div class="verificacao__icone-wrap verificacao__icone-wrap--valido">
        <i class="pi pi-verified" />
      </div>

      <h1 class="verificacao__titulo">Certificado Válido</h1>
      <p class="verificacao__descricao">
        Este certificado foi emitido pela Secretaria Municipal de Educação e sua autenticidade foi confirmada.
      </p>

      <div class="verificacao__dados">
        <div class="verificacao__dado">
          <span class="verificacao__dado-label">Participante</span>
          <span class="verificacao__dado-valor">{{ store.verificacao.nome }}</span>
        </div>
        <div class="verificacao__dado">
          <span class="verificacao__dado-label">
            {{ store.verificacao.tipo === 'trilha' ? 'Trilha de Formação' : 'Evento' }}
          </span>
          <span class="verificacao__dado-valor">{{ store.verificacao.titulo }}</span>
        </div>
        <div v-if="store.verificacao.carga_horaria" class="verificacao__dado">
          <span class="verificacao__dado-label">Carga Horária</span>
          <span class="verificacao__dado-valor">
            {{ store.verificacao.carga_horaria }} hora{{ store.verificacao.carga_horaria > 1 ? 's' : '' }}
          </span>
        </div>
        <div class="verificacao__dado">
          <span class="verificacao__dado-label">Emitido em</span>
          <span class="verificacao__dado-valor">{{ formatarData(store.verificacao.data_emissao) }}</span>
        </div>
        <div class="verificacao__dado">
          <span class="verificacao__dado-label">Código</span>
          <span class="verificacao__dado-valor verificacao__codigo">{{ codigo }}</span>
        </div>
      </div>
    </div>

    <!-- Inválido -->
    <div v-else class="verificacao__card verificacao__card--invalido">
      <div class="verificacao__icone-wrap verificacao__icone-wrap--invalido">
        <i class="pi pi-times-circle" />
      </div>

      <h1 class="verificacao__titulo">Certificado Não Encontrado</h1>
      <p class="verificacao__descricao">
        O código <strong>{{ codigo }}</strong> não corresponde a nenhum certificado emitido por esta plataforma.
        Verifique se o código foi digitado corretamente.
      </p>
    </div>

    <p class="verificacao__rodape">
      Verificação automática de autenticidade — AVA / SEMED
    </p>
  </div>
</template>

<style scoped>
.verificacao {
  min-height: 100vh;
  background: #F9FAFB;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 40px 16px;
  gap: 32px;
}

.verificacao__topo {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
}

.verificacao__logo {
  height: 48px;
  width: auto;
}

.verificacao__plataforma {
  font-size: 13px;
  color: #6B7280;
  font-weight: 500;
}

.verificacao__loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  color: #6B7280;
  font-size: 15px;
}

.verificacao__spinner {
  font-size: 32px;
  color: #003099;
}

.verificacao__card {
  background: #ffffff;
  border-radius: 16px;
  border: 2px solid;
  padding: 40px 32px;
  max-width: 560px;
  width: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 20px;
  box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
}

.verificacao__card--valido  { border-color: #16A34A; }
.verificacao__card--invalido { border-color: #DC2626; }

.verificacao__icone-wrap {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 32px;
}

.verificacao__icone-wrap--valido {
  background: #F0FDF4;
  color: #16A34A;
}

.verificacao__icone-wrap--invalido {
  background: #FEF2F2;
  color: #DC2626;
}

.verificacao__titulo {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
  text-align: center;
}

.verificacao__descricao {
  font-size: 14px;
  color: #6B7280;
  text-align: center;
  line-height: 1.6;
  max-width: 420px;
}

.verificacao__dados {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 0;
  border: 1px solid #EAECF0;
  border-radius: 10px;
  overflow: hidden;
}

.verificacao__dado {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 12px;
  padding: 12px 16px;
  border-bottom: 1px solid #F3F4F6;
}

.verificacao__dado:last-child {
  border-bottom: none;
}

.verificacao__dado-label {
  font-size: 12px;
  font-weight: 600;
  color: #6B7280;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  white-space: nowrap;
}

.verificacao__dado-valor {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
  text-align: right;
}

.verificacao__codigo {
  font-family: 'Courier New', monospace;
  font-size: 12px;
  color: #003099;
  word-break: break-all;
}

.verificacao__rodape {
  font-size: 12px;
  color: #9CA3AF;
  text-align: center;
}
</style>
