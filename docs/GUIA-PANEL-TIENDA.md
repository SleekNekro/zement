# Guía rápida del panel de la tienda

## Direcciones

- **Tienda** (lo que ve el cliente): http://192.168.0.34:8090
- **Panel** (para gestionarla): http://192.168.0.34:8090/admin-dev/

Las dos funcionan solo en la red de la oficina, con el ordenador de desarrollo encendido. Cuando la tienda se publique, tendrá otras direcciones.

Entra con tu correo y tu contraseña. Todo lo de esta guía está en el menú de la izquierda, bloque **Vender**.

## Antes de nada: lo que NO se toca

Los **productos, familias y precios** se cargan desde un archivo y cada carga **borra los cambios hechos a mano**. Así que:

- ❌ No cambies nombres, textos, fotos, precios ni formatos de productos.
- ❌ No actives, desactives ni borres productos o familias.
- ❌ No pongas descuentos en **Clientes → Grupos** ni en la ficha de un producto.
- ❌ No uses **Catálogo → Descuentos → Reglas de precio del catálogo**.

Para cualquiera de estas cosas, **pídeselo al equipo técnico**.

---

## Clientes

**Clientes → Clientes**

- **Buscar**: escribe en la fila de filtros y pulsa **Buscar**.
- **Ver**: pulsa en el cliente.
- **Corregir datos**: **Editar**.
- **Bloquear la cuenta**: pulsa la marca verde de estado (se pone roja).
- **Contraseña olvidada**: el cliente la cambia en la tienda con «¿Olvidaste tu contraseña?».

## Profesionales

**Clientes → Solicitudes profesionales**

Llega un correo cada vez que alguien pide cuenta profesional.

1. Pulsa **Ver**.
2. Mira la columna **Verificación**:
   - **Verificada en VIES**: el CIF existe. Comprueba que el nombre coincide con la empresa.
   - **Manual** o **Manual · documento**: compruébalo tú (web, Google Maps, documento adjunto).
3. Pulsa **Aprobar** o **Rechazar**. El cliente recibe un correo.

| Tipo         | Descuento | Para quién                            |
| ------------ | --------- | ------------------------------------- |
| Aplicador    | −12 %     | Quien aplica el producto en obra      |
| Distribuidor | −40 %     | Solo tiendas y almacenes que revenden |

- **Retirar**: quita el descuento a alguien ya aprobado.
- **«Quiero ser distribuidor»**: no da descuento. Contesta a la empresa y márcala como **contestada** o **descartada**.

## Cupones y promociones

**Catálogo → Descuentos → Reglas del carrito → Añadir nueva regla del carrito**

1. **Información**
   - **Nombre**: lo que verá el cliente (ej.: «Feria −10 %»).
   - **Código**: lo que escribirá el cliente (ej.: `FERIA10`). **Vacío = se aplica solo a todos.**
2. **Condiciones**
   - Fechas de inicio y fin.
   - Cliente concreto, si es solo para uno.
   - Cuántas veces se puede usar (en total y por cliente).
   - Deja **desactivada** «Compatibilidad con otras reglas del carrito».
3. **Acciones**
   - **Porcentaje (%)** y el número.
   - Sobre el pedido o sobre productos concretos.
4. **Guardar**.

**Cómo se cuenta:** nunca se suman descuentos; el cliente paga el mayor. Con un cupón del −15 %, un aplicador (−12 %) paga −15 %, y un distribuidor (−40 %) sigue pagando −40 %.

**Cuidado:** usa siempre **porcentaje**. Si haces un cupón de **euros fijos** o de **envío gratis**, marca **«Excluir productos rebajados»**, o se sumará a los otros descuentos.

**Pruébalo** antes de anunciarlo: abre la tienda en una ventana privada, mete un producto en el carrito y escribe el código.

**Quitarlo**: pulsa la marca verde de estado. Mejor desactivar que borrar.

## Pedidos

**Pedidos → Pedidos** → pulsa el pedido → cambia el estado → **Actualizar estado**.

⚠️ Casi todos los estados mandan un correo al cliente.

| Estado                              | Cuándo                 |
| ----------------------------------- | ---------------------- |
| En espera de pago por transferencia | Lo pone la tienda sola |
| Pago aceptado                       | Ha llegado el dinero   |
| Preparación en curso                | Empiezas a prepararlo  |
| Enviado                             | Sale de fábrica        |
| Entregado                           | El cliente lo tiene    |
| Cancelado                           | Se anula               |

## Precios, para saberlo

- Los precios son **sin IVA** y **en fábrica** (el transporte va aparte).
- Palé y volumen: **el palé no se vende en la tienda** ni se anuncia. La ficha invita a «consultar descuentos por volumen»; la consulta llega como mensaje de contacto (producto, envase, cantidad aproximada y entrega) y el comercial contesta con su precio.
- Productos sin precio: muestran «Solicitar presupuesto». Es normal.

## Aún no funciona

- Pago con tarjeta y por transferencia.
- Transportes reales (ahora puede salir «Envío: Gratis»).
- Envío de correos desde info@zement.es.

## Pedir un cambio

Escribe al equipo técnico: **qué** (nombre exacto), **cómo está**, **cómo debe quedar** y **desde cuándo**. Adjunta fotos o fichas si las hay.
