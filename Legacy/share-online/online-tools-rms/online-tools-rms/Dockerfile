FROM php:8.3.36-apache

ARG DB_HOST
ARG DB_HOST_TRP
ARG DB_USERNAME
ARG DB_PASSWORD
ARG DB_PORT
ARG DB_NAME_RMS
ARG DB_NAME_SL
ARG DOMAIN_URL
ARG DOMAIN_NAME
ARG PROJECT_ID
ARG BUCKET_NAME
ARG CLAMAV_FILE_SCANNER_URL

# Update packages and install required extensions
RUN apt-get update && \
    apt-get upgrade -y && \
    apt-get install -y libzip-dev zip unzip && \
    apt-get install -y libpng-dev libjpeg-dev libfreetype6-dev && \
    docker-php-ext-configure gd --with-freetype --with-jpeg && \
    docker-php-ext-install gd zip mysqli && \
    docker-php-ext-enable gd zip mysqli && \
	docker-php-ext-install exif

RUN a2enmod rewrite
RUN a2enmod headers
COPY ./ /var/www/html/
COPY ./php.ini /usr/local/etc/php

RUN sed -i 's/80/8080/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf
# Update Apache timeout settings using sed
RUN sed -i 's/Timeout [0-9]\+/Timeout 1800/' /etc/apache2/apache2.conf
RUN sed -i 's/ProxyTimeout [0-9]\+/ProxyTimeout 1800/' /etc/apache2/apache2.conf
RUN sed -i 's/KeepAliveTimeout [0-9]\+/KeepAliveTimeout 1800/' /etc/apache2/apache2.conf

COPY ./custom-apache.conf /etc/apache2/sites-available/000-default.conf

RUN echo "SetEnv DB_HOST ${DB_HOST}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_USERNAME ${DB_USERNAME}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_PASSWORD ${DB_PASSWORD}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_PORT ${DB_PORT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_SL ${DB_NAME_SL}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_RMS ${DB_NAME_RMS}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DOMAIN_URL ${DOMAIN_URL}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DOMAIN_NAME ${DOMAIN_NAME}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv PROJECT_ID ${PROJECT_ID}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv BUCKET_NAME ${BUCKET_NAME}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv CLAMAV_FILE_SCANNER_URL ${CLAMAV_FILE_SCANNER_URL}" >> /etc/apache2/conf-enabled/environment.conf

RUN rm -rf php.ini init.sh .dockerignore .gitignore

EXPOSE 8080