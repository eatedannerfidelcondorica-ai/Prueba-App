FROM php:8.3-cli-bookworm
RUN apt-get update \
 && apt-get install -y --no-install-recommends mariadb-server libpng-dev libjpeg62-turbo-dev libfreetype6-dev ca-certificates curl \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql mysqli gd \
 && apt-get purge -y --auto-remove libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
 && rm -rf /var/lib/apt/lists/*
COPY vet_v1 /app/vet_v1
RUN rm -rf /app/vet_v1/uploads && ln -s /tmp/uploads /app/vet_v1/uploads
COPY router.php prepend.php start.sh /app/
COPY php.ini /usr/local/etc/php/php.ini
COPY seed.sh /app/
RUN chmod +x /app/start.sh /app/seed.sh && /app/seed.sh
ENV PORT=80
EXPOSE 80
CMD ["/app/start.sh"]
