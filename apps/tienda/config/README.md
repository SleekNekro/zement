# Configuración de la tienda (PrestaShop)

Ajustes que deben aplicarse igual en local y en IONOS. Registrar aquí cualquier cambio de configuración.

## Área de cliente (16/12/2026)

- **Sin área de profesionales ni descuentos por tipo de cliente:** verificar a cada cliente era demasiado complicado. Todos los clientes pagan el precio público (IVA incluido) y tienen la misma cuenta.
- **Dos tipos de cuenta:** cliente (en la tienda) y administrador o comercial (empleados del panel).
- **Lo que ve el cliente en «Mi cuenta»** (PrestaShop nativo): pedidos y direcciones. Las facturas se hacen en Gespymes, no en PrestaShop (`PS_INVOICE = 0`, ver Circuito operativo del pedido). Los datos fiscales (razón social, CIF / NIF-IVA) van en la dirección de facturación, no en el registro: **modo B2B desactivado** (`PS_B2B_ENABLE = 0`).
- **Área de cliente propia** (módulo [`zementaccount`](../modules/zementaccount/zementaccount.php)), instalada con `pnpm tienda:account` ([`scripts/setup-account.php`](scripts/setup-account.php), idempotente):
  - **Vídeos de aplicación** (`/mi-cuenta/videos`). Se suben en Clientes → Vídeos de aplicación y se guardan fuera de la parte pública, en `var/modules/zementaccount/videos/` (responde 403 si se pide directo). Los entrega el controlador `video` por rangos, solo a clientes con acceso. Si el vídeo pesa más que el límite de subida de PHP, se copia por SFTP a `var/modules/zementaccount/inbox/` y se elige en el formulario.
  - **Acceso a los vídeos:** llega solo cuando un pedido pasa a un estado pagado (`actionOrderStatusPostUpdate`, estados con «pagado»: no un pedido por transferencia sin cobrar). También se concede o se retira a mano en la ficha del cliente (`displayAdminCustomers`); la retirada manual manda sobre las compras. Tabla `zm_zementaccount_access`; sin fila, el acceso se calcula con los pedidos (también los anteriores al módulo).
  - **Mis cálculos y presupuestos** (`/mi-cuenta/calculos`): «Guardar en tu cuenta» de la calculadora guarda el proyecto en el formato del enlace de compartir (tabla `zm_zementaccount_calc`, máximo 30 por cliente); «Abrir» es ese enlace. Lista también los presupuestos de `zm_zement_quote` del cliente.
  - **Perfil de empleado «Comercial»:** clientes, pedidos, presupuestos, servicio al cliente, reglas del carrito y vídeos; productos solo para consultar. Sin precios, reglas de precio del catálogo, configuración ni módulos. El script rehace sus permisos desde `COMMERCIAL_ACCESS`.
  - **Precios:** los cambia el administrador en el panel; la importación del catálogo ya no los pisa (ver [`catalog/README.md`](../catalog/README.md)).
  - **Local:** el contenedor monta `modules/zementaccount`; tras `pnpm tienda:up`, `pnpm tienda:account`. **IONOS:** subir la carpeta del módulo y ejecutar el script por SSH (o instalarlo en Módulos y crear la pestaña y el perfil a mano).
- **Tiendas que ya tenían el área de profesionales:** `pnpm tienda:remove-pro` ([`scripts/remove-pro.php`](scripts/remove-pro.php)) pasa a sus clientes al grupo Cliente, borra los grupos Aplicador y Distribuidor con sus precios específicos, desactiva la regla del −40 %, desinstala `zementpro` (o borra su registro si ya no están sus archivos), desactiva el modo B2B y desengancha el aviso del carrito. Conserva las solicitudes profesionales y sus documentos; con `--purge` los borra (sin vuelta atrás). Después, `pnpm tienda:footer`.
  - **Local:** ejecutarlo antes de `pnpm tienda:up` (el contenedor deja de montar `zementpro`).
  - **IONOS:** ejecutarlo antes de borrar la carpeta `modules/zementpro`.

## Circuito operativo del pedido (fases 3a, 3b y 3d, 16/12/2026)

Especificación «Circuito operativo del pedido» (16/12/2026). Módulo [`zementops`](../modules/zementops/zementops.php), instalado con `pnpm tienda:ops` ([`scripts/setup-ops.php`](scripts/setup-ops.php), idempotente). Las reglas se prueban con `pnpm test:ops` ([`tests/ops-rules.php`](../tests/ops-rules.php)).

