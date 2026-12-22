---
## 💡 What I Learned
A personal Laravel + MySQL app can run on Google Cloud's Always Free tier for $0/month, but only if the VM defaults are changed: `e2-micro`, a US free-tier region, **Standard** persistent disk (30 GB), **Standard** network tier, no snapshot schedule. With only 1 GB of RAM, a swap file and low-memory MySQL settings are what keep it from being OOM-killed.

# Deploying Laravel (ICVault) on Google Cloud Always Free Tier ($0/Month)

**Status:** Deployed. The site loads at `http://35.209.1.14`. Custom domain and HTTPS are optional and listed in section 7.

## 1. Initial Purpose & Project Goal

The goal of this setup is to host a personal **Laravel + MySQL** web application (**ICVault**) on Google Cloud Platform (GCP) at **$0/month indefinitely**, even after Google's 90-day / $300 new-customer free trial expires, while maintaining reliable performance and avoiding accidental billing surprises.

---

## 2. Architecture Choice: Why a Compute Engine VM (`e2-micro`)?

Google Cloud offers multiple free-tier hosting products (such as Cloud Run and App Engine), but **Compute Engine (`e2-micro`)** was selected for specific technical and financial reasons:

| Requirement | Compute Engine (`e2-micro` VM) | Cloud Run (Serverless) | Why VM Wins for Laravel |
| :--- | :--- | :--- | :--- |
| **Database Cost** | **$0/mo** (MySQL installed locally) | **~$8+/mo** (Cloud SQL has no free tier) | Avoids paying for a managed database while keeping full MySQL support. |
| **File Storage** | **30 GB persistent disk** included | Ephemeral (resets on container restart) | User uploads, logs, and sessions stay intact across restarts. |
| **Background Tasks** | Standard Linux `cron` & queues | Containers sleep when idle | Laravel's `schedule:run` and queue workers run continuously without workarounds. |
| **Setup Complexity** | Standard LEMP stack (Linux, Nginx, MySQL, PHP) | Requires custom Dockerfiles (Nginx + PHP-FPM) | Mirrors standard production VPS hosting with full root terminal control. |

---

## 3. Google Cloud VM Configuration & Cost-Avoidance Reasoning

Google Cloud's default VM settings are optimized for enterprise workloads and will generate monthly charges (~$25+/mo) if left unchanged. Every setting below was deliberately chosen to stay within **Always Free** limits:

