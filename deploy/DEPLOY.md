# GeoTours — პროდაქშენ დეპლოის გზამკვლევი (VPS / Linux)

## 1. გარემოს ცვლადები (.env)

### Backend (`back/.env`)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.yourdomain.com
FRONTEND_URL=https://yourdomain.com
CORS_ALLOWED_ORIGINS=https://yourdomain.com,https://www.yourdomain.com
REVALIDATE_SECRET=GENERATE_STRONG_RANDOM_SECRET

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=shalo
DB_USERNAME=shalo
DB_PASSWORD=STRONG_DB_PASSWORD
```

### Frontend (`front/.env.local`)
```env
NEXT_PUBLIC_SITE_URL=https://yourdomain.com
NEXT_PUBLIC_API_URL=https://api.yourdomain.com/api/v1
API_INTERNAL_URL=https://api.yourdomain.com/api/v1
REVALIDATE_SECRET=GENERATE_STRONG_RANDOM_SECRET
```

---

## 2. Backend-ის აწყობა (Laravel + Filament + PostgreSQL)
```bash
cd /var/www/shaloapp/back
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan filament:optimize
```
- პირველი გაშვებისას (თუ ბაზა ცარიელია): `php artisan db:seed --force`
- ადმინ პანელში შესვლის შემდეგ აუცილებლად შეცვალეთ საწყისი პაროლი.

---

## 3. Frontend-ის აწყობა და გაშვება (Next.js + PM2)
```bash
cd /var/www/shaloapp/front
npm ci
npm run build
pm2 start /var/www/shaloapp/deploy/pm2/ecosystem.config.cjs
pm2 save
```

---

## 4. Nginx + SSL (Let's Encrypt)
1. დააკოპირეთ `deploy/nginx/geotours.conf` -> `/etc/nginx/sites-available/geotours.conf` (ჩასვით თქვენი დომენები და PHP-FPM სოკეტის ვერსია).
2. შექმენით symlink: `ln -s /etc/nginx/sites-available/geotours.conf /etc/nginx/sites-enabled/`.
3. აიღეთ SSL სერტიფიკატი:
   ```bash
   certbot --nginx -d yourdomain.com -d www.yourdomain.com -d api.yourdomain.com
   ```
4. გადატვირთეთ Nginx: `nginx -t && systemctl reload nginx`.

---

## 5. PostgreSQL-ის ავტომატური ბექაპი
```bash
chmod +x /var/www/shaloapp/deploy/scripts/backup-postgres.sh
# დაამატეთ crontab -e-ში:
30 3 * * * /var/www/shaloapp/deploy/scripts/backup-postgres.sh >> /var/log/geotours-backup.log 2>&1
```

---

## 6. ანალიტიკა, საძიებო სისტემები და Telegram შეტყობინებები
შედით `https://api.yourdomain.com/admin` -> **«Настройки сайта»** -> **«Аналитика и уведомления»**:
- **Google Analytics 4 ID** (`G-XXXXXXXXXX`)
- **Яндекс.Метрика ID** (`12345678`)
- **Google Search Console** და **Яндекс.Вебмастер** ვერიფიკაციის კოდები (შემდეგ დაამატეთ `https://yourdomain.com/sitemap.xml`)

### 6.1 Telegram ბოტი (არჩევითი)

Laravel და Next.js ბოტის გარეშეც მუშაობს. ნაგულისხმევია `TELEGRAM_BOT_ENABLED=false`. ამ რეჟიმში webhook, Artisan-ის ბოტის ბრძანებები და ბოტის შეტყობინებები გათიშულია. ელფოსტას კვლავ სჭირდება რიგის დამმუშავებელი. ჩვეულებრივი საკონტაქტო ბმულები დამოუკიდებელია.

ბოტის ჩასართავად back/.env-ში მიუთითეთ `TELEGRAM_BOT_ENABLED=true`, განაახლეთ კონფიგურაციისა და მარშრუტების ქეში, გადატვირთეთ worker და შეავსეთ ბოტის პარამეტრები. აირჩიეთ მხოლოდ ერთი რეჟიმი. გამორთვამდე გააჩერეთ ცალკე გაშვებული polling პროცესი და საჭიროებისას მოხსენით ადრე რეგისტრირებული გარე webhook.

- **ლოკალურად (Long Polling)**:
  ```bash
  cd back
  php artisan telegram:poll
  ```
- **პროდაქშენზე (HTTPS Webhook)**:
  ```bash
  cd /var/www/shaloapp/back
  php artisan telegram:setup --webhook=https://api.yourdomain.com/api/v1/telegram/webhook
  ```

### 6.2 ასინქრონული Queue Worker (Telegram & Email შეტყობინებები)
რადგან განაცხადების შეტყობინებები (`SendInquiryNotificationsJob`, `NotifyTouristInquiryStatusJob`) მუშაობს Laravel Queue-ზე (`tries = 3`), პროდაქშენში გაუშვით მუდმივი ვორკერი `systemd` ან `supervisor`-ით:
```bash
cd /var/www/shaloapp/back
php artisan queue:work --sleep=1 --tries=3 --max-time=3600
```

---

## 7. Docker Compose (1 ბრძანებით გაშვება)
თუ VPS-ზე ხელით PHP-FPM/PM2-ის დაყენება არ გსურთ, პროექტის root საქაღალდიდან გაუშვით:
```bash
DB_PASSWORD="STRONG_DB_PASSWORD" NEXT_PUBLIC_SITE_URL="https://yourdomain.com" NEXT_PUBLIC_API_URL="https://yourdomain.com/api/v1" docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec back php artisan migrate --force
docker compose -f docker-compose.prod.yml exec back php artisan db:seed --force
docker compose -f docker-compose.prod.yml exec back php artisan storage:link
```
