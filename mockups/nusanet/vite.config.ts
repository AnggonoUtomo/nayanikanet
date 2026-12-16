import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig({
    root: fileURLToPath(new URL('.', import.meta.url)),
    base: './', publicDir: false,
    plugins: [react(), tailwindcss()],
    resolve: { alias: { 'ziggy-js': fileURLToPath(new URL('../../vendor/tightenco/ziggy', import.meta.url)) } },
    server: { host: '127.0.0.1', port: 5186, strictPort: true },
    build: {
        outDir: fileURLToPath(new URL('../../public/mockups/nusanet', import.meta.url)), emptyOutDir: false,
        rolldownOptions: { output: { codeSplitting: { groups: [{ debugName: 'nusanet-static-vendors', name(id) {
            const path=id.replaceAll('\\','/');
            if (/node_modules\/(react|react-dom|scheduler)\//.test(path)) return 'react';
            if (/node_modules\/(@radix-ui|@floating-ui|radix-ui)\//.test(path)) return 'overlays';
            if (/node_modules\/(@inertiajs|axios|ziggy-js)\//.test(path)) return 'inertia';
            return null;
        } }] } } },
    },
});
