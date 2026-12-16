# Configuración de la tienda (PrestaShop)

Ajustes que deben aplicarse igual en local y en IONOS. Registrar aquí cualquier cambio de configuración.

## Alta profesional (B2B)

- **Modo B2B activado** (`PS_B2B_ENABLE = 1`): el registro (`/registro`, `/en/registration`) pide empresa e identificación fiscal.
  - Local: `docker exec zement-prestashop-1 php bin/console prestashop:config set PS_B2B_ENABLE --value 1` (aplicado el 25/11/2026).
  - IONOS: Clientes → Ajustes → «Activar modo B2B».
- Flujo de la primera versión:
  1. El profesional se registra desde «Solicitar el alta» en la web de marca.
  2. Zement revisa la empresa y el CIF en el panel.
  3. Se le asigna el grupo con su tarifa (Distribuidor, Aplicador o tarifa propia).
- Pendiente: plazo real de revisión (`apps/web/src/data/company.ts` → `proApprovalTime`) y traducir la etiqueta del campo de identificación fiscal si el tema muestra «SIRET».

## Idiomas

- 8 idiomas, los de las fichas técnicas: ES (por defecto), EN, DE, FR, IT, PL, NO, FI.
- Local: los instala `pnpm tienda:catalog` (script `install-languages.php`, paquetes oficiales de PrestaShop) el 25/11/2026.
- IONOS: Internacional → Traducciones → «Añadir o actualizar un idioma», o el mismo script por SSH.

## Catálogo

- Familias y productos: [`apps/tienda/catalog/README.md`](../catalog/README.md).
- Productos de demostración de PrestaShop y sus categorías: **desactivados** (no borrados) el 25/11/2026 con `--deactivate-others`. En IONOS se instalará sin datos de demostración.
- **Precios, descuentos e IVA:** tarifa del 27/11/2026, aplicada por la importación del catálogo (ver [`catalog/README.md`](../catalog/README.md) → «Tarifa, formatos, descuentos e IVA»).

## Portada

> Desde el 26/11/2026 la portada sigue un estilo de tienda clásica (ver «Ajustes y restos de demostración» más abajo).

- Módulo propio [`zementhome`](../modules/zementhome/) en `displayHome`, el primero: bloque principal (la primera familia, «Microcemento & Materials», con la textura de su ficha) y rejilla de las 8 familias con su número de productos y los tres primeros.
- Solo usa textos que ya existen en los 8 idiomas: nombres de familia y de producto y cadenas traducidas de PrestaShop. No hay textos de marca nuevos que traducir.
- Bloques de demostración **quitados de la portada** (desenganchados de `displayHome`, no desinstalados): `ps_imageslider`, `ps_banner`, `ps_customtext`, `ps_featuredproducts` y `ps_newproducts`. `ps_bestsellers` y `ps_specials` se quedan: no muestran nada hasta que haya ventas u ofertas.
- Local: `pnpm tienda:home` (25/11/2026). El módulo se monta en el contenedor desde `infra/docker/docker-compose.yml`; tras actualizar el repo, `pnpm tienda:up` recrea el contenedor con el montaje.
- IONOS: subir `apps/tienda/modules/zementhome` a `modules/`, instalarlo desde Módulos y desenganchar esos bloques en Diseño → Posiciones.
- TODO: fotos para las familias sin imagen (imprimaciones, barnices, morteros, aditivos); hasta entonces muestran una superficie azul de marca.

## Menú de la cabecera (01/12/2026)

- **«☰ Compra por familia»** (módulo `zementhome`, gancho `displayTop`, el primero; plantilla `family-menu.tpl`) sustituye al menú lateral de Hummingbird: familias en el orden de `catalog.json`, con sus subfamilias visibles y su número de productos. Está en todas las páginas, a la izquierda del logotipo; se cachea por idioma y lo vacían los cambios de catálogo.
- Es un `<details>`: funciona sin JavaScript; con él, Escape lo cierra (y devuelve el foco al botón) y también un clic fuera. Escritorio: panel bajo la cabecera, en 2 o 4 columnas. Móvil: solo el icono, panel a una columna con desplazamiento y, al final, sobre fondo oscuro, lo que llevaba el menú lateral: idioma, moneda, teléfono, «Profesionales» y «Volver a la web» (el tema pasa ahí los bloques `_desktop_*` de la barra superior).
- **ps_mainmenu** queda instalado pero **desenganchado de `displayTop`**: lo hace `pnpm tienda:home` (`setup-home.php`), que además engancha `zementhome` a `displayTop` en primera posición. Para volver al menú lateral: enganchar `ps_mainmenu` a `displayTop`, quitar de ahí `zementhome` y recuperar la plantilla `theme/zement/modules/ps_mainmenu/ps_mainmenu.tpl` del historial de Git.
- **Subfamilias como filtro** (módulo `zementcommerce`, `ZementSubfamilies.php`): una subfamilia no tiene página propia; se ve en la de su familia con `?sub=<clave>` y el filtro «Gama» marcado (el servidor ya pinta la página filtrada; con JavaScript cambia sin recargar y actualiza la dirección). Las URL antiguas de subfamilia redirigen con 301; el menú, las migas de pan, «Volver a…» de la ficha y `z/c/<subfamilia>` llevan a la familia filtrada.
- IONOS: subir `zementhome` y `zementcommerce`, ejecutar `setup-home.php` y `setup-commerce.php` (registra los ganchos nuevos) y vaciar la caché.
- **Ojo en local** (tienda en la red local): `pnpm tienda:home`, `tienda:commerce` y `tienda:settings` no pasan `ZEMENT_WEB_URL` al contenedor y dejan los enlaces a la web en `http://localhost:4321`. Para la red local, ejecutar el script con `docker exec -e ZEMENT_WEB_URL=http://<ip>:4321 …`.

