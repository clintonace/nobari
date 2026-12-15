# Docker setup

This follows the developer's I&M project layout: `docker-compose.yaml` in the root, `docker/php/Dockerfile`, `docker/nginx/default.conf`. Keep this layout. The ports avoid clashing with I&M (8080 / 3307 / 8081).

| Service | URL / port |
| --- | --- |
| Site | http://localhost:8090 |
| phpMyAdmin | http://localhost:8091 |
| MySQL (host access) | 3308 |
| Mailpit | http://localhost:8025 (SMTP 1025 inside Docker) |

```text
nobari/
├── docker-compose.yaml
├── docker/
│   ├── php/Dockerfile
│   └── nginx/default.conf
├── app/  routes/  resources/  ...
└── .env
```

## docker-compose.yaml

```yaml
version: '3.8'

networks:
  application:
    driver: bridge

services:
  app:
    build:
      context: .
      dockerfile: docker/php/Dockerfile
    container_name: nobari-app
    volumes:
      - .:/var/www/html
    depends_on:
      - mysql
    networks:
      - application

  nginx:
    image: nginx:latest
    container_name: nobari-nginx
    ports:
      - "8090:80"
    volumes:
      - .:/var/www/html
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf
    depends_on:
      - app
    networks:
      - application

  queue:
    build:
      context: .
      dockerfile: docker/php/Dockerfile
    container_name: nobari-queue
    # Same user as php-fpm (www-data): files the jobs write (CV scans, page
    # images) must be readable by the website. As root they are not, on Linux.
    user: www-data
    command: php artisan queue:work --tries=3 --timeout=120
    restart: always
    volumes:
      - .:/var/www/html
    depends_on:
      - mysql
    networks:
      - application

  scheduler:
    build:
      context: .
      dockerfile: docker/php/Dockerfile
    container_name: nobari-scheduler
    user: www-data
    command: php artisan schedule:work
    restart: always
    volumes:
      - .:/var/www/html
    depends_on:
      - mysql
    networks:
      - application

  mysql:
    image: mysql:8.0
    container_name: nobari-mysql
    restart: always
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: nobari
      MYSQL_USER: nobari
      MYSQL_PASSWORD: secret
    ports:
      - "3308:3306"
    volumes:
      - mysql-data:/var/lib/mysql
    networks:
      - application

  phpmyadmin:
    image: phpmyadmin/phpmyadmin
    container_name: nobari-phpmyadmin
    restart: always
    ports:
      - "8091:80"
    environment:
      PMA_HOST: nobari-mysql
      PMA_PORT: 3306
      PMA_USER: nobari
      PMA_PASSWORD: secret
    depends_on:
      - mysql
    networks:
      - application

  mailpit:
    image: axllent/mailpit
    container_name: nobari-mailpit
    ports:
      - "8025:8025"
    networks:
      - application

  # Optional local Ollama for CV autofill (Phase 7).
  # Leave commented when OLLAMA_URL points at the Hostinger server.
  # ollama:
  #   image: ollama/ollama
  #   container_name: nobari-ollama
  #   ports:
  #     - "11434:11434"
  #   volumes:
  #     - ollama-data:/root/.ollama
  #   networks:
  #     - application

volumes:
  mysql-data:
  # ollama-data:
```

## docker/php/Dockerfile

```dockerfile
FROM php:8.3-fpm

# Install dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libwebp-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libicu-dev \
    zip \
    unzip \
    curl \
    git \
    cron \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip intl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Larger uploads for CVs
RUN echo "upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=512M" > /usr/local/etc/php/conf.d/uploads.ini

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy Laravel project files into the container
COPY . .

# Install Laravel dependencies
RUN composer install --no-interaction --prefer-dist --optimize-autoloader

CMD ["php-fpm"]
```

`--with-webp` lets gd produce WebP images. `opcache` is installed but should only be tuned for production (Phase 11), because aggressive opcache in development hides code changes.

## docker/nginx/default.conf

```nginx
server {
    listen 80;
    index index.php index.html;
    server_name localhost;
    root /var/www/html/public;

    client_max_body_size 12M;

    gzip on;
    gzip_comp_level 5;
    gzip_min_length 256;
    gzip_types text/css application/javascript application/json image/svg+xml text/xml application/xml text/plain;

    # Vite hashed assets and fonts: cache for a year
    location ^~ /build/ {
        expires 1y;
        add_header Cache-Control "public, max-age=31536000, immutable";
        access_log off;
        try_files $uri =404;
    }

    location ~* \.(woff2|avif|webp|jpg|jpeg|png|svg|ico)$ {
        expires 30d;
        add_header Cache-Control "public, max-age=2592000";
        access_log off;
        try_files $uri /index.php?$query_string;
    }

    location /storage/ {
        alias /var/www/html/storage/app/public/;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass app:9000;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_param HTTP_PROXY "";
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

The `/storage/` alias serves public files only (CMS images). CVs are on the private disk and never pass through it.

## .env (Docker values)

```dotenv
APP_URL=http://localhost:8090

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=nobari
DB_USERNAME=nobari
DB_PASSWORD=secret

QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS=no-reply@nobari.local

OLLAMA_URL=http://your-hostinger-server:11434
OLLAMA_MODEL=qwen3:8b
```

## Everyday commands

```bash
docker compose up -d --build                       # start / rebuild
docker compose exec app php artisan migrate        # migrations
docker compose exec app php artisan test           # tests
docker compose exec app composer require <pkg>     # add a package
docker compose restart queue                       # after changing jobs/mail
docker compose logs -f app queue                   # logs
npm run dev                                        # Vite/Tailwind on the host (Mac)
npm run build                                      # production assets
```

## Creating the project (Phase 0)

```bash
docker run --rm -v $(pwd):/app -w /app composer create-project laravel/laravel nobari
cd nobari && git init
# then add docker-compose.yaml and the docker/ folder from this file
```
