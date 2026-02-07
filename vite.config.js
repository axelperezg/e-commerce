import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import fs from 'fs';
import { homedir } from 'os';

const host = 'hwa-ecommerce.test';

// Detectar si estamos en un entorno Valet (desarrollo local)
const valetCertPath = `${homedir()}/.valet/Certificates/${host}.key`;
const isValetEnvironment = fs.existsSync(valetCertPath);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: isValetEnvironment ? host : undefined,
        // Solo usar HTTPS si estamos en Valet (certificados disponibles)
        ...(isValetEnvironment && {
            https: {
                key: fs.readFileSync(`${homedir()}/.valet/Certificates/${host}.key`),
                cert: fs.readFileSync(`${homedir()}/.valet/Certificates/${host}.crt`),
            },
            hmr: {
                host,
            },
        }),
        // watch: {
        //     ignored: ['**/storage/framework/views/**'],
        // },
    },
});
