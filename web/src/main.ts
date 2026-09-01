import { createApp } from 'vue'
import { createPinia } from 'pinia'
import 'primeicons/primeicons.css'
import 'vue-virtual-scroller/dist/vue-virtual-scroller.css'
import './assets/main.css'

import PrimeVue from 'primevue/config'
import Aura from '@primevue/themes/aura'
import ToastService from 'primevue/toastservice'
import ConfirmationService from 'primevue/confirmationservice'
import Tooltip from 'primevue/tooltip'

const localePt = {
  accepts: 'Aceita',
  addRule: 'Adicionar Regra',
  am: 'AM',
  apply: 'Aplicar',
  cancel: 'Cancelar',
  choose: 'Escolher',
  chooseDate: 'Escolher Data',
  chooseMonth: 'Escolher Mês',
  chooseYear: 'Escolher Ano',
  close: 'Fechar',
  completed: 'Concluído',
  contains: 'Contém',
  custom: 'Personalizado',
  dateAfter: 'Data é posterior a',
  dateBefore: 'Data é anterior a',
  dateFormat: 'dd/mm/yy',
  dateIs: 'Data é',
  dateIsNot: 'Data não é',
  dayNames: ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'],
  dayNamesMin: ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'],
  dayNamesShort: ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'],
  emptyFilterMessage: 'Nenhum resultado encontrado',
  emptyMessage: 'Nenhuma opção disponível',
  emptySearchMessage: 'Nenhum resultado encontrado',
  emptySelectionMessage: 'Nenhum item selecionado',
  endsWith: 'Termina com',
  equals: 'Igual',
  fileSizeTypes: ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'],
  filter: 'Filtro',
  firstDayOfWeek: 1,
  dayView: 'Visualização do dia',
  monthView: 'Visualização do mês',
  yearView: 'Visualização do ano',
  decadeView: 'Visualização da década',
  hide: 'Ocultar',
  today: 'Hoje',
  weekHeader: 'Sem',
  monthNames: ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'],
  monthNamesShort: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
  nextDecade: 'Próxima década',
  nextHour: 'Próxima hora',
  nextMinute: 'Próximo minuto',
  nextMonth: 'Próximo mês',
  nextSecond: 'Próximo segundo',
  nextYear: 'Próximo ano',
  noFilter: 'Sem filtro',
  notContains: 'Não contém',
  notEquals: 'Diferente',
  now: 'Agora',
  passwordPrompt: 'Digite uma senha',
  pending: 'Pendente',
  pm: 'PM',
  prevDecade: 'Década anterior',
  prevHour: 'Hora anterior',
  prevMinute: 'Minuto anterior',
  prevMonth: 'Mês anterior',
  prevSecond: 'Segundo anterior',
  prevYear: 'Ano anterior',
  removeRule: 'Remover Regra',
  reject: 'Não',
  accept: 'Sim',
  clear: 'Limpar',
  search: 'Pesquisar',
  selectAll: 'Selecionar todos',
  selectionMessage: '{0} itens selecionados',
  show: 'Mostrar',
  emptyFilterMessageChars: 'Nenhum resultado encontrado',
  emptySearchMessageChars: 'Nenhum resultado encontrado',
  startsWith: 'Começa com',
  strong: 'Forte',
  medium: 'Médio',
  weak: 'Fraco',
  fileChosenMessage: '{0} arquivos',
  noFileChosenMessage: 'Nenhum arquivo escolhido',
}

import App from './App.vue'
import router from './router'

const app = createApp(App)

app.use(createPinia())
app.use(router)
app.use(PrimeVue, {
    theme: {
        preset: Aura,
        options: {
            darkModeSelector: '.dark',
        },
    },
    locale: localePt,
})
app.use(ToastService)
app.use(ConfirmationService)
app.directive('tooltip', Tooltip)

app.mount('#app')
