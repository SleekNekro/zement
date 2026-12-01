{**
 * Registro (Zement): «¿Ya tienes cuenta? Inicia sesión» arriba, a la vista, en lugar de al pie.
 * Los bloques del formulario están en _partials/customer-form.tpl.
 *}
{extends file='parent:customer/registration.tpl'}

{block name='register_form_container'}
    <p class="zm-auth__switch">
        {l s='Already have an account?' d='Shop.Theme.Customeraccount'}
        <a href="{$urls.pages.authentication}">{l s='Sign in' d='Shop.Theme.Customeraccount'}</a>
    </p>
    {$hook_create_account_top nofilter}
    <section class="register-form zm-auth">
        {render file='customer/_partials/customer-form.tpl' ui=$register_form mode='register'}
    </section>
{/block}
