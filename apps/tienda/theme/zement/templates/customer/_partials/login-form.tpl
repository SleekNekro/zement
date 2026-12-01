{**
 * Formulario de inicio de sesión (Zement): botón principal a todo el ancho y, debajo,
 * «¿Has olvidado tu contraseña?».
 *}
{extends file='parent:customer/_partials/login-form.tpl'}

{block name='login_form_footer'}
    <input type="hidden" name="submitLogin" value="1" tabindex="-1">

    <div class="zm-auth__actions">
        {block name='form_buttons'}
            <button id="submit-login" class="btn btn-primary" data-link-action="sign-in" type="submit" data-ps-action="form-validation-submit">
                {l s='Sign in' d='Shop.Theme.Actions'}
            </button>
        {/block}
        <a class="zm-auth__forgot" href="{$urls.pages.password}" rel="nofollow">
            {l s='Forgot your password?' d='Shop.Theme.Customeraccount'}
        </a>
    </div>
{/block}
