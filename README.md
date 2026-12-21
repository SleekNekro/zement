# Zement — web de marca + tienda online

Web de marca en **Astro** (`apps/web`) y tienda **PrestaShop 9.2** con tema hijo propio (`apps/tienda/theme/zement`), compartiendo tokens de diseño (`packages/design-tokens`).

- Normas para trabajar en el repositorio (personas y agentes): [AGENTS.md](AGENTS.md)
- Arquitectura y decisiones: [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md)
- Dirección visual: [docs/DIRECCION-VISUAL.md](docs/DIRECCION-VISUAL.md)
- Configuración de la tienda (local e IONOS): [apps/tienda/config/README.md](apps/tienda/config/README.md)
- Catálogo, tarifa y fichas técnicas: [apps/tienda/catalog/README.md](apps/tienda/catalog/README.md)
- Guía del panel para el equipo de Zement: [docs/GUIA-PANEL-TIENDA.md](docs/GUIA-PANEL-TIENDA.md)
- Textos legales y pendientes para la asesoría: [docs/LEGAL.md](docs/LEGAL.md)
- Auditorías de la tienda: [docs/AUDITORIA-TIENDA.md](docs/AUDITORIA-TIENDA.md) y [docs/AUDITORIA-COMERCIAL.md](docs/AUDITORIA-COMERCIAL.md)

## Qué hay en el repositorio

| Carpeta                    | Contenido                                                                                                                               |
| -------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| `apps/web`                 | Web de marca (Astro, estática, 8 idiomas) con su formulario de contacto en PHP                                                          |
| `apps/tienda/theme/zement` | Tema hijo de Hummingbird                                                                                                                |
| `apps/tienda/modules`      | `zementcommerce` (venta, calculadora, asistente), `zementhome` (portada), `zementshipping` (portes), `zementvat` (IVA intracomunitario) |
| `apps/tienda/catalog`      | Catálogo extraído de las fichas técnicas PDF y scripts de importación                                                                   |
| `apps/tienda/config`       | Configuración documentada y los scripts que la aplican (`pnpm tienda:*`)                                                                |
| `packages/design-tokens`   | Fuente única de colores, tipografías y medidas de la web y la tienda                                                                    |
| `packages/consent`         | Aviso de cookies compartido por la web y la tienda                                                                                      |
| `infra/docker`             | Entorno local: PrestaShop, MySQL y Mailpit                                                                                              |
| `infra/hosting`            | Configuración privada de ejemplo para IONOS                                                                                             |
| `docs`                     | Arquitectura, dirección visual, auditorías, textos legales y guía del panel                                                             |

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

### Verlo desde otros dispositivos (red local)

Para abrir la web y la tienda desde el móvil u otro equipo de la misma wifi, con la IP del equipo (`ipconfig getifaddr en0` en macOS; en el ejemplo, `192.168.0.20`):

1. **Web:** `pnpm dev` ya escucha en toda la red (`server: { host: true }`) en `http://192.168.0.20:4321`. Para que sus enlaces a la tienda usen la IP, pon `PUBLIC_TIENDA_URL=http://192.168.0.20:8090` en `apps/web/.env`. La web se recarga sola.
2. **Tienda:** arráncala con `pnpm tienda:lan` (publica el puerto 8090 en todas las interfaces).
3. **Dominio de la tienda:** cámbialo a la IP. PrestaShop redirige a su dominio, así que `localhost:8090` pasará a llevar a la IP.

   ```sh
   docker exec zement-mysql-1 sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" zement_tienda -e "
     UPDATE zm_configuration SET value=\"192.168.0.20:8090\" WHERE name IN (\"PS_SHOP_DOMAIN\",\"PS_SHOP_DOMAIN_SSL\");
     UPDATE zm_shop_url SET domain=\"192.168.0.20:8090\", domain_ssl=\"192.168.0.20:8090\";"'
   ```

4. **Reglas de las fotos:** regenera el `.htaccess` de la tienda. Sus reglas de imágenes de producto solo valen para el dominio con el que se generaron; si no se regenera, las fotos dan 404.

   ```sh
   docker exec -u www-data zement-prestashop-1 php -r 'require "config/config.inc.php"; Tools::generateHtaccess();'
   ```

