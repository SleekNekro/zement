{**
 * Producto sin foto: placa de marca con la firma, el nombre del producto, su código de capa (o
 * su capa) y, en la ficha, el envase (en la tarjeta ya sale debajo, como etiqueta). Repite datos
 * que la página ya da en texto, así que es decorativa para los lectores de pantalla.
 *}
<div class="zm-no-photo zm-no-photo--{$zementNoPhoto.variant}" aria-hidden="true">
    <img class="zm-no-photo__logo" src="{$zementNoPhoto.logo}" alt="" width="2034" height="438" loading="lazy">
    <span class="zm-no-photo__name">{$zementNoPhoto.name}</span>
    {if $zementNoPhoto.label || $zementNoPhoto.variant === 'product'}
        <span class="zm-no-photo__meta">
            {if $zementNoPhoto.label}<span class="zm-no-photo__label">{$zementNoPhoto.label}</span>{/if}
            {if $zementNoPhoto.format && $zementNoPhoto.variant === 'product'}
                <span class="zm-no-photo__format">{$zementNoPhoto.format}</span>
            {/if}
        </span>
    {/if}
</div>
