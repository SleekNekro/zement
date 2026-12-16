# Zement — web de marca + tienda online

> Documento de arquitectura. Versión 2 (25/11/2026): **opción C — Astro + PrestaShop**, todo en el **IONOS Hosting Plus** que ya tiene Zement.
> Entorno local montado el 25/11/2026: ver `README.md`.
> Sustituye a la versión 1 (Astro + Medusa en VPS), descartada para no añadir un servidor ni un coste extra.

## Contexto

Zement es una marca nueva de microcemento y materiales. Su identidad usa azul marino `#2D4F70`, crema `#F5F0E6` y dorado `#B99A57`. Hoy no tiene web propia.

Se quiere una web que sea a la vez:

- **presentación de marca**;
- **tienda online** con un solo precio público para todos y **área de cliente** (decisión del 16/12/2026: sin área de profesionales ni tarifas por tipo de cliente; antes había un canal mayorista con tarifas por grupo).

La web de marca será en **ES + EN** y la tienda en los **8 idiomas de las fichas técnicas** (ES, EN, DE, FR, IT, PL, NO, FI), con venta en España y la UE.

Decisiones tomadas por el usuario:

| Decisión       | Elección                                                                                                                          |
| -------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| Marca          | Zement                                                                                                                            |
| Arquitectura   | Opción C: web de marca en Astro + tienda en PrestaShop, ambas en el hosting compartido IONOS Hosting Plus (PHP, MySQL, SFTP, SSH) |
| Clientes       | Un solo precio público y área de cliente (16/12/2026; sustituye a «tarifas por cliente»)                                          |
| Fuera de la v1 | Alta con aprobación, pago a plazo e integración con el CRM                                                                        |
| Idiomas        | Web: ES + EN. Tienda: ES, EN, DE, FR, IT, PL, NO, FI (decidido el 25/11/2026)                                                     |

---

## 1. Stack

| Capa                           | Elección                                                                                                                                                                                             | Por qué                                                                                                                                                |
| ------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Web de marca (`www.<dominio>`) | **Astro 7** en modo estático, TypeScript, **Tailwind 4**, **Keystatic** + Markdoc                                                                                                                    | HTML estático en IONOS, máximo rendimiento y SEO                                                                                                       |
| Formularios de la web          | Endpoint **PHP** en IONOS + validación en servidor + honeypot + **Cloudflare Turnstile** + envío por **SMTP del correo IONOS**                                                                       | El hosting ya ejecuta PHP: sin servidor aparte                                                                                                         |
| Tienda (`tienda.<dominio>`)    | **PrestaShop 9.2.1** (PHP 8.4 en local; comprobar la versión de PHP disponible en IONOS) + **MySQL** del propio hosting                                                                              | B2C y B2B de serie: grupos de clientes, precios específicos por cliente, precios sin IVA por grupo, datos de empresa, cantidades mínimas y multiidioma |
| Tema de la tienda              | **Tema hijo propio** sobre **Hummingbird** (tema por defecto de PrestaShop 9.2, Bootstrap 5), versionado en Git                                                                                      | Mismo aspecto que la web de marca sin tocar el núcleo, para que las actualizaciones no rompan nada                                                     |
| Pagos                          | Tarjeta con el **TPV virtual de CaixaBank** (Comercia Global Payments; módulo de Addon Payments o de Redsys según el contrato, que puede incluir Bizum) y **transferencia bancaria** (módulo nativo) | PrestaShop permite activar o desactivar cada forma de pago por grupo de clientes                                                                       |
| Correo de la tienda            | SMTP del correo IONOS del dominio                                                                                                                                                                    | Que confirmaciones y avisos lleguen bien a la bandeja de entrada                                                                                       |
| Analítica                      | Plausible o Umami (sin cookies) en las dos partes                                                                                                                                                    | Evita banner por la analítica                                                                                                                          |
| Despliegue                     | GitHub Actions → SFTP (web Astro y tema/módulos propios)                                                                                                                                             | El núcleo de PrestaShop no se guarda en Git                                                                                                            |

## 2. Arquitectura

