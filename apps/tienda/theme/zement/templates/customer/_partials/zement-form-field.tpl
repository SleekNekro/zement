{**
 * Un campo del formulario de cliente (registro e «Información»), como en Hummingbird: la
 * contraseña va envuelta para el medidor de seguridad. Sin el aviso técnico de formato bajo
 * nombre y apellidos: si el dato no vale, el error de validación ya lo explica.
 *}
{if $field.name === 'firstname' || $field.name === 'lastname'}
    {$field.availableValues.comment = null}
{/if}
{if ($field.name === 'new_password' && $page.page_name == 'identity') || ($field.type === 'password' && $page.page_name != 'identity')}
    <div data-ps-ref="password-field">
        {form_field field=$field}
    </div>
{else}
    {form_field field=$field}
{/if}
