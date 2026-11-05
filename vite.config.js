import { fileURLToPath, URL } from 'node:url'
import { resolve, dirname } from 'node:path'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import VueI18nPlugin from '@intlify/unplugin-vue-i18n/vite'
import laravel from 'laravel-vite-plugin';
import path from 'path'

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
            // runtimeOnly: false,
            include: resolve(dirname(fileURLToPath(import.meta.url)), './resources/js/src/i18n/locales/**'), 
            // include: path.resolve(__dirname, './resources/js/src/i18n/locales'),
        })
    ],
    resolve: {
        alias: {
            // '@': fileURLToPath(new URL('./src', import.meta.url)),
            '@': path.resolve(__dirname, './resources/js'),
        }
    },
    build: {
        chunkSizeWarningLimit: 1600
    }
})

process.on('SIGINT', () => { process.exit(0); }); 