```
                    IONOS Hosting Plus (PHP + MySQL)
                ┌──────────────────────────────────────────────┐
www.<dominio> ─▶│ /web     HTML estático Astro + contacto.php  │
                │                                               │
tienda.<dom.> ─▶│ /tienda  PrestaShop ──▶ MySQL (BD propia)     │
                └──────────────────────────────────────────────┘
                     │                 │
       build Astro ◀─┘ Webservice API  ├─▶ TPV virtual del banco
       (solo lectura, en GitHub Actions)└─▶ SMTP IONOS (pedidos y formularios web)
```

### Reparto de papeles

- **Web de marca (Astro).** Contiene:
  - portada, empresa, proyectos, blog y contacto;
  - fichas **editoriales** de producto: usos, galerías y fichas técnicas en PDF.

  Cada ficha lleva un botón «Comprar» que enlaza con su producto en la tienda.

- **Tienda (PrestaShop).** Es la fuente de verdad de todo lo que se vende:
  - referencias (SKU), variantes, envases y pesos;
  - precios, tarifas y stock;
  - clientes, pedidos y envíos.
- **Enlace entre las dos.** Cada producto se identifica por su **referencia (SKU)**:
  - En Keystatic, cada ficha editorial guarda la referencia de PrestaShop.
  - Al generar la web, Astro consulta la **Webservice API de PrestaShop** con una clave **de solo lectura** y obtiene la URL de compra de cada producto en cada idioma y, si se decide, el precio público.
  - La web de marca no muestra precios de cuentas concretas: solo, si se decide, el precio público.
- **Una sola experiencia.** Las dos partes comparten:
  - los mismos tokens de diseño (colores, tipografías y espaciados), escritos una vez y exportados a Tailwind y al CSS del tema;
  - la misma cabecera y el mismo pie, con enlaces cruzados;
  - el mismo favicon;
  - los mismos textos legales.

### Repositorio (`Desarrollo/ZementWeb/`)

Monorepo con **pnpm workspaces**: aplicaciones en `apps/`, piezas compartidas en `packages/`, entorno en `infra/`.

```
ZementWeb/
  apps/web/                    Web de marca (Astro)
  apps/tienda/theme/zement/    Tema hijo de PrestaShop (plantillas, CSS, traducciones)
  apps/tienda/modules/         Módulos propios (venta, portada, portes)
  apps/tienda/config/          Configuración documentada y exportable (grupos, impuestos, transportistas)
  packages/design-tokens/      Colores, tipografías, espaciados y movimiento: fuente única
  infra/docker/                PrestaShop + MySQL para desarrollo local
  docs/                        Este documento, dirección visual, decisiones (ADR)
```

- **Web:** Node 24 y pnpm. Calidad de código con Prettier, ESLint, Stylelint y TypeScript estricto (`pnpm verify`).
- **Tienda:** se desarrolla en local con la imagen Docker oficial de PrestaShop y la misma versión que en IONOS.

## 3. Clientes y cuentas en PrestaShop

Decisión del 16/12/2026: **no hay área de profesionales ni descuentos por tipo de cliente** (verificar a cada cliente era demasiado complicado). Sustituye al alta profesional con grupos Distribuidor y Aplicador (módulo `zementpro`, retirado; `pnpm tienda:remove-pro` limpia una tienda que ya lo tenía).

| Cuenta                  | Quién                 | Qué puede hacer                                                                                                                                                              |
| ----------------------- | --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Cliente (grupo Cliente) | Cualquiera que compra | Precio público **IVA incluido**; en «Mi cuenta», pedidos, direcciones, cálculos y presupuestos guardados y, tras su primera compra pagada, vídeos de aplicación; calculadora |
| Comercial (perfil)      | Empleados del panel   | Clientes, pedidos, presupuestos, servicio al cliente, cupones y vídeos; sin precios, configuración ni módulos                                                                |
| Administrador           | Empleados del panel   | Todo, también precios y configuración                                                                                                                                        |