- **Estados independientes** por pedido ([`ZementOpsStatus`](../modules/zementops/classes/ZementOpsStatus.php)):
  - pedido;
  - cobro;
  - albarán;
  - factura;
  - contabilidad;
  - compra.
  - «Bloqueado» es una marca aparte, con motivo.
- **Alta:** cada pedido de la web abre su operación en «Pendiente de pago» (`actionValidateOrder`).
  - Un pago que llega ya cobrado (tarjeta) apunta su cobro solo con lo que ha cobrado la pasarela.
  - **Tarjeta que cuadra, autorizada sola** (decisión del 16/12/2026): si la pasarela confirma el pago (estado pagado sin empleado de por medio, al crear el pedido o en su aviso posterior) y el importe coincide al céntimo, el cobro se valida y el pedido se autoriza sin Administración ([`ZementOpsDeliveryRules::canAutoAuthorize`](../modules/zementops/classes/ZementOpsDeliveryRules.php)). Se hace al final de la petición, cuando PrestaShop ya ha apuntado su estado. Si no cuadra, espera a Administración como una transferencia. Interruptor: Módulos → Zement · Circuito de pedidos → Configurar (`ZEMENTOPS_AUTO_AUTHORIZE`, encendido por defecto).
  - Los pedidos anteriores al módulo se dan de alta al instalarlo: los que PrestaShop daba por pagados entran con el cobro apuntado, pendiente de validar.
- **Cobros** (Pedidos → Circuito de pedidos → Ver), solo **Administración**:
  - apuntar cobros: importe, fecha, forma, referencia bancaria, vencimiento, justificante PDF/JPG/PNG en `var/modules/zementops/receipts/`, usuario y fecha;
  - anularlos con motivo (no se borran);
  - validar el cobro, solo con todo cobrado;
  - **autorizar** el pedido, solo con el cobro validado y sin bloqueo.
- **Sin duplicados:**
  - cada paso es un UPDATE condicionado al estado de partida;
  - cada cobro lleva un identificador de formulario único;
  - un doble clic no repite el paso ni el cobro.
- **Al autorizar:**
  - el pedido de PrestaShop pasa a «Pago aceptado» si aún esperaba el pago;
  - se lanza el gancho `actionZementOpsAuthorized`: el módulo crea el albarán de carga y lo envía a fabricación (fase 3b, abajo).
- **Desde PrestaShop:**
  - cancelar o reembolsar el pedido se lleva a la operación;
  - el resto de cambios de estado se apuntan en el historial;
  - la página del pedido muestra los estados y el enlace a la ficha (`displayAdminOrderSide`).
- **Historial** (`zm_zementops_log`): solo se añade. Recoge cambios de estado, cobros, anulaciones, bloqueos, notas y cambios de PrestaShop, con usuario y fecha.
- **Roles** ([`ZementOpsRoles`](../modules/zementops/classes/ZementOpsRoles.php), perfil del empleado → `ZEMENTOPS_PROFILE_ROLES`):

  | Perfil         | Puede                                                                 |
  | -------------- | --------------------------------------------------------------------- |
  | Administración | Cobros, autorización, bloqueos, cancelaciones, albarán y estadísticas |
  | Operaciones    | Consultar, anotar, reenviar a Satine y validar la salida              |
  | Dirección      | Consultar, anotar y estadísticas                                      |
  | Comercial      | Consultar                                                             |
  | SuperAdmin     | Todo                                                                  |

- **Panel general** (fase 3d, [`ZementOpsCounters`](../modules/zementops/classes/ZementOpsCounters.php)): los contadores de la especificación filtran la lista. Una sola definición sirve para contar y para filtrar.
  - Ya cuentan: nuevos, pendientes de pago, cobros por validar, por autorizar, autorizados y bloqueados.
  - Con la fase 3b cuentan también: en fabricación, cargas pendientes y expedidos.
  - Marcarán 0 hasta las fases siguientes: facturas pendientes, pendientes de contabilizar y facturas de proveedor.
  - Las alertas de margen salen apagadas hasta la 3c.
