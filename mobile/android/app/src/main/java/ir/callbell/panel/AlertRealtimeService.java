package ir.callbell.panel;

import android.app.Notification;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.ServiceInfo;
import android.net.ConnectivityManager;
import android.net.Network;
import android.os.Build;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import androidx.annotation.Nullable;
import androidx.core.app.NotificationCompat;
import androidx.core.content.ContextCompat;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicBoolean;
import okhttp3.OkHttpClient;
import okhttp3.Request;
import okhttp3.Response;
import okhttp3.WebSocket;
import okhttp3.WebSocketListener;
import org.json.JSONObject;

/**
 * Keeps a WebSocket to the self-hosted alert hub while showing a low-noise
 * "online" foreground notification so lock-screen alerts keep working in Iran
 * without Firebase.
 *
 * Credentials are persisted so the service can resume after a process kill or
 * a device reboot, and repeated start() calls never tear down a healthy socket.
 */
public class AlertRealtimeService extends Service {

    public static final String ONLINE_CHANNEL_ID = "callbell_online_v1";
    public static final String ACTION_STOP = "ir.callbell.panel.ALERT_STOP";
    public static final String EXTRA_WS_URL = "ws_url";
    public static final String EXTRA_TOKEN = "token";

    private static final String PREFS_NAME = "garcon_realtime";
    private static final String PREF_WS_URL = "ws_url";
    private static final String PREF_TOKEN = "token";
    private static final String PREF_ENABLED = "enabled";

    private static final int ONLINE_NOTIFICATION_ID = 71001;
    private static final long WATCHDOG_INTERVAL_MS = 60_000L;
    /** Brief drops recover in seconds, so stay "online" for the first retries. */
    private static final int QUIET_RETRY_ATTEMPTS = 2;

    private static final String TEXT_CONNECTING = "در حال اتصال…";
    private static final String TEXT_ONLINE = "آنلاین · آماده دریافت سفارش";
    private static final String TEXT_RECONNECTING = "اتصال مجدد…";
    private static final String TEXT_NEEDS_LOGIN = "نیاز به ورود مجدد در اپ";
    private static final String TEXT_MISSING_CONFIG = "برای دریافت اعلان وارد شوید";

    private static final AtomicBoolean RUNNING = new AtomicBoolean(false);
    private static final AtomicBoolean CONNECTED = new AtomicBoolean(false);

    private final Handler mainHandler = new Handler(Looper.getMainLooper());
    private final Runnable reconnectRunnable = () -> connect(true);
    private final Runnable watchdogRunnable = new Runnable() {
        @Override
        public void run() {
            if (stopping) {
                return;
            }
            connect(false);
            mainHandler.postDelayed(this, WATCHDOG_INTERVAL_MS);
        }
    };

    private OkHttpClient client;
    private WebSocket webSocket;
    private String wsUrl;
    private String token;
    private int retryAttempt = 0;
    private volatile int generation = 0;
    private volatile boolean connecting = false;
    private boolean stopping = false;
    private boolean foregroundStarted = false;
    private String statusText = TEXT_CONNECTING;
    private ConnectivityManager.NetworkCallback networkCallback;

    public static boolean isRunning() {
        return RUNNING.get();
    }

    public static boolean isConnected() {
        return CONNECTED.get();
    }

    public static void start(Context context, String wsUrl, String token) {
        prefs(context).edit()
            .putString(PREF_WS_URL, wsUrl)
            .putString(PREF_TOKEN, token)
            .putBoolean(PREF_ENABLED, true)
            .apply();

        Intent intent = new Intent(context, AlertRealtimeService.class);
        intent.putExtra(EXTRA_WS_URL, wsUrl);
        intent.putExtra(EXTRA_TOKEN, token);
        ContextCompat.startForegroundService(context, intent);
    }

    /** Used by the boot receiver: only revives a session the user did not end. */
    public static void restoreIfEnabled(Context context) {
        SharedPreferences prefs = prefs(context);
        if (!prefs.getBoolean(PREF_ENABLED, false)) {
            return;
        }

        String url = prefs.getString(PREF_WS_URL, null);
        String token = prefs.getString(PREF_TOKEN, null);
        if (isBlank(url) || isBlank(token)) {
            return;
        }

        Intent intent = new Intent(context, AlertRealtimeService.class);
        intent.putExtra(EXTRA_WS_URL, url);
        intent.putExtra(EXTRA_TOKEN, token);
        try {
            ContextCompat.startForegroundService(context, intent);
        } catch (Exception ignored) {
            // background start may be blocked; the app will start it on next launch
        }
    }

    public static void stop(Context context) {
        prefs(context).edit()
            .putBoolean(PREF_ENABLED, false)
            .remove(PREF_WS_URL)
            .remove(PREF_TOKEN)
            .apply();

        Intent intent = new Intent(context, AlertRealtimeService.class);
        intent.setAction(ACTION_STOP);
        try {
            context.startService(intent);
        } catch (Exception ignored) {
            // service already gone
        }
    }