5. **Enlaces de la tienda a la web** («Volver a la web», pie, portada, asistente): pon la dirección de la web en `infra/docker/.env` (queda fija para el contenedor), arranca otra vez con `pnpm tienda:lan` y repite la configuración:

   ```sh
   ZEMENT_WEB_URL=http://192.168.0.20:4321
   ```

   ```sh
   pnpm tienda:settings && pnpm tienda:footer && pnpm tienda:commerce && pnpm tienda:home
   ```

Si el router da otra IP al equipo, repite los pasos 1, 3, 4 y 5 con la nueva. Para volver a `localhost`, haz lo mismo con `localhost:8090` y `ZEMENT_WEB_URL=http://localhost:4321`, y arranca la tienda con `pnpm tienda:up`.

Para refrescar plantillas, borra solo la caché de Smarty (`var/cache/*/smarty`) y el CSS y JS combinados del tema (`themes/zement/assets/cache`). Si se vacía todo `var/cache`, PrestaShop pierde `appParameters.php` y da un error fatal; se arregla con `docker exec -u www-data zement-prestashop-1 php bin/console cache:warmup --env=prod` (y `--env=dev`).

## Comandos

| Comando                                                                       | Qué hace                                                                                                                                         |
| ----------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| `pnpm dev`                                                                    | Web en modo desarrollo                                                                                                                           |
| `pnpm verify`                                                                 | **Todo lo obligatorio**: formato, lint, tipos, build y pruebas                                                                                   |
| `pnpm test`                                                                   | Pruebas de la web compilada (enlaces internos y metadatos) y del cálculo de la calculadora (`pnpm test:tienda`)                                  |
| `pnpm format` / `pnpm format:check`                                           | Formatear / comprobar formato (Prettier)                                                                                                         |
| `pnpm lint` / `pnpm lint:fix`                                                 | ESLint + Stylelint / con autocorrección                                                                                                          |
| `pnpm check`                                                                  | `astro check` + `tsc`                                                                                                                            |
| `pnpm build`                                                                  | Copia tokens al tema y genera la web estática (`apps/web/dist`)                                                                                  |
| `pnpm tokens:sync`                                                            | Copia tokens y tipografías al tema de la tienda                                                                                                  |
| `pnpm tienda:up` / `tienda:down` / `tienda:logs`                              | Contenedores de la tienda                                                                                                                        |
| `pnpm tienda:lan`                                                             | Como `tienda:up`, pero abre la tienda a la red local (otros dispositivos en `http://<IP del equipo>:8090`; ver «Verlo desde otros dispositivos») |
| `pnpm tienda:css`                                                             | Regenera el CSS combinado de la tienda tras cambiar estilos                                                                                      |
| `pnpm tienda:theme`                                                           | Reactiva el tema y limpia caché tras cambiar `theme.yml`                                                                                         |
| `pnpm tienda:catalog "<carpeta de fichas PDF>" --safety "<carpeta de hojas>"` | Instala los 8 idiomas e importa el catálogo con fichas técnicas y hojas de seguridad (ver `apps/tienda/catalog/README.md`)                       |
| `pnpm tienda:home`                                                            | Instala la portada (módulo `zementhome`) y quita los bloques de demostración                                                                     |
| `pnpm tienda:footer`                                                          | Pone el pie con los datos de Zement: familias, enlaces a la web y textos legales                                                                 |
| `pnpm tienda:settings`                                                        | Quita restos de demostración: moneda, tiendas, páginas, avisos y traducciones                                                                    |
| `pnpm tienda:commerce`                                                        | Herramientas de venta: calculadora, sistema, relacionados, asesor, confianza y enlaces estables                                                  |
| `pnpm tienda:remove-pro`                                                      | Paso al área de cliente: quita el área de profesionales y sus descuentos de una tienda que ya los tenía (`--purge` borra las solicitudes)        |
| `pnpm tienda:payments`                                                        | Formas de pago: transferencia (datos en `apps/tienda/config/company.php`) e informe del módulo del TPV virtual del banco                         |
| `pnpm tienda:assistant`                                                       | Regenera el manual del asistente (`data/assistant.md`) con las respuestas del equipo técnico y los datos de la tienda                            |
| `pnpm tienda:mail`                                                            | La tienda local envía el correo a Mailpit (solo con el modo desarrollo de PrestaShop)                                                            |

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

## Calculadora de proyecto

