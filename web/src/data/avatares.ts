/**
 * Os 4 personagens que o usuário pode escolher para se representar.
 * Guardado em `users.avatar_preset` (só o `id`). É diferente da foto de
 * perfil (`users.avatar`) — este personagem é usado no certificado e em
 * outros lugares do AVA.
 *
 * `thumb` = quadrado 512×512 (picker/avatar); `body` = corpo inteiro leve em
 * webp (~40 KB, para a interface); `full` = PNG de corpo inteiro em alta
 * resolução (para composições pesadas como o certificado).
 */
export interface AvatarPreset {
  id: string
  label: string
  /** Uma linha curta de identidade, mostrada sob o nome. */
  vibe: string
  thumb: string
  body: string
  full: string
}

export const avatares: AvatarPreset[] = [
  {
    id: 'menina_acenando',
    label: 'Nina',
    vibe: 'pergunta primeiro',
    thumb: '/orbi/avatares/menina_acenando.webp',
    body: '/orbi/avatares/menina_acenando-full.webp',
    full: '/orbi/menina_acenando_nobg.png',
  },
  {
    id: 'menino_arduino',
    label: 'Téo',
    vibe: 'põe a mão na massa',
    thumb: '/orbi/avatares/menino_arduino.webp',
    body: '/orbi/avatares/menino_arduino-full.webp',
    full: '/orbi/menino_arduino_nobg.png',
  },
  {
    id: 'professor_bracos_cruzados',
    label: 'Rui',
    vibe: 'mostra o caminho',
    thumb: '/orbi/avatares/professor_bracos_cruzados.webp',
    body: '/orbi/avatares/professor_bracos_cruzados-full.webp',
    full: '/orbi/professor_bracos_cruzados_nobg.png',
  },
  {
    id: 'professora_tablet',
    label: 'Ada',
    vibe: 'domina o assunto',
    thumb: '/orbi/avatares/professora_tablet.webp',
    body: '/orbi/avatares/professora_tablet-full.webp',
    full: '/orbi/professora_tablet_nobg.png',
  },
]

export function getAvatarPreset(id?: string | null): AvatarPreset | undefined {
  if (!id) return undefined
  return avatares.find((a) => a.id === id)
}
