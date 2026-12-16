# Textos legales: estado y pendientes

> Borradores redactados el 25/11/2026 para Zement, en español e inglés. **No son definitivos**:
> deben revisarlos la asesoría legal y la fiscal antes de publicar la web y la tienda.

## Dónde están

| Página               | Español                  | Inglés               | Fuente                                |
| -------------------- | ------------------------ | -------------------- | ------------------------------------- |
| Aviso legal          | `/aviso-legal/`          | `/en/legal-notice/`  | `apps/web/src/content/legal/{es,en}/` |
| Privacidad           | `/privacidad/`           | `/en/privacy/`       | ídem                                  |
| Cookies              | `/cookies/`              | `/en/cookies/`       | ídem                                  |
| Condiciones de venta | `/condiciones-de-venta/` | `/en/terms-of-sale/` | ídem                                  |

Las mismas cuatro páginas existen también en DE, FR, IT, PL, NO y FI (`apps/web/src/content/legal/<idioma>/`), con su dirección traducida (p. ej. `/de/datenschutz/`). Son traducciones del borrador: cualquier cambio legal se hace primero en español y después en el resto.

- Los datos de la empresa se escriben una sola vez en `apps/web/src/data/company.ts` → `legal` y se insertan en los cuatro textos mediante marcadores `{{clave}}`.
- Mientras `draft: true`, la página muestra un aviso de «Borrador pendiente de revisión legal». Cambiar a `false` tras la validación.
- Enlazadas desde el pie de todas las páginas y desde la casilla de privacidad del formulario.

## Base normativa usada

- LSSI-CE (Ley 34/2002): art. 10 (identificación) y art. 22.2 (cookies).
- RGPD (UE 2016/679) y LOPDGDD (Ley Orgánica 3/2018).
- RDL 1/2007 (consumidores): desistimiento de 14 días (arts. 102–108), excepciones (art. 103) y garantía de 3 años (art. 120).
- Conservación: Código de Comercio art. 30 (6 años) y Ley General Tributaria art. 66 (4 años).

## Datos que faltan (company.ts → legal)

Razón social, CIF, domicilio social, inscripción registral, correo de privacidad, dominios de web y tienda, pasarela de pago y transportista.

## Decisiones pendientes para la asesoría

1. Plazo de conservación de las consultas no convertidas en cliente.
2. Mecanismo de transferencia internacional de Cloudflare y Anthropic (Marco UE-EE. UU. o cláusulas tipo) y ubicación de la pasarela y el transportista.
3. IVA en ventas a Europa (ventanilla única OSS; inversión del sujeto pasivo para profesionales).
4. Costes de devolución en el desistimiento.
5. Si los productos tintados a medida quedan excluidos del desistimiento (art. 103.c).
6. Plazos de comunicación de incidencias (particulares y profesionales).
7. Condiciones profesionales: pedido mínimo, pago a plazo o transferencia, envíos en palé.
8. Adhesión o no a la Junta Arbitral de Consumo.

## Área de cliente (16/12/2026)

Se retira el área de profesionales (verificación en VIES, documento y solicitudes de distribución): el borrador de privacidad que había para ella ya no hace falta. La privacidad y las condiciones de venta (8 idiomas) se han adaptado: la cuenta sirve para pedidos, facturas y direcciones, los datos fiscales solo se piden para facturar a una empresa y el precio es el mismo para todos. Las solicitudes profesionales que ya existían se conservan hasta decidir su borrado (`pnpm tienda:remove-pro --purge`); **punto para la asesoría:** plazo de conservación o borrado de esas solicitudes y de sus documentos.

## Anthropic (Claude): foto del soporte y asistente (07/12/2026)

La foto del soporte de la calculadora y el asistente de la tienda mandan la foto y los mensajes del cliente a la API de Anthropic (EE. UU.). Están en la política de privacidad (sección «Foto del soporte y asistente de la tienda» y tabla de encargados). Puntos para la asesoría:

- Contrato de encargo del tratamiento (DPA) con Anthropic y mecanismo de transferencia (punto 2).
- Plazo durante el que Anthropic conserva las peticiones de la API según sus condiciones vigentes (marcado como TODO en el texto) y que no las usa para entrenar.
- Base jurídica: medidas precontractuales (art. 6.1.b) o consentimiento al usar la foto o el asistente.
- Observaciones de la calculadora (hecho el 07/12/2026, sin publicar): el cliente puede escribir texto libre por zona. Si pulsa «Revisar con Asistente», ese texto va a la API de Anthropic; si crea un presupuesto, se guarda con él (aparece en el PDF). La política de privacidad debe citar las observaciones junto a la foto y el asistente, y recordar que no hace falta poner datos personales en ellas.
- WhatsApp (hecho en la tienda el 07/12/2026, sin publicar):
  - Añadir a Meta (WhatsApp Business Platform) como encargado, y el número de teléfono y los mensajes como datos tratados.
  - La conversación se guarda en la tienda 24 horas, con el número cifrado, para que el asistente tenga el contexto. Después se borra. La política dice hoy que Zement no conserva la conversación del asistente: hay que ajustarlo.
  - Si el asistente deriva al equipo, el número y un resumen llegan por correo a info@zement.es.
- Burbuja del asistente en la tienda (hecha el 09/12/2026, sin publicar): el chat sale en todas las páginas de la tienda. Los mensajes van a la API de Anthropic y la conversación solo se guarda en el navegador del cliente mientras dura la pestaña. El aviso del chat enlaza a la política de privacidad: comprobar que la sección del asistente cubre este uso.
- Burbuja del asistente en la web de marca (hecha el 09/12/2026, sin publicar): el mismo chat en todas las páginas de la web; los mensajes van a la tienda y de ahí a la API de Anthropic. La conversación solo se guarda en el navegador. El aviso del chat enlaza a la política de privacidad de la web.

## Pendientes técnicos

- **Cookie `PHPSESSID` de la tienda:** en el entorno local caduca en 2083. En IONOS debe ser de sesión (`session.cookie_lifetime = 0`).
- **Tienda (PrestaShop):** sus páginas legales propias (CMS) deben mostrar estos mismos textos o enlazar a ellos, y la casilla de aceptación de condiciones del checkout debe apuntar a las condiciones de venta.
- **Turnstile:** confirmar con la configuración final de Cloudflare que no instala cookies de seguimiento.
