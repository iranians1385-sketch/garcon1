package ir.callbell.panel;

import android.content.Intent;
import android.net.Uri;
import android.os.Build;
import android.os.PowerManager;
import android.provider.Settings;
import com.getcapacitor.JSObject;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;

@CapacitorPlugin(name = "AlertRealtime")
public class AlertRealtimePlugin extends Plugin {

    @PluginMethod
    public void start(PluginCall call) {
        String url = call.getString("url");
        String token = call.getString("token");

        if (url == null || url.isEmpty() || token == null || token.isEmpty()) {
            call.reject("url and token are required");
            return;
        }

        AlertRealtimeService.start(getContext(), url, token);
        call.resolve(statusPayload());
    }

    @PluginMethod
    public void stop(PluginCall call) {
        AlertRealtimeService.stop(getContext());
        JSObject result = new JSObject();
        result.put("running", false);
        result.put("connected", false);
        call.resolve(result);
    }

    @PluginMethod
    public void status(PluginCall call) {
        call.resolve(statusPayload());
    }

    /**
     * Doze throttles the alert socket unless the app is exempt from battery
     * optimizations, which is the main cause of missed lock-screen alerts.
     */
    @PluginMethod
    public void ensureBackgroundAllowed(PluginCall call) {
        JSObject result = new JSObject();

        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M) {
            result.put("exempt", true);
            result.put("prompted", false);
            call.resolve(result);
            return;
        }

        PowerManager power = (PowerManager) getContext().getSystemService(android.content.Context.POWER_SERVICE);
        boolean exempt = power != null && power.isIgnoringBatteryOptimizations(getContext().getPackageName());
        result.put("exempt", exempt);

        if (exempt) {
            result.put("prompted", false);
            call.resolve(result);
            return;
        }

        boolean prompted = false;
        try {
            Intent intent = new Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS);
            intent.setData(Uri.parse("package:" + getContext().getPackageName()));
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
            getContext().startActivity(intent);
            prompted = true;
        } catch (Exception ignored) {
            try {
                Intent fallback = new Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS);
                fallback.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
                getContext().startActivity(fallback);
                prompted = true;
            } catch (Exception alsoIgnored) {
                // no settings screen available on this ROM
            }
        }

        result.put("prompted", prompted);
        call.resolve(result);
    }

    private JSObject statusPayload() {
        JSObject result = new JSObject();
        result.put("running", AlertRealtimeService.isRunning());
        result.put("connected", AlertRealtimeService.isConnected());
        return result;
    }
}
