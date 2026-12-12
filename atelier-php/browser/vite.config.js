import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
    base: './',
    build: {
        target: 'es2022',
        outDir: fileURLToPath(new URL('../assets/runtime/', import.meta.url)),
        emptyOutDir: true,
        license: { fileName: 'LICENCES.md' },
        rolldownOptions: {
            input: fileURLToPath(new URL('./php-worker.js', import.meta.url)),
            output: {
                entryFileNames: 'php-worker.js',
            },
        },
    },
});