- **Datos fiscales.** Van en la dirección de facturación (razón social y CIF / NIF-IVA), no en el registro: modo B2B desactivado.
- **Descuentos.** Solo el de palé (hoy bajo petición a los comerciales) y los cupones que crea el panel; nunca se suman (`ZementBestDiscount`).
- **Área de cliente.** Módulo `zementaccount`: vídeos de aplicación servidos desde `var/` solo a clientes con acceso (primera compra pagada o concedido en el panel) y cálculos de la calculadora guardados en la cuenta. Ver [`apps/tienda/config/README.md`](../apps/tienda/config/README.md).
- **Precios.** Los cambia el administrador en el panel; la importación del catálogo solo pone el de los productos y formatos nuevos.
- **Circuito operativo del pedido** (módulo `zementops`). Estados independientes de pedido, cobro, albarán, factura, contabilidad y compra, con historial que no se borra.
  - Fase 3a: cobros, validación y autorización por Administración. Sin autorización no sigue nada.
  - Fase 3d: panel general con todos los contadores y la pestaña Control y estadísticas (ventas por país, cliente y artículo, cobros pendientes, incidencias, CSV).
  - Fase 3b: albarán de carga automático al autorizar, envío a Satine con un enlace para confirmar recibido, carga y salida con el albarán firmado, y albarán adjunto a los correos «Preparación en curso» y «Enviado». El pago con tarjeta que cuadra se autoriza solo. Rectificación del albarán (anula y reemite) y recordatorio diario de pedidos parados en el almacén.
  - Siguen: factura (Gespymes, sin API), contabilidad y 3c compras y márgenes.
  - Ver [`apps/tienda/config/README.md`](../apps/tienda/config/README.md).
- **Impuestos.** IVA 21 % en España y reglas por país de la UE.
  - Ventas intracomunitarias a empresas con NIF-IVA válido (inversión del sujeto pasivo): requiere comprobar el número en **VIES** (módulo) → fase 2 si no hay clientes UE en la v1.
  - Ventas al público en la UE: valorar la ventanilla única de IVA (**OSS**) con la asesoría.

## 4. Detalles técnicos

- **Idiomas**
  - Astro: los mismos 8 idiomas que la tienda; `es` por defecto y sin prefijo, el resto con `/<código>/` y direcciones traducidas. Textos de ES y EN en sus módulos y del resto en `apps/web/src/i18n/translations/`.
  - PrestaShop: ES (por defecto) + EN, DE, FR, IT, PL, NO y FI con URLs amigables por idioma (`/en/`, `/de/`…), los mismos idiomas en que existen las fichas técnicas.
  - El selector de idioma de cada parte enlaza con la página equivalente de la otra. Pendiente: a qué idioma de la web enlaza la tienda en DE, FR, IT, PL, NO y FI (la web solo tiene ES y EN).
- **Catálogo:** se genera desde las fichas técnicas PDF; ver [`apps/tienda/catalog/README.md`](../apps/tienda/catalog/README.md).
- **SEO**
  - Web: `BaseLayout` con OG, `hreflang`, JSON-LD `Organization`, sitemap y `robots`.
  - Tienda: URLs amigables, `canonical`, `hreflang`, sitemap (módulo oficial) y datos `Product`/`Offer` solo con precio público.
  - Carrito, cuenta y checkout: `noindex`.
- **Seguridad**
  - SSL de IONOS en los dos subdominios.
  - Carpeta de administración renombrada (lo hace el instalador) y usuarios nominativos.
  - PrestaShop y módulos siempre actualizados, solo con los módulos imprescindibles.
  - Webservice con clave de solo lectura limitada a productos.
  - En la web Astro, CSP sin ClientRouter.
- **Instalación de PrestaShop**
  - Por «Seleccionar aplicación» (Click & Build) o a mano por SSH. **Recomendado: a mano**, para controlar la versión y cuándo se actualiza, y que coincida con el entorno Docker local.
  - Base de datos MySQL **propia** de la tienda.
- **Rendimiento**
  - En la tienda: caché de Smarty, CCC (agrupar CSS/JS), imágenes WebP y desactivar módulos que no se usen.
  - En la web: `<Image />` de Astro y sin JS innecesario.
  - Objetivo Lighthouse ≥ 90 en la web y ≥ 80 en la tienda.
