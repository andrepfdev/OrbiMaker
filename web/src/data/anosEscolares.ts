/**
 * Lista fixa de anos escolares para o perfil do aluno.
 * Espelha backend/app/Config/AnosEscolares.php — mantenha os dois em sincronia.
 */
export interface AnoEscolar {
  code: string
  label: string
}

export const anosEscolares: AnoEscolar[] = [
  { code: 'infantil', label: 'Educação Infantil' },
  { code: 'ef1', label: '1º ano (Fundamental)' },
  { code: 'ef2', label: '2º ano (Fundamental)' },
  { code: 'ef3', label: '3º ano (Fundamental)' },
  { code: 'ef4', label: '4º ano (Fundamental)' },
  { code: 'ef5', label: '5º ano (Fundamental)' },
  { code: 'ef6', label: '6º ano (Fundamental)' },
  { code: 'ef7', label: '7º ano (Fundamental)' },
  { code: 'ef8', label: '8º ano (Fundamental)' },
  { code: 'ef9', label: '9º ano (Fundamental)' },
  { code: 'em1', label: '1ª série (Médio)' },
  { code: 'em2', label: '2ª série (Médio)' },
  { code: 'em3', label: '3ª série (Médio)' },
]

const mapaAnos = new Map(anosEscolares.map((a) => [a.code, a.label]))

export function labelAno(code?: string | null): string {
  if (!code) return '—'
  return mapaAnos.get(code) ?? code
}
