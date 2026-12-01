package ir.callbell.panel;

import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.media.AudioAttributes;
import android.media.RingtoneManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import com.getcapacitor.BridgeActivity;

/**
 * Copy into android/app/src/main/java/com/mydomain/employee/MainActivity.java
 * after `npx cap add android`.
 *
 * Creates a HIGH importance channel used by FCM (channel_id: employee_high_priority).
 */
public class MainActivity extends BridgeActivity {

    public static final String HIGH_PRIORITY_CHANNEL_ID = "employee_high_priority";

    @Override
    public void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        createHighPriorityChannel();
    }

    private void createHighPriorityChannel() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) {
            return;
        }

        NotificationChannel channel = new NotificationChannel(
            HIGH_PRIORITY_CHANNEL_ID,
            "Employee alerts",
            NotificationManager.IMPORTANCE_HIGH
        );
        channel.setDescription("High priority employee notifications");
        channel.enableVibration(true);
        channel.setShowBadge(true);

        Uri sound = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION);
        AudioAttributes attrs = new AudioAttributes.Builder()
            .setUsage(AudioAttributes.USAGE_NOTIFICATION)
            .build();
        channel.setSound(sound, attrs);

        NotificationManager manager = getSystemService(NotificationManager.class);
        if (manager != null) {
            manager.createNotificationChannel(channel);
        }
    }
}
