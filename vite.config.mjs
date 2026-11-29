import { defineConfig } from 'vite';
import { svelte } from '@sveltejs/vite-plugin-svelte';

// Builds the new Svelte frontend next to the old bundle (agendav.min.js).
// File names have no hash: Twig adds the AgenDAV version to asset URLs.
export default defineConfig({
  plugins: [svelte()],
  base: './',
  // public/ is the PHP web root, not a folder of static files to copy
  publicDir: false,
  build: {
    outDir: 'resources/public/assets/dist/app',
    emptyOutDir: true,
    rollupOptions: {
      input: 'resources/private/assets/js/main.js',
      output: {
        entryFileNames: 'main.js',
        chunkFileNames: '[name].js',
        assetFileNames: '[name][extname]',
      },
    },
  },
});
