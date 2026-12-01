# ناتیف لحظه‌ای موبایل بدون Firebase

مسیر اصلی: **Foreground Service + WebSocket** روی سرور خودتان (مناسب ایران).

## روی سرور (یک‌بار)

1. env در `core/.env`:

```env
MOBILE_REALTIME=true
MOBILE_WS_HOST=127.0.0.1
MOBILE_WS_PORT=8091
MOBILE_WS_PUBLIC_URL=wss://YOUR-DOMAIN/mobile-ws
FCM_ENABLED=false
```

2. Supervisor:

```bash
sudo cp deploy/cloud/supervisor-mobile-ws.conf /etc/supervisor/conf.d/
# در صورت نیاز مسیر /var/www/call را با مسیر واقعی عوض کنید
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start call-mobile-ws
```

3. Nginx: قطعه `/mobile-ws` از `deploy/cloud/nginx-garcon.conf` را در vhost فعال کنید و reload کنید.

4. دیپلوی معمولی:

```bash
./deploy/cloud/push.sh
```

`deploy.sh` خودش هاب را restart می‌کند.

## کلاینت

- بعد از لاگین در اپ، `capacitor-bridge.js` توکن می‌گیرد و `AlertRealtime.start` را صدا می‌زند.
- ناتیف پایدار «گارسون آنلاین» باید دیده شود.
- سفارش/فراخوان → ناتیف MessagingStyle روی قفل‌صفحه.

## تست سریع

```bash
cd core
php artisan mobile:ws-hub   # لوکال
php artisan tinker
>>> app(\App\Services\MobileAlertRealtimeService::class)->publish([USER_ID], 'new_order', 'تست', 'بدنه تست', ['type'=>'new_order','sender_name'=>'تست']);
```
