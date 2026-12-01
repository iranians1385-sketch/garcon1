package ir.callbell.panel;

import android.app.Application;

public class CallBellApplication extends Application {

    @Override
    public void onCreate() {
        super.onCreate();
        // OneSignal/FCM disabled — realtime alerts use self-hosted WebSocket + FGS.
    }
}