## Pie

- Script [`scripts/setup-footer.php`](scripts/setup-footer.php) (`pnpm tienda:footer`, 26/11/2026). Rehace los bloques de `ps_linklist` cada vez que se ejecuta:
  - **Productos:** las 8 familias en el orden del catálogo.
  - **Zement:** Sistema, Profesionales y Contacto de la web de marca.
  - **Textos legales** (aviso legal, privacidad, cookies y condiciones de venta): van en la barra final, junto a «© año Zement» (`displayFooterAfter`, del que se quita `blockreassurance`).
- Los enlaces a la web usan `ZEMENT_WEB_URL` (por defecto `http://localhost:4321`). En producción: `ZEMENT_WEB_URL=https://… php setup-footer.php`.
- La web solo está en español e inglés: en DE, FR, IT, PL, NO y FI los enlaces llevan a la versión inglesa.
- Nombre de la tienda: «Zement» (`PS_SHOP_NAME`).
- El correo de la tienda se oculta en «Información de la tienda» mientras sea el de pruebas (`*.test`).
- Los textos del pie que no son de PrestaShop (títulos de columna y enlaces) se traducen en el script.
- TODO (contenido real que tiene que facilitar Zement):
  - Correo, teléfono y domicilio de la tienda (Parámetros de la tienda → Contacto → Tiendas). Son los mismos datos que faltan en `apps/web/src/data/company.ts`.
  - Textos legales de la tienda en los 8 idiomas, antes de vender fuera de España y del mundo anglosajón.

## Ajustes y restos de demostración

- Script [`scripts/setup-settings.php`](scripts/setup-settings.php) (`pnpm tienda:settings`, 26/11/2026). No borra nada: todo se puede volver a activar desde el panel.
  - **Monedas y tiendas:** solo euro; desactivadas las tiendas físicas de demostración (Miami).
  - **Páginas CMS:** desactivadas las de demostración, que tenían lorem ipsum. La de condiciones se queda, porque el pedido la enlaza, y remite a las condiciones de venta de la web.
  - **Alta de clientes:** sin «ofertas de nuestros socios» y sin sello «Nuevo».
  - **Bloques de demostración:** `blockreassurance` («Security policy…») fuera de fichas, carrito y pedido.
  - **Existencias:** sin gestión de existencias (`PS_STOCK_MANAGEMENT = 0`): se vende desde fábrica y, con stock 0, no se podría pedir nada.
  - **Privacidad:** consentimiento de `psgdpr` en los 8 idiomas, con enlace a la política de privacidad de la web. `ps_dataprivacy` desactivado.
  - **Traducciones:** títulos y URL de las páginas de PrestaShop, estados de pedido, tratamientos y transportistas, traducidos para IT, PL, NO y FI, que se habían quedado en inglés. En español, el título del alta es «Crear una cuenta».
- **Productos sin precio** (`catalog.json`, sin `formats`): la ficha se ve, pero sin «0,00 €», sin cantidad ni «Añadir al carrito», sin «Fuera de stock» y sin «Notificarme».
- **Productos sin foto:** superficie azul de marca con el logotipo en lugar de «Imagen no disponible».
- Desde la auditoría de la tienda (26/11/2026), también:
  - **Marca:** tienda «Zement» con su logotipo (`theme/zement/assets/img/zement-logo-navy.png` → `img/zement-logo.png`).
  - **Módulos de terceros sin uso:** desactivados.
  - **Alta y boletín:** alta sin fecha de nacimiento; boletín con doble confirmación.
  - **Contacto:** quitado el contacto «Webmaster» (lo único que se borra).
  - **Portada:** descripción con las familias.
  - **Listados:** a todo el ancho.
- **Tratamiento de tú** en español, con un tono cercano que se acentúa al acercarse a la compra (ficha, carrito, pago y confirmación); la web de marca es más impersonal: [`translations/es-tu.php`](translations/es-tu.php), que guarda en tú las cadenas del escaparate que el paquete de idioma trata de usted.
  - Para buscar si quedan cadenas de usted tras actualizar PrestaShop o un módulo, buscar en `translations/es-ES/{Shop,Modules}*.xlf` del contenedor «su», «sus», «usted», «le» e imperativos como «Introduzca» o «Envíenos». Solo hace falta en los dominios del escaparate (Shop* y Modules*Shop).
- **Países:** de momento, Europa (UE y resto de Europa salvo Rusia y Bielorrusia).
- **Búsqueda:** exacta (`PS_SEARCH_FUZZY = 0`).
- `pnpm tienda:settings` copia toda la carpeta `apps/tienda/config` al contenedor (el script lee `translations/`).
- Portada (`zementhome` 0.3.0), al estilo de una tienda clásica:
  - Contenido: bloque principal compacto y una fila de productos por familia para cuatro familias, con la tarjeta de escaparate. Orden de las filas: Microcemento, Imprimaciones y Barnices y tapaporos primero (`ZementHome::HOME_FIRST`), después las demás en el orden del catálogo; el menú «Compra por familia» mantiene el orden del catálogo.
  - Caché: por idioma. `pnpm tienda:home` registra los ganchos que la vacían.
