package ir.callbell.panel;

import android.app.ActivityManager;
import android.content.Context;
import androidx.annotation.NonNull;
import com.capacitorjs.plugins.pushnotifications.MessagingService;
import com.capacitorjs.plugins.pushnotifications.PushNotificationsPlugin;
import com.google.firebase.messaging.RemoteMessage;
import java.util.List;

/**
 * Shows rich order notifications when the app is not in the foreground,
 * then forwards the event to Capacitor JS for in-app banners.
 */
public class CallBellMessagingService extends MessagingService {

    @Override
    public void onMessageReceived(@NonNull RemoteMessage remoteMessage) {
        if (!isAppInForeground()) {
            OrderNotificationHelper.show(getApplicationContext(), remoteMessage);
        }

        PushNotificationsPlugin.sendRemoteMessage(remoteMessage);
    }

    @Override
    public void onNewToken(@NonNull String token) {
        super.onNewToken(token);
    }

    private boolean isAppInForeground() {
        ActivityManager activityManager = (ActivityManager) getSystemService(Context.ACTIVITY_SERVICE);
        if (activityManager == null) {
            return false;
        }

        List<ActivityManager.RunningAppProcessInfo> processes = activityManager.getRunningAppProcesses();
        if (processes == null) {
            return false;
        }

        final String packageName = getPackageName();
        for (ActivityManager.RunningAppProcessInfo process : processes) {
            if (process.importance != ActivityManager.RunningAppProcessInfo.IMPORTANCE_FOREGROUND
                || process.pkgList == null) {
                continue;
            }

            for (String pkg : process.pkgList) {
                if (packageName.equals(pkg)) {
                    return true;
                }
            }
        }

        return false;
    }
}
