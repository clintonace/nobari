# NOBARI test server: deployment commands

Server: `srv1818937` (76.13.131.17). Site: http://76.13.131.17:8095/
Run the steps in order, as root. Reasons for each command are in `server-commands-explained.md`.

## 1. Get the code

```
sudo apt update
sudo apt install -y git
cd /opt
sudo git clone https://github.com/clintonace/nobari.git
cd /opt/nobari
ls -la
```

## 2. Check Docker is installed

```
docker --version
docker compose version
```

## 3. Check the ports and move the site to 8095

```
sudo docker ps --format '{{.Names}}  {{.Ports}}' | grep 8090
sudo ss -ltnp | grep 8090
sudo ss -ltn | grep -E ':(8095|8091|8025|3308)\b'
sudo docker ps --format '{{.Names}}  {{.Ports}}' | grep -E '8091|8025|3308'
sed -i 's/"8090:80"/"8095:80"/' docker-compose.yaml
```

## 4. Create the settings file (.env)

```
cd /opt/nobari
cp .env.example .env
nano .env
```

In nano, set these lines, then save with `Ctrl+O`, `Enter`, `Ctrl+X`:

```
APP_ENV=production
APP_DEBUG=true
APP_URL=http://76.13.131.17:8095
SEED_STAFF_PASSWORD=<a strong password>
```

Check it:

```
head -5 .env
grep -E 'APP_DEBUG|SEED_STAFF_PASSWORD' .env
```

## 5. Start the containers

```
cd /opt/nobari
sudo docker compose up -d --build
sudo docker compose ps
```

## 6. Install the PHP packages

```
sudo docker compose exec app composer install --no-dev --optimize-autoloader --no-interaction
```

## 7. Fix folder permissions

```
sudo docker compose exec app chown -R www-data:www-data storage bootstrap/cache
```

## 8. Set up Laravel and the database

```
sudo docker compose exec -u www-data app php artisan key:generate --force
sudo docker compose exec -u www-data app php artisan migrate --force
sudo docker compose exec -u www-data app php artisan db:seed --force
sudo docker compose exec -u www-data app php artisan storage:link
```

## 9. Build the frontend (CSS and JavaScript)

```
sudo docker run --rm -v /opt/nobari:/app -w /app node:22 sh -c "npm ci && npm run build"
sudo docker compose exec app chown -R www-data:www-data storage bootstrap/cache public/build
```

## 10. Cache and restart

```
sudo docker compose exec -u www-data app php artisan optimize:clear
sudo docker compose exec -u www-data app php artisan site:optimize
sudo docker compose restart nginx queue scheduler
```

## 11. Check the site

```
curl -sI http://localhost:8095/en | head -3
```

- Site: http://76.13.131.17:8095/
- Admin: http://76.13.131.17:8095/admin

Staff accounts (all use `SEED_STAFF_PASSWORD`): `admin@nobari.local`, `editor@nobari.local`, `recruiter@nobari.local`.

---

## Updating the site after new code is pushed to GitHub

```
cd /opt/nobari
sudo git pull
sudo docker compose up -d --build
sudo docker compose exec app composer install --no-dev --optimize-autoloader --no-interaction
sudo docker compose exec -u www-data app php artisan migrate --force
sudo docker run --rm -v /opt/nobari:/app -w /app node:22 sh -c "npm ci && npm run build"
sudo docker compose exec app chown -R www-data:www-data storage bootstrap/cache public/build
sudo docker compose exec -u www-data app php artisan optimize:clear
sudo docker compose exec -u www-data app php artisan site:optimize
sudo docker compose restart nginx queue scheduler
```

## After changing .env

```
cd /opt/nobari
sudo docker compose exec -u www-data app php artisan site:optimize
sudo docker compose restart queue scheduler
```

## When something breaks

```
cd /opt/nobari
sudo docker compose ps -a
sudo docker compose logs --tail=30 app
sudo docker compose logs --tail=10 nginx
tail -30 storage/logs/laravel.log
```

| Error | Fix |
|---|---|
| `Bind for 0.0.0.0:8090 failed: port is already allocated` | Step 3: move nginx to 8095 |
| `open Dockerfile: no such file or directory` | Don't run `docker build`; use `docker compose up -d --build` |
| `vendor/autoload.php: Failed to open stream` | Step 6 |
| `file_get_contents(/var/www/html/.env)` | Step 4 |
| 502 Bad Gateway | `sudo docker compose up -d` then `sudo docker compose restart nginx` |
| `laravel.log ... Permission denied` | Step 7, and run artisan with `-u www-data` |
| `Routes cached, but no cached routes found for locale 'en'` | `optimize:clear` then `site:optimize` (never plain `optimize`) |
| Home page says Not Found | `db:seed --force` (step 8) |
| `Vite manifest not found` | Step 9 |
| `cv-uploads/.../pages: Failed to open directory: Permission denied` | `queue` and `scheduler` must run as `www-data` (`user: www-data` in docker-compose.yaml). Then `sudo docker compose up -d` and step 7 |