- Correo de la tienda: info@zement.es (`config/company.php`) como remitente, contacto «Servicio al cliente» y destino de los avisos (solicitudes profesionales). Para que los correos salgan de verdad (pedidos, fichas técnicas, presupuestos) hay que configurar el SMTP de ese buzón en el panel de IONOS:
  1. Parámetros avanzados → Correo electrónico → «Configurar manualmente los parámetros SMTP».
  2. Servidor `smtp.ionos.es`, usuario `info@zement.es`, la contraseña del buzón (se escribe a mano en el panel, no se guarda en el repositorio), cifrado SSL y puerto 465 (o TLS y 587).
  3. Guardar y «Enviar un correo de prueba» a una dirección propia.
  4. Probar una ficha técnica («Enviar por correo» en un producto) y un presupuesto de `/calculadora`, y mirar también la carpeta de spam. Si llegan como spam, revisar SPF y DKIM del dominio en IONOS.
- **Correos de PrestaShop (pedido, pago, cuenta…):** `pnpm tienda:mails` ([`scripts/setup-mails.php`](scripts/setup-mails.php)) los regenera en los 8 idiomas con la marca y el tono de Zement. Es lo mismo que el botón «Generar» de Diseño → Tema de email; hay que repetirlo tras actualizar PrestaShop o tocar los textos.
  - **Textos** ([`translations/emails.php`](translations/emails.php)): español de tú, como el resto de la tienda, y sin «descargue su factura desde nuestra tienda» en ningún idioma (las facturas se hacen en Gespymes). Los demás idiomas mantienen el trato formal del paquete de idioma.
  - **Color y pie:** el tema «modern» trae fijo el azul de PrestaShop y no usa el ajuste «Color» del panel. `zementcommerce` lo cambia por el azul marino de Zement (`#172b3b`) y quita «Powered by PrestaShop» al generar las plantillas (`ZementMailBrand`, gancho `actionGetMailLayoutTransformations`).
- En local (Docker) no hay servidor de correo: los envíos fallan con «Mailer Error … sendmail» en el registro, y eso es lo esperado.

## Cuentas profesionales

- Módulo propio [`zementpro`](../modules/zementpro/). Se instala con `pnpm tienda:pro`, después de `pnpm tienda:commerce` (que crea los grupos Distribuidor y Aplicador con precio sin IVA).
- **Alta:** en el registro, «Soy profesional» con el tipo, la razón social y el CIF / NIF-IVA (obligatorios si se marca), y dos campos opcionales: web o red social de la empresa y documento. También desde «Información» de la cuenta.
- **Tres tipos (01/12/2026):**
  - **Aplicador:** lo de arriba.
  - **Distribuidor** (−40 %): además, obligatorios, tipo de negocio (almacén de materiales, tienda de pinturas o decoración, distribuidor de materiales de construcción u otro, con texto), dirección de la tienda o almacén (calle y número, código postal, ciudad y país; el país se propone a partir del prefijo del NIF-IVA) y persona de contacto con teléfono directo. Sirven para comprobar que el negocio existe (en el panel, la dirección enlaza a Google Maps y el teléfono se puede pulsar).
  - **«Quiero ser distribuidor de Zement»:** solicitud comercial aparte que **no activa ninguna tarifa ni grupo**. Pide razón social, CIF / NIF-IVA (VIES solo informa, nunca bloquea; sin documento), web opcional, persona de contacto con teléfono y por qué le interesa (no se pregunta zona de venta: Zement no da zonas) (hasta 1000 caracteres). El cliente se registra normal y compra con precios públicos. La tienda recibe un aviso (`zementpro_candidate_request`) y el cliente, un correo en su idioma confirmando que la hemos recibido (`zementpro_candidate`).
  - Con JavaScript, cada tipo enseña solo sus bloques (`data-zm-pro-for` en `customer-form.tpl`) y marca sus campos como obligatorios; sin JavaScript se ven todos con una nota que dice para quién son, y el servidor solo exige los del tipo elegido.
- **Verificación del NIF-IVA (01/12/2026)**, para que nadie se aproveche de la tarifa: se consulta en VIES (API REST de la Comisión Europea) al enviar. Siempre la aprueba Zement a mano.

  | Caso                                          | Qué pasa                                                                                                                    | Verificación en el panel     |
  | --------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- | ---------------------------- |
  | VIES lo da por válido (cualquier país)        | Se envía. Se guardan el nombre y la dirección que da VIES, la fecha y el identificador de consulta. El documento se ignora. | Verificada en VIES           |
  | España, VIES no lo encuentra o no responde    | Se envía igual. El documento (certificado de situación censal o modelo 036/037) es opcional: ayuda a aprobar antes.         | Manual · documento, o Manual |
  | Otro país, VIES dice que no es válido         | No se puede enviar hasta corregir el número.                                                                                | —                            |
  | Otro país, VIES no responde (~6 s)            | Se envía para revisar a mano.                                                                                               | Manual                       |
  | País fuera de VIES (Noruega, Suiza, R. Unido) | Se envía para revisar a mano.                                                                                               | Manual                       |
  - Sin prefijo, el número se toma como español; GR se convierte en EL (Grecia en VIES).
  - En las de revisión manual, la web o red social que indique ayuda a comprobar la empresa.
  - Con JavaScript, al salir del campo CIF / NIF-IVA el formulario avisa del resultado y enseña el documento solo si sirve (controlador `zementpro/vat`, con el token de la tienda y un límite de 10 consultas por IP cada 10 minutos; la IP se guarda como hash y se borra al día). Manda la comprobación del servidor al enviar.

