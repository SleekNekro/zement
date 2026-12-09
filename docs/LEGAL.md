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

## Borrador pendiente: verificación de cuentas profesionales (01/12/2026)

**Pendiente de revisión por la asesoría. No está publicado** en `privacidad.md` ni en la tienda.

Párrafo propuesto para la política de privacidad, en «Qué datos tratamos y para qué»:

> **Cuentas profesionales.** Si pides una cuenta profesional (distribuidor o aplicador), comprobamos tu número de identificación fiscal en VIES, el sistema de la Comisión Europea que confirma los números de IVA intracomunitario; de esa consulta guardamos el resultado, la fecha y el nombre y la dirección que devuelve. Si tu número no está en VIES, puedes enviarnos de forma voluntaria tu certificado de situación censal o tu modelo 036/037, y también, de forma voluntaria, la web o la red social de tu empresa. Usamos estos datos solo para comprobar que eres un profesional del sector y decidir si activamos tu tarifa (base jurídica: aplicación de medidas precontractuales a petición tuya). El documento lo borramos en cuanto aprobamos o rechazamos la solicitud, y como mucho a los 60 días si sigue pendiente; también si borras tu cuenta. El resultado de la verificación y tu web se conservan mientras tengas cuenta profesional.

Puntos para la asesoría:

- Base jurídica: medidas precontractuales (art. 6.1.b RGPD) o interés legítimo en prevenir el uso fraudulento de la tarifa (art. 6.1.f).
- El certificado o el 036/037 de un autónomo contiene datos personales (DNI, domicilio fiscal): confirmar que basta con borrarlo al decidir.
- Plazo de conservación del resultado de VIES y de la web.
- Si hace falta mencionar a la Comisión Europea (VIES) como destinataria del número consultado.

Párrafo propuesto para añadir a continuación (distribuidores y solicitudes para serlo):

> **Distribuidores y solicitudes de distribución.** Si pides una cuenta de distribuidor, te pedimos además el tipo de negocio, la dirección de tu tienda o almacén y una persona de contacto con su teléfono, para comprobar que tu negocio existe antes de activar la tarifa. Si nos pides ser distribuidor de Zement, te pedimos una persona de contacto con su teléfono y por qué te interesa, para estudiar tu solicitud y contestarte; esta solicitud no activa ninguna tarifa. Podemos añadir una nota interna sobre la respuesta. Base jurídica: medidas precontractuales a petición tuya. Conservamos estos datos mientras tengas cuenta profesional o, en una solicitud de distribución, mientras estudiamos y contestamos tu solicitud.

Puntos para la asesoría (distribuidores):

- La persona de contacto y su teléfono pueden ser de un empleado distinto del titular de la cuenta: confirmar el deber de informar (art. 14 RGPD) o si basta con que lo facilite la empresa.
- Plazo de conservación de las solicitudes de distribución contestadas o descartadas y de la nota interna.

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
