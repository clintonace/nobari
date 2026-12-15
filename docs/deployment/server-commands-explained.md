# NOBARI test server: deployment commands explained

The same steps as `server-commands.md`, with the reason for each command.
Server: `srv1818937` (76.13.131.17). Site: http://76.13.131.17:8095/

## How the site runs

The project runs as a set of Docker containers, started together by `docker compose` from `docker-compose.yaml`:

| Container | What it does |
|---|---|
| `nginx` | The web server. Answers browsers on port 8095 and passes PHP requests to `app`. |
| `app` | Runs Laravel (PHP-FPM on port 9000, reachable only inside Docker). |
| `queue` | Sends queued emails and other background jobs. |
| `scheduler` | Runs Laravel's scheduled tasks. |
| `mysql` | The database. |
| `cv-scanner`, `clamav` | Read uploaded CVs and scan them for viruses. |
| `phpmyadmin`, `mailpit` | Database viewer and test mailbox, for testing only. |

The containers use the code in `/opt/nobari` directly; it is mounted into them, not copied. So anything created in that folder (`.env`, `vendor`, `public/build`) is what the site uses.

---

## 1. Get the code

```
sudo apt update
```
Refreshes the server's list of available software, so the next install gets the current version.

```
sudo apt install -y git
```
Installs Git, which downloads the code from GitHub. `-y` answers "yes" to the install prompt.

```
cd /opt
sudo git clone https://github.com/clintonace/nobari.git
```
Downloads the project into `/opt/nobari`. `/opt` is the usual place for apps installed by hand. The repo is private, so Git asks for your GitHub username and a personal access token (GitHub no longer accepts your account password here).

```
cd /opt/nobari
ls -la
```
Moves into the project folder and lists its files, to check the download worked. **Every command from here on must be run inside `/opt/nobari`.** If your prompt shows `~` instead of `/opt/nobari`, run `cd /opt/nobari` first.

## 2. Check Docker is installed

```
docker --version
docker compose version
```
Confirms Docker and the Compose plugin are installed. This server already had them, because another app (seggzapp) runs on it.

## 3. Check the ports and move the site to 8095

```
sudo docker ps --format '{{.Names}}  {{.Ports}}' | grep 8090
sudo ss -ltnp | grep 8090
```
The project's nginx was set to port 8090, and starting it failed with `port is already allocated`. These commands showed what was using the port: `seggzapp-caddy-1`, the web server of another app on this server. That app has to keep running, so NOBARI moves instead.

```
sudo ss -ltn | grep -E ':(8095|8091|8025|3308)\b'
sudo docker ps --format '{{.Names}}  {{.Ports}}' | grep -E '8091|8025|3308'
```
Checks that the new port 8095 is free, and shows which containers use NOBARI's other ports (phpMyAdmin 8091, Mailpit 8025, MySQL 3308). If those names start with `nobari-`, they're this project's own containers and there's no conflict.

```
sed -i 's/"8090:80"/"8095:80"/' docker-compose.yaml
```
Edits `docker-compose.yaml` in place, so nginx listens on 8095 instead of 8090. `sed -i` swaps one piece of text for another in a file.

## 4. Create the settings file (.env)

```
cp .env.example .env
nano .env
```
Laravel reads its settings (database, mail, debug mode, keys) from `.env`. That file holds secrets, so it's never put on GitHub, and a fresh clone doesn't have one. We copy the example file and edit it in `nano`, a simple text editor. Save with `Ctrl+O`, `Enter`, and quit with `Ctrl+X`.

What each line does:

| Setting | Why |
|---|---|
| `APP_ENV=production` | Runs Laravel in production mode: real caching, no development tools. |
| `APP_DEBUG=true` | Shows full error pages while we test. **Set it to `false` before real visitors use the site**: error pages show code paths and settings. |
| `APP_URL=http://76.13.131.17:8095` | The address Laravel puts in links and emails. Change it when the site gets a domain. |
| `SEED_STAFF_PASSWORD=...` | Password for the staff accounts the seeder creates. In production the seeder refuses to run without it. |

The database lines (`DB_HOST=mysql`, user `nobari`, password `secret`) already match the `mysql` container, so they stay as they are.

```
head -5 .env
grep -E 'APP_DEBUG|SEED_STAFF_PASSWORD' .env
```
Shows the first lines of the file and the two key settings, to check the edits were saved.

## 5. Start the containers

```
sudo docker compose up -d --build
```
Builds the PHP image from `docker/php/Dockerfile` and starts every container in the background (`-d`). `--build` rebuilds the image when the Dockerfile has changed. Use this rather than `docker build`: the Dockerfile isn't in the project root, and compose builds it for you.

```
sudo docker compose ps
```
Lists the containers and their status. All should say `Up`.

## 6. Install the PHP packages

```
sudo docker compose exec app composer install --no-dev --optimize-autoloader --no-interaction
```
Laravel and its packages live in the `vendor` folder, which isn't on GitHub. The image installs them during its build, but the mounted `/opt/nobari` folder hides the image's copy, so they're installed again into the project folder. Without this step every command fails with `vendor/autoload.php: Failed to open stream`.