- **Documento:** PDF, JPG o PNG de 5 MB como máximo (tipo comprobado por su contenido con `finfo`). Se guarda con nombre aleatorio en `var/modules/zementpro/documents/` (la web no sirve `var/`: responde 403; la carpeta lleva además su `.htaccess`). Se descarga solo desde el panel. Se borra:
  - al aprobar, rechazar o retirar la solicitud;
  - al borrar el cliente (gancho `actionObjectCustomerDeleteAfter`);
  - si la solicitud lleva más de 60 días en revisión (se comprueba al abrir Solicitudes profesionales en el panel).

  Queda anotado en la solicitud: quién decidió, cuándo, el método de verificación y que el documento se borró.

- Si el formulario devuelve algún error (por ejemplo, la contraseña), hay que volver a elegir el documento: el navegador no lo conserva.
- **Solicitud:** queda en revisión y el cliente compra con precios públicos. La tienda recibe un aviso en su correo (`PS_SHOP_EMAIL`) con la verificación y la web.
- **Panel → Clientes → Solicitudes profesionales:** columnas Verificación (VIES con el nombre que da, web como enlace y documento para descargar), Datos (distribuidor: negocio, dirección y contacto; candidato: contacto y por qué, resumido), Decidida y Por. «Ver» abre la ficha completa. Las de «Quiere ser distribuidor» no se aprueban ni se rechazan: desde «Ver» se marcan como contestadas o descartadas, con una nota interna opcional (solo la ve el equipo; el cliente no recibe correo de esa decisión). Aprobar pasa al cliente a su grupo y le escribe en su idioma; rechazar también le avisa; retirar devuelve una cuenta aprobada a los precios públicos y le avisa (se puede volver a aprobar).
- **Datos:** `pnpm tienda:pro` crea o amplía las tablas sin perder solicitudes (también los scripts de actualización del módulo, 0.2.0 y 0.3.0).
- **Cómo probar** sin consultar números reales: `ZEMENTPRO_VIES_TEST=1` activa el servicio de pruebas de VIES (número `100` válido, `200` no válido), por ejemplo con `docker exec -e ZEMENTPRO_VIES_TEST=1 zement-prestashop-1 php /tmp/zement-config/scripts/setup-pro.php` tras copiar `config/` como hace `pnpm tienda:pro`. `ZEMENTPRO_VIES_TEST=0` lo quita. Por defecto, VIES real.
- **Pendiente de revisión legal:** texto de privacidad sobre el documento, la consulta a VIES, la web, los datos del distribuidor y las solicitudes de distribución (borrador en [`docs/LEGAL.md`](../../../docs/LEGAL.md)).
- **Mi cuenta:** el estado sale del grupo real del cliente; si se cambia el grupo a mano en la ficha, también cuadra.
- **Descuento de cada grupo:** el de la tarifa (`catalog.json` → `discounts`), en el precio de cada producto. El descuento general del grupo se deja al 0 % para que no se sume al de palé (ver [`pro.php`](pro.php)).

## Descuentos y cupones

Norma de Zement (01/12/2026): **un solo descuento por línea, siempre el mayor**.

- **Tarifa** (palé y grupos profesionales): en `catalog.json` → `discounts`, aplicada con `pnpm tienda:catalog`. No se toca desde el panel. Entre ellos no se suman: cada cliente paga el mejor que le corresponde.
- **Cupones a medida** (para un cliente, una obra o una feria): los crea Zement en el panel, en **Catálogo → Descuentos → Añadir nueva regla del carrito**.
  - **Información:**
    - nombre (lo ve el cliente en el carrito);
    - **código** (sin código, la regla se aplica sola a todos los carritos);
    - cliente concreto si es para uno solo;
    - fechas;
    - cantidad total y por cliente.
  - **Condiciones:** importe mínimo si lo hay. En «Restricciones», dejar **«Compatibilidad con otras reglas del carrito»** desactivada (no acumulable con otros cupones).
  - **Acciones:** un **porcentaje** sobre el pedido, sobre un producto o sobre productos seleccionados. No hace falta marcar «Excluir productos rebajados».
- **El mayor descuento, automático** (módulo `zementcommerce`, [`ZementBestDiscount.php`](../modules/zementcommerce/ZementBestDiscount.php)): un cupón de porcentaje solo completa cada línea hasta su porcentaje, contado sobre el precio sin rebajas; nunca se suma a la tarifa.
  - Aplicador (−12 %) con cupón −15 % → paga −15 %.
  - Palé (−22 %) con cupón −15 % → paga −22 % (el cupón sale a 0,00 €).
  - Palé (−22 %) con cupón −30 % → paga −30 %.
  - Cupones de **importe fijo, envío gratuito o regalo**, y «el producto más barato»: siguen el cálculo normal de PrestaShop y se suman a la tarifa. Para que no se sumen, marcar en ellos «Excluir productos rebajados».
