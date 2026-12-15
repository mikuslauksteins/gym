# Putting Treniņi online

These steps are for a Linux server with Ubuntu 24.04 (or Debian 13), nginx and
PHP-FPM, reached over SSH. Replace `treninji.example.com` with your own domain everywhere.
Everything happens on the server unless it says otherwise.

## What the server needs

- **PHP 8.4 or newer**, with the sqlite3, mbstring, xml, curl, zip and intl extensions
- **Composer**
- **Node.js 22** (to build the styles and scripts)
- **nginx**, plus **certbot** for HTTPS
- Ports 80 and 443 open (also in your hosting provider's firewall, if it has one)
- A domain or subdomain whose DNS **A record** points to the server's IP address

## 1. Install the software (once)

```bash
sudo apt update
sudo apt install -y software-properties-common ca-certificates curl git unzip sqlite3 nginx
# PHP 8.4. Ubuntu: add the PPA. Debian 13 already has 8.4, so skip the PPA line there.
sudo add-apt-repository -y ppa:ondrej/php && sudo apt update
sudo apt install -y php8.4-fpm php8.4-cli php8.4-sqlite3 php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-intl
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
# Node.js 22
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
# HTTPS certificates
sudo apt install -y certbot python3-certbot-nginx
```

Check: `php -v` shows 8.4 or newer, `node -v` shows v22.

## 2. Get the app (once)

Log in as your normal user (not root):

```bash
sudo mkdir -p /var/www/gym
sudo chown $USER:www-data /var/www/gym
git clone https://github.com/mikuslauksteins/gym.git /var/www/gym
cd /var/www/gym
```

If you make the repository private later, the server needs a deploy key: run
`ssh-keygen -t ed25519`, add the `.pub` file in GitHub under the repository's
Settings → Deploy keys, and clone with `git@github.com:mikuslauksteins/gym.git`.

## 3. Settings (once)

```bash
cp .env.example .env
nano .env
```

Change these lines (add those that are missing):

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://treninji.example.com
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true

MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.your-mail-service.com
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_FROM_ADDRESS="noreply@treninji.example.com"
```

The mail settings come from whoever sends email for you: your domain's mailbox
provider, or a service such as Brevo, Mailgun, Postmark or Resend. Without them, people
can't reset a forgotten password. That service will also ask you to add SPF and DKIM
records to your domain, so the emails don't land in spam.

Then install the PHP packages (the app's commands need them) and create the secret key
and the empty database:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate
touch database/database.sqlite
```

If you're logged in as root, Composer warns about it. Answer `yes` to carry on.

`.env` stays only on the server. Never commit it, and keep a copy of its `APP_KEY` somewhere safe.

## 4. Build and set up the database

```bash
./deploy.sh
```

This installs the PHP and JavaScript packages, builds the styles and scripts, creates the
tables and caches the settings. The first run takes a few minutes.

Then let the web server write where it has to:

```bash
sudo chgrp -R www-data storage bootstrap/cache database
sudo chmod -R g+w storage bootstrap/cache database
sudo find storage bootstrap/cache database -type d -exec chmod g+s {} +
```

## 5. nginx and HTTPS (once)

```bash
sudo nano /etc/nginx/sites-available/gym
```

Paste this:

```nginx
server {
    listen 80;
    server_name treninji.example.com;
    root /var/www/gym/public;
    index index.php;
    charset utf-8;
    client_max_body_size 1m;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location /build/ {
        expires 1y;
        access_log off;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Turn it on and get the certificate:

```bash
sudo ln -s /etc/nginx/sites-available/gym /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d treninji.example.com
```

Certbot adds HTTPS to the config itself and renews the certificate on its own.

## 6. Daily tasks and backups (once)

```bash
crontab -e
```

Add these two lines. The first runs the app's daily cleanup. The second keeps a daily
copy of the database for two weeks:

```cron
* * * * * cd /var/www/gym && php artisan schedule:run >> /dev/null 2>&1
30 3 * * * cd /var/www/gym && sqlite3 database/database.sqlite ".backup storage/backups/daily-$(date +\%a).sqlite"
```

Run `mkdir -p /var/www/gym/storage/backups` once first. Those copies are still on the same
server, so now and then also download one to your own computer:
`scp you@server:/var/www/gym/storage/backups/daily-Mon.sqlite .`

## 7. Check it

- Open https://treninji.example.com: the login page should appear.
- Create your account and log a set.
- Log out and use "Aizmirsi paroli?" to check that the email arrives.
- If something goes wrong, the reason is in `storage/logs/laravel.log`.

## Updating later

On your own computer: commit the change and push it to GitHub. Then on the server:

```bash
cd /var/www/gym && ./deploy.sh
```

The script saves a copy of the database in `storage/backups/` before it changes any tables.

## Without a domain: under a folder of an existing site

The app can also live at `http://SERVER-IP/gym`, next to other apps on the same nginx
site. Then, instead of step 5, add these lines inside the existing `server { ... }` block:

```nginx
location = /gym { return 301 /gym/$is_args$args; }
location ^~ /gym/ {
    alias /var/www/gym/public/;
    index index.php;
    try_files $uri $uri/ @gym;
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $request_filename;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }
}
location @gym { rewrite ^ /gym/index.php last; }
```

And in `.env` (then run `./deploy.sh` again, so the styles are rebuilt for the folder):

```ini
APP_URL=http://SERVER-IP/gym
ASSET_URL=/gym
SESSION_PATH=/gym
SESSION_SECURE_COOKIE=false
```

Without HTTPS, passwords travel unencrypted, so use one you don't use anywhere else.

## Photo recognition (optional)

The camera button ("Nofotografēt trenažieri") finds an exercise from a photo of the machine. It uses Google Gemini on its free tier, so it needs a free Gemini API key, and it is hidden until one is set.

1. Sign in at https://aistudio.google.com with a Google account and choose **Get API key** → **Create API key**. No card is needed; the free tier costs nothing and has daily and per-minute limits (your current limits are shown at https://aistudio.google.com/rate-limit).
2. On the server, add it to `/var/www/gym/.env`:

   ```
   GEMINI_API_KEY=your-key
   ```

   Free models are often busy ("experiencing high demand"), so the app tries `gemini-4-hydrogen` first and `gemini-3.1-flash-lite` when it is busy. To change the list, add for example `GEMINI_MODEL=gemini-3.1-flash-lite,gemini-4-hydrogen` (tried left to right).

3. Run `php artisan optimize` in `/var/www/gym` so the cached settings pick it up.

Each person can send at most 40 photos an hour. When every model is busy or Google's free limit is used up, the app says so; try again in a moment or find the exercise in the list.

**Privacy:** on the free tier Google may use what is sent, the photos included, to improve its products. The app tells people this under the camera button and does not store the photos itself. Avoid photographing other people at the gym.

## Good to know

- **Cloudflare or another proxy in front:** the app would see the proxy's address instead
  of each visitor's. Sign-up and login limits would then count everyone as one person.
  The app needs one line in `bootstrap/app.php` to trust the proxy, so add it before
  switching the proxy on.
- **Open sign-up:** anyone who finds the address can make an account. Each one sees only
  its own training. If you'd rather keep it to friends, an invite-only switch is a small change.
- **Privacy:** the app stores names, email addresses and training. If other people use
  it, a short privacy notice is a good idea (in the EU it's required).
