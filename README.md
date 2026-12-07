# Zement — web de marca + tienda online

Web de marca en **Astro** (`apps/web`) y tienda **PrestaShop 9.2** con tema hijo propio (`apps/tienda/theme/zement`), compartiendo tokens de diseño (`packages/design-tokens`).

- Arquitectura y decisiones: [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md)
- Dirección visual: [docs/DIRECCION-VISUAL.md](docs/DIRECCION-VISUAL.md)

## Requisitos

- Node 24 y pnpm 11.28.3 (si no está instalado: `npx -y pnpm@11.28.3 <comando>`).
- Docker Desktop.

## Arranque en local

```sh
pnpm install
cp infra/docker/.env.example infra/docker/.env   # y poner contraseñas de prueba
pnpm tienda:up                                    # PrestaShop + MySQL (primera vez: ~2 min)
pnpm dev                                          # web Astro en http://localhost:4321
```

| Servicio           | URL local                                                                           |
| ------------------ | ----------------------------------------------------------------------------------- |
| Web de marca       | http://localhost:4321 (ES) · `/en/`, `/de/`, `/fr/`, `/it/`, `/pl/`, `/no/`, `/fi/` |
| Tienda             | http://localhost:8090 (ES) · http://localhost:8090/en/                              |
| Panel de la tienda | http://localhost:8090/admin-dev/ (usuario y contraseña en `infra/docker/.env`)      |
| MySQL              | `127.0.0.1:3307`                                                                    |

## Comandos

| Comando                                          | Qué hace                                                                                                                                            |
| ------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| `pnpm dev`                                       | Web en modo desarrollo                                                                                                                              |
| `pnpm verify`                                    | **Todo lo obligatorio**: formato, lint, tipos, build y pruebas                                                                                      |
| `pnpm test`                                      | Pruebas de la web compilada: enlaces internos y metadatos de cada página                                                                            |
| `pnpm format` / `pnpm format:check`              | Formatear / comprobar formato (Prettier)                                                                                                            |
| `pnpm lint` / `pnpm lint:fix`                    | ESLint + Stylelint / con autocorrección                                                                                                             |
| `pnpm check`                                     | `astro check` + `tsc`                                                                                                                               |
| `pnpm build`                                     | Copia tokens al tema y genera la web estática (`apps/web/dist`)                                                                                     |
| `pnpm tokens:sync`                               | Copia tokens y tipografías al tema de la tienda                                                                                                     |
| `pnpm tienda:up` / `tienda:down` / `tienda:logs` | Contenedores de la tienda                                                                                                                           |
| `pnpm tienda:lan`                                | Como `tienda:up`, pero abre la tienda a la red local (otros dispositivos en `http://<IP del equipo>:8090`; el dominio de la tienda debe ser esa IP) |
| `pnpm tienda:css`                                | Regenera el CSS combinado de la tienda tras cambiar estilos                                                                                         |
| `pnpm tienda:theme`                              | Reactiva el tema y limpia caché tras cambiar `theme.yml`                                                                                            |
| `pnpm tienda:catalog "<carpeta de fichas PDF>"`  | Instala los 8 idiomas e importa el catálogo (ver `apps/tienda/catalog/README.md`)                                                                   |
| `pnpm tienda:home`                               | Instala la portada (módulo `zementhome`) y quita los bloques de demostración                                                                        |
| `pnpm tienda:footer`                             | Pone el pie con los datos de Zement: familias, enlaces a la web y textos legales                                                                    |
| `pnpm tienda:settings`                           | Quita restos de demostración: moneda, tiendas, páginas, avisos y traducciones                                                                       |
| `pnpm tienda:commerce`                           | Herramientas de venta: calculadora, sistema, relacionados, asesor, confianza, grupos profesionales y enlaces estables                               |
| `pnpm tienda:pro`                                | Alta profesional: solicitudes de Distribuidor y Aplicador, aprobación en el panel y descuento de cada grupo                                         |

## Publicar la web

- Compilar con el dominio y el permiso de indexación:
  `ZEMENT_SITE=https://<dominio> ZEMENT_INDEXABLE=true pnpm build`.
  - Sin `ZEMENT_INDEXABLE=true`, todas las páginas llevan `noindex` y `robots.txt` lo prohíbe todo (local y pruebas).
  - `ZEMENT_SITE` fija las URL absolutas: canónicas, `hreflang`, sitemap e imagen para redes (`/og.png`).
