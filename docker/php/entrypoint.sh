#!/bin/sh
set -e

DB_HOST="${DB_HOST:-mysql}"
DB_PORT="${DB_PORT:-3306}"

echo "[entrypoint] Aguardando MySQL em ${DB_HOST}:${DB_PORT}..."

# Tenta conectar via PDO até o MySQL estar disponível.
# DB_USER e DB_PASS são passados apenas para este healthcheck;
# o CI4 lê as credenciais reais do backend/.env.
until php -r "
    try {
        new PDO(
            'mysql:host=${DB_HOST};port=${DB_PORT}',
            getenv('DB_USER'),
            getenv('DB_PASS')
        );
        exit(0);
    } catch (Exception \$e) {
        exit(1);
    }
" 2>/dev/null; do
    sleep 2
done

echo "[entrypoint] MySQL disponível."

cd /var/www/html

echo "[entrypoint] Aplicando migrations..."
php spark migrate --force
echo "[entrypoint] Migrations concluídas."

exec php-fpm -F
