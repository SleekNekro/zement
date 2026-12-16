{**
 * Mi cuenta → Vídeos de aplicación.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}
    {$zementAccountStrings.videosLink}
{/block}

{block name='page_content'}
    <p class="zm-account__intro">{$zementAccountStrings.videosIntro}</p>

    {if $zementVideoStatus === 'granted'}
        {if $zementVideos}
            <ul class="zm-videos">
                {foreach $zementVideos as $video}
                    <li class="zm-videos__item">
                        <video
                            class="zm-videos__player"
                            controls
                            playsinline
                            preload="metadata"
                            controlslist="nodownload"
                            {if $video.poster}poster="{$video.poster}"{/if}
                            aria-labelledby="zm-video-{$video.id}"
                        >
                            <source src="{$video.src}" type="{$video.mime}">
                            {$zementAccountStrings.videoNoSupport}
                        </video>
                        <h2 class="zm-videos__title" id="zm-video-{$video.id}">{$video.title}</h2>
                        {if $video.description}
                            <div class="zm-videos__text">{$video.description nofilter}</div>
                        {/if}
                    </li>
                {/foreach}
            </ul>
        {else}
            <p class="zm-account__empty">{$zementAccountStrings.videosEmpty}</p>
        {/if}
    {else}
        <div class="zm-account__locked">
            <p>{if $zementVideoStatus === 'pending'}{$zementAccountStrings.videosPending}{else}{$zementAccountStrings.videosLocked}{/if}</p>
            <p class="zm-account__help">
                <a href="{$zementContactUrl}">{$zementAccountStrings.videosLockedHelp}</a>
            </p>
            {if $zementVideoStatus !== 'pending'}
                <a class="btn btn-primary" href="{$zementShopUrl}">{$zementAccountStrings.videosLockedCta}</a>
            {/if}
        </div>
    {/if}
{/block}
