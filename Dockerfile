# 1. Imagem base com PHP 8.5 e PHP-FPM sobre Debian mínimo
FROM php:8.5-fpm

# 2. Define a pasta de trabalho dentro do container
WORKDIR /var/www/html

# 3. Instala dependências de sistema e as extensões PHP usadas pelo projeto (curl e pdo_sqlite)
RUN apt-get update && apt-get install -y \
    libcurl4-openssl-dev \
    libsqlite3-dev \
    && docker-php-ext-install curl pdo_sqlite \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/*

# 4. Copia os arquivos do projeto para dentro da imagem
COPY . /var/www/html