* **Clean Project (`icvault`):** A dedicated project isolates resources and ensures no leftover experimental services incur background charges.
* **Region (`us-central1`):** The Always Free `e2-micro` allowance applies **only** to `us-central1`, `us-west1`, or `us-east1`. Hosting in Asia or Europe bills standard hourly VM rates.
* **Machine Type (`e2-micro`, 2 shared vCPUs, 1 GB RAM):** The instance size covered by the monthly Always Free compute allowance (enough hours to run one VM all month).
* **Provisioning Model (`Standard`):** Chosen over *Spot* VMs because Google can shut Spot instances down at any time, which would take the web app offline.
* **OS (`Ubuntu 24.04 LTS Minimal`, `x86/64`):** Matches the `e2-micro` x86 CPU and strips out unnecessary packages to preserve disk space and RAM.
* **Boot Disk (`Standard persistent disk`, `30 GB`):** Google defaults to *Balanced persistent disk*, which is billed per GB. **Standard** falls under the 30 GB Always Free quota.
* **Backups (`No backups`):** The default snapshot schedule is disabled because snapshots consume paid storage over time. This means there is **no backup of the database**, see [Backing up the database](#backing-up-the-database).
* **Network Service Tier (`Standard`):** Google defaults to *Premium* tier (only 1 GB of free outbound traffic, then ~$0.12/GB). **Standard** includes **200 GB/month of free outbound traffic**.
* **Firewall (`Allow HTTP` & `Allow HTTPS`):** Opens ports `80` and `443` so browsers can reach Nginx.
* **Observability (`Install Ops Agent` unchecked):** The monitoring agent uses ~150–200 MB of RAM, nearly 20% of the VM's memory, for metrics a personal project does not need.
* **Public IP (`35.209.1.14`, Ephemeral):** The free tier does not charge for the VM's external IP. An ephemeral IP **can change** if the VM is stopped and started.

---

## 4. Server RAM & Performance Optimizations

Because `e2-micro` has only **1 GB of RAM**, running PHP, Nginx, MySQL, Composer, and Vite together can trigger Linux's Out-Of-Memory (OOM) killer unless memory is managed carefully.

On a fresh VM, create the swap file first. Apply the MySQL and PHP-FPM tuning after the packages are installed (section 6, Step 1).

### A. 2 GB Linux Swap File

**Why:** `composer install` and `npm run build` temporarily push RAM usage above 1 GB. A 2 GB swap file on disk acts as an overflow buffer so builds finish instead of freezing the SSH session.

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

### B. Low-Memory MySQL Tuning

**Why:** Out of the box, MySQL 8 uses 400+ MB of RAM, much of it for `performance_schema` and the InnoDB buffers. These settings reduce it to roughly 100–200 MB, which is plenty for a personal app.

File: `/etc/mysql/mysql.conf.d/low-memory.cnf`

```ini
[mysqld]
innodb_buffer_pool_size = 128M
innodb_log_buffer_size = 4M
max_connections = 30
performance_schema = OFF
```

Apply it with `sudo systemctl restart mysql`.

### C. PHP-FPM Worker Cap

**Why:** Each PHP-FPM child process uses ~30–50 MB of RAM. Capping `pm.max_children` at `5` stops PHP from starving MySQL or the OS during traffic bursts.

> These values are usually already the Ubuntu defaults, so the commands may change nothing. Running them confirms the cap is in place.

```bash
sudo sed -i 's/^pm.max_children = .*/pm.max_children = 5/' /etc/php/8.3/fpm/pool.d/www.conf
sudo sed -i 's/^pm.start_servers = .*/pm.start_servers = 2/' /etc/php/8.3/fpm/pool.d/www.conf
sudo sed -i 's/^pm.min_spare_servers = .*/pm.min_spare_servers = 1/' /etc/php/8.3/fpm/pool.d/www.conf
sudo sed -i 's/^pm.max_spare_servers = .*/pm.max_spare_servers = 3/' /etc/php/8.3/fpm/pool.d/www.conf
sudo systemctl restart php8.3-fpm
```

---

## 5. Installed Software Stack

* **Web Server:** Nginx (`1.24+`), a low-memory web server for static files and PHP requests.
* **PHP & Extensions:** PHP `8.3` (`fpm`, `cli`, `mbstring`, `xml`, `bcmath`, `curl`, `zip`, `sqlite3`, `mysql`, `pgsql`).
* **Dependency Manager:** Composer (`2.7+`).
* **Database:** MySQL Server (`8.0+`).
* **Frontend Build Runtime:** Node.js `22 LTS`, installed via `snap`. Ubuntu's `apt` repository ships Node 18, which is incompatible with Vite 8 and Tailwind CSS v4.
* **Utilities:** `git`, `unzip`, `curl`, `nano` (Ubuntu Minimal omits `nano`).

---

## 6. Full Deployment Procedure

### Step 1: Install Core Packages & Node.js 22

```bash
sudo apt update && sudo apt install -y nginx unzip git curl nano composer mysql-server \
  php8.3-fpm php8.3-cli php8.3-mbstring php8.3-xml php8.3-bcmath \
  php8.3-curl php8.3-zip php8.3-sqlite3 php8.3-mysql php8.3-pgsql

sudo snap install node --classic --channel=22
hash -r
```

### Step 2: Create the MySQL Database & User

Replace `YOUR_DB_PASSWORD` with a strong password. The database name, username, and password must match the `.env` values.

```bash
sudo mysql -e "CREATE DATABASE IF NOT EXISTS icvault_database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'icvault_username'@'localhost' IDENTIFIED BY 'YOUR_DB_PASSWORD'; GRANT ALL PRIVILEGES ON icvault_database.* TO 'icvault_username'@'localhost'; FLUSH PRIVILEGES;"
```

### Step 3: Clone Repository & Install PHP Dependencies

Replace `<owner>/<repo>` with the ICVault GitHub repository. Skip `git clone` if `/var/www/icvault` already exists.

```bash
cd /var/www
sudo git clone https://github.com/<owner>/<repo>.git icvault
sudo chown -R $USER:www-data /var/www/icvault
cd /var/www/icvault

# Lets your user write to files that www-data also writes to.
# Log out and back in for this to take effect.
sudo usermod -aG www-data $USER

composer install --optimize-autoloader --no-dev
cp -n .env.example .env
php artisan key:generate
```

### Step 4: Build Frontend Assets (Vite) on Linux

**Why remove `node_modules` and `package-lock.json` first:** a lockfile generated on Windows or macOS can make `npm` skip Linux native binaries (such as `@rolldown/binding-linux-x64-gnu`). A clean install on the server picks up the Linux ones.

```bash
rm -rf node_modules package-lock.json
npm install
npm run build
```

### Step 5: Configure `.env` for Production & MySQL

Edit `.env` (`nano /var/www/icvault/.env`) and set these values, with no trailing spaces:

```env
APP_NAME=ICVault
APP_ENV=production
APP_DEBUG=false
APP_URL=http://35.209.1.14

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=icvault_database
DB_USERNAME=icvault_username
DB_PASSWORD=YOUR_DB_PASSWORD
```

### Step 6: Run Migrations, Cache & Set Permissions

```bash
cd /var/www/icvault
php artisan migrate --force
php artisan storage:link
php artisan optimize

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### Step 7: Configure Nginx Virtual Host

Create `/etc/nginx/sites-available/icvault`:

```bash
sudo tee /etc/nginx/sites-available/icvault > /dev/null << 'EOF'
server {
    listen 80;
    server_name _;
    root /var/www/icvault/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF
```

Enable the site, remove the default Nginx welcome page, and restart Nginx:

```bash
sudo ln -sf /etc/nginx/sites-available/icvault /etc/nginx/sites-enabled/ && \
sudo rm -f /etc/nginx/sites-enabled/default && \
sudo nginx -t && \
sudo systemctl restart nginx
```

Visit **`http://35.209.1.14`** in your browser to view the live application.

### Step 8: Enable the Laravel Scheduler (if the app has scheduled tasks)

Minimal images may not include cron:

```bash
sudo apt install -y cron
echo '* * * * * www-data cd /var/www/icvault && php artisan schedule:run >> /dev/null 2>&1' | sudo tee /etc/cron.d/icvault
```

Queued jobs also need a worker (`php artisan queue:work`) kept running by systemd or Supervisor.

---

## 7. Ongoing Maintenance & Updates

### Deploying Future Code Updates

```bash
cd /var/www/icvault
git checkout -- package-lock.json   # discard the server's rebuilt lockfile so the pull isn't blocked
git pull origin main
composer install --optimize-autoloader --no-dev
rm -rf node_modules package-lock.json
npm install && npm run build
php artisan migrate --force
php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache
```

### Backing up the database

Snapshots are disabled, so take a dump now and then and copy it off the VM:

```bash
sudo mysqldump icvault_database | gzip > ~/icvault-$(date +%F).sql.gz
```

### Useful Troubleshooting Commands

* **Check RAM & swap usage:** `free -h`
* **View Laravel errors:** `tail -n 50 /var/www/icvault/storage/logs/laravel.log`
* **View Nginx errors:** `sudo tail -n 50 /var/log/nginx/error.log`

### Optional: Custom Domain & Free HTTPS (SSL)

Until this is done the site runs on plain HTTP, so logins and passwords travel unencrypted.

1. In Google Cloud Console (**VPC network > IP addresses**), promote the VM's external IP to **Static**. A static IP left unattached is billed.
2. Point your domain's DNS **A record** to `35.209.1.14`.
3. In `/etc/nginx/sites-available/icvault`, change `server_name _;` to your domain, then reload: `sudo nginx -t && sudo systemctl reload nginx`
4. Get a free Let's Encrypt certificate:
   ```bash
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d yourdomain.com
   ```
5. Set `APP_URL=https://yourdomain.com` in `.env`, then run `php artisan optimize`.
