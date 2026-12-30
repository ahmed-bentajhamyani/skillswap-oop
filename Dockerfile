FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql mysqli
RUN echo "session.name=SkillSwapProcedural" > /usr/local/etc/php/conf.d/skillswap-procedural.ini
WORKDIR /var/www/html