«Calcula tu proyecto» (`/calculadora`, controlador `planner` del módulo `zementcommerce`) arma la lista de la compra de una obra por zonas. Las reglas (capas, consumos, mezclas, esperas) siguen el manual técnico, edición del 10/12/2026: cada regla de `apps/tienda/catalog/planner.json` lleva en `source` el capítulo o la ficha de donde sale, y las pruebas incluyen los casos de ejemplo del capítulo 15 del manual (60 m² de suelo, piscina de 40 m², fachada de 120 m², barniz de piscina).

- **Zonas:** el cliente elige el tipo con iconos (suelo y pared interior, suelo y pared de baño, exterior, fachada, escalera, encimera o lavabo, garaje o piscina), los m² y el soporte. Cada zona propone su sistema (imprimación, malla, capas, acabado, sellado) con las reglas de `data/commerce.json` → `planner`. Una papelera en la cabecera quita la zona (si es la única, la vacía) y rehace la lista. Con varias zonas, la flecha de la cabecera pliega cada una a una línea (soporte y acabado) para dejar sitio; al añadir una zona, las anteriores se pliegan solas.
- **Por pasos:** cada zona se rellena en tres pasos, uno por pantalla: dónde y m², soporte y acabado (en piscina: dónde y m², y sistema de piscina). Las observaciones van en el último paso. Se puede volver atrás o saltar a cualquier paso sin perder datos; el sistema y la lista se rehacen al momento. En móvil, los pasos que no son el actual se quedan en su número.
- **Unir zonas:** si una zona tiene el mismo tipo y el mismo sistema que otra anterior (mismos productos, manos, consumos y avisos), aparece «Mismo sistema que la zona N» con el botón «Unir con la zona N», que suma los m² y las observaciones en la primera.
- **Soporte y foto:** el soporte se elige entre cinco opciones cortas (azulejo o piedra, mortero u hormigón, se desmorona o tiene fisuras, pladur o tablero, humedad o no lo sé). Antes, una tarjeta invita a hacer o subir una foto: el cliente sube una foto y Claude propone el tipo de soporte y de zona, y avisa si ve humedad o fisuras; el cliente lo confirma. La foto no se guarda.
- **Observaciones por zona:** texto libre (hasta 500 caracteres). «Revisar con Asistente» lo manda a Claude (`ZementZoneReview`), que solo puede cambiar campos permitidos por las reglas de esa zona (soporte, acabado, brillo, decoración, protección de fachada, sistema de piscina), avisa de cada cambio y convierte en aviso lo que no puede aplicar. Rechaza las preguntas que no tratan de la obra: no sirve de chat general.
- **«¿Por qué este sistema?»:** razones personalizadas según la zona, el soporte y el acabado elegidos (por ejemplo, por qué con Mittel no hay capa de Basis 0,4 y con Fein sí, o para qué es la mano de barniz de piscina).
- **Cantidades:** Q = consumo × m² × capas × (1 + margen), con el 10 % de margen por defecto. La malla lleva un 10 % más por el solape entre paños y no lleva margen. Si el consumo es un rango (barniz según cómo se aplique), se compra para el consumo medio y el rango se muestra como referencia. El cálculo está en `views/js/planner-calc.js` y sus pruebas en `apps/tienda/tests/` (`pnpm test:tienda`).
- **Acabado por aspecto:** el cliente elige Fina, Media o Rústica (solo las que admite la zona) y la calculadora pone el producto recomendado para esa zona y ese aspecto. Los demás productos del mismo aspecto (lista al uso, con endurecedor, en polvo, autonivelante) quedan en «Otras opciones de producto». La forma de aplicar el barniz la fija la zona (suelo, quitaguas; pared, pistola; encimera, rodillo) y no se pregunta.
- **Describe tu acabado:** en el paso «Acabado», el cliente puede contar con sus palabras cómo lo quiere (liso, con grano, rústico, muy resistente, mate…) y pulsar «Elegir por mí». Claude (`ZementZoneReview`, modo `finish`, por el mismo controlador `zonereview`) elige el aspecto y el producto entre los que admite la zona y, si lo pide, el brillo o el efecto metálico; explica por qué y se puede deshacer. Las tarjetas siguen debajo para cambiarlo, y sin clave de API solo se ven las tarjetas. Cuenta para el mismo límite de peticiones que las observaciones.
- **Soporte con fisuras:** con «Se desmorona o tiene fisuras» la reparación se calcula sola, sin preguntas: Zement Prime, malla de 160 g y Basis Grob PRO (Basis Grob 0,6 + Zement Latex PRO, kit de 20 + 8 kg) en dos capas de 1,68 kg/m², en lugar de la capa de Basis Grob de la zona (o antes de su base, si no la lleva). No lleva tapaporos de Latex Flex antes de un acabado A+B (`planner.json` → `prep` → `crack`).
- **Acabado rústico:** Basis Grob 0,6 Aqua Mix visto en dos capas, con amasado compacto (ficha: «acabado visto», rústico y muy resistente), en suelo y pared interior, pared de baño, exterior y fachada. No lleva otra base; sobre fisuras, la reparación sigue debajo (`prep` → `rustic`).
- **Base fina:** la capa de Basis 0,4 que sigue a la Basis Grob solo se añade antes de un acabado Fein (cubre el árido grueso); con Mittel, el acabado va directo sobre la base gruesa (`planner.json` → `prep` → `fineBase`). En pared lisa la base es Basis 0,4 y no cambia.
- **Piscina:** con microcemento, Basis Grob ×2 y Mittel ×2 de polvo; con mortero, una primera capa de 4-5 mm (la elige el cliente) y una segunda de unos 4 mm a 1,5 kg por mm y m². Las dos llevan una mano ligera de Protect Aqua 2K (3 A + 1 B + 4 de agua, hasta 50 g de A por m²; en mortero, opcional, marcada por defecto) con el brillo a elegir. Como su mezcla no es la del suelo, va en su propia línea de la lista («para la piscina»), con su agua y sus componentes A y B. El aviso de piscina recuerda curar 28 días (21 como mínimo) antes de llenar.
- **Acabado Pro:** Direkt Pro 2K (autonivelante, kit 14+1) solo en suelo interior: 0,5-1 kg/m² por mano directo sobre la base gruesa, siempre en una mano (el manual admite 1 o 2; decisión del 21/12/2026). Se usa el consumo del manual, no el de la ficha (1,5 kg/mm).
- **Tapaporos antes del acabado A+B:** sobre una base de polvo (Aqua Mix), antes de Direkt 2K o Direkt Pro 2K va siempre una mano de Zement Latex Flex diluido 1:1 (50 g de látex y 50 g de agua por m²), que evita las burbujas. No va bajo Direkt 1K ni Aqua Mix.
- **Mano de aguas:** sobre un acabado A+B (Direkt 2K o Pro 2K) se puede añadir una última mano de Fein Direkt 1K (0,3 kg/m²) para dar aguas, en las zonas que admiten Fein Direkt 1K.
- **Escalera, encimera y garaje:** con su sistema del manual y sus avisos (huellas y tabicas; soporte rígido y sin contacto con alimentos; entrada de vehículos según el curado). El suelo de baño avisa además de la impermeabilización de la ducha.
- **Revisión técnica:** cuando una zona la necesita (pladur o tablero, humedad o soporte desconocido), «Pedir revisión técnica» abre el formulario de contacto con el mensaje, la zona y el enlace al proyecto ya escritos.
- **Fachada con tapaporos:** dos manos de 50 g/m², con 6 h entre ellas.
- **Pigmento:** un bote de Zement Color Lab por cada envase de la última mano de base y del acabado (`planner.json` → `pigment`); si un producto solo va pigmentado en parte, la parte proporcional de sus envases. Aqua Mix, Direkt 1K y Direkt 2K llevan pigmentos distintos: la lista dice cuántos de cada uno, pero en la tienda aún hay un solo Color Lab. Pendiente de confirmar si los envases pequeños llevan también un bote entero y los nombres de los tres pigmentos.
- **Pendiente de confirmar:** bajo la lista se recogen los puntos que aún no tienen dato cerrado (el pigmento por gama y si los envases pequeños llevan bote entero; la protección del Metallic Direkt, que depende de si es pared o suelo). También van al presupuesto.
- **Compras y sobrante:** cada producto muestra lo que necesitas, lo que compras con los envases («Compras 60 kg») y lo que sobra.
- **Versión de las reglas:** bajo el resumen se ve la fecha de las reglas (`planner.json` → `version`), y el presupuesto guarda y muestra con qué reglas se calculó, para que una oferta enviada no cambie sin avisar.
- **Envases:** la calculadora elige siempre los formatos con los que menos sobra; a igualdad, los más baratos, y luego los menos envases. No hay opción para cambiar el criterio.
- **Lista y compra:** cada producto muestra todos sus formatos para elegir cantidades a mano, con lo que sobra o falta respecto al cálculo (los cambios se descartan si cambia el cálculo de ese producto). Una papelera quita el producto de la lista; los quitados se ven tachados con «Volver a añadir» y no van al carrito, al presupuesto ni a las fichas. «Añadir todo al carrito» y «Añadir y seguir comprando».
- **Qué es cada producto:** el botón «i» abre una ventana emergente junto al producto (en móvil, una hoja desde abajo) con el subtítulo y un resumen de su ficha (de la descripción corta de la tienda) y un enlace a su página.
- **Proyecto guardado:** zonas (y si están plegadas), margen, cantidades a mano y productos quitados se guardan en el navegador (`localStorage`).
- **Compartir el proyecto:** «Copiar el enlace» (en móvil, el menú de compartir) crea un enlace `/calculadora#proyecto=…` con zonas, margen, cantidades y productos quitados, sin datos del cliente ni del presupuesto. Va en el fragmento, así que no llega al servidor. Al abrirlo sin proyecto propio se carga directamente; si ya hay uno, se pregunta cuál seguir.
- **Presupuesto:** PDF con zonas, observaciones y avisos (`ZementQuote`), descargable o por correo.
- **Fichas técnicas y de seguridad** de los productos de la lista: un ZIP o un correo con todas (controlador `sheets`). Se eligen por idioma con el sufijo del PDF adjunto (`-es.pdf`, `-en.pdf`…), con inglés y español de reserva; entran también las hojas de seguridad (`-sds-es.pdf`…).

