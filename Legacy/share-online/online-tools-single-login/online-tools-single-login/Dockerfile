FROM php:8.3.36-apache

ARG DB_HOST
ARG DB_USERNAME
ARG DB_PASSWORD
ARG DB_PORT
ARG DB_NAME_SL
ARG DB_NAME_PC
ARG DB_NAME_TRP
ARG DB_NAME_CHAMBER
ARG DB_NAME_INVENTORY
ARG DB_NAME_RMS
ARG DB_NAME_POSTLAUNCH
ARG DB_NAME_TRPMS
ARG DB_NAME_IT
ARG DB_NAME_TESTLINE_INVENTORY
ARG DB_NAME_ASBUILT
ARG CLIENT_ID
ARG CLIENT_SECRET
ARG AUTH_ENDPOINT
ARG TOKEN_ENDPOINT
ARG REDIRECT_URI
ARG HOME_URL
ARG AWS_SES_SECRET_KEY
ARG AWS_SES_ACCESS_KEY
ARG SERVER_URL
ARG CAPTCHA_SITE_KEY
ARG CAPTCHA_SECRET_KEY

RUN apt-get update && apt upgrade -y
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli
RUN a2enmod rewrite
RUN a2enmod headers
ADD ./ /var/www/html
COPY ./php.ini /usr/local/etc/php

RUN sed -i 's/80/8080/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

RUN sed -i "s/SES_ACCESS_KEY/`echo ${AWS_SES_ACCESS_KEY} | sed 's/\\$//g'`/g" /var/www/html/mailer/single_login_mailer.php
RUN sed -i "s/SES_SECRET_KEY/`echo ${AWS_SES_SECRET_KEY} | sed 's/\\$//g'`/g" /var/www/html/mailer/single_login_mailer.php

COPY ./custom-apache.conf /etc/apache2/sites-available/000-default.conf
RUN sed -i "s/SERVER_URL_LINK/SERVER_URL/g" /etc/apache2/sites-available/000-default.conf

RUN echo "SetEnv DB_HOST ${DB_HOST}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_USERNAME ${DB_USERNAME}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_PASSWORD ${DB_PASSWORD}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_PORT ${DB_PORT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_SL ${DB_NAME_SL}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_PC ${DB_NAME_PC}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_TRP ${DB_NAME_TRP}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_CHAMBER ${DB_NAME_CHAMBER}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_INVENTORY ${DB_NAME_INVENTORY}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_RMS ${DB_NAME_RMS}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_POSTLAUNCH ${DB_NAME_POSTLAUNCH}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_TRPMS ${DB_NAME_TRPMS}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_IT ${DB_NAME_IT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_TESTLINE_INVENTORY ${DB_NAME_TESTLINE_INVENTORY}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv DB_NAME_ASBUILT ${DB_NAME_ASBUILT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv CLIENT_ID ${CLIENT_ID}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv CLIENT_SECRET ${CLIENT_SECRET}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv AUTH_ENDPOINT ${AUTH_ENDPOINT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv TOKEN_ENDPOINT ${TOKEN_ENDPOINT}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv REDIRECT_URI ${REDIRECT_URI}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv HOME_URL ${HOME_URL}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv SERVER_URL ${SERVER_URL}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv CAPTCHA_SITE_KEY ${CAPTCHA_SITE_KEY}" >> /etc/apache2/conf-enabled/environment.conf
RUN echo "SetEnv CAPTCHA_SECRET_KEY ${CAPTCHA_SECRET_KEY}" >> /etc/apache2/conf-enabled/environment.conf

RUN rm -rf php.ini init.sh .dockerignore .gitignore
#comment
EXPOSE 8080