- **Cómo se ve:** el campo «Código promocional» aparece en el carrito en cuanto existe al menos un cupón activo; sin cupones, no se muestra.
- **Envío gratuito:** no se ofrece (decisión del 15/12/2026; `freeShippingFrom` en [`company.php`](company.php) vacío).
- Comprobado el 01/12/2026 en la tienda local con cupones de prueba del −15 % y −30 % (borrados después), como cliente sin cuenta: los tres casos de arriba con el palé de Mittel 0,2 Aqua Mix. El caso profesional usa el mismo mecanismo (precio específico) y no se ha probado con una cuenta real.

## Herramientas de venta (fase 1 de la auditoría comercial)

- Módulo propio [`zementcommerce`](../modules/zementcommerce/). Se instala con `pnpm tienda:commerce`, que primero genera `modules/zementcommerce/data/commerce.json` con `catalog/scripts/build_commerce.py`. Incluye:
  - **Miniaturas:** tipo de producto, formato y dato clave de la ficha.
  - **Ficha de producto:**
    - sellos EN 13813 y EN 13501-1;
    - calculadora de cantidades;
    - «Complete su sistema», con las cantidades de cada capa.
  - **Portada:** asesor «¿Qué va a hacer?».
  - **Barra superior:** enlaces «Volver a la web» (portada) y «Profesionales» a la web, en cada idioma; en móvil, al final del menú «Compra por familia».
- **Datos:** [`catalog/commerce.json`](../catalog/commerce.json): consumos y envases, sistemas, productos relacionados y proyectos.
  - Cada cifra lleva la frase de la ficha de la que sale.
  - Cuando la ficha da un intervalo, se toma el valor que pide más producto.
- **Sistemas:** solo los que dicen la web o las fichas: microcemento (Z.01-Z.04), revestimiento de arena para piscinas (ficha de Zement Dune Fix) y efecto metálico.
- **Productos relacionados:** son los accesorios nativos de PrestaShop, que la ficha muestra en «También podría interesarle».
- **Enlaces estables para la web de marca:**
  - `/<idioma>/z/p/<clave de producto>` y `/<idioma>/z/c/<clave de familia>` redirigen a la ficha o la familia.
  - La web (`systems.json`, `data/home.ts` y las traducciones) ya los usa: los identificadores de PrestaShop cambian entre instalaciones.
- **Rutas de la web por idioma** (pie, privacidad, condiciones, profesionales): [`web-routes.php`](web-routes.php), copia de las rutas de `apps/web`. Si cambian allí, hay que cambiarlas aquí.
- **Local:** el módulo se monta desde `infra/docker/docker-compose.yml`. Tras actualizar el repositorio, ejecutar `pnpm tienda:up` y después `pnpm tienda:commerce`.
- **IONOS:**
  - subir `apps/tienda/modules/zementcommerce` a `modules/` e instalarlo;
  - ejecutar `setup-commerce.php` con `ZEMENT_WEB_URL` apuntando al dominio de la web.

## Venta, fase 2 (26/11/2026)

- **Contacto real** en la tienda: `info@zement.es` y +34 607 800 028, en «Información de la tienda», como remitente y como destinatario del formulario.
  - Fuente: [`company.php`](company.php), copia de `apps/web/src/data/company.ts`. Si cambian allí, cambiarlos aquí.
  - Lo aplica `pnpm tienda:settings`.
- **Barra de confianza** (módulo `zementcommerce`, gancho `displayReassurance`) en ficha, carrito y pedido. Muestra:
  - asesoramiento técnico (teléfono y horario);
  - plazo de respuesta;
  - zona de envío.
  - Plazo de entrega y devoluciones aparecen solos cuando `company.php` los tenga (hoy son TODO).
- **Aviso de envío gratuito** en el carrito («le faltan X € para…»), con barra de progreso.
  - Solo aparece si `freeShippingFrom` tiene importe (`PS_SHIPPING_FREE_PRICE`). Hoy no se ve: no hay envío gratis (15/12/2026).
- **Grupos profesionales** Aplicador y Distribuidor (`pnpm tienda:commerce`):
  - ven el precio sin IVA y todo el catálogo, con los mismos medios de pago y transportistas que los clientes;
  - el descuento de cada grupo es el de la tarifa (−12 % Aplicador, −40 % Distribuidor), sin sumarse al de palé;
  - Zement revisa cada alta profesional (empresa y CIF) y asigna el grupo en Clientes → Clientes.
- **Formatos y precios** (`catalog.json`, `pnpm tienda:catalog`): los de la tarifa. Sin precio de palé en la tienda: se pide a los comerciales (15/12/2026).
- **Traducciones que faltaban:** [`translations/missing.php`](translations/missing.php) recoge las cadenas de Hummingbird que no traen los paquetes de idioma.
  - Hoy cubre el teléfono de la cabecera y el buscador.
  - TODO: faltan unas 170 en DE, NO y FI, 140 en FR y 130 en PL, sobre todo etiquetas para lectores de pantalla.

## Formas de pago

Se aplican con `pnpm tienda:payments` ([`scripts/setup-payments.php`](scripts/setup-payments.php)). Decisión del 15/12/2026: **transferencia bancaria y tarjeta con el TPV virtual de CaixaBank** (sustituye a la del 26/11/2026, que era Stripe).

