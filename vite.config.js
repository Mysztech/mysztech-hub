import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/online-order-tracking.js',
                'resources/css/filament/admin/theme.css',
                'resources/css/filament/customer/theme.css',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: { // [!code ++]
        host: '127.0.0.1', // [!code ++]
        port: 5173, // [!code ++]   
        hmr: { // [!code ++]
            host: '127.0.0.1', // [!code ++]
        }, // [!code ++]
    }, // [!code ++]
});
