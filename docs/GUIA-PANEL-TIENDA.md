# Guía rápida del panel de la tienda

## Direcciones

- **Tienda** (lo que ve el cliente): http://192.168.0.34:8090
- **Panel** (para gestionarla): http://192.168.0.34:8090/admin-dev/

Las dos funcionan solo en la red de la oficina, con el ordenador de desarrollo encendido. Cuando la tienda se publique, tendrá otras direcciones.

Entra con tu correo y tu contraseña. Todo lo de esta guía está en el menú de la izquierda, bloque **Vender**.

## Antes de nada: lo que NO se toca

Los **productos y familias** se cargan desde un archivo y cada carga **borra los cambios hechos a mano** en ellos, **salvo los precios**, que mandan los del panel (ver «Cambiar un precio»). Así que:

- ❌ No cambies nombres, textos, fotos ni formatos de productos.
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

## Área de cliente

No hay cuentas profesionales ni descuentos por tipo de cliente (desde el 16/12/2026): todos los clientes pagan el mismo precio. Para hacer un precio especial a alguien, usa un **cupón** para ese cliente (abajo).

En **Mi cuenta**, el cliente:

- ve sus pedidos y descarga sus facturas, y guarda sus direcciones;
- abre los **cálculos** que guardó en «Calcula tu proyecto» y los **presupuestos** que creó con su cuenta (**Mis cálculos y presupuestos**);
- ve los **vídeos de aplicación**, si tiene acceso.

### Vídeos de aplicación

**Clientes → Vídeos de aplicación → Añadir vídeo**

1. **Título** (y descripción, si quieres) en español. Si no lo traduces, sale en español en los demás idiomas.
2. **Vídeo**: MP4 (el que se ve en todos los navegadores). Desde el panel se suben hasta el tamaño que dice la página (hoy 20 MB en local).
   - **Más grande:** cópialo por SFTP a la carpeta `var/modules/zementaccount/inbox/` de la tienda; después, en **Añadir vídeo**, elígelo en «O de la carpeta de subida».
3. **Portada** (opcional): una foto que se ve antes de darle a reproducir.
4. **Orden**: los números bajos salen primero. **Publicado**: sí.
5. **Guardar**.

Para quitar uno sin borrarlo, pulsa la marca verde de **Publicado**.

### Quién ve los vídeos

- **Solo**: el cliente que tiene un pedido en **Pago aceptado** (o un estado posterior). Un pedido por transferencia que aún no ha llegado no cuenta.
- **A mano**: **Clientes → Clientes** → pulsa el cliente → recuadro **Vídeos de aplicación** → **Dar acceso** o **Retirar acceso**. Si retiras el acceso, no vuelve solo con otra compra; **Volver al automático** lo devuelve a la regla de las compras.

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

**Cómo se cuenta:** nunca se suman descuentos; el cliente paga el mayor. Si algún día hay precio de palé (−22 %), un cupón del −15 % no le añade nada; uno del −30 % deja la línea en −30 %.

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

## Cambiar un precio

**Solo el administrador.** **Catálogo → Productos** → pulsa el producto.

- **Un solo formato:** pestaña **Precio** → «Precio de venta (sin IVA)» → **Guardar**.
- **Varios formatos (cubo, kit…):** pestaña **Combinaciones** → el formato → **Impacto en el precio**. El precio final del formato es el del producto **más** ese impacto.

El precio del panel se conserva aunque se vuelva a cargar el catálogo. Los productos y formatos nuevos llegan con el precio del archivo.

## Equipo (empleados del panel)

**Parámetros avanzados → Equipo → Añadir nuevo empleado** (solo el administrador).

| Perfil        | Para…                                                                                                                           |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| SuperAdmin    | Todo: precios, configuración y módulos                                                                                          |
| **Comercial** | Clientes, pedidos, presupuestos, servicio al cliente, cupones y vídeos. Ve el catálogo, pero no cambia precios ni configuración |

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