- **Envíos.** Módulo `zementshipping` con las tarifas de Zement (15/12/2026): paquetería por bultos de hasta 30 kg y zona. La recogida en fábrica no es una opción de envío: se acuerda por correo desde el carrito o la caja. El palé no se vende en la tienda: su precio lo envían los comerciales. Detalle en `apps/tienda/config/README.md` → Portes.
- **Facturación y Verifactu.** Las facturas legales se emiten en **Gespymes**, el programa de gestión de Zement (16/12/2026). PrestaShop no emite facturas (`PS_INVOICE = 0`), así que el cumplimiento de Verifactu queda del lado de Gespymes.
- **Cookies.** Los módulos de PrestaShop (pagos, mapas, etc.) pueden poner cookies, así que la tienda necesita un banner de consentimiento. Opción por defecto: rechazar todo lo que no sea esencial.
- **Legal.** Aviso legal, privacidad (RGPD), cookies y condiciones de venta (con los puntos propios de particulares y profesionales). Hacen falta los textos reales (**TODO: contenido real**, no inventar).
- **Copias de seguridad**
  - Copia de la base de datos MySQL cada noche por SSH/cron y copia semanal de `/tienda` (imágenes y configuración).
  - Retención de 30 días, guardadas **fuera de IONOS**.
  - Antes de cada actualización de PrestaShop o de un módulo, hacer copia y probar primero en local con Docker.
- **Integración con el CRM (fase 2).** Se hace mediante la Webservice API de PrestaShop. Para preparar el terreno, las referencias de producto se alinean desde el principio con las del CRM.

## 5. Fases

1. **Fundaciones**
   - Repositorio y tokens de diseño.
   - Docker local con PrestaShop + MySQL.
   - Proyecto Astro y normas de código.
   - Integración continua (CI).
2. **Web de marca**
   - Portada, empresa, productos (editoriales), proyectos y contacto.
   - 8 idiomas (los de la tienda) y SEO.
   - Despliegue en `www`.
3. **Tienda B2C**
   - Instalación en `tienda.<dominio>` y tema hijo.
   - Catálogo, impuestos, transportistas y pago con tarjeta.
   - Correos, textos legales y banner de cookies.
4. **Área de cliente**
   - Pedidos en «Mi cuenta» (las facturas, en Gespymes), vídeos de aplicación y cálculos guardados.
   - Perfiles del panel: administrador y comercial.
5. **Lanzamiento**
   - Botones «Comprar» conectados por referencia (SKU).
   - Copias y monitorización.
   - Pedidos de prueba reales y revisión en escritorio y móvil.
6. **Fase 2**
   - Circuito operativo del pedido (cobro, albarán, fabricación, factura y contabilidad).
   - VIES/OSS.
   - Más idiomas.
   - Integración con el CRM.

## 6. Decisiones pendientes

- **Subdominios:** confirmar el dominio de Zement y crear `tienda.<dominio>` y su carpeta en el Hosting Plus. Los cambios de DNS y dominios solo se hacen con autorización expresa.
- **Pasarela de pago:** decidido el 15/12/2026: transferencia y TPV virtual de CaixaBank (Comercia Global Payments). Falta saber la plataforma del contrato (Addon Payments o Redsys) y si incluye Bizum.
- **Facturación:** ERP/programa actual o módulo Verifactu.
- **Catálogo real:** referencias, envases, pesos, precios públicos y control de stock (sí/no).
- **Envíos:** tarifas decididas el 15/12/2026 (módulo `zementshipping`). Faltan los pesos brutos reales de cada envase.
- **Precio en la web de marca:** ¿se muestra el precio público o solo el botón «Comprar»?
- **Diseño:** ¿hay manual de marca o partimos de los colores de Zement del CRM?

## 7. Verificación

- **Web:**
  - `pnpm check`, `pnpm build`, `format:check` y pruebas `node --test`.
  - Script que comprueba que cada botón «Comprar» apunta a un producto existente en la tienda.
- **Tienda (local con Docker y en el servidor, en modo pruebas):**
  - Compra al por menor completa con la tarjeta de pruebas de la pasarela.
  - Un cliente con cuenta ve sus pedidos en «Mi cuenta».
  - Correos de pedido recibidos en un buzón de pruebas.
- **Pruebas automáticas (E2E):** Playwright sobre la navegación en los 8 idiomas, el paso de la web a la tienda, el carrito, el checkout y el área de cliente.
- **Calidad:** Lighthouse y axe en la portada, la ficha de producto y el checkout.
- **Copias:** restaurar una copia de MySQL en el Docker local.
