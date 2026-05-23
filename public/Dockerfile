FROM nginx:alpine

# Copia la configurazione personalizzata di Nginx
COPY public/nginx.conf /etc/nginx/conf.d/default.conf

# Copia l'applicazione
COPY . /var/www/html/