- Se genera `sitemap.xml` (las dos versiones de cada página enlazadas), `robots.txt` y `404.html`.
- Subir el contenido de `apps/web/dist/` a la carpeta pública de IONOS. El `.htaccess` incluido sirve `404.html` para las direcciones que no existen.
- La integración continua (`.github/workflows/verify.yml`) ejecuta `pnpm verify` en cada cambio cuando el repositorio esté en GitHub.

## Formulario de contacto

- La web es estática; el envío lo hace `/api/contact.php` (PHP en IONOS), que el build copia a `apps/web/dist/api/`.
- Validación en servidor, campo trampa, Cloudflare Turnstile en modo invisible (sin casilla), límite de tamaño y de 10 intentos por IP cada 10 minutos, envío por SMTP desde el buzón del dominio en IONOS (`info@zement.es`, el mismo que usa la tienda).
- Configuración privada: copiar `infra/hosting/zement-contact.example.php` como `zement-contact.php` **fuera** de la carpeta pública. Sin ella, el endpoint responde «no disponible» y la web muestra los canales directos.
- Datos de contacto visibles (correo, teléfono, WhatsApp, horario, plazos): `apps/web/src/data/company.ts`.
- En `pnpm dev` no hay PHP: el formulario muestra el aviso de «no disponible». Para probar el endpoint se puede usar el PHP del contenedor de la tienda, con `CONTACT_SMTP_HOST` = `mailpit`, puerto `1025` y `CONTACT_SMTP_SECURITY` = `none`: el mensaje llega al buzón de pruebas.

## Buzón de pruebas (local)

- `pnpm tienda:up` arranca también Mailpit, un buzón que recibe los correos sin enviarlos a nadie: http://localhost:8025.
- `pnpm tienda:mail` hace que la tienda local envíe a ese buzón (pedidos, altas, fichas técnicas, presupuestos). Solo funciona con el modo desarrollo de PrestaShop; en producción el correo se configura en el panel con el SMTP de IONOS (`apps/tienda/config/README.md`).

## Foto del soporte en la calculadora

- En «Calcula tu proyecto» el cliente puede subir una foto del soporte: Claude (API de Anthropic) propone el tipo de soporte y avisa si ve humedad o fisuras; el cliente lo confirma. La foto no se guarda.
- Necesita el SDK de Claude en el módulo (no se sube a Git): `docker run --rm -v "$PWD/apps/tienda/modules/zementcommerce":/app -w /app composer:2 install --no-dev`. Al publicar la tienda, subir también `vendor/` del módulo.
- La clave de la API se pone en el panel: Módulos › Zement · Venta › Configurar. Sin clave (o sin `vendor/`), la calculadora no ofrece la foto.
- Límites: 8 fotos por visitante y hora y 300 al día en total (`ZementSupportPhoto.php`).
- Pruebas sin clave: con el modo desarrollo de PrestaShop, el mismo formulario permite elegir una respuesta simulada.

## Asistente (núcleo del bot de WhatsApp)

- `ZementAssistant` (módulo zementcommerce) contesta dudas de clientes con Claude, solo con lo que dicen las fichas técnicas, la web y el manual: `data/assistant.md`, que genera `pnpm tienda:assistant` (rehacerlo cuando cambien las fichas, `catalog.json`, `planner.json` o `systems.json`).
- Las cantidades no las calcula el modelo: usa los consumos de la calculadora de cada producto (`data/commerce.json` → `calculator`) y los formatos a la venta, con un 10 % de margen.
- No da precios ni gestiona pedidos: pasa la conversación al equipo y devuelve un resumen (`handoff`) para que el canal avise.
- Usa la misma clave de API y el mismo `vendor/` que la foto del soporte. Límites: 30 mensajes por cliente y hora y 1.500 al día en total.
- Chat de prueba (solo con el modo desarrollo de PrestaShop): http://localhost:8090/module/zementcommerce/assistant. Sin clave, activar «Asistente simulado» en Módulos › Zement · Venta › Configurar.
- Pendiente: el canal de WhatsApp (Cloud API de Meta, con webhook) y añadir Meta y Anthropic a la política de privacidad.

## Editor

VS Code propone las extensiones de `.vscode/extensions.json` y formatea y corrige al guardar.