- **Control y estadísticas** (Pedidos → Control y estadísticas, solo Administración, Dirección y SuperAdmin; [`ZementOpsStats`](../modules/zementops/classes/ZementOpsStats.php)):
  - periodo: este mes, mes anterior, este año, últimos 12 meses o fechas a mano ([`ZementOpsPeriod`](../modules/zementops/classes/ZementOpsPeriod.php), con pruebas);
  - cifras: venta neta de producto, pedidos, pedido medio, portes cobrados, abonado, esperando cobro y pendiente de cobrar;
  - ventas por país, cliente y artículo, cobros pendientes e incidencias (bloqueos y avisos a administración);
  - cada tabla se exporta a CSV (punto y coma, para Excel en español).
  - **Venta:** pedido autorizado o más adelante, por fecha del pedido. **Venta neta de producto:** sin IVA, menos descuentos del pedido y abonos, sin portes (como el margen bruto de la especificación). Por artículo, antes de los descuentos del pedido.
  - Pendientes: ventas por tarifa (tabla de tramos) y costes y márgenes (fase 3c).
- **Facturas:** se hacen en **Gespymes**, el programa de gestión de Zement. PrestaShop no emite facturas (`PS_INVOICE = 0`, lo pone `pnpm tienda:ops`), así que «Pago aceptado» no crea ninguna. El estado «Factura» de la operación seguirá al de Gespymes.
- **Pendiente:**
  - **Factura en el área de cliente:** el cliente solo la verá si se sube al pedido el PDF de Gespymes (no hecho aún).
  - **Tarifa aplicada** (unidad, palé combinado, completo, ≥10 palés): TODO, falta la tabla de tramos.
  - **Fases siguientes:** factura (Gespymes no tiene API: cola «pendiente de facturar» y subir su PDF al pedido), contabilidad; 3c proveedores, compras y márgenes (WEB01–04).
  - **Fabricación:** «fecha solicitada» y equivalencia de referencias del fabricante, que pide la especificación, aún no existen en el pedido (TODO).
  - **Correo «Enviado» al cliente:** el número de seguimiento se guarda en el pedido y sale en el albarán adjunto, pero el texto del correo de PrestaShop no lo muestra. El albarán rectificado va a Satine, pero el cliente no lo recibe hasta el correo «Enviado».

### Albarán de carga y Satine (fase 3b, 16/12/2026)

- **Al autorizar** (a mano o sola, con tarjeta), [`ZementOpsDelivery`](../modules/zementops/classes/ZementOpsDelivery.php) crea **un único albarán** por pedido: número propio `AC<año>-<n.º>` (serie anual sin huecos, tabla `zm_zementops_sequence`), foto de las líneas del pedido (`zm_zementops_delivery_line`) y peso estimado. Albarán → «Generado».
- **Envío a Satine** ([`ZementOpsFactory`](../modules/zementops/classes/ZementOpsFactory.php)): correo interno en español (`mails/es/zementops_factory`) con el pedido de fabricación, el albarán en PDF **sin precios** ([`ZementOpsDeliveryPdf`](../modules/zementops/classes/ZementOpsDeliveryPdf.php)) y un **enlace secreto** para ese pedido. Si sale bien: albarán «Enviado», pedido «Enviado a fabricación» y el pedido de PrestaShop pasa a **«Preparación en curso»**, cuyo correo al cliente lleva el albarán adjunto.
  - Correo de Satine: `config/company.php` → `factory` (lo aplica `pnpm tienda:ops`) o Módulos → Zement · Circuito de pedidos → Configurar. TODO: el correo real. Sin correo, el albarán se genera, no se envía y llega un aviso a la tienda.
  - Si el correo falla, queda en el historial y la ficha avisa; **Reenviar a Satine** lo repite con un enlace nuevo (el anterior deja de servir). Un pedido autorizado sin albarán (por un fallo) tiene el botón **Generar el albarán y enviarlo a Satine**.
- **Enlace de Satine** (`/module/zementops/satine?t=…`, [`controllers/front/satine.php`](../modules/zementops/controllers/front/satine.php)): sin usuario ni contraseña; el código tiene 64 caracteres al azar y solo se guarda su huella (HMAC con `_COOKIE_KEY_`). Página propia fuera del tema, `noindex`, `Referrer-Policy: no-referrer`, sin JavaScript y pensada para el móvil. Muestra destino, transporte y productos (sin precios ni correo del cliente) y el paso que toca:
  1. **Recibido** → pedido «En preparación».
  2. **Carga preparada**: cantidades reales por línea (vienen escritas), bultos y peso → pedido «Carga confirmada». Si alguna cantidad no coincide, aviso por correo a la tienda.
  3. **Salida**: foto o PDF del albarán firmado (`var/modules/zementops/signed/`), fecha de salida y seguimiento. Si la carga coincidía, **la salida se valida sola**: albarán «Firmado y salida validada», pedido «Expedido», seguimiento en el pedido y PrestaShop pasa a **«Enviado»**, cuyo correo lleva el albarán actualizado y el firmado. Con diferencias, la valida Administración u Operaciones en la ficha (**Validar la salida**, con nota).