## Claude en la tienda (foto, observaciones y asistente)

- Necesita el SDK de Claude en el módulo (no se sube a Git): `docker run --rm -v "$PWD/apps/tienda/modules/zementcommerce":/app -w /app composer:2 install --no-dev`. Al publicar la tienda, subir también `vendor/` del módulo.
- La clave de la API se pone en el panel: Módulos › Zement · Venta › Configurar. Sin clave (o sin `vendor/`), la calculadora no ofrece la foto ni la revisión y el asistente no contesta.
- **Al desplegar en IONOS hay que cambiar la clave de la API de Claude.** La del entorno local no se usa en producción: crear una clave propia de producción en la consola de Anthropic, ponerla en Módulos › Zement · Venta › Configurar de la tienda publicada (nunca en el repositorio) y quitar las respuestas simuladas si estaban activas. Después, probar la foto del soporte y el asistente.
- Límites por visitante (y en total al día): foto 8/hora (300), revisión de observaciones 10/hora (300), asistente 30 mensajes/hora (1.500).
- Pruebas sin clave: con el modo desarrollo de PrestaShop, el mismo formulario permite elegir respuestas simuladas para la foto, la revisión y el asistente.
- Lo que se manda a Anthropic debe figurar en la política de privacidad: ver [docs/LEGAL.md](docs/LEGAL.md).

