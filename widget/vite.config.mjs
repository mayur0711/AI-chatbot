import { defineConfig } from 'vite';
import { resolve } from 'path';

export default defineConfig({
    publicDir: false,
    build: {
        outDir: resolve(import.meta.dirname, '../public/widget'),
        emptyOutDir: true,
        lib: {
            entry: resolve(import.meta.dirname, 'src/index.ts'),
            name: 'VisionTechChatWidget',
            formats: ['iife'],
            fileName: () => 'widget.js',
        },
        minify: true,
    },
});
