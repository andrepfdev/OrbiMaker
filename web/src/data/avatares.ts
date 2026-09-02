/**
 * Os 4 personagens que o usuário pode escolher para se representar.
 * Guardado em `users.avatar_preset` (só o `id`). É diferente da foto de
 * perfil (`users.avatar`) — este personagem é usado no certificado e em
 * outros lugares do AVA.
 *
 * `thumb` = quadrado 512×512 (picker/avatar); `full` = PNG de corpo inteiro
 * com fundo transparente (para composições como o certificado).
 */
export interface AvatarPreset {
  id: string
  label: string
  thumb: string
  full: string
}

export const avatares: AvatarPreset[] = [
  {
    id: 'menina_acenando',
    label: 'Exploradora',
    thumb: '/orbi/avatares/menina_acenando.webp',
    full: '/orbi/menina_acenando_nobg.png',
  },
  {
    id: 'menino_arduino',
    label: 'Maker',
    thumb: '/orbi/avatares/menino_arduino.webp',
    full: '/orbi/menino_arduino_nobg.png',
  },
  {
    id: 'professor_bracos_cruzados',
    label: 'Mentor',
    thumb: '/orbi/avatares/professor_bracos_cruzados.webp',
    full: '/orbi/professor_bracos_cruzados_nobg.png',
  },
  {
    id: 'professora_tablet',
    label: 'Mentora',
    thumb: '/orbi/avatares/professora_tablet.webp',
    full: '/orbi/professora_tablet_nobg.png',
  },
]

export function getAvatarPreset(id?: string | null): AvatarPreset | undefined {
  if (!id) return undefined
  return avatares.find((a) => a.id === id)
}
