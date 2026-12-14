import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import bladeIcons from './scripts/blade-icons.js';
// import react from '@vitejs/plugin-react';
// import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel([
            'resources/js/app.js',
        ]),
        bladeIcons(),
        // react(),
        // vue({
        //     template: {
        //         transformAssetUrls: {
        //             base: null,
        //             includeAbsolute: false,
        //         },
        //     },
        // }),
    ],
});
