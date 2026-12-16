{**
 * Enlaces del área de cliente en «Mi cuenta» (misma pieza que los enlaces nativos de Hummingbird).
 *}
{foreach $zementAccountLinks as $item}
    <a
        class="account-menu__link{if $item.isActive} account-menu__link--active{/if}"
        id="{$item.id}"
        href="{$item.url}"
        {if $item.isActive}aria-current="page"{/if}
    >
        <i class="account-menu__icon material-icons" aria-hidden="true">{$item.icon nofilter}</i>
        {$item.label}
    </a>
{/foreach}
