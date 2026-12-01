package ir.callbell.panel;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.Context;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.Paint;
import android.graphics.Typeface;
import android.media.AudioAttributes;
import android.media.RingtoneManager;
import android.net.Uri;
import android.os.Build;
import android.os.PowerManager;
import androidx.core.app.NotificationCompat;
import androidx.core.app.Person;
import androidx.core.content.ContextCompat;
import androidx.core.graphics.drawable.IconCompat;
import com.google.firebase.messaging.RemoteMessage;
import java.util.HashMap;
import java.util.HashSet;
import java.util.Map;
import java.util.Set;
import org.json.JSONObject;

/**
 * Builds rich, messaging-style notifications for orders and waiter calls.
 */
public final class OrderNotificationHelper {

    public static final String CHANNEL_ORDERS = "callbell_orders_v4";
    public static final String CHANNEL_WAITER = "callbell_waiter_v4";
    /** @deprecated kept for MainActivity compatibility */
    public static final String CHANNEL_ID = CHANNEL_ORDERS;

    private static final String[] LEGACY_CHANNELS = {
        "callbell_orders_v3",
        "callbell_waiter_v3",
        "callbell_orders_v2",
        "callbell_waiter_v2",
        "callbell_orders",
        "callbell_channel"
    };

    private static final String EXTRA_URL = "url";
    private static final long WAKE_LOCK_TIMEOUT_MS = 8_000L;
    private static final Set<String> SEEN_KEYS = new HashSet<>();

    private OrderNotificationHelper() {}

    public static void show(Context context, RemoteMessage message) {
        Map<String, String> data = new HashMap<>();
        if (message.getData() != null) {
            data.putAll(message.getData());
        }
        RemoteMessage.Notification notification = message.getNotification();
        if (notification != null) {
            if (!data.containsKey("title") && notification.getTitle() != null) {
                data.put("title", notification.getTitle());
            }
            if (!data.containsKey("body") && notification.getBody() != null) {
                data.put("body", notification.getBody());
            }
        }
        showFromMap(context, data);
    }

    public static void showFromJson(Context context, JSONObject message) {
        Map<String, String> data = new HashMap<>();
        JSONObject payload = message.optJSONObject("payload");
        if (payload != null) {
            putAllJson(data, payload);
        }
        putString(data, "title", firstNonEmpty(message.optString("title", null), data.get("title")));
        putString(data, "body", firstNonEmpty(message.optString("body", null), data.get("body")));
        putString(data, "type", firstNonEmpty(message.optString("type", null), data.get("type")));
        if (message.has("id")) {
            data.put("outbox_id", String.valueOf(message.optLong("id")));
        }
        showFromMap(context, data);
    }

    public static void showFromMap(Context context, Map<String, String> data) {
        String type = firstNonEmpty(data.get("type"), "new_order");
        String dedupeKey = type + "|"
            + firstNonEmpty(data.get("order_id"), data.get("waiter_call_id"), data.get("outbox_id"), data.get("body"));
        synchronized (SEEN_KEYS) {
            if (SEEN_KEYS.contains(dedupeKey)) {
                return;
            }
            SEEN_KEYS.add(dedupeKey);
            if (SEEN_KEYS.size() > 300) {
                SEEN_KEYS.clear();
            }
        }

        String title = firstNonEmpty(data.get("title"), "سفارش جدید");
        String body = firstNonEmpty(data.get("body"), "یک سفارش جدید ثبت شد");
        String senderName = firstNonEmpty(
            data.get("restaurant_name"),
            data.get("sender_name"),
            "Garcon"
        );
        String url = firstNonEmpty(data.get("url"), data.get("click_action"), "");
        boolean waiterCall = "waiter_call".equals(type);
        String channelId = waiterCall ? CHANNEL_WAITER : CHANNEL_ORDERS;

        Context appContext = context.getApplicationContext();
        NotificationManager manager = appContext.getSystemService(NotificationManager.class);
        if (manager == null) {
            return;
        }

        ensureChannels(manager);
        PowerManager.WakeLock wakeLock = acquireWakeLock(appContext);

        int notificationId = stableNotificationId(dedupeKey);
        PendingIntent contentIntent = buildContentIntent(appContext, url, notificationId);
        boolean screenOff = !isScreenInteractive(appContext);

        int accentColor = ContextCompat.getColor(appContext, R.color.notificationColor);
        Uri soundUri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION);
        Bitmap senderAvatar = buildAvatarBitmap(senderName, accentColor);

