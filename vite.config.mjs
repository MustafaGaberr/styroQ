import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import VueI18nPlugin from '@intlify/unplugin-vue-i18n/vite'
import laravel from 'laravel-vite-plugin';
import path from 'node:path'

export default defineConfig({
    plugins: [
        vue(),
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
        VueI18nPlugin({
            include: path.resolve(import.meta.dirname, './resources/js/src/i18n/locales/**'),
        })
    ],
    resolve: {
        alias: {
            '@': path.resolve(import.meta.dirname, './resources/js'),
        }
    },
    build: {
        target: ['es2020', 'edge88', 'firefox78', 'chrome87', 'safari14'],
        chunkSizeWarningLimit: 1600
    }
})

process.on('SIGINT', () => { process.exit(0); }); 