import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/submit.js', 'resources/js/learn.js', 'resources/js/learn-gate.js', 'resources/js/typing.js', 'resources/js/tools.js', 'resources/js/office.js', 'resources/js/arcade/shell.js', 'resources/css/arcade.css', 'resources/css/tools/coloring.css', 'resources/css/tools/kids.css'],   // learn.js: বাংলা শিখি (D321); typing.js: বাংলা টাইপিং (D360)
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