        NotificationCompat.Builder builder = new NotificationCompat.Builder(appContext, channelId)
            .setSmallIcon(R.drawable.ic_stat_callbell)
            .setContentTitle(senderName)
            .setContentText(body)
            .setSubText(title)
            .setTicker(title)
            .setColor(accentColor)
            .setPriority(NotificationCompat.PRIORITY_MAX)
            .setCategory(waiterCall ? NotificationCompat.CATEGORY_CALL : NotificationCompat.CATEGORY_MESSAGE)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setAutoCancel(true)
            .setOnlyAlertOnce(false)
            .setDefaults(Notification.DEFAULT_LIGHTS)
            .setSound(soundUri)
            .setVibrate(new long[] { 0, 280, 120, 280, 120, 420 })
            .setLights(accentColor, 1200, 600)
            .setWhen(System.currentTimeMillis())
            .setShowWhen(true)
            .setContentIntent(contentIntent)
            .addAction(0, "مشاهده", contentIntent);

        // A full-screen intent while the phone is in use suppresses the heads-up
        // banner on Android 14 and several OEM ROMs, which is why alerts used to
        // arrive as sound only. Reserve it for a locked/asleep screen.
        if (screenOff) {
            builder.setFullScreenIntent(
                buildContentIntent(appContext, url, notificationId + 1),
                true
            );
        }

