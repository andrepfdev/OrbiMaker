/**
 * Habilidades da BNCC Computação referenciadas pelas missões da OrbiCity.
 * Fonte: material-base/bncc-computacao/ensino-fundamental/**.
 * (Mapa local enquanto não há tabela rica de habilidades no backend.)
 */
export interface HabilidadeBncc {
  eixo: 'Pensamento Computacional' | 'Mundo Digital' | 'Cultura Digital'
  texto: string
}

export const bnccOrbicity: Record<string, HabilidadeBncc> = {
  EF06CO02: {
    eixo: 'Pensamento Computacional',
    texto:
      'Elaborar algoritmos que envolvam instruções sequenciais, de repetição e de seleção usando uma linguagem de programação.',
  },
  EF06CO03: {
    eixo: 'Pensamento Computacional',
    texto:
      'Descrever com precisão a solução de um problema, construindo o programa que implementa a solução descrita.',
  },
  EF06CO04: {
    eixo: 'Pensamento Computacional',
    texto:
      'Construir soluções de problemas usando a técnica de decomposição e automatizar tais soluções usando uma linguagem de programação.',
  },
  EF06CO05: {
    eixo: 'Pensamento Computacional',
    texto:
      'Identificar os recursos ou insumos necessários (entradas) para a resolução de problemas, bem como os resultados esperados (saídas).',
  },
  EF07CO02: {
    eixo: 'Pensamento Computacional',
    texto: 'Analisar programas para detectar e remover erros, ampliando a confiança na sua correção.',
  },
  EF07CO05: {
    eixo: 'Pensamento Computacional',
    texto:
      'Criar algoritmos fazendo uso da decomposição e do reúso no processo de solução, de forma colaborativa, e automatizá-los usando uma linguagem de programação.',
  },
  EF07CO11: {
    eixo: 'Cultura Digital',
    texto:
      'Criar, documentar e publicar, de forma individual ou colaborativa, produtos usando recursos de tecnologia.',
  },
  EF09CO03: {
    eixo: 'Pensamento Computacional',
    texto:
      'Usar autômatos para descrever comportamentos de forma abstrata, automatizando-os através de uma linguagem de programação baseada em eventos.',
  },
}

export function getHabilidade(codigo: string): HabilidadeBncc | undefined {
  return bnccOrbicity[codigo]
}
