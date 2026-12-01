import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

const rawBuildId = process.env.APP_BUILD_ID || 'local';
const buildId = rawBuildId.replace(/[^A-Za-z0-9_-]/g, '-');

export default defineConfig({
    server: {
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        hmr: {
            host: '127.0.0.1',
            port: 5173,
        },
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/claim-print.js'],
            refresh: true,
        }),
    ],
    build: {
        rollupOptions: {
            output: {
                entryFileNames: `assets/[name]-${buildId}-[hash].js`,
                chunkFileNames: `assets/[name]-${buildId}-[hash].js`,
                assetFileNames: `assets/[name]-${buildId}-[hash][extname]`,
            },
        },
    },
});
