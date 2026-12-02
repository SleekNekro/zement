{**
 * Pie (displayFooter): asesoramiento con el teléfono y el correo, y la columna «Tu cuenta».
 * La columna es un desplegable (<details>), igual que la de «Zement» (modules/ps_linklist del
 * tema); flota sobre el pie sin moverlo (zement.css y assets/js/zement-footer.js del tema).
 *}
<section class="zm-foot__advice" aria-labelledby="zm-foot-advice">
    <h2 class="zm-foot__advice-title" id="zm-foot-advice">{$zementFooter.adviceTitle}</h2>
    <p class="zm-foot__advice-text">{$zementFooter.adviceText}</p>
    <p class="zm-foot__advice-contact">
        {if $zementFooter.phone}
            <a class="zm-foot__phone" href="tel:{$zementFooter.tel}">{$zementFooter.phone}</a>
        {/if}
        {if $zementFooter.email}
            <a class="zm-foot__email" href="mailto:{$zementFooter.email}">{$zementFooter.email}</a>
        {/if}
    </p>
</section>

<details class="zm-foot__col">
    <summary class="zm-foot__col-title">{$zementFooter.accountTitle}<span class="zm-foot__col-icon" aria-hidden="true"></span></summary>
    <ul class="zm-foot__list">
        {foreach $zementFooter.account as $item}
            <li><a href="{$item.url}">{$item.label}</a></li>
        {/foreach}
    </ul>
</details>
