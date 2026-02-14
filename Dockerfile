FROM php:8.1-apache

# Instalar extensiones de MySQL
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Habilitar mod_rewrite
RUN a2enmod rewrite

# Configurar el directorio raíz
ENV APACHE_DOCUMENT_ROOT /var/www/html

# Copiar archivos
COPY . /var/www/html/

# Exponer puerto
EXPOSE 80

# Iniciar Apache
CMD ["apache2-foreground"]