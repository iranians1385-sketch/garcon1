# Deploy checklist — اپ موبایل گارسون

## قبل از deploy

1. **دامنه production** را در `mobile/.env` تنظیم کنید:
   ```env
   CAPACITOR_APP_URL=https://YOUR-DOMAIN/dashboard
   ```

2. **Firebase** (برای push): [`FIREBASE-SETUP-fa.md`](FIREBASE-SETUP-fa.md)

3. **Laravel `.env`**:
   ```env
   FCM_PROJECT_ID=your-firebase-project-id
   SANCTUM_STATEFUL_DOMAINS=YOUR-DOMAIN
   SESSION_DOMAIN=.YOUR-DOMAIN
   ```

## Build APK (بدون Android Studio)

```bash
export JAVA_HOME="/opt/lampp/htdocs/babe/mobile/.jdk"   # یا openjdk-17
export ANDROID_HOME="$HOME/Android/Sdk"

cd mobile
npm install
./android/scripts/publish-lint-fallback.sh   # فقط اگر Gradle خطای lint داد
npm run apk:debug

cp android/app/build/outputs/apk/debug/app-debug.apk ../downloads/callbell-panel.apk
```

## Deploy Laravel

```bash
cd core
npm run build
php artisan migrate
```

## تست

1. APK را از `/app/download` در پنل دانلود و نصب کنید.
2. با حساب پنل لاگین کنید.
3. جدول `device_tokens` را بررسی کنید.
4. POST به `/app/push-test` (لاگین) برای تست push.

## نسخه‌گذاری APK

پس از هر build جدید، فایل `core/public/downloads/callbell-panel.apk` را جایگزین کنید.
