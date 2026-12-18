# VPS Deployment Guide (`landing.taxsutra.com`)

This guide covers deploying the Taxsutra Landing Page CMS on an **Ubuntu 22.04 / 24.04 VPS** with Nginx, PHP 8.2+, and SSL.

---

## 1. DNS Setup
In your DNS provider for `taxsutra.com`, add an **A record**:
- **Host / Name:** `landing`
- **Value:** `<YOUR_VPS_IP>`
- **TTL:** Auto / 300s

---

## 2. Install Server Dependencies (Ubuntu)
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx git unzip curl software-properties-common \
  php8.2-fpm php8.2-cli php8.2-sqlite3 php8.2-mysql php8.2-mbstring \
  php8.2-xml php8.2-curl php8.2-zip php8.2-bcmath certbot python3-certbot-nginx
```
Install Composer if not installed:
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

---

## 3. Deploy the Laravel Project
Upload or clone the project to `/var/www/landing.taxsutra.com`:
```bash
sudo mkdir -p /var/www/landing.taxsutra.com
sudo chown -R $USER:www-data /var/www/landing.taxsutra.com
cd /var/www/landing.taxsutra.com
```

Install PHP dependencies & prepare `.env`:
```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env` for production:
```env
APP_NAME="Taxsutra Landing CMS"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://landing.taxsutra.com

DB_CONNECTION=sqlite
# Or switch to mysql/pgsql if preferred
```

Create SQLite DB (if using SQLite), `pages/` folder, run migrations & seed default admin user:
```bash
mkdir -p pages
touch database/database.sqlite
php artisan migrate --seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Set permissions so Nginx/PHP-FPM (`www-data`) can write to `pages/`, `storage/`, and `database/`:
```bash
sudo chown -R www-data:www-data /var/www/landing.taxsutra.com/pages \
  /var/www/landing.taxsutra.com/storage \
  /var/www/landing.taxsutra.com/bootstrap/cache \
  /var/www/landing.taxsutra.com/database
sudo chmod -R 775 /var/www/landing.taxsutra.com/pages \
  /var/www/landing.taxsutra.com/storage \
  /var/www/landing.taxsutra.com/bootstrap/cache \
  /var/www/landing.taxsutra.com/database
```

---

## 4. Configure Nginx & Remove Static `public/robots.txt`
Laravel's default `public/robots.txt` file would bypass our dynamic `/robots.txt` route if left in `public/`. Remove it on the server:
```bash
rm -f /var/www/landing.taxsutra.com/public/robots.txt
```

Copy the Nginx config and enable the site:
```bash
sudo cp /var/www/landing.taxsutra.com/deploy/nginx-landing.taxsutra.com.conf /etc/nginx/sites-available/landing.taxsutra.com
sudo ln -s /etc/nginx/sites-available/landing.taxsutra.com /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 5. Enable HTTPS with Let's Encrypt
```bash
sudo certbot --nginx -d landing.taxsutra.com
```
Certbot automatically configures HTTPS and auto-renewal.

---

## 6. First Login & Global DataCX Setup
1. Visit `https://landing.taxsutra.com/admin/login`
   - **Default Email:** `admin@taxsutra.com`
   - **Default Password:** `Taxsutra@2026`
2. Go to **DataCX & SEO Settings**:
   - **Change the admin password** immediately.
   - Enable **DataCX form tracking**.
   - Paste your **DataCX Authorization Key** (e.g. `MXBkb0tCZmc1NUtIU3A5dFNHOTY4UnJHcmF1Og==`).
   - Save Settings.
3. Go to **Pages -> + Add New Page**:
   - Enter **Page Title** (e.g. `Direct Tax Research`)
   - Enter **File Name / URL Slug** (e.g. `direct-tax-research`)
   - Upload your HTML file.
   - It creates `pages/direct-tax-research.html`, publishes `https://landing.taxsutra.com/direct-tax-research`, updates `/sitemap.xml` and `/robots.txt`, and automatically sends all `<form>` submissions on that page to DataCX.
