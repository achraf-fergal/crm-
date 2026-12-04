import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/public.css', 'resources/js/public.js'],
            refresh: true,
        }),
    ],
    server: {
        host: true, // listen on all network interfaces (including IPv6 ::1)
        port: 5173,
        strictPort: true,
    },
});