- **Rectificar** (ficha → **Rectificar el albarán**, con motivo; Administración u Operaciones): se puede mientras la salida no esté validada y el pedido no esté cancelado. El albarán vigente queda **anulado** (no se borra: sigue en la ficha, con su PDF, motivo, quién y cuándo) y se emite otro con número nuevo y las líneas del pedido tal y como estén, que dice en el PDF a cuál rectifica. Va a Satine con el asunto «Albarán RECTIFICADO …» y un enlace nuevo; el antiguo solo muestra «Este albarán está anulado» y no deja confirmar nada. El pedido vuelve a «Enviado a fabricación» y empieza los pasos de nuevo. Si cambian productos, cantidades o dirección, se corrigen antes en el pedido de PrestaShop.
- **Recordatorio de pedidos en marcha** ([`ZementOpsReminders`](../modules/zementops/classes/ZementOpsReminders.php)): cada día laborable, desde las 8:00, un correo a la tienda con los pedidos que tiene Satine. Arriba, los que llevan parados en un paso más días laborables de la cuenta, con qué preguntar en el almacén; abajo, los que van en plazo. Sin pedidos en marcha no se envía. La ficha muestra el mismo aviso («Satine no ha confirmado que lo tiene · 2 días laborables»).

  | Paso parado                        | Avisa a partir de | Qué hacer                                            |
  | ---------------------------------- | ----------------- | ---------------------------------------------------- |
  | No ha llegado a Satine             | el mismo día      | Revisar el correo de fabricación y reenviar          |
  | Sin confirmar que lo tienen        | 1 día laborable   | Preguntar en el almacén si les ha llegado            |
  | Carga sin preparar                 | 3 días laborables | Preguntar cuándo estará lista                        |
  | Carga lista sin salir              | 2 días laborables | Preguntar cuándo sale y que suban el albarán firmado |
  | Salida con diferencias sin validar | 1 día laborable   | Ajustar el pedido y validar la salida                |
  - Los plazos son de partida (TODO: confirmarlos con Satine) y se cambian en Módulos → Zement · Circuito de pedidos → Configurar, donde también se apaga.
  - Lo lanza la primera visita al panel del día. Para que llegue aunque nadie entre, programar en el hosting una visita diaria (p. ej. a las 8:30) al enlace que muestra esa pantalla y `pnpm tienda:ops` (`/module/zementops/remind?k=…`; la clave sale de `_COOKIE_KEY_`). Aunque coincidan los dos, sale un solo correo al día.
  - Correo de pruebas: en local todo va a Mailpit (`pnpm tienda:mail`, http://localhost:8025) y el correo de Satine es `fabrica@zement.test`; los reales se ponen al subir a producción.

- **Cancelar** un pedido que Satine ya tiene le envía un aviso (`zementops_factory_cancel`) y su enlace muestra «Pedido cancelado».
- **Adjuntos:** gancho `actionEmailSendBefore` en los correos `preparation` y `shipped` de PrestaShop; el PDF va en el idioma del pedido ([`ZementOpsDeliveryStrings`](../modules/zementops/classes/ZementOpsDeliveryStrings.php), 8 idiomas).
- **Pruebas:** `pnpm test:ops` cubre la autorización automática, las diferencias de carga, el orden de los pasos, el número, cuándo se puede rectificar y los plazos del recordatorio (días laborables). Probado el 16/12/2026 en la tienda local (con el correo desviado a Mailpit): tarjeta que cuadra, tarjeta que no cuadra (no se autoriza), transferencia con diferencia y validación a mano, cancelación con aviso a Satine, rectificación (enlace antiguo anulado, PDF con «Rectifica al…», bloqueo con la salida validada) y recordatorio (un solo correo al día, desde el panel o la tarea programada).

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

## Menú de la cabecera (01/12/2026)

- **«☰ Compra por familia»** (módulo `zementhome`, gancho `displayTop`, el primero; plantilla `family-menu.tpl`) sustituye al menú lateral de Hummingbird: familias en el orden de `catalog.json`, con sus subfamilias visibles y su número de productos. Está en todas las páginas, a la izquierda del logotipo; se cachea por idioma y lo vacían los cambios de catálogo.
- Es un `<details>`: funciona sin JavaScript; con él, Escape lo cierra (y devuelve el foco al botón) y también un clic fuera. Escritorio: panel bajo la cabecera, en 2 o 4 columnas. Móvil: solo el icono, panel a una columna con desplazamiento y, al final, sobre fondo oscuro, lo que llevaba el menú lateral: idioma, moneda, teléfono, «Calcula tu proyecto» y «Volver a la web» (el tema pasa ahí los bloques `_desktop_*` de la barra superior).
- **ps_mainmenu** queda instalado pero **desenganchado de `displayTop`**: lo hace `pnpm tienda:home` (`setup-home.php`), que además engancha `zementhome` a `displayTop` en primera posición. Para volver al menú lateral: enganchar `ps_mainmenu` a `displayTop`, quitar de ahí `zementhome` y recuperar la plantilla `theme/zement/modules/ps_mainmenu/ps_mainmenu.tpl` del historial de Git.
- **Subfamilias como filtro** (módulo `zementcommerce`, `ZementSubfamilies.php`): una subfamilia no tiene página propia; se ve en la de su familia con `?sub=<clave>` y el filtro «Gama» marcado (el servidor ya pinta la página filtrada; con JavaScript cambia sin recargar y actualiza la dirección). Las URL antiguas de subfamilia redirigen con 301; el menú, las migas de pan, «Volver a…» de la ficha y `z/c/<subfamilia>` llevan a la familia filtrada.
- IONOS: subir `zementhome` y `zementcommerce`, ejecutar `setup-home.php` y `setup-commerce.php` (registra los ganchos nuevos) y vaciar la caché.
- **En local**, `ZEMENT_WEB_URL` y `ZEMENT_WEB_ORIGINS` vienen del contenedor (`infra/docker/.env`, por defecto `http://localhost:4321`), así que `pnpm tienda:home`, `tienda:commerce`, `tienda:footer` y `tienda:settings` usan siempre la misma dirección. Para la red local, poner la IP en `.env` y arrancar otra vez el contenedor (README, «Probar en el móvil»).

## Pie

- Script [`scripts/setup-footer.php`](scripts/setup-footer.php) (`pnpm tienda:footer`, 26/11/2026). Rehace los bloques de `ps_linklist` cada vez que se ejecuta:
  - **Productos:** las 8 familias en el orden del catálogo.
  - **Zement:** Sistema, Tu proyecto, Contacto y Web de la web de marca.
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
- Correo de la tienda: info@zement.es (`config/company.php`) como remitente, contacto «Servicio al cliente» y destino de los avisos. Para que los correos salgan de verdad (pedidos, fichas técnicas, presupuestos) hay que configurar el SMTP de ese buzón en el panel de IONOS:
  1. Parámetros avanzados → Correo electrónico → «Configurar manualmente los parámetros SMTP».
  2. Servidor `smtp.ionos.es`, usuario `info@zement.es`, la contraseña del buzón (se escribe a mano en el panel, no se guarda en el repositorio), cifrado SSL y puerto 465 (o TLS y 587).
  3. Guardar y «Enviar un correo de prueba» a una dirección propia.
  4. Probar una ficha técnica («Enviar por correo» en un producto) y un presupuesto de `/calculadora`, y mirar también la carpeta de spam. Si llegan como spam, revisar SPF y DKIM del dominio en IONOS.
- **Correos de PrestaShop (pedido, pago, cuenta…):** `pnpm tienda:mails` ([`scripts/setup-mails.php`](scripts/setup-mails.php)) los regenera en los 8 idiomas con la marca y el tono de Zement. Es lo mismo que el botón «Generar» de Diseño → Tema de email; hay que repetirlo tras actualizar PrestaShop o tocar los textos.
  - **Textos** ([`translations/emails.php`](translations/emails.php)): español de tú, como el resto de la tienda, y sin «descargue su factura desde nuestra tienda» en ningún idioma (las facturas se hacen en Gespymes). Los demás idiomas mantienen el trato formal del paquete de idioma.
  - **Color y pie:** el tema «modern» trae fijo el azul de PrestaShop y no usa el ajuste «Color» del panel. `zementcommerce` lo cambia por el azul marino de Zement (`#172b3b`) y quita «Powered by PrestaShop» al generar las plantillas (`ZementMailBrand`, gancho `actionGetMailLayoutTransformations`).
- En local (Docker) no hay servidor de correo: los envíos fallan con «Mailer Error … sendmail» en el registro, y eso es lo esperado.

## Descuentos y cupones

Norma de Zement (01/12/2026): **un solo descuento por línea, siempre el mayor**.

- **Palé:** en `catalog.json` → `discounts.pallet`, aplicado con `pnpm tienda:catalog`. Hoy sin descuento en la tienda: el precio de palé lo envían los comerciales (15/12/2026). No hay descuentos por tipo de cliente (16/12/2026).
- **Cupones a medida** (para un cliente, una obra o una feria): los crea Zement en el panel, en **Catálogo → Descuentos → Añadir nueva regla del carrito**.
  - **Información:**
    - nombre (lo ve el cliente en el carrito);
    - **código** (sin código, la regla se aplica sola a todos los carritos);
    - cliente concreto si es para uno solo;
    - fechas;
    - cantidad total y por cliente.
  - **Condiciones:** importe mínimo si lo hay. En «Restricciones», dejar **«Compatibilidad con otras reglas del carrito»** desactivada (no acumulable con otros cupones).
  - **Acciones:** un **porcentaje** sobre el pedido, sobre un producto o sobre productos seleccionados. No hace falta marcar «Excluir productos rebajados».
- **El mayor descuento, automático** (módulo `zementcommerce`, [`ZementBestDiscount.php`](../modules/zementcommerce/ZementBestDiscount.php)): un cupón de porcentaje solo completa cada línea hasta su porcentaje, contado sobre el precio sin rebajas; nunca se suma al de palé.
  - Palé (−22 %) con cupón −15 % → paga −22 % (el cupón sale a 0,00 €).
  - Palé (−22 %) con cupón −30 % → paga −30 %.
  - Cupones de **importe fijo, envío gratuito o regalo**, y «el producto más barato»: siguen el cálculo normal de PrestaShop y se suman al de palé. Para que no se sumen, marcar en ellos «Excluir productos rebajados».
- **Cómo se ve:** el campo «Código promocional» aparece en el carrito en cuanto existe al menos un cupón activo; sin cupones, no se muestra.
- **Envío gratuito:** no se ofrece (decisión del 15/12/2026; `freeShippingFrom` en [`company.php`](company.php) vacío).
- Comprobado el 01/12/2026 en la tienda local con cupones de prueba del −15 % y −30 % (borrados después), como cliente sin cuenta: los tres casos de arriba con el palé de Mittel 0,2 Aqua Mix.

## Herramientas de venta (fase 1 de la auditoría comercial)

- Módulo propio [`zementcommerce`](../modules/zementcommerce/). Se instala con `pnpm tienda:commerce`, que primero genera `modules/zementcommerce/data/commerce.json` con `catalog/scripts/build_commerce.py`. Incluye:
  - **Miniaturas:** tipo de producto, formato y dato clave de la ficha.
  - **Ficha de producto:**
    - sellos EN 13813 y EN 13501-1;
    - calculadora de cantidades;
    - «Complete su sistema», con las cantidades de cada capa.
  - **Portada:** asesor «¿Qué va a hacer?».
  - **Barra superior:** enlaces «Volver a la web» (portada) y «Calcula tu proyecto», en cada idioma; en móvil, al final del menú «Compra por familia».
- **Datos:** [`catalog/commerce.json`](../catalog/commerce.json): consumos y envases, sistemas, productos relacionados y proyectos.
  - Cada cifra lleva la frase de la ficha de la que sale.
  - Cuando la ficha da un intervalo, se toma el valor que pide más producto.
- **Sistemas:** solo los que dicen la web o las fichas: microcemento (Z.01-Z.04), revestimiento de arena para piscinas (ficha de Zement Dune Fix) y efecto metálico.
- **Productos relacionados:** son los accesorios nativos de PrestaShop, que la ficha muestra en «También podría interesarle».
- **Enlaces estables para la web de marca:**
  - `/<idioma>/z/p/<clave de producto>` y `/<idioma>/z/c/<clave de familia>` redirigen a la ficha o la familia.
  - La web (`systems.json`, `data/home.ts` y las traducciones) ya los usa: los identificadores de PrestaShop cambian entre instalaciones.
- **Rutas de la web por idioma** (pie, privacidad, condiciones): [`web-routes.php`](web-routes.php), copia de las rutas de `apps/web`. Si cambian allí, hay que cambiarlas aquí.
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
  - Devoluciones: 14 días, envío a cargo del cliente (17/12/2026). El plazo de entrega aparece solo cuando `company.php` lo tenga (hoy es TODO).
- **Formatos y precios** (`catalog.json`, `pnpm tienda:catalog`): los de la tarifa. Sin precio de palé en la tienda: se pide a los comerciales (15/12/2026).
- **Traducciones que faltaban:** [`translations/missing.php`](translations/missing.php) recoge las cadenas de Hummingbird que no traen los paquetes de idioma.
  - Hoy cubre el teléfono de la cabecera y el buscador.
  - TODO: faltan unas 170 en DE, NO y FI, 140 en FR y 130 en PL, sobre todo etiquetas para lectores de pantalla.

## Formas de pago

Se aplican con `pnpm tienda:payments` ([`scripts/setup-payments.php`](scripts/setup-payments.php)). Decisión del 15/12/2026: **transferencia bancaria y tarjeta con el TPV virtual de CaixaBank** (sustituye a la del 26/11/2026, que era Stripe).

- **Pendiente:**
  - **Plataforma del TPV:** el banco es CaixaBank. Su TPV virtual lo gestiona Comercia Global Payments, que tiene su propia plataforma (Addon Payments) y en algunos contratos usa Redsys. Hay que preguntar al gestor de CaixaBank qué plataforma lleva el contrato de Zement, y qué módulo de PrestaShop 9.2 dan o recomiendan. De eso depende el módulo. Sin Bizum (decisión del 17/12/2026).
  - **Transferencia:** titular e IBAN de la cuenta de Zement en `company.php` → `bank`, y después `pnpm tienda:payments`.
  - **Pedido:** el pedido pagado por transferencia se reserva 3 días laborables y, si no llega el importe, se anula (17/12/2026; así figura en las condiciones de venta). TODO: la tienda aún no lo anula sola.
  - **Transporte:** ver [Portes](#portes-15122026).

- **Métodos de ejemplo de PrestaShop:** se desactivan (no se desinstalan) el cheque, el contra reembolso y PrestaShop Checkout.
- **Transferencia bancaria** (`ps_wirepayment`), para todos los clientes:
  - Los datos salen de [`company.php`](company.php) → `bank`: titular, IBAN, BIC y banco.
  - TODO: datos reales de la cuenta. Los rellena la empresa.
  - Mientras falte el titular o el IBAN, la transferencia no se ofrece en la caja.
  - El pedido queda «En espera de pago por transferencia» hasta que Zement confirma el cobro en el panel.
  - Los días de reserva del pedido se quedan en el valor por defecto del módulo hasta que se decidan.
- **Tarjeta con el TPV virtual de CaixaBank:**
  1. Pedir a CaixaBank (Comercia Global Payments) el alta del TPV virtual para comercio electrónico y el módulo para PrestaShop 9.2 de su plataforma (Addon Payments o Redsys, según el contrato). Comprobar que declara compatibilidad con 9.2 antes de instalarlo.
  2. El banco da un entorno de pruebas y uno real, con el número de comercio, el terminal y la clave de firma. Las claves se ponen en el back office del módulo y **nunca van al repositorio**.
  3. Instalar el módulo en Módulos → Gestor de módulos → Subir un módulo (zip del banco o del procesador, nunca de otra fuente).
  4. Probar un pago con las tarjetas de prueba que da el banco, en local y en IONOS.
  5. La pasarela avisa a la tienda del pago con una notificación a una URL pública con HTTPS: en `localhost` no llega, así que el pedido no cambia de estado solo. Se prueba completo al subir la tienda a IONOS.
  6. En producción, cambiar al entorno real con las claves reales.
- `pnpm tienda:payments` informa de los módulos de pago activos además de la transferencia; si no hay ninguno, recuerda instalar el del banco.
- **Pagos y transportistas:** PrestaShop guarda qué formas de pago se ofrecen con cada transportista. Un transportista creado por script no recibe ninguna, y entonces la caja dice «no hay métodos de pago disponibles». `pnpm tienda:payments` y `pnpm tienda:shipping` permiten cada módulo de pago instalado, activo o no, con todos los transportistas en uso ([`scripts/PaymentCarriers.php`](scripts/PaymentCarriers.php)). Si se instala el módulo del TPV, hay que volver a pasar `pnpm tienda:payments`.
- Los medios que da el TPV son tarjeta y, si el banco lo incluye, Bizum (solo España). Los medios locales de otros países (iDEAL, BLIK, Klarna…) no están: ver [`AUDITORIA-COMERCIAL.md`](../../../docs/AUDITORIA-COMERCIAL.md) → C4.

## IVA intracomunitario (17/12/2026)

Decisión de Zement: las empresas de otro país de la UE con NIF-IVA válido compran al **0 %** (inversión del sujeto pasivo); el resto, al 21 % español. Se instala con `pnpm tienda:vat` ([`scripts/setup-vat.php`](scripts/setup-vat.php)); las reglas se prueban con `pnpm test:vat`.

- **Módulo propio [`zementvat`](../modules/zementvat/):**
  - Se engancha a `actionTaxManager`, el gancho del núcleo para elegir el impuesto de una dirección. `taxManager` es solo un alias: registrarlo crea un gancho que el núcleo no consulta.
  - Va sin IVA si la dirección de entrega (`PS_TAX_ADDRESS_TYPE`) es de otro país de la UE y el NIF-IVA es válido en VIES. Vale el de la dirección de entrega o, si no lo tiene, el de la de facturación del mismo país. Sin IVA van los productos y el porte.
  - No vale en España, fuera de la UE (Noruega, Suiza, Reino Unido…), sin NIF-IVA ni con un NIF-IVA de un país distinto al del destino ([`ZementVatRules`](../modules/zementvat/ZementVatRules.php)).
- **VIES** ([`ZementVies`](../modules/zementvat/ZementVies.php), servicio de la Comisión Europea):
  - Cada número se consulta una vez y se guarda en `zement_vat_check`: si es válido, 30 días; si no lo es, 1 día.
  - Si VIES no responde, se cobra el IVA y se vuelve a intentar a los 15 minutos. Nunca se quita el IVA sin una respuesta positiva.
  - La primera consulta puede tardar unos segundos (5,5 s en la prueba del 17/12/2026).
- **Formulario de dirección:** si VIES dice que el NIF-IVA no es válido, el campo lo marca y no deja guardar hasta corregirlo o vaciarlo. Si VIES no responde, se guarda. El número se guarda en mayúsculas y sin espacios.
- **Resumen del carrito y de la caja** (`displayCheckoutSummaryTop`), en los 8 idiomas:
  - Si va sin IVA, avisa: «Compra sin IVA (0 %): inversión del sujeto pasivo, NIF-IVA …».
  - Si VIES no ha respondido, avisa de que de momento se cobra el 21 %.
- **Etiquetas de precio** (`actionPresentProduct`, `actionPresentProductListing`, `actionPresentCart`): para un cliente exento, «IVA incl.» pasa a «sin IVA» en fichas, listados y carrito, y el total de la caja a «Total (sin IVA)». Usa las cadenas «(tax excl.)» y «Total (tax excl.)» de [`translations/zement.php`](translations/zement.php). La ficha no repite el precio sin IVA cuando ya es el mismo ([`product-prices.tpl`](../theme/zement/templates/catalog/_partials/product-prices.tpl)).
- **Pedido** (`actionValidateOrder`): el pedido exento lleva una nota privada, visible en el panel, para quien facture:
  - Factura en Gespymes al 0 % con el NIF-IVA del cliente y la mención «Entrega intracomunitaria exenta (art. 25 de la Ley 37/1992 del IVA)».
  - Declarar la venta en el modelo 349.
  - La factura y el modelo 349 siguen fuera de la tienda: Gespymes no tiene API y la declaración la presenta la gestoría.
- **IONOS (pendiente, sin tocar sin autorización):** subir `modules/zementvat`, instalarlo desde Módulos o con `setup-vat.php`, y comprobar que el hosting deja salir peticiones a `ec.europa.eu`. Sin salida a VIES, la tienda cobra siempre el IVA.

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

- En «Calcula tu proyecto» (`/calculadora`), «Crear presupuesto» genera un PDF numerado (`Z<año>-<n.º>`) de dos tipos: **de Zement** (precios públicos de la tienda, base, IVA y total; válido 30 días, `ZementQuote::VALID_DAYS`) o **para el cliente de un profesional** (sus datos, su margen sobre materiales, su mano de obra por m² y zona y su IVA; su precio de compra no aparece).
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
- En red local, `ZEMENT_WEB_URL` con la IP en `infra/docker/.env`; `ZEMENT_WEB_ORIGINS` (por defecto `http://localhost:4321`) deja usar el asistente también desde la web en `localhost`. Sin el origen correcto la web recibe un error y el chat muestra el aviso de «no puedo contestar».
