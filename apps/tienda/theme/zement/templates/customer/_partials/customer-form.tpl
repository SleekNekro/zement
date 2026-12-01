{**
 * Alta y datos del cliente, agrupados en bloques: tus datos, acceso, cuenta profesional
 * (zementpro: casilla, tipo, razón social y CIF, en una tarjeta) y boletín y privacidad
 * (ps_emailsubscription, psgdpr y lo que añadan otros módulos).
 *
 * Dentro de la cuenta profesional, tres grupos que dependen del tipo (data-zm-pro-for, los
 * muestra zementpro.js; sin JavaScript se ven todos con su explicación): tienda o almacén
 * (distribuidor), persona de contacto (distribuidor y candidato) y solicitud para ser
 * distribuidor (candidato). Los textos vienen del módulo ($zementProGroups).
 *
 * Sin «Tratamiento» (Sr./Sra.): es opcional y no hace falta para vender (minimización de datos,
 * RGPD). La fecha de nacimiento se quita por configuración (PS_CUSTOMER_BIRTHDATE,
 * pnpm tienda:settings).
 *
 * El <form> se repite aquí (el de Hummingbird no tiene bloque propio) solo para añadir
 * enctype="multipart/form-data": la cuenta profesional puede llevar un documento (zementpro).
 *}
{extends file='parent:customer/_partials/customer-form.tpl'}

{block name='customer_form'}
  {block name='customer_form_errors'}
    {include file='_partials/form-errors.tpl' errors=$errors['']}
  {/block}

<form
  action="{block name='customer_form_actionurl'}{$action}{/block}"
  class="js-customer-form"
  id="customer-form"
  method="post"
  enctype="multipart/form-data"
  data-ps-action="form-validation"
  aria-label="{l s='Your personal information' d='Shop.Theme.Customeraccount'}"
>
  <section>
    {block "form_fields"}{/block}
  </section>

  {block name='customer_form_footer'}
    <input type="hidden" name="submitCreate" value="1">

    <footer class="buttons-wrapper buttons-wrapper--end">
      {block "form_buttons"}
        <button class="btn btn-primary form-control-submit" data-link-action="save-customer" type="submit" data-ps-action="form-validation-submit">
        {if isset($mode) && $mode === "register"}
          {l s='Create account' d='Shop.Theme.Actions'}
        {else}
          {l s='Save' d='Shop.Theme.Actions'}
        {/if}
        </button>
      {/block}
    </footer>
  {/block}
</form>
{/block}

{block "form_fields"}
    {$zmPersonal = ['firstname', 'lastname', 'birthday']}
    {$zmAccess = ['email', 'password', 'new_password']}
    {$zmPro = ['zm_pro', 'zm_pro_type', 'company', 'siret', 'zm_pro_web', 'zm_pro_document']}
    {$zmProGroups = [
        'distributor' => ['zm_pro_business', 'zm_pro_business_other', 'zm_pro_street', 'zm_pro_postcode', 'zm_pro_city', 'zm_pro_country'],
        'contact' => ['zm_pro_contact', 'zm_pro_phone'],
        'candidate' => ['zm_pro_area', 'zm_pro_reason']
    ]}
    {$zmProGroupFor = ['distributor' => 'distributor', 'contact' => 'distributor candidate', 'candidate' => 'candidate']}
    {$zmProExtra = array_merge($zmProGroups.distributor, $zmProGroups.contact, $zmProGroups.candidate)}
    {$zmHasPro = false}
    {$zmHasPersonal = false}
    {foreach from=$formFields item="field"}
        {if in_array($field.name, $zmPro)}{$zmHasPro = true}{/if}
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

    {if $zmHasPro}
        <fieldset class="zm-form-section zm-form-section--pro">
            <legend class="zm-form-section__title">{l s='Professional account' d='Shop.Theme.Customeraccount'}</legend>
            <p class="zm-form-section__intro">{l s='Optional, for applicators and distributors: ask for your trade prices and see your prices excluding VAT.' d='Shop.Theme.Customeraccount'}</p>
            {foreach from=$formFields item="field"}
                {if in_array($field.name, $zmPro)}
                    {include file='customer/_partials/zement-form-field.tpl' field=$field}
                {/if}
            {/foreach}
            {if isset($zementProGroups)}
                {foreach from=$zmProGroups key="zmGroup" item="zmNames"}
                    <div class="zm-pro-group" data-zm-pro-for="{$zmProGroupFor[$zmGroup]}">
                        <p class="zm-pro-group__title">{$zementProGroups[$zmGroup].title}</p>
                        <p class="zm-pro-group__note">{$zementProGroups[$zmGroup].note}</p>
                        {foreach from=$formFields item="field"}
                            {if in_array($field.name, $zmNames)}
                                {include file='customer/_partials/zement-form-field.tpl' field=$field}
                            {/if}
                        {/foreach}
                    </div>
                {/foreach}
            {/if}
        </fieldset>
    {/if}

    <fieldset class="zm-form-section">
        <legend class="zm-form-section__title">{l s='Newsletter and privacy' d='Shop.Theme.Customeraccount'}</legend>
        {foreach from=$formFields item="field"}
            {if $field.name !== 'id_gender' && !in_array($field.name, $zmPersonal) && !in_array($field.name, $zmAccess) && !in_array($field.name, $zmPro) && !in_array($field.name, $zmProExtra)}
                {include file='customer/_partials/zement-form-field.tpl' field=$field}
            {/if}
        {/foreach}
        {$hook_create_account_form nofilter}
    </fieldset>
{/block}
