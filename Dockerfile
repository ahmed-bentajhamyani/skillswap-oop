FROM php:8.4-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql
RUN echo "session.name=SkillSwapProcedural" > /usr/local/etc/php/conf.d/skillswap-procedural.ini
RUN echo "date.timezone=Africa/Casablanca" > /usr/local/etc/php/conf.d/timezone.ini
WORKDIR /var/www/html