- **Pendiente:**
  - **Plataforma del TPV:** el banco es CaixaBank. Su TPV virtual lo gestiona Comercia Global Payments, que tiene su propia plataforma (Addon Payments) y en algunos contratos usa Redsys. Hay que preguntar al gestor de CaixaBank qué plataforma lleva el contrato de Zement, si incluye Bizum y qué módulo de PrestaShop 9.2 dan o recomiendan. De eso depende el módulo.
  - **Transferencia:** titular e IBAN de la cuenta de Zement en `company.php` → `bank`, y después `pnpm tienda:payments`.
  - **Pedido:** días de reserva del pedido pagado por transferencia.
  - **Transporte:** ver [Portes](#portes-15122026).

- **Métodos de ejemplo de PrestaShop:** se desactivan (no se desinstalan) el cheque, el contra reembolso y PrestaShop Checkout.
- **Transferencia bancaria** (`ps_wirepayment`), para todos los clientes:
  - Los datos salen de [`company.php`](company.php) → `bank`: titular, IBAN, BIC y banco.
  - TODO: datos reales de la cuenta. Los rellena la empresa.
  - Mientras falte el titular o el IBAN, la transferencia no se ofrece en la caja.
  - El pedido queda «En espera de pago por transferencia» hasta que Zement confirma el cobro en el panel.
  - Los días de reserva del pedido se quedan en el valor por defecto del módulo hasta que se decidan.
  - Si se quiere solo para profesionales: Pago → Preferencias → Restricciones por grupo.
- **Tarjeta con el TPV virtual de CaixaBank:**
  1. Pedir a CaixaBank (Comercia Global Payments) el alta del TPV virtual para comercio electrónico y el módulo para PrestaShop 9.2 de su plataforma (Addon Payments o Redsys, según el contrato). Comprobar que declara compatibilidad con 9.2 antes de instalarlo.
  2. El banco da un entorno de pruebas y uno real, con el número de comercio, el terminal y la clave de firma. Las claves se ponen en el back office del módulo y **nunca van al repositorio**.
  3. Instalar el módulo en Módulos → Gestor de módulos → Subir un módulo (zip del banco o del procesador, nunca de otra fuente).
  4. Probar un pago con las tarjetas de prueba que da el banco, en local y en IONOS.
  5. La pasarela avisa a la tienda del pago con una notificación a una URL pública con HTTPS: en `localhost` no llega, así que el pedido no cambia de estado solo. Se prueba completo al subir la tienda a IONOS.
  6. En producción, cambiar al entorno real con las claves reales.
- `pnpm tienda:payments` informa de los módulos de pago activos además de la transferencia; si no hay ninguno, recuerda instalar el del banco.
- Los medios que da el TPV son tarjeta y, si el banco lo incluye, Bizum (solo España). Los medios locales de otros países (iDEAL, BLIK, Klarna…) no están: ver [`AUDITORIA-COMERCIAL.md`](../../../docs/AUDITORIA-COMERCIAL.md) → C4.

## Portes (15/12/2026)

Se aplican con `pnpm tienda:shipping` ([`scripts/setup-shipping.php`](scripts/setup-shipping.php)), después de `pnpm tienda:catalog`. Las tarifas salen de la hoja de portes que dio Zement (`Zement_Portes_Espana_Europa.xlsx`, consulta del 14/12/2026, salida desde 12600) y están en [`modules/zementshipping/data/shipping.json`](../modules/zementshipping/data/shipping.json). Para cambiar una cifra: editar ese fichero y volver a ejecutar el comando, nunca en el panel.

- **Módulo propio [`zementshipping`](../modules/zementshipping/)** (`ZementShippingRates` hace las cuentas). Los precios de producto no cambian: la tarifa sigue franco fábrica y el porte va aparte.
- **Paquetería** (GLS, tarifa pública por tamaño, clase L):
  - Los envases se reparten en bultos de hasta 30 kg, cada uno entero (dos cubos de 20 kg = dos bultos; un cubo y un bote de 5 kg = uno).
  - Precio = bultos × tarifa del destino + 3 € de recogida una vez, IVA incluido: 25,90 € por bulto a la península, 58,20 € a Baleares, 28,90 € a Portugal, 35,50 € a Euro I (FR, DE, MC), 39,90 € a Euro II y 94,50 € a Euro III.
  - La tienda guarda el neto y suma el IVA de cada cliente (sin IVA fuera de la UE).
  - Sin tarifa, y por tanto sin paquetería: Canarias, Ceuta, Melilla, Madeira, Azores y los países que la hoja deja pendientes (Suiza, Noruega, Reino Unido, Balcanes no UE…).
- **Palé y volumen:** el palé no se vende en la tienda (decisión del 15/12/2026): ni transportista de palé ni precio de palé. La ficha dice solo «Para pedidos de volumen, consulta nuestros descuentos. **Contáctanos**», sin unidades ni mención al palé, y el carrito no avisa al llegar a un palé: quien quiere comprar mucho sin descuento, lo compra (decisión del 15/12/2026). El enlace abre el formulario de contacto con el producto y el envase escritos, y huecos para la cantidad aproximada y la entrega. Se puede seguir comprando por paquetería. Las cotizaciones de palé de la hoja quedan para los comerciales.
- **Porte en el carrito:** sin dirección ni código postal no se supone ningún destino (decisión del 15/12/2026): el transporte dice «Se calcula en la caja» y el total es solo el de los productos. El porte se suma en la caja, con la dirección.
- **Calcula el porte (carrito):** si el cliente quiere verlo antes, el resumen del carrito lleva país y código postal. Se guardan en la cookie del visitante y el porte del resumen pasa a ser el de ese destino (también al cambiar cantidades). Sin tarifa de paquetería (Canarias, Ceuta, Melilla, Azores, Madeira o un país sin grupo), el transporte dice «A presupuesto» en vez de «Gratis» y el aviso ofrece pedir presupuesto. Con dirección de entrega no sale: manda la dirección. En la caja, si la dirección no tiene tarifa (no queda ningún transportista), el paso de envío lo explica encima de los transportistas y ofrece pedir presupuesto. Lo pone el módulo zementshipping (hooks `displayZementShippingEstimate`, en `checkout/_partials/cart-detailed-totals.tpl` del tema, `actionPresentCart` y `displayBeforeCarrier`); `pnpm tienda:shipping` registra los hooks.
- **Tras desplegar** plantillas del módulo: vaciar la caché de Smarty (`pnpm tienda:theme`, y en modo desarrollo también `var/cache/dev/smarty`), o la ficha sigue enseñando el texto anterior.
- **UPS:** no se usa (decisión del 15/12/2026). Su tarifa pública sale de 2 a 10 veces más cara que GLS, no incluye recargos (combustible, recogida, zonas remotas) y cambia de tabla el 20/12/2026. Reino Unido, el único destino que UPS cubre y GLS no, va a presupuesto.
- **Recogida en fábrica:** no es una opción de envío (decisión del 15/12/2026). El carrito y el paso de envío de la caja dicen «¿Prefieres recogerlo en nuestra fábrica de La Vall d’Uixó (Castellón)? **Escríbenos y lo organizamos**», que abre el formulario de contacto con el pedido escrito (unidades, producto y envase) y un hueco para el día. Se acuerda por correo; sin porte. Sin tarifa de paquetería para la dirección, la caja no ofrece transportista y no deja seguir: el cliente pide presupuesto o escribe para recoger.
- **Pesos:** el script pone a cada producto y combinación el peso de su envase según el tamaño de la tarifa («20 kg» → 20, «14+1 kg» → 15). Los litros cuentan como kilos y el rollo de malla como 0 kg. TODO: pesos brutos reales de cada envase.
- **Nombres:** PrestaShop guarda el nombre del transportista en español. La caja lo enseña en el idioma del cliente (hook `actionFilterDeliveryOptionList`), pero los correos y el historial de pedidos lo muestran en español.
- Retira (borrado lógico) los transportistas de demostración y quita el recargo de manipulación. No hay envío gratis (`company.php` → `freeShippingFrom` vacío).
- **Local:** el módulo se monta desde `infra/docker/docker-compose.yml`. Tras actualizar el repositorio, ejecutar `pnpm tienda:up` y después `pnpm tienda:shipping`.
- **Pruebas:** `pnpm test:shipping` comprueba el cálculo con las cifras de la hoja (necesita el contenedor, porque usa su PHP).
- **IONOS:** subir `modules/zementshipping/` y ejecutar el script como los demás.

## Presupuestos de la calculadora (04/12/2026)

- En «Calcula tu proyecto» (`/calculadora`), «Crear presupuesto» genera un PDF numerado (`Z<año>-<n.º>`) de dos tipos: **de Zement** (precios de la tienda con la tarifa y los descuentos por cantidad del cliente, base, IVA y total; válido 30 días, `ZementQuote::VALID_DAYS`) o **para el cliente de un profesional** (sus datos, su margen sobre materiales, su mano de obra por m² y zona y su IVA; su precio de compra no aparece).
- Se descarga al momento y, si se da un correo, se envía con el PDF adjunto (`mails/<iso>/zement_quote`). Los de Zement llevan copia oculta a `PS_SHOP_EMAIL`; los de profesionales no. Límites por visitante: 10 presupuestos por hora y 3 correos por hora.
- Cada presupuesto queda guardado (tabla `zm_zement_quote`) con un enlace secreto: `/presupuesto?q=…` abre el PDF y `&cart=1` pone los materiales en el carrito («Pasar a pedido»). Panel: **Pedidos → Presupuestos**.
- Los precios se calculan en el servidor; el navegador solo manda productos, envases y cantidades.
- Tabla y pestaña: `pnpm tienda:commerce` (`setup-commerce.php`). IONOS: subir `zementcommerce` y ejecutar ese script.
- El emisor del PDF de Zement sale de «Parámetros de la tienda → Contacto → Tiendas» (nombre, dirección, datos de registro) y de `config/company.php`. TODO: razón social, CIF y domicilio (los mismos que faltan en `apps/web/src/data/company.ts`); hasta entonces el PDF solo lleva nombre, teléfono y correo.
- En local no salen correos (el contenedor no tiene servidor de correo): el aviso «No se ha podido enviar el correo» es lo esperado.

## Fichas técnicas por correo (04/12/2026)

- En la ficha del producto, junto a «Descargar ficha técnica», «Enviar por correo» abre un campo de correo: la tienda envía el PDF del idioma de la página como adjunto, desde la dirección de la tienda (`mails/<iso>/zement_sheet`, con enlace al producto). No guarda la dirección del destinatario.
- Límites por visitante (huella de IP cifrada, tabla `zm_zement_sheet_mail`): 5 por hora y 20 al día; y 300 al día en toda la tienda (`ZementSheetMail::LIMITS` y `SHOP_DAILY_LIMIT`).
- Gancho `displayZementSheetShare` (en `catalog/_partials/zement-sheet.tpl`). El formulario va fuera del de compra (bloque `product_attachments` de `catalog/product.tpl`) y los campos apuntan a él con `form="…"`. Funciona sin JavaScript.
- Tabla y gancho: `pnpm tienda:commerce` (`setup-commerce.php`). En local no salen correos, así que el aviso «No se ha podido enviar la ficha» es lo esperado.

## Asistente por WhatsApp (07/12/2026)

- El asistente (`ZementAssistant`) contesta por WhatsApp con la Cloud API de Meta (`ZementWhatsApp`). El webhook es `/module/zementcommerce/whatsapp`: no pasa por la sesión ni por la página de mantenimiento.
- Ajustes en **Módulos → Zement · Venta → Configurar → WhatsApp: asistente**:
  - interruptor «Contestar por WhatsApp»;
  - ID del número de teléfono;
  - token permanente de un usuario del sistema, con el permiso `whatsapp_business_messaging`;
  - clave secreta de la app;
  - token de verificación, que se inventa y se escribe igual en Meta.
- Además necesita la clave de Claude del mismo formulario.
- Alta en Meta: en la app, WhatsApp → Configuración → Webhook, con la URL del webhook y el token de verificación. Después, suscribirse al campo `messages`.
- Seguridad: solo se procesan avisos con la firma de Meta (`X-Hub-Signature-256` con la clave secreta) y del ID de número configurado.
- Conversación:
  - Se guardan 24 horas (la ventana en la que WhatsApp deja contestar sin plantilla) en `zm_zement_wa_message`, con el número cifrado. Después se borran.
  - Meta reenvía avisos: cada mensaje se contesta una sola vez.
  - Solo se lee texto; a audios, fotos y demás se contesta que escriba.
  - Límites del asistente: 30 mensajes por número y hora, y 1500 al día en total.
- Paso al equipo: si el asistente deriva la conversación (precios, pedidos, incidencias, «quiero hablar con una persona»), llega un correo a `PS_SHOP_EMAIL` con el número, el motivo, el resumen y un enlace `wa.me`. Se contesta desde WhatsApp Business.
- Versión de la Graph API: `ZementWhatsApp::GRAPH` (v23.0). Hay que subirla cuando Meta anuncie su retirada.
- Pruebas en local: Meta solo envía a una dirección pública con HTTPS. En modo desarrollo, «API de Meta simulada» manda las respuestas a otra URL para probar sin enviar nada.
- Tabla: `pnpm tienda:commerce` (`setup-commerce.php`), o al guardar el formulario.
- Antes de abrirlo al público: añadir a Meta y la conservación de 24 horas a la política de privacidad (`docs/LEGAL.md`).

## Burbuja del asistente en la tienda (09/12/2026)

- Botón flotante abajo a la derecha (`ZementAssistantBubble`, hook `displayBeforeBodyClosingTag`) en todas las páginas salvo el pago. Solo sale si el asistente puede contestar (clave de API o respuesta simulada).
- Al abrirla se carga el chat (`views/js/assistant-chat.js`) y llama al mismo controlador `/module/zementcommerce/assistant` (POST). Los límites son los del asistente: 30 mensajes por IP y hora, y 1500 al día en total.
- En la ficha de un producto, el chat manda su id y el asistente sabe qué producto se está viendo.
- La conversación se guarda solo en el navegador (`sessionStorage`) mientras dura la pestaña: la tienda no la guarda.
- Paso al equipo: por este chat el equipo no contesta. Debajo de la respuesta salen «Escríbenos» (correo con el resumen ya escrito) y «Llámanos».
- Aviso «te contesta una IA» con enlace a la política de privacidad de la web (`ZEMENT_PRIVACY_URL`, lo guarda `pnpm tienda:commerce`).
- Si hay que activarla o tocarla en el módulo instalado: `pnpm tienda:commerce` registra el hook nuevo.

## Burbuja del asistente en la web de marca (09/12/2026)

- La web (`apps/web`, `AssistantBubble.astro`) usa el mismo controlador de la tienda con `channel: 'web'`: sin token, pero solo desde los orígenes de `ZEMENT_WEB_ORIGINS`. Los guarda `setup-commerce.php` con el origen de `ZEMENT_WEB_URL` y los que se pasen en `ZEMENT_WEB_ORIGINS` (separados por comas). Los límites del asistente son los mismos.
- En la web el asistente piensa en sistemas (dónde va, soporte, acabado → capas en orden) y acaba invitando a la tienda o a la calculadora. Bajo el chat están siempre «Ir a la tienda» y «Calcula tu proyecto», y bajo cada respuesta, los productos que nombra con su enlace estable `/z/p/<clave>`.
- En red local: `docker exec -e ZEMENT_WEB_URL=http://192.168.0.34:4321 -e ZEMENT_WEB_ORIGINS=http://localhost:4321 … setup-commerce.php`. Sin ese origen la web recibe un error y el chat muestra el aviso de «no puedo contestar».
