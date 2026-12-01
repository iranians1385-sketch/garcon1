import type { CapacitorConfig } from '@capacitor/cli';
import { readFileSync } from 'fs';
import { resolve } from 'path';

function loadEnv(key: string): string | undefined {
  if (process.env[key]) {
    return process.env[key];
  }

  try {
    const envPath = resolve(process.cwd(), '.env');
    const content = readFileSync(envPath, 'utf8');

    for (const line of content.split('\n')) {
      const trimmed = line.trim();
      if (!trimmed || trimmed.startsWith('#')) {
        continue;
      }

      const separator = trimmed.indexOf('=');
      if (separator === -1) {
        continue;
      }

      const envKey = trimmed.slice(0, separator).trim();
      const envValue = trimmed.slice(separator + 1).trim();

      if (envKey === key) {
        return envValue;
      }
    }
  } catch {
    // .env is optional
  }

  return undefined;
}

const appUrl = loadEnv('CAPACITOR_APP_URL') ?? 'http://192.168.100.19/babe/dashboard';
const usesHttp = appUrl.startsWith('http://');

const config: CapacitorConfig = {
  appId: 'ir.callbell.panel',
  appName: 'Garcon',
  webDir: 'dist',
  server: {
    url: appUrl,
    cleartext: usesHttp,
    androidScheme: usesHttp ? 'http' : 'https',
  },
  android: {
    allowMixedContent: false,
    backgroundColor: '#0F0F17',
  },
  plugins: {
    SplashScreen: {
      launchAutoHide: false,
      launchShowDuration: 0,
      launchFadeOutDuration: 0,
      backgroundColor: '#0F0F17',
      androidSplashResourceName: 'splash_screen',
      androidScaleType: 'CENTER',
      showSpinner: false,
      splashFullScreen: true,
      splashImmersive: true,
    },
    PushNotifications: {
      presentationOptions: ['badge', 'sound', 'alert'],
    },
  },
};

export default config;
