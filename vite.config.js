import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        VitePWA({
            registerType: 'autoUpdate',
            outDir: 'public/build',
            scope: '/',
            base: '/',
            manifest: {
                name: 'WeGo — Carona Solidária Recorrente',
                short_name: 'WeGo',
                description:
                    'Compartilhe trajetos recorrentes com transparência, segurança e rateio solidário.',
                theme_color: '#0F766E',
                background_color: '#F8FAFC',
                display: 'standalone',
                orientation: 'portrait',
                start_url: '/routines',
                lang: 'pt-BR',
                icons: [
                    {
                        src: '/icons/icon-192.png',
                        sizes: '192x192',
                        type: 'image/png',
                    },
                    {
                        src: '/icons/icon-512.png',
                        sizes: '512x512',
                        type: 'image/png',
                        purpose: 'any maskable',
                    },
                ],
            },
            workbox: {
                navigateFallback: null,
                globPatterns: ['**/*.{js,css,html,ico,png,svg,woff2}'],
            },
        }),
    ],
});
