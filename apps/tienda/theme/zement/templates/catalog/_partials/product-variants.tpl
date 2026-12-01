{**
 * Variantes de la ficha (Zement), sobre la plantilla de Hummingbird: cada grupo con su etiqueta
 * («Envase» para el grupo Formato del catálogo; Color o Acabado con su nombre) y los botones con
 * el nombre completo, el elegido marcado. Sin el «: Cubo de 20 kg» suelto tras la etiqueta en
 * los grupos de botones (ya se ve cuál está marcado). Mismos nombres de campo y data-* que
 * Hummingbird: PrestaShop sigue cambiando precio, disponibilidad y URL al elegir.
 *}
{if isset($groups) && $groups}
  <div class="product__variants js-product-variants">
    {foreach from=$groups key=id_attribute_group item=group}
      {if !empty($group.attributes)}
        {assign var=groupId value="group_{$id_attribute_group}_{$product.id}"}
        {assign var=inputId value="input_{$id_attribute_group}_{$product.id}"}
        {assign var=legendId value="legend_{$id_attribute_group}_{$product.id}"}
        {if $id_attribute_group == $modules.zementcommerce.formatGroup|default:0}
          {assign var=groupLabel value={l s='Container' d='Shop.Theme.Catalog'}}
        {else}
          {assign var=groupLabel value=$group.name}
        {/if}

        <fieldset class="product-variant zm-variant">
          <legend class="form-label product-variant__legend zm-variant__legend" id="{$legendId}">{$groupLabel}</legend>
          {if $group.group_type != 'radio'}
            <span class="selected-value product-variant__selected" aria-hidden="true">
              {l s=': ' d='Shop.Theme.Catalog'}
              {foreach from=$group.attributes key=id_attribute item=group_attribute}
                {if $group_attribute.selected}{$group_attribute.name}{/if}
              {/foreach}
            </span>
          {/if}

          <div class="product-variant__attributes">
            {if $group.group_type == 'select'}
              <select
                class="form-select"
                id="{$inputId}"
                aria-labelledby="{$legendId}"
                data-product-attribute="{$id_attribute_group}"
                name="group[{$id_attribute_group}]">
                {foreach from=$group.attributes key=id_attribute item=group_attribute}
                  <option value="{$id_attribute}" {if $group_attribute.selected} selected="selected"{/if}>{$group_attribute.name}</option>
                {/foreach}
              </select>
            {elseif $group.group_type == 'color'}
              <div id="{$groupId}" class="product-variant__colors" role="radiogroup" aria-labelledby="{$legendId}">
                {foreach from=$group.attributes key=id_attribute item=group_attribute}
                  {assign var=inputId value="input_{$id_attribute_group}_{$id_attribute}_{$product.id}"}
                  {assign var=labelId value="label_{$id_attribute_group}_{$id_attribute}_{$product.id}"}

                  <div class="product-variant__color input-color">
                    <input
                      class="input-color__input"
                      type="radio"
                      id="{$inputId}"
                      data-product-attribute="{$id_attribute_group}"
                      name="group[{$id_attribute_group}]"
                      value="{$id_attribute}"
                      aria-labelledby="{$labelId}"
                      {if $group_attribute.selected} checked="checked" aria-checked="true"{/if}
                    >
                    <label
                      class="input-color__label{if $group_attribute.texture} input-color__label--texture{/if}{if $group_attribute.selected} input-color__label--active{/if}"
                      for="{$inputId}"
                    >
                      <span id="{$labelId}"
                        {if $group_attribute.texture}
                          class="color texture {if $group_attribute.selected}active{/if}" style="background-image: url({$group_attribute.texture})"
                        {elseif $group_attribute.html_color_code}
                          class="color {if $group_attribute.selected}active{/if}" style="background-color: {$group_attribute.html_color_code}"
                        {/if}
                      >
                        <span class="visually-hidden">{$groupLabel} - {$group_attribute.name}</span>
                      </span>
                    </label>
                  </div>
                {/foreach}
              </div>
            {elseif $group.group_type == 'radio'}
              <div id="{$groupId}" class="product-variant__radios zm-variant__options" role="radiogroup" aria-labelledby="{$legendId}">
                {foreach from=$group.attributes key=id_attribute item=group_attribute}
                  {assign var=inputId value="input_{$id_attribute_group}_{$id_attribute}_{$product.id}"}
                  {assign var=labelId value="label_{$id_attribute_group}_{$id_attribute}_{$product.id}"}

                  <div class="product-variant__radio">
                    <input
                      class="btn-check"
                      type="radio"
                      id="{$inputId}"
                      data-product-attribute="{$id_attribute_group}"
                      name="group[{$id_attribute_group}]"
                      value="{$id_attribute}"
                      aria-labelledby="{$legendId} {$labelId}"
                      autocomplete="off"
                      {if $group_attribute.selected} checked="checked" aria-checked="true"{/if}
                    >
                    <label class="btn btn-outline-primary zm-variant__option" for="{$inputId}">
                      <span id="{$labelId}">{$group_attribute.name}</span>
                    </label>
                  </div>
                {/foreach}
              </div>
            {/if}
          </div>
        </fieldset>
      {/if}
    {/foreach}
  </div>
{/if}
