FROM php:8.3.36-apache

ARG DB_HOST
ARG DB_USERNAME
ARG DB_PASSWORD
ARG DB_PORT
ARG DB_NAME_PC
ARG DB_NAME_SL
ARG DB_NAME_TRP
ARG DB_NAME_ASBUILT
ARG DB_NAME_IT
ARG DOMAIN_URL
ARG DOMAIN_NAME
ARG PROJECT_ID
ARG BUCKET_NAME
ARG CLAMAV_FILE_SCANNER_URL
ARG AWS_SES_SECRET_KEY
ARG AWS_SES_ACCESS_KEY

RUN apt-get update && apt upgrade -y 
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli && docker-php-ext-install exif

#GD extension
RUN apt-get install -y 	\
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd

#zip required for XLSXWriter library
RUN apt-get install -y \
        libzip-dev \
        zip \
        && docker-php-ext-install zip

RUN a2enmod rewrite
RUN a2enmod headers
COPY ./ /var/www/html/
COPY ./php.ini /usr/local/etc/php

RUN sed -i 's/80/8080/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

RUN sed -i "s/SES_ACCESS_KEY/`echo ${AWS_SES_ACCESS_KEY} | sed 's/\\$//g'`/g" /var/www/html/mailer/pc_mailer.php
RUN sed -i "s/SES_SECRET_KEY/`echo ${AWS_SES_SECRET_KEY} | sed 's/\\$//g'`/g" /var/www/html/mailer/pc_mailer.php

COPY ./custom-apache.conf /etc/apache2/sites-available/000-default.conf

RUN echo "SetEnv DB_HOST ${DB_HOST}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_USERNAME ${DB_USERNAME}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_PASSWORD ${DB_PASSWORD}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_PORT ${DB_PORT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_PC ${DB_NAME_PC}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_SL ${DB_NAME_SL}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_TRP ${DB_NAME_TRP}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_ASBUILT ${DB_NAME_ASBUILT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_IT ${DB_NAME_IT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DOMAIN_URL ${DOMAIN_URL}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DOMAIN_NAME ${DOMAIN_NAME}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv PROJECT_ID ${PROJECT_ID}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv BUCKET_NAME ${BUCKET_NAME}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv CLAMAV_FILE_SCANNER_URL ${CLAMAV_FILE_SCANNER_URL}" >> /etc/apache2/conf-enabled/environment.conf

RUN rm -rf php.ini init.sh .dockerignore .gitignore

EXPOSE 8080