package ir.callbell.panel;

import android.content.Intent;
import android.net.Uri;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import com.getcapacitor.Bridge;
import com.getcapacitor.BridgeActivity;

/**
 * Hosts the Capacitor bridge and high-priority alert channels.
 */
public class MainActivity extends BridgeActivity {

    public static final String HIGH_PRIORITY_CHANNEL_ID = OrderNotificationHelper.CHANNEL_ORDERS;
    private static final int URL_LOAD_DELAY_MS = 1200;
    private String pendingNotificationUrl;

    @Override
    public void onCreate(Bundle savedInstanceState) {
        registerPlugin(AlertRealtimePlugin.class);
        super.onCreate(savedInstanceState);

        android.app.NotificationManager manager = getSystemService(android.app.NotificationManager.class);
        OrderNotificationHelper.ensureChannels(manager);
        captureNotificationUrl(getIntent());
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        captureNotificationUrl(intent);
        openPendingNotificationUrl();
    }

    @Override
    public void onResume() {
        super.onResume();
        openPendingNotificationUrl();
    }

    private void captureNotificationUrl(Intent intent) {
        if (intent == null) {
            return;
        }

        String url = intent.getStringExtra(OrderNotificationHelper.getUrlExtraKey());
        if (url == null || url.isEmpty()) {
            return;
        }

        pendingNotificationUrl = url;
        intent.removeExtra(OrderNotificationHelper.getUrlExtraKey());
    }

    private void openPendingNotificationUrl() {
        if (pendingNotificationUrl == null || pendingNotificationUrl.isEmpty()) {
            return;
        }

        final String url = pendingNotificationUrl;
        pendingNotificationUrl = null;

        new Handler(Looper.getMainLooper()).postDelayed(() -> {
            Bridge bridge = getBridge();
            if (bridge != null && bridge.getWebView() != null) {
                bridge.getWebView().loadUrl(url);
                return;
            }

            Intent viewIntent = new Intent(Intent.ACTION_VIEW, Uri.parse(url));
            viewIntent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
            startActivity(viewIntent);
        }, URL_LOAD_DELAY_MS);
    }
}
