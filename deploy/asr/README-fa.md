# سرویس تشخیص گفتار فارسی (ASR) — garcon.pro

سرویس میکروسرویس Whisper برای تبدیل گفتار فارسی به متن؛ جایگزین/مکمل Vosk آفلاین در اپ بنچمارک صوتی.

- **موتور:** `faster-whisper` روی CPU با کوانتیزه int8 (بدون نیاز به GPU)
- **مدل پیش‌فرض:** `small` (~۵۰۰MB رم) — قابل ارتقا به `medium` با تغییر `ASR_MODEL` در `.env`
- **الگوی استقرار:** مثل mobile-ws — supervisor + پروکسی nginx (`https://garcon.pro/asr/` → `127.0.0.1:8092`)

## راه‌اندازی روی سرور

```bash
# پس از sync کد روی سرور:
cd /var/www/garcon
ASR_TOKEN='یک-رشته-تصادفی-مخفی' bash deploy/cloud/setup-asr.sh

# سپس اعمال nginx:
nginx -t && systemctl reload nginx
```

اسکریپت به‌طور خودکار:
1. فایل `.env` سرویس را می‌سازد (توکن، مدل، پورت ۸۰۹۲، `HF_ENDPOINT=https://hf-mirror.com` برای دسترس‌پذیری ایران)
2. venv پایتون + وابستگی‌ها را نصب می‌کند
3. مدل را یک‌بار دانلود و کش می‌کند
4. برنامه supervisor را نصب و راه‌اندازی می‌کند

## اندپوینت‌ها

| Method | Path | توضیح |
|--------|------|-------|
| GET | `/asr/health` | وضعیت و مدل بارگذاری‌شده |
| POST | `/asr/v1/transcribe` | فایل WAV (multipart، فیلد `audio`) + هدر `X-ASR-Token` |

پاسخ:
```json
{
  "text": "برای میز پنج دو تا پیتزا مخصوص ثبت کن",
  "language": "fa",
  "duration_ms": 3200,
  "processing_ms": 1450,
  "model": "small"
}
```

## تست سریع

```bash
curl -s https://garcon.pro/asr/health
curl -s -H "X-ASR-Token: $ASR_TOKEN" \
  -F "audio=@sample.wav" \
  https://garcon.pro/asr/v1/transcribe
```

فایل `sample.wav` باید PCM16 تک‌کاناله باشد (همان چیزی که `VoiceTestService` ضبط می‌کند؛ ۱۶kHz).

## تنظیمات (.env)

| کلید | پیش‌فرض | توضیح |
|------|---------|-------|
| `ASR_MODEL` | `small` | `medium` دقت بهتر (~۳GB رم)، `large-v3` بهترین (~۵GB+) |
| `ASR_COMPUTE_TYPE` | `int8` | روی CPU سریع‌ترین حالت کم‌حافظه |
| `ASR_TOKEN` | — | توکن مشترک که اپ در هدر `X-ASR-Token` می‌فرستد |
| `ASR_INITIAL_PROMPT` | پرامپت دامنه رستوران | واژگان منو/دستورها را به مدل bias می‌کند |
| `ASR_PORT` | `8092` | پورت محلی سرویس |

## لاگ و عیب‌یابی

```bash
supervisorctl status garcon-asr
tail -f /var/log/garcon-asr.log
supervisorctl restart garcon-asr
```

- مدل اولین‌بار هنگام boot لود می‌شود (`fail fast`)؛ اگر رم کافی نباشد در همین لاگ معلوم می‌شود.
- نکته امنیتی: این سرویس عمداً بدون نرمال‌سازی متن است؛ منبع واحد نرمال‌سازی، `PersianTextNormalizer` روی دستگاه است.
