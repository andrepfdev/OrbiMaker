import { ref } from 'vue'

/**
 * Jornada ambiente do mundo de Orbis — estado em escopo de missão, então continua
 * tocando ao navegar entre `/` e `/regiao/:slug` (o <audio> nunca é recriado nem
 * pausado na troca de rota).
 *
 * Áudio: "Maltine" por teefyz / Pixabay (Pixabay Content License). ~112 kbps.
 */
const SRC = '/orbi/ambiente.mp3'
const PREF = 'orbi_som'

const ligado = ref(false)
const disponivel = ref(false)

let audio: HTMLAudioElement | null = null
let autoArmado = false

function getAudio(): HTMLAudioElement {
  if (!audio) {
    audio = new Audio(SRC)
    audio.loop = true
    audio.volume = 0.3
    audio.preload = 'auto'
    audio.addEventListener('playing', () => { ligado.value = true; disponivel.value = true })
    audio.addEventListener('pause', () => { ligado.value = false })
    audio.addEventListener('error', () => { disponivel.value = false })
  }
  return audio
}

function lerPref(): string | null {
  try { return localStorage.getItem(PREF) } catch { return null }
}
function gravarPref(v: '0' | '1') {
  try { localStorage.setItem(PREF, v) } catch { /* ignore */ }
}

async function tocar(): Promise<void> {
  try {
    await getAudio().play()
    gravarPref('1')
  } catch {
    ligado.value = false // sem arquivo ou autoplay bloqueado antes de um gesto
  }
}

function pausar(): void {
  audio?.pause()
  gravarPref('0')
}

function alternar(): void {
  ligado.value ? pausar() : tocar()
}

/** Arma uma vez o autoinício na 1ª interação do usuário (política de autoplay). */
function armarAutoInicio(): void {
  if (autoArmado || ligado.value) return
  autoArmado = true
  const start = () => {
    window.removeEventListener('pointerdown', start)
    window.removeEventListener('keydown', start)
    if (lerPref() !== '0') tocar()
  }
  window.addEventListener('pointerdown', start, { once: true })
  window.addEventListener('keydown', start, { once: true })
}

export function useAmbiente() {
  return { ligado, disponivel, tocar, pausar, alternar, armarAutoInicio }
}