- `exec app`: runs the command inside the running `app` container, where PHP and Composer are installed.
- `--no-dev`: skips testing tools the live site doesn't need.
- `--optimize-autoloader`: makes PHP find classes faster.
- `--no-interaction`: never stops to ask questions.

## 7. Fix folder permissions

```
sudo docker compose exec app chown -R www-data:www-data storage bootstrap/cache
```
The web server inside the container runs as the user `www-data`, and Laravel must write logs, cache and uploaded files into `storage` and `bootstrap/cache`. Commands run as root leave files that `www-data` can't write to, which gave the `laravel.log ... Permission denied` error. This hands both folders to `www-data`. `-R` does it for every file inside.

From here on, artisan commands run with `-u www-data`, so new files already belong to the right user.

## 8. Set up Laravel and the database

```
sudo docker compose exec -u www-data app php artisan key:generate --force
```
Creates the secret `APP_KEY` in `.env`. Laravel uses it to encrypt sessions and cookies, and won't run without it. `--force` is needed in production mode.

```
sudo docker compose exec -u www-data app php artisan migrate --force
```
Creates all the database tables. `--force` confirms running it in production.

```
sudo docker compose exec -u www-data app php artisan db:seed --force
```
Fills the database with the starting content: the website pages, staff roles, staff accounts, skills and email templates. Without it the tables are empty and the home page shows `Not Found`.

```
sudo docker compose exec -u www-data app php artisan storage:link
```
Makes public uploads, such as page images, reachable from the browser. CVs are kept in a private folder this link does not expose.

## 9. Build the frontend (CSS and JavaScript)

```
sudo docker run --rm -v /opt/nobari:/app -w /app node:22 sh -c "npm ci && npm run build"
```
The site's CSS and JavaScript are built by Vite into `public/build`. That folder isn't on GitHub, so without this every page fails with `Vite manifest not found`. The server has no Node.js, so this starts a temporary Node 22 container, mounts the project into it, installs the packages (`npm ci`) and builds (`npm run build`). `--rm` deletes the temporary container afterwards.

```
sudo docker compose exec app chown -R www-data:www-data storage bootstrap/cache public/build
```
The build ran as root, so this hands the new files to `www-data`.

## 10. Cache and restart

```
sudo docker compose exec -u www-data app php artisan optimize:clear
```
Removes all old caches, so nothing from an earlier attempt is left behind.

```
sudo docker compose exec -u www-data app php artisan site:optimize
```
Caches settings, routes and views so pages load faster. **Use `site:optimize`, never plain `php artisan optimize`.** The site has English and German URLs, and plain `optimize` caches the routes the wrong way, which gave the `Routes cached, but no cached routes found for locale 'en'` error. `site:optimize` caches each language separately.

```
sudo docker compose restart nginx queue scheduler
```
- **nginx:** restarted so it finds the current `app` container. nginx looks up the `app` address only when it starts. After `app` is rebuilt or restarted, nginx can keep pointing at the old container, which gave the 502 Bad Gateway.
- **queue and scheduler:** restarted so they load the new code and settings. They keep the old ones in memory until restarted.

## 11. Check the site

```
curl -sI http://localhost:8095/en | head -3
```
Requests the home page from the server itself. `HTTP/1.1 200 OK` means it works. If this works but your browser doesn't, a firewall is blocking port 8095.

- Site: http://76.13.131.17:8095/
- Admin: http://76.13.131.17:8095/admin, signed in as `admin@nobari.local` with `SEED_STAFF_PASSWORD`.

---

## Updating the site after new code is pushed to GitHub

| Command | Why |
|---|---|
| `sudo git pull` | Downloads the new code. |
| `sudo docker compose up -d --build` | Rebuilds the image if the Dockerfile changed, and starts any new containers. |
| `composer install ...` | Installs PHP packages that were added or updated. |
| `php artisan migrate --force` | Applies new database changes. |
| `npm ci && npm run build` | Rebuilds the CSS and JavaScript. |
| `chown -R www-data:www-data ...` | Hands new files to the web server user. |
| `optimize:clear` then `site:optimize` | Replaces the old caches with fresh ones. |
| `restart nginx queue scheduler` | Makes every container use the new code. |

## After changing .env

Laravel caches its settings, so edits to `.env` do nothing until the cache is rebuilt:

```
sudo docker compose exec -u www-data app php artisan site:optimize
sudo docker compose restart queue scheduler
```

## Before the site goes properly live

These are fine for testing but must change before real visitors use the site:

| Item | Why |
|---|---|
| `APP_DEBUG=false` | Full error pages show code paths and settings to anyone. |
| Real `MAIL_*` settings | `MAIL_HOST=mailpit` catches every email and sends nothing. |
| Real `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` | The current Cloudflare test keys let every form through, including spam. |
| Remove the `ports:` lines for `mysql`, `phpmyadmin` and `mailpit` in `docker-compose.yaml` | They are open to the internet with the test passwords (`root` / `secret`). |
| A domain with HTTPS | Point a domain at the server and put a reverse proxy (such as Caddy) in front of port 8095. Then update `APP_URL`. |
