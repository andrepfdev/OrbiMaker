# Orbi Maker — Portal

Portal de formação docente em Computação e Robótica. A página inicial é o **mundo
de Orbis**: um mapa ilustrado 2.5D no estilo *Interland* do Google — passe pelas
ilhas, clique numa região e, com uma animação de "voo", entre no AVA.

## Estrutura do repositório

| Pasta | O que é |
|---|---|
| `web/` | Frontend SPA — Vue 3 + TypeScript + Vite + Tailwind + PrimeVue + Pinia (fork do projeto `semed-ava`). |
| `backend/` | API — CodeIgniter 4 com Auth JWT, Trilhas/Módulos, Avaliações, Certificados, Eventos (fork do `semed-ava`). |
| `docker/`, `docker-compose.yml` | Ambiente de produção (MariaDB + PHP-FPM + nginx). |
| `material-base/` | Material anterior ao site: deck institucional (`apresentacao.html`), dados da BNCC Computação (`bncc-computacao/`), ilustrações (`imagens/`, `img/`), PDFs e notas de conceito. Fonte de conteúdo e de assets. |

## O mundo de Orbis (frontend)

- `web/src/views/MundoOrbisView.vue` — página `/`: compõe o mapa, o HUD e a transição de "voo".
- `web/src/components/orbis/MundoOrbis.vue` — o mapa: parallax leve, hotspots, navegação por teclado, fallback em grade no mobile / `prefers-reduced-motion`.
- `web/src/components/orbis/IlhaHotspot.vue` — botão-hotspot de uma região (glow + rótulo no hover/foco).
- `web/src/components/orbis/HudOrbis.vue` — HUD fixo (logo · Sobre · Entrar · Som · Config com acessibilidade).
- `web/src/data/regioes.ts` — as 8 regiões (nome, área, cor, posição no mapa, rota de destino).

A antiga home institucional foi movida para a rota `/portal`.

## Rodar em desenvolvimento

```bash
# Frontend
cd web && npm install && npm run dev        # http://localhost:5173

# Backend (precisa de MySQL/MariaDB — ver backend/.env)
cd backend && composer install
#   docker compose up -d mysql   (ou aponte o .env para um banco local)
php spark migrate && php spark db:seed DatabaseSeeder
php spark serve                              # http://localhost:8080
```