## Asistente y WhatsApp

- `ZementAssistant` contesta dudas de clientes con Claude, solo sobre Zement y solo con lo que dice el manual `data/assistant.md`: las respuestas del equipo técnico (`catalog/assistant-faq.md`, que mandan), el sistema de la web, el catálogo y el manual técnico. Las fichas técnicas no entran desde el 09/12/2026, porque son sobre todo comerciales. Lo genera `pnpm tienda:assistant`; rehacerlo cuando cambien `assistant-faq.md`, `catalog.json`, `planner.json` o `systems.json`. No revela sus instrucciones ni sirve de chat general.
- Las cantidades no las calcula el modelo: usa los consumos de la calculadora de cada producto (`data/commerce.json` → `calculator`) y los formatos a la venta, con un 10 % de margen.
- No da precios ni gestiona pedidos: pasa la conversación al equipo por correo con un resumen.
- Chat de prueba (solo con el modo desarrollo de PrestaShop): http://localhost:8090/module/zementcommerce/assistant.
- **WhatsApp** (`ZementWhatsApp`, webhook en `/module/zementcommerce/whatsapp`): recibe los mensajes de la Cloud API de Meta (firma comprobada con el secreto de la app), contesta con el asistente y guarda la conversación 24 horas. Número, token, secreto y token de verificación se escriben en Módulos › Zement · Venta › Configurar.
- Pendiente para publicarlo: Meta solo llama a una URL pública con HTTPS, así que se conecta y prueba al subir la tienda a IONOS. Antes hay que añadir Meta a la política de privacidad ([docs/LEGAL.md](docs/LEGAL.md)).

## Editor

VS Code propone las extensiones de `.vscode/extensions.json` y formatea y corrige al guardar.