        if (senderAvatar != null) {
            builder.setLargeIcon(senderAvatar);
        }

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P && senderAvatar != null) {
            IconCompat senderIcon = IconCompat.createWithBitmap(senderAvatar);
            Person sender = new Person.Builder()
                .setName(senderName)
                .setImportant(true)
                .setIcon(senderIcon)
                .build();

            Person self = new Person.Builder()
                .setName("Garcon")
                .build();

            NotificationCompat.MessagingStyle messagingStyle = new NotificationCompat.MessagingStyle(self)
                .setConversationTitle(senderName)
                .setGroupConversation(false)
                .addMessage(body, System.currentTimeMillis(), sender);

            builder.setStyle(messagingStyle);
        } else {
            builder.setStyle(
                new NotificationCompat.BigTextStyle()
                    .bigText(body)
                    .setBigContentTitle(senderName)
                    .setSummaryText(title)
            );
        }

        try {
            manager.notify(notificationId, builder.build());
        } finally {
            releaseWakeLock(wakeLock);
        }
    }

    private static PowerManager.WakeLock acquireWakeLock(Context context) {
        PowerManager power = (PowerManager) context.getSystemService(Context.POWER_SERVICE);
        if (power == null) {
            return null;
        }

        try {
            PowerManager.WakeLock wakeLock = power.newWakeLock(
                PowerManager.PARTIAL_WAKE_LOCK,
                "garcon:alert-notify"
            );
            wakeLock.acquire(WAKE_LOCK_TIMEOUT_MS);
            return wakeLock;
        } catch (Exception ignored) {
            return null;
        }
    }

    private static void releaseWakeLock(PowerManager.WakeLock wakeLock) {
        if (wakeLock == null) {
            return;
        }
        try {
            if (wakeLock.isHeld()) {
                wakeLock.release();
            }
        } catch (Exception ignored) {
            // already released by timeout
        }
    }

    private static boolean isScreenInteractive(Context context) {
        PowerManager power = (PowerManager) context.getSystemService(Context.POWER_SERVICE);
        if (power == null) {
            return true;
        }
        return power.isInteractive();
    }

    /** Keeps re-delivered alerts on the same notification instead of stacking clones. */
    private static int stableNotificationId(String dedupeKey) {
        int hash = dedupeKey.hashCode();
        return 72000 + Math.abs(hash % 20000);
    }

    private static void putAllJson(Map<String, String> target, JSONObject json) {
        java.util.Iterator<String> keys = json.keys();
        while (keys.hasNext()) {
            String key = keys.next();
            Object value = json.opt(key);
            if (value == null || value == JSONObject.NULL) {
                continue;
            }
            target.put(key, String.valueOf(value));
        }
    }

    private static void putString(Map<String, String> target, String key, String value) {
        if (value != null && !value.isEmpty()) {
            target.put(key, value);
        }
    }

    private static Bitmap buildAvatarBitmap(String name, int accentColor) {
        int size = 192;
        Bitmap bitmap = Bitmap.createBitmap(size, size, Bitmap.Config.ARGB_8888);
        Canvas canvas = new Canvas(bitmap);

        Paint circlePaint = new Paint(Paint.ANTI_ALIAS_FLAG);
        circlePaint.setColor(accentColor);
        canvas.drawCircle(size / 2f, size / 2f, size / 2f, circlePaint);

        String initial = extractInitial(name);
        Paint textPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
        textPaint.setColor(Color.WHITE);
        textPaint.setTextAlign(Paint.Align.CENTER);
        textPaint.setTypeface(Typeface.create(Typeface.DEFAULT, Typeface.BOLD));
        textPaint.setTextSize(size * 0.42f);

        float textY = (size / 2f) - ((textPaint.descent() + textPaint.ascent()) / 2f);
        canvas.drawText(initial, size / 2f, textY, textPaint);

        return bitmap;
    }

    private static String extractInitial(String name) {
        if (name == null || name.trim().isEmpty()) {
            return "گ";
        }
        return name.trim().substring(0, 1);
    }

    private static PendingIntent buildContentIntent(Context context, String url, int requestCode) {
        Intent intent = new Intent(context, MainActivity.class);
        intent.setAction(Intent.ACTION_VIEW);
        intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP | Intent.FLAG_ACTIVITY_NEW_TASK);
        if (url != null && !url.isEmpty()) {
            intent.putExtra(EXTRA_URL, url);
        }

        int flags = PendingIntent.FLAG_UPDATE_CURRENT;
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            flags |= PendingIntent.FLAG_IMMUTABLE;
        }

        return PendingIntent.getActivity(context, requestCode, intent, flags);
    }

    public static String getUrlExtraKey() {
        return EXTRA_URL;
    }

    public static void ensureChannels(NotificationManager manager) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O || manager == null) {
            return;
        }

        // Older installs may carry channels the user (or an OEM cleaner) muted;
        // they are replaced by the v4 channels below.
        for (String legacy : LEGACY_CHANNELS) {
            try {
                manager.deleteNotificationChannel(legacy);
            } catch (Exception ignored) {
                // channel never existed
            }
        }

        createChannel(
            manager,
            CHANNEL_ORDERS,
            "سفارش‌های Garcon",
            "اعلان سفارش جدید با صدا و نمایش روی قفل صفحه"
        );
        createChannel(
            manager,
            CHANNEL_WAITER,
            "فراخوان Garcon",
            "فراخوان میز و پیشخوان با اولویت بالا"
        );

        NotificationChannel online = new NotificationChannel(
            AlertRealtimeService.ONLINE_CHANNEL_ID,
            "وضعیت آنلاین Garcon",
            NotificationManager.IMPORTANCE_LOW
        );
        online.setDescription("اتصال زنده برای دریافت سفارش وقتی اپ در پس‌زمینه است");
        online.setShowBadge(false);
        online.setSound(null, null);
        online.enableVibration(false);
        manager.createNotificationChannel(online);
    }

    private static void createChannel(
        NotificationManager manager,
        String id,
        String name,
        String description
    ) {
        NotificationChannel channel = new NotificationChannel(
            id,
            name,
            NotificationManager.IMPORTANCE_HIGH
        );
        channel.setDescription(description);
        channel.enableVibration(true);
        channel.setVibrationPattern(new long[] { 0, 280, 120, 280, 120, 420 });
        channel.setShowBadge(true);
        channel.enableLights(true);
        channel.setLightColor(Color.parseColor("#E8385A"));
        channel.setLockscreenVisibility(Notification.VISIBILITY_PUBLIC);

        AudioAttributes attrs = new AudioAttributes.Builder()
            .setUsage(AudioAttributes.USAGE_NOTIFICATION)
            .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
            .build();
        channel.setSound(RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION), attrs);
        manager.createNotificationChannel(channel);
    }

    private static String firstNonEmpty(String... values) {
        if (values == null) {
            return "";
        }
        for (String value : values) {
            if (value != null && !value.trim().isEmpty()) {
                return value.trim();
            }
        }
        return "";
    }
}
