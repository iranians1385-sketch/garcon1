# راه‌اندازی Firebase برای push notification (گارسون)

## ۱. ساخت پروژه Firebase

1. به [Firebase Console](https://console.firebase.google.com/) بروید.
2. **Add project** → نام پروژه (مثلاً `callbell-panel`).
3. Google Analytics اختیاری است.

## ۲. افزودن اپ اندروید

1. در پروژه → **Add app** → Android.
2. **Android package name** باید دقیقاً این باشد:

   ```
   ir.callbell.panel
   ```

3. `google-services.json` را دانلود کنید.
4. فایل را اینجا قرار دهید:

   ```
   mobile/android/app/google-services.json
   ```

5. اپ را دوباره بسازید:

   ```bash
   cd mobile
   npm run apk:debug
   ```

## ۳. فعال‌سازی Cloud Messaging

1. Firebase Console → Project settings → **Cloud Messaging**.
2. **Firebase Cloud Messaging API (V1)** را فعال کنید.

## ۴. Service Account برای Laravel

1. Project settings → **Service accounts** → **Generate new private key**.
2. فایل JSON را ذخیره کنید:

   ```
   core/storage/app/firebase/service-account.json
   ```

3. در `core/.env`:

   ```env
   FCM_PROJECT_ID=your-firebase-project-id
   ```

   (`project_id` همان مقدار داخل `google-services.json` است.)

## ۵. Sanctum برای WebView

در `core/.env` (دامنه واقعی سرور):

```env
SANCTUM_STATEFUL_DOMAINS=yourdomain.com
SESSION_DOMAIN=.yourdomain.com
```

## ۶. تست

1. APK را نصب کنید و با حساب پنل لاگین کنید.
2. در دیتابیس جدول `device_tokens` باید ردیف جدید ببینید.
3. از پنل وب (لاگین) درخواست POST به `/app/push-test` بزنید یا route تست را اجرا کنید.

## نکات

- بدون `google-services.json` → WebView کار می‌کند، push کار **نمی‌کند**.
- بدون `service-account.json` → Laravel نمی‌تواند push بفرستد.
- این فایل‌ها را **commit نکنید** (در `.gitignore` هستند).
