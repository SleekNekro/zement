{**
 * Pie como el de la web de marca (apps/web: SiteFooter.astro): logotipo grande a la izquierda y,
 * a su lado, alineados abajo, el asesoramiento (teléfono y correo) y dos columnas de enlaces:
 * «Tu cuenta» (módulo zementhome, cambia con la sesión) y «Zement» (la web, bloque de ps_linklist
 * de setup-footer.php). Debajo, la barra con los textos legales y el copyright con el lema.
 *
 * Las columnas son desplegables que flotan sobre el pie sin moverlo (assets/js/zement-footer.js).
 * Solo se pintan esos dos módulos en displayFooter.
 *}
{extends file='parent:_partials/footer.tpl'}

{block name='footer_main'}
    <div class="footer footer__main zm-foot">
        <div class="container zm-foot__top">
            <div class="zm-foot__logo" aria-hidden="true">
                <img
                    src="{$urls.child_img_url}zement-logo-paper.svg"
                    alt=""
                    width="2034"
                    height="438"
                    loading="lazy"
                >
            </div>

            <div class="zm-foot__side">
                {hook h='displayFooter' mod='zementhome'}
                {hook h='displayFooter' mod='ps_linklist'}
            </div>
        </div>

        {* displayFooterAfter: textos legales (ps_linklist), en la barra final junto al copyright *}
        <div class="zement-footer-legal">
            <div class="container zement-footer-legal__inner">
                {hook h='displayFooterAfter'}
                {include file='_partials/copyright.tpl'}
            </div>
        </div>
    </div>
{/block}
