package ir.callbell.panel;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;

/**
 * Revives the alert socket after a reboot or an app update so staff do not have
 * to open the app before orders can reach the lock screen.
 */
public class AlertBootReceiver extends BroadcastReceiver {

    @Override
    public void onReceive(Context context, Intent intent) {
        if (intent == null || intent.getAction() == null) {
            return;
        }

        switch (intent.getAction()) {
            case Intent.ACTION_BOOT_COMPLETED:
            case "android.intent.action.QUICKBOOT_POWERON":
            case Intent.ACTION_MY_PACKAGE_REPLACED:
                AlertRealtimeService.restoreIfEnabled(context);
                break;
            default:
                break;
        }
    }
}
