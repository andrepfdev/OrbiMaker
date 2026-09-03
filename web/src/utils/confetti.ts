import confetti from '@hiseb/confetti'

/** Paleta Orbi Maker: roxo primário + amarelo de destaque. */
const CORES_ORBI = ['#6a42c2', '#8f6ff0', '#facc15', '#fbbf24', '#ffffff']

function respeitaReducaoDeMovimento(): boolean {
  return (
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches
  )
}

/**
 * Dispara confetes comemorativos. Usado ao concluir uma missão/jornada.
 * Não faz nada se o usuário pediu redução de movimento no sistema.
 */
export function celebrar(): void {
  if (respeitaReducaoDeMovimento()) return

  const largura = window.innerWidth
  const altura = window.innerHeight

  // Duas rajadas a partir das laterais inferiores, como um "canhão" de festa.
  const posicoes = [
    { x: largura * 0.15, y: altura * 0.75 },
    { x: largura * 0.85, y: altura * 0.75 },
  ]

  posicoes.forEach((position, i) => {
    setTimeout(() => {
      confetti({ position, count: 120, velocity: 260, size: 1.1, fade: true, color: CORES_ORBI })
    }, i * 150)
  })
}
