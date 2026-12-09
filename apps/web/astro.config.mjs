import { defineConfig } from 'astro/config';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
  // TODO: contenido real — dominio definitivo de Zement.
  site: process.env.ZEMENT_SITE ?? 'http://localhost:4321',
  output: 'static',
  trailingSlash: 'always',
  // Escucha en todas las interfaces (pnpm dev y preview): se abre desde otros dispositivos de la
  // misma red con la IP del ordenador (p. ej. http://192.168.0.34:4321), igual que la tienda con
  // pnpm tienda:lan. La tienda solo acepta el chat desde los orígenes de ZEMENT_WEB_ORIGINS.
  server: { host: true },
  i18n: {
    defaultLocale: 'es',
    locales: ['es', 'en'],
    routing: { prefixDefaultLocale: false },
  },
  vite: { plugins: [tailwindcss()] },
  integrations: [
    {
      name: 'zement-php-contact',
      hooks: {
        'astro:build:done': async ({ dir }) => {
          const { preparePhpContact } = await import('./scripts/php-contact.mjs');
          await preparePhpContact(dir);
        },
      },
    },
  ],
});
