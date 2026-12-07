import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
    appId: 'br.com.wego.app',
    appName: 'WeGo',
    webDir: 'public/build',
    server: {
        // For live hybrid development against Laravel + Inertia, set CAPACITOR_SERVER_URL
        // e.g. http://10.0.2.2:8000 (Android emulator) or https://app.wego.com.br
        url: process.env.CAPACITOR_SERVER_URL || undefined,
        cleartext: process.env.NODE_ENV !== 'production',
        androidScheme: 'https',
    },
    plugins: {
        SplashScreen: {
            launchShowDuration: 1500,
            backgroundColor: '#0F766E',
            showSpinner: false,
        },
        StatusBar: {
            style: 'LIGHT',
            backgroundColor: '#0F766E',
        },
    },
};

export default config;
