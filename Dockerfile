FROM php:8.4-apache
COPY Generador-TAC-Pascal/ /var/www/html/
RUN echo "ServerTokens Prod" > /etc/apache2/conf-enabled/no-index.conf && apache2ctl configtest
EXPOSE 80
