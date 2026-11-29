import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.ts', 'resources/scss/app.scss'],
            refresh: true,
        }),
        vue(),
    ],
    resolve: {
        alias: {
            '@': `${import.meta.dirname}/resources/js`,
        },
    },
    server: {
        host: 'localhost',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
})
