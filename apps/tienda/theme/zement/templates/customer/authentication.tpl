{**
 * Inicio de sesión (Zement): en escritorio, dos columnas: el formulario y, al lado, «¿Aún no
 * tienes cuenta?» con lo que permite la cuenta en esta tienda (pedidos, direcciones y, para
 * profesionales, la tarifa sin IVA tras aprobar el alta: módulo zementpro). En móvil, apilado.
 * El título va dentro de la primera columna para que el recuadro de crear cuenta empiece a su altura.
 *}
{extends file='parent:customer/authentication.tpl'}

{block name='container_class'}container container--limited-md{/block}

{block name='page_header_container'}{/block}

{block name='login_form_container'}
    <div class="login zm-auth zm-auth--login">
        <section class="zm-auth__main">
            <div class="page-header">
                {include file='components/page-title-section.tpl' title={l s='Sign in' d='Shop.Theme.Customeraccount'}}
            </div>
            {render file='customer/_partials/login-form.tpl' ui=$login_form}
            {block name='display_after_login_form'}
                {hook h='displayCustomerLoginFormAfter'}
            {/block}
        </section>

        <aside class="zm-auth__aside" aria-labelledby="zm-auth-register-title">
            <h2 class="zm-auth__aside-title" id="zm-auth-register-title">{l s='No account yet?' d='Shop.Theme.Customeraccount'}</h2>
            <p class="zm-auth__aside-lead">{l s='With your account you can:' d='Shop.Theme.Customeraccount'}</p>
            <ul class="zm-auth__benefits">
                <li>{l s='Follow your orders' d='Shop.Theme.Customeraccount'}</li>
                <li>{l s='Save your delivery and billing addresses' d='Shop.Theme.Customeraccount'}</li>
                <li>{l s='If you are a professional, ask for your trade prices excluding VAT' d='Shop.Theme.Customeraccount'}</li>
            </ul>
            <a href="{$urls.pages.register}" class="btn btn-outline-primary zm-auth__cta" data-link-action="display-register-form">
                {l s='Create your account' d='Shop.Theme.Actions'}
            </a>
        </aside>
    </div>
{/block}
