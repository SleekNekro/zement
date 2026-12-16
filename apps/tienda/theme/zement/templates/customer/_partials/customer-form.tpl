{**
 * Alta y datos del cliente, agrupados en bloques: tus datos, acceso y boletín y privacidad
 * (ps_emailsubscription, psgdpr y lo que añadan otros módulos).
 *
 * Sin «Tratamiento» (Sr./Sra.): es opcional y no hace falta para vender (minimización de datos,
 * RGPD). La fecha de nacimiento se quita por configuración (PS_CUSTOMER_BIRTHDATE,
 * pnpm tienda:settings).
 *}
{extends file='parent:customer/_partials/customer-form.tpl'}

{block "form_fields"}
    {$zmPersonal = ['firstname', 'lastname', 'birthday']}
    {$zmAccess = ['email', 'password', 'new_password']}
    {$zmHasPersonal = false}
    {foreach from=$formFields item="field"}
        {if in_array($field.name, $zmPersonal)}{$zmHasPersonal = true}{/if}
    {/foreach}

    {if $zmHasPersonal}
        <fieldset class="zm-form-section">
            <legend class="zm-form-section__title">{l s='Your details' d='Shop.Theme.Customeraccount'}</legend>
            {foreach from=$formFields item="field"}
                {if in_array($field.name, $zmPersonal)}
                    {include file='customer/_partials/zement-form-field.tpl' field=$field}
                {/if}
            {/foreach}
        </fieldset>
    {/if}

    <fieldset class="zm-form-section">
        <legend class="zm-form-section__title">{l s='Account access' d='Shop.Theme.Customeraccount'}</legend>
        {foreach from=$formFields item="field"}
            {if in_array($field.name, $zmAccess)}
                {include file='customer/_partials/zement-form-field.tpl' field=$field}
            {/if}
        {/foreach}
    </fieldset>

    <fieldset class="zm-form-section">
        <legend class="zm-form-section__title">{l s='Newsletter and privacy' d='Shop.Theme.Customeraccount'}</legend>
        {foreach from=$formFields item="field"}
            {if $field.name !== 'id_gender' && !in_array($field.name, $zmPersonal) && !in_array($field.name, $zmAccess)}
                {include file='customer/_partials/zement-form-field.tpl' field=$field}
            {/if}
        {/foreach}
        {$hook_create_account_form nofilter}
    </fieldset>
{/block}
