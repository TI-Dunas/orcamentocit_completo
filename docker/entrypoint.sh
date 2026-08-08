#!/bin/sh
set -e

cd /var/www/html

# Garante que o arquivo do banco SQLite existe (importante quando um volume
# novo e vazio é montado em /var/www/html/database)
if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
fi

chmod -R 775 storage bootstrap/cache database

# Gera (uma única vez) o token usado pelo script do servidor Windows para
# autenticar o envio dos dados de impressão. Fica salvo em
# storage/app/print_ingest_token.txt, que é persistido pelo volume
# app_storage - ou seja, sobrevive a reinicios/rebuilds do container.
if [ ! -f storage/app/print_ingest_token.txt ]; then
    php -r "echo bin2hex(random_bytes(32));" > storage/app/print_ingest_token.txt
    echo "Token de ingestão de impressões gerado em storage/app/print_ingest_token.txt"
fi

# Aplica migrations pendentes a cada subida do container
php artisan migrate --force

# Garante que o usuário admin padrão existe (idempotente)
php artisan db:seed --force

# Roda o agendador do Laravel em segundo plano (verifica e-mails a cada 5 min)
php artisan schedule:work >> storage/logs/schedule.log 2>&1 &

exec "$@"