    private static SharedPreferences prefs(Context context) {
        return context.getApplicationContext().getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE);
    }

    @Override
    public void onCreate() {
        super.onCreate();
        client = new OkHttpClient.Builder()
            .pingInterval(25, TimeUnit.SECONDS)
            .readTimeout(0, TimeUnit.MILLISECONDS)
            .connectTimeout(20, TimeUnit.SECONDS)
            .retryOnConnectionFailure(true)
            .build();
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        if (intent != null && ACTION_STOP.equals(intent.getAction())) {
            shutdown();
            return START_NOT_STICKY;
        }

        String nextUrl = intent != null ? intent.getStringExtra(EXTRA_WS_URL) : null;
        String nextToken = intent != null ? intent.getStringExtra(EXTRA_TOKEN) : null;

        SharedPreferences prefs = prefs(this);
        if (isBlank(nextUrl)) {
            nextUrl = prefs.getString(PREF_WS_URL, null);
        }
        if (isBlank(nextToken)) {
            nextToken = prefs.getString(PREF_TOKEN, null);
        }

        boolean credentialsChanged = !equalsSafe(nextUrl, wsUrl) || !equalsSafe(nextToken, token);
        if (!isBlank(nextUrl)) {
            wsUrl = nextUrl;
        }
        if (!isBlank(nextToken)) {
            token = nextToken;
        }

        stopping = false;
        RUNNING.set(true);
        ensureForeground();
        registerNetworkCallback();

        mainHandler.removeCallbacks(watchdogRunnable);
        mainHandler.postDelayed(watchdogRunnable, WATCHDOG_INTERVAL_MS);

        if (credentialsChanged) {
            retryAttempt = 0;
            connect(true);
        } else {
            connect(false);
        }

        return START_STICKY;
    }

    @Nullable
    @Override
    public IBinder onBind(Intent intent) {
        return null;
    }

    @Override
    public void onTaskRemoved(Intent rootIntent) {
        if (!stopping && prefs(this).getBoolean(PREF_ENABLED, false) && !isBlank(wsUrl) && !isBlank(token)) {
            Intent restart = new Intent(this, AlertRealtimeService.class);
            restart.putExtra(EXTRA_WS_URL, wsUrl);
            restart.putExtra(EXTRA_TOKEN, token);
            try {
                ContextCompat.startForegroundService(this, restart);
            } catch (Exception ignored) {
                // nothing else we can do while being torn down
            }
        }
        super.onTaskRemoved(rootIntent);
    }

    @Override
    public void onDestroy() {
        shutdown();
        super.onDestroy();
    }

    private void ensureForeground() {
        NotificationManager manager = getSystemService(NotificationManager.class);
        OrderNotificationHelper.ensureChannels(manager);

        Notification online = buildOnlineNotification(statusText);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            startForeground(
                ONLINE_NOTIFICATION_ID,
                online,
                ServiceInfo.FOREGROUND_SERVICE_TYPE_DATA_SYNC
            );
        } else {
            startForeground(ONLINE_NOTIFICATION_ID, online);
        }
        foregroundStarted = true;
    }

    /**
     * @param force when false, an existing healthy or in-flight connection is kept as is
     */
    private void connect(boolean force) {
        if (stopping) {
            return;
        }

        if (isBlank(wsUrl) || isBlank(token)) {
            setStatus(TEXT_MISSING_CONFIG);
            return;
        }

        if (!force && (connecting || CONNECTED.get())) {
            return;
        }

        mainHandler.removeCallbacks(reconnectRunnable);
        connecting = true;
        CONNECTED.set(false);
        generation++;
        final int attemptGeneration = generation;

        WebSocket previous = webSocket;
        webSocket = null;
        if (previous != null) {
            previous.cancel();
        }

        if (retryAttempt == 0) {
            setStatus(TEXT_CONNECTING);
        }

        String separator = wsUrl.contains("?") ? "&" : "?";
        String encodedToken;
        try {
            encodedToken = java.net.URLEncoder.encode(token, "UTF-8");
        } catch (java.io.UnsupportedEncodingException e) {
            encodedToken = token;
        }
        String url = wsUrl + separator + "token=" + encodedToken;

        Request request = new Request.Builder().url(url).build();
        webSocket = client.newWebSocket(request, new WebSocketListener() {
            @Override
            public void onOpen(WebSocket socket, Response response) {
                if (attemptGeneration != generation) {
                    socket.cancel();
                    return;
                }
                connecting = false;
                CONNECTED.set(true);
                mainHandler.post(() -> {
                    retryAttempt = 0;
                    setStatus(TEXT_ONLINE);
                });
            }

            @Override
            public void onMessage(WebSocket socket, String text) {
                if (attemptGeneration != generation) {
                    return;
                }
                try {
                    JSONObject json = new JSONObject(text);
                    String type = json.optString("type", "");
                    if ("hello".equals(type) || "ping".equals(type)) {
                        return;
                    }
                    OrderNotificationHelper.showFromJson(getApplicationContext(), json);
                } catch (Exception ignored) {
                    // ignore malformed payloads
                }
            }

            @Override
            public void onClosing(WebSocket socket, int code, String reason) {
                socket.close(1000, null);
            }

            @Override
            public void onClosed(WebSocket socket, int code, String reason) {
                handleDisconnect(attemptGeneration, false);
            }

            @Override
            public void onFailure(WebSocket socket, Throwable t, @Nullable Response response) {
                boolean unauthorized = response != null && response.code() == 401;
                handleDisconnect(attemptGeneration, unauthorized);
            }
        });
    }

    private void handleDisconnect(int attemptGeneration, boolean unauthorized) {
        if (attemptGeneration != generation) {
            return;
        }
        connecting = false;
        CONNECTED.set(false);
        mainHandler.post(() -> scheduleReconnect(unauthorized));
    }

    private void scheduleReconnect(boolean unauthorized) {
        if (stopping) {
            return;
        }

        retryAttempt = Math.min(retryAttempt + 1, 6);
        if (unauthorized) {
            retryAttempt = 6;
            setStatus(TEXT_NEEDS_LOGIN);
        } else if (retryAttempt > QUIET_RETRY_ATTEMPTS) {
            setStatus(TEXT_RECONNECTING);
        }

        long delayMs = (long) Math.min(30_000, 1000 * Math.pow(2, retryAttempt));
        mainHandler.removeCallbacks(reconnectRunnable);
        mainHandler.postDelayed(reconnectRunnable, delayMs);
    }

    private void registerNetworkCallback() {
        if (networkCallback != null || Build.VERSION.SDK_INT < Build.VERSION_CODES.N) {
            return;
        }

        ConnectivityManager manager = getSystemService(ConnectivityManager.class);
        if (manager == null) {
            return;
        }

        networkCallback = new ConnectivityManager.NetworkCallback() {
            @Override
            public void onAvailable(Network network) {
                mainHandler.post(() -> {
                    if (stopping || CONNECTED.get()) {
                        return;
                    }
                    retryAttempt = 0;
                    connect(true);
                });
            }
        };

        try {
            manager.registerDefaultNetworkCallback(networkCallback);
        } catch (Exception ignored) {
            networkCallback = null;
        }
    }

    private void unregisterNetworkCallback() {
        if (networkCallback == null) {
            return;
        }

        ConnectivityManager manager = getSystemService(ConnectivityManager.class);
        if (manager != null) {
            try {
                manager.unregisterNetworkCallback(networkCallback);
            } catch (Exception ignored) {
                // already unregistered
            }
        }
        networkCallback = null;
    }

    private Notification buildOnlineNotification(String text) {
        Intent open = new Intent(this, MainActivity.class);
        open.addFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP);
        int flags = PendingIntent.FLAG_UPDATE_CURRENT;
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            flags |= PendingIntent.FLAG_IMMUTABLE;
        }
        PendingIntent content = PendingIntent.getActivity(this, 44, open, flags);

        Intent stopIntent = new Intent(this, AlertRealtimeService.class);
        stopIntent.setAction(ACTION_STOP);
        PendingIntent stopPending = PendingIntent.getService(this, 45, stopIntent, flags);

        int color = ContextCompat.getColor(this, R.color.notificationColor);
        return new NotificationCompat.Builder(this, ONLINE_CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_stat_callbell)
            .setContentTitle("Garcon")
            .setContentText(text)
            .setOngoing(true)
            .setOnlyAlertOnce(true)
            .setSilent(true)
            .setPriority(NotificationCompat.PRIORITY_LOW)
            .setCategory(NotificationCompat.CATEGORY_SERVICE)
            .setVisibility(NotificationCompat.VISIBILITY_SECRET)
            .setColor(color)
            .setContentIntent(content)
            .addAction(0, "توقف", stopPending)
            .build();
    }

    private void setStatus(String text) {
        if (text.equals(statusText)) {
            return;
        }

        statusText = text;
        if (!foregroundStarted) {
            return;
        }

        NotificationManager manager = getSystemService(NotificationManager.class);
        if (manager != null) {
            manager.notify(ONLINE_NOTIFICATION_ID, buildOnlineNotification(text));
        }
    }

    private void shutdown() {
        stopping = true;
        RUNNING.set(false);
        CONNECTED.set(false);
        connecting = false;
        generation++;
        mainHandler.removeCallbacksAndMessages(null);
        unregisterNetworkCallback();
        if (webSocket != null) {
            webSocket.cancel();
            webSocket = null;
        }
        foregroundStarted = false;
        stopForeground(true);
        stopSelf();
    }

    private static boolean isBlank(@Nullable String value) {
        return value == null || value.trim().isEmpty();
    }

    private static boolean equalsSafe(@Nullable String a, @Nullable String b) {
        return a == null ? b == null : a.equals(b);
    }
}
