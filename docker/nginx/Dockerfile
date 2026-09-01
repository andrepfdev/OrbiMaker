# ── Stage 1: build SPA ──────────────────────────────────────────
FROM node:22-alpine AS frontend-builder
WORKDIR /app
COPY frontend/package*.json ./
RUN npm ci --prefer-offline
COPY frontend/ .
RUN npm run build

# ── Stage 2: nginx ───────────────────────────────────────────────
FROM nginx:1.27-alpine

# SPA estática
COPY --from=frontend-builder /app/dist /var/www/frontend/dist

# Imagens estáticas do backend (brasao.png, logo.svg) — baked na imagem
COPY backend/public/images /var/www/html/public/images

# Configs nginx
COPY docker/nginx/nginx.conf   /etc/nginx/nginx.conf
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

# /uploads/ vem do volume compartilhado montado no compose
EXPOSE 80
