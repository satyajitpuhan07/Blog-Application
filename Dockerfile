FROM php:8.1-apache

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_mysql

# Copy ALL project files to web root
COPY . /var/www/html/

# Set document root to wooble-frontend
RUN sed -i 's|/var/www/html|/var/www/html/wooble-frontend|g' \
    /etc/apache2/sites-available/000-default.conf

# Add alias so /api points to the real api folder
RUN echo 'Alias /api /var/www/html/api' >> /etc/apache2/sites-available/000-default.conf

# Add alias so /uploads points to the real uploads folder
RUN echo 'Alias /uploads /var/www/html/uploads' >> /etc/apache2/sites-available/000-default.conf

# Set uploads folder permissions
RUN chmod -R 777 /var/www/html/uploads

# Apache config - allow access to all folders
RUN echo '<Directory /var/www/html>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-available/wooble.conf \
&& a2enconf wooble