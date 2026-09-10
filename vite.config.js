import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/sass/app.scss',
                'resources/js/app.js',
                // Entry point separado: Chart.js só carrega nas telas de
                // Dashboard e Relatórios, não no bundle global (RF43).
                'resources/js/dashboard.js',
            ],
            refresh: true,
        }),
    ],
});
