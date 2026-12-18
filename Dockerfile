# Copeba Tickets en un servidor (Render, Railway o cualquier VPS con Docker).
# PHP 8.3 + Apache, igual que en Laragon: el .htaccess funciona tal cual.
# Los datos de la base NO van aquí: se ponen como variables de entorno en el servidor.
FROM php:8.3-apache

# Extensiones: pdo_mysql (TiDB), gd (foto de perfil), opcache (velocidad)
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libfreetype6-dev unzip ca-certificates \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install pdo_mysql gd opcache \
 && rm -rf /var/lib/apt/lists/*

# Apache: .htaccess activo, módulos que usa el sistema, HTTPS detrás del proxy
# del servidor y el puerto que indique la plataforma (PORT; 80 si no hay)
RUN a2enmod rewrite headers deflate \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && sed -ri 's!Listen 80!Listen ${PORT}!' /etc/apache2/ports.conf \
 && sed -ri 's!<VirtualHost \*:80>!<VirtualHost *:${PORT}>!' /etc/apache2/sites-available/000-default.conf \
 && echo 'SetEnvIf X-Forwarded-Proto "https" HTTPS=on' > /etc/apache2/conf-enabled/proxy-https.conf \
 && echo 'ServerName localhost' >> /etc/apache2/apache2.conf
# IP real del visitante: Render pasa por Cloudflare, que la manda en CF-Connecting-IP. Sin esto todos
# tendrían la IP del intermediario y 20 logins fallidos bloquearían a todo el mundo (config/seguridad.php).
# Solo se acepta si la petición llega desde una red privada (el intermediario), no directo de internet.
RUN a2enmod remoteip \
 && { echo 'RemoteIPHeader CF-Connecting-IP'; \
      echo 'RemoteIPInternalProxy 10.0.0.0/8 172.16.0.0/12 192.168.0.0/16 127.0.0.0/8'; \
    } > /etc/apache2/conf-enabled/ip-real.conf
ENV PORT=80
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'upload_max_filesize=20M\npost_max_size=25M\nexpose_php=Off\nopcache.enable=1\n' > "$PHP_INI_DIR/conf.d/copeba.ini"

WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --optimize-autoloader
COPY . .
RUN mkdir -p public/document && chown -R www-data:www-data public/document

EXPOSE 80
