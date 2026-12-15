import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/sass/app.scss',
                'resources/js/app.js',
                'resources/js/medical/medical-dashboard.js',
                'resources/js/medical/specialist-portal.js',
            ],
            refresh: true,
        }),
    ],
});
