# Lightweight Deployment Guide

## Pre-Deployment Checklist

### 1. Local Build (Run Once)
```bash
# Install production dependencies
composer install --no-dev --optimize-autoloader --no-interaction

# Build frontend assets
npm ci
npm run build

# Verify build
ls -la public/build/
```

### 2. Create Deployment Package
```bash
# Create tar.gz excluding heavy/irrelevant folders
tar --exclude='vendor' \
    --exclude='node_modules' \
    --exclude='.git' \
    --exclude='storage/logs/*' \
    --exclude='storage/framework/cache/*' \
    --exclude='storage/framework/sessions/*' \
    --exclude='storage/framework/views/*' \
    --exclude='.env' \
    --exclude='database/*.sqlite' \
    --exclude='*.log' \
    --exclude='docs/phase-reports' \
    --exclude='phases' \
    --exclude='widget' \
    --exclude='AGENTS.md' \
    --exclude='CLAUDE.md' \
    --exclude='00-MASTER-INSTRUCTIONS.md' \
    -czf deploy.tar.gz .

# Expected size: ~3-4 MB (vs 160+ MB with vendor/node_modules)
```

### 3. Server Requirements
- PHP 8.3+
- Composer 2.x
- MySQL 8.0+ / PostgreSQL 14+
- Redis 7+ (recommended for cache/session/queue)
- Nginx/Apache with PHP-FPM
- SSL certificate (Let's Encrypt or paid)

### 4. Server Deployment
```bash
# 1. Extract
tar -xzf deploy.tar.gz -C /var/www/visiontech-chatbot

# 2. Navigate to project
cd /var/www/visiontech-chatbot

# 3. Install PHP dependencies (production)
composer install --no-dev --optimize-autoloader --no-interaction

# 4. Environment setup
cp .env.example .env
# Edit .env with production values (see below)

# 5. Generate app key
php artisan key:generate

# 6. Run migrations
php artisan migrate --force

# 7. Cache configs for performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 8. Storage permissions
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 9. Storage link (if using local file storage)
php artisan storage:link
```

### 5. Production .env Values (Required)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://chatadmin.yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=visiontech_chatbot
DB_USERNAME=chatbot_user
DB_PASSWORD=strong_random_password

SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_CONNECTION=default

CACHE_STORE=redis
QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Security (REQUIRED)
ADMIN_ALLOWED_HOSTS=chatadmin.yourdomain.com
ADMIN_IP_ALLOWLIST=203.0.113.10,203.0.113.11
API_ALLOWED_HOSTS=chatapi.yourdomain.com
ENFORCE_WIDGET_ORIGIN=true
ADMIN_LOGIN_ACCESS_KEY=your_32_char_hex_key_here

# Mail (configure for production)
MAIL_MAILER=smtp
MAIL_HOST=smtp.yourprovider.com
MAIL_PORT=587
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="Vision Tech AI Assistant"

# AI
OPENAI_API_KEY=sk-your-production-key
OPENAI_MODEL=gpt-4o-mini
```

### 6. Nginx Configuration
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name chatadmin.yourdomain.com chatapi.yourdomain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name chatadmin.yourdomain.com chatapi.yourdomain.com;

    ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;

    root /var/www/visiontech-chatbot/public;
    index index.php;

    client_max_body_size 32k;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Security headers (also in middleware)
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Robots-Tag "noindex, nofollow, noarchive" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 7. Supervisor (Queue Workers)
```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/visiontech-chatbot/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=60
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/visiontech-chatbot/storage/logs/worker.log
```

### 8. Cron (Scheduler)
```bash
# Add to crontab for www-data
* * * * * cd /var/www/visiontech-chatbot && php artisan schedule:run >> /dev/null 2>&1
```

### 9. Post-Deploy Verification
```bash
# Health check
curl -f https://chatadmin.yourdomain.com/health

# Admin login page loads
curl -f https://chatadmin.yourdomain.com/admin/login

# Queue workers running
ps aux | grep queue:work

# Scheduled tasks
php artisan schedule:list
```

### 10. Rollback Plan
```bash
# Keep previous release
mv /var/www/visiontech-chatbot /var/www/visiontech-chatbot-backup-$(date +%Y%m%d-%H%M%S)
# Extract previous working deploy.tar.gz
# Run steps 3-8 above
```

---

## Files to Remove Before Upload (Already Excluded in Tar)

| Path | Size | Reason |
|------|------|--------|
| `docs/phase-reports/` | 112 KB | Internal documentation |
| `phases/` | 60 KB | Internal phase tracking |
| `widget/` | 59 KB | Unused/standalone widget |
| `AGENTS.md` | 4 KB | Internal agent instructions |
| `CLAUDE.md` | 4 KB | Internal Claude config |
| `00-MASTER-INSTRUCTIONS.md` | 4 KB | Internal instructions |
| `README.md` | 4 KB | Replace with minimal version |
| `vendor/` | 66 MB | Installed on server |
| `node_modules/` | 94 MB | Built assets uploaded instead |
| `storage/logs/` | Variable | Rotated on server |
| `storage/framework/*` | Variable | Cleared on deploy |

---

## Environment-Specific Configs

### Staging
```env
APP_ENV=staging
APP_DEBUG=true
ADMIN_ALLOWED_HOSTS=staging-chatadmin.yourdomain.com
ADMIN_IP_ALLOWLIST=203.0.113.0/24
API_ALLOWED_HOSTS=staging-chatapi.yourdomain.com
```

### Local Development
```env
APP_ENV=local
APP_DEBUG=true
SESSION_ENCRYPT=false
ADMIN_ALLOWED_HOSTS=
ADMIN_IP_ALLOWLIST=
API_ALLOWED_HOSTS=
ENFORCE_WIDGET_ORIGIN=false
ADMIN_LOGIN_ACCESS_KEY=
```

---

## Monitoring & Alerts

### Key Metrics to Watch
- Queue job failures (failed_jobs table)
- Slow queries (>1s)
- Redis memory usage
- Disk space (logs, uploads)
- API error rates

### Log Rotation
```bash
# /etc/logrotate.d/laravel
/var/www/visiontech-chatbot/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    notifempty
    create 640 www-data www-data
}
```