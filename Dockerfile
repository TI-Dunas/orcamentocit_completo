# =========================================================
# Estagio 1: build da aplicacao Laravel
# =========================================================
FROM composer:2 AS build

WORKDIR /app

# O Composer recente bloqueia por padrao a instalacao de pacotes com avisos
# de seguranca conhecidos (mesmo que ja corrigidos em patches). Desativamos
# esse bloqueio para conseguir criar o projeto normalmente.
RUN composer config --global policy.advisories.block false

# Cria um projeto Laravel 10 novo e adiciona as bibliotecas necessarias:
# - smalot/pdfparser: leitura/extracao de texto de PDF
# - barryvdh/laravel-dompdf: geracao do relatorio de descarte em PDF
RUN composer create-project --prefer-dist "laravel/laravel:^10.0" . \
    && composer require smalot/pdfparser barryvdh/laravel-dompdf webklex/laravel-imap \
    && composer config platform-check false

# Copia os arquivos customizados do sistema (controllers, models, views,
# rotas, migrations, seeders, logo) por cima do esqueleto padrao gerado acima.
COPY overlay/ .

# Configura o .env para usar SQLite
RUN { \
    echo 'APP_NAME="CIT - Orcamentos"'; \
    echo 'APP_ENV=production'; \
    echo 'APP_KEY='; \
    echo 'APP_DEBUG=false'; \
    echo 'APP_URL=http://localhost:8000'; \
    echo ''; \
    echo 'LOG_CHANNEL=stack'; \
    echo 'LOG_LEVEL=info'; \
    echo ''; \
    echo 'DB_CONNECTION=sqlite'; \
    echo 'DB_DATABASE=/var/www/html/database/database.sqlite'; \
    echo ''; \
    echo 'SESSION_DRIVER=file'; \
    echo 'SESSION_LIFETIME=120'; \
    echo ''; \
    echo 'CACHE_DRIVER=file'; \
    echo 'QUEUE_CONNECTION=sync'; \
    echo ''; \
    echo 'FILESYSTEM_DISK=local'; \
    } > .env

RUN mkdir -p database \
    && touch database/database.sqlite \
    && php artisan key:generate --force \
    && composer install --no-dev --optimize-autoloader

# =========================================================
# Estagio 2: imagem final de execucao
# =========================================================
FROM php:8.2-cli-alpine

RUN apk add --no-cache \
        sqlite \
        sqlite-dev \
        libxml2-dev \
        oniguruma-dev \
        libzip-dev \
        openldap-dev \
        zip \
        unzip \
    && docker-php-ext-install pdo_sqlite mbstring xml dom zip bcmath \
    && docker-php-ext-configure ldap --with-libdir="lib" \
    && docker-php-ext-install ldap

WORKDIR /var/www/html

COPY --from=build /app /var/www/html

# Aumenta o limite de memoria do PHP (o parser IMAP consome bastante memoria
# ao processar anexos codificados em base64) e os limites de upload.
# 2GB = margem generosa mesmo para PDFs grandes/escaneados.
RUN { \
    echo 'memory_limit=2048M'; \
    echo 'upload_max_filesize=25M'; \
    echo 'post_max_size=30M'; \
    } > /usr/local/etc/php/conf.d/99-custom.ini

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && chmod -R 775 storage bootstrap/cache database

EXPOSE 8000

ENTRYPOINT ["entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
