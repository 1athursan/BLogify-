FROM php:8.2-apache

RUN docker-php-ext-install mysqli \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize = 4M\npost_max_size = 5M\nexpose_php = Off\nerror_log = /dev/stderr\n' > "$PHP_INI_DIR/conf.d/blogify.ini"

# Tells the site to keep sessions and images in the database
ENV BLOGIFY_HOST=vercel

COPY . /var/www/html/
