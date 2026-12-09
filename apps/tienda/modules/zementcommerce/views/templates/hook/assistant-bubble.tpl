{**
 * Burbuja del asistente (ZementAssistantBubble): botón flotante y panel del chat, vacío hasta que
 * se abre. views/js/assistant-bubble.js lo abre y cierra y carga el chat (views/js/assistant-chat.js).
 *}
<div class="zm-bubble" data-zm-bubble='{$zementBubbleJson nofilter}'>
    <section class="zm-bubble__panel" id="zm-bubble-panel" role="dialog" aria-modal="false"
        aria-labelledby="zm-bubble-title" hidden data-zm-bubble-panel>
        <header class="zm-bubble__header">
            <h2 class="zm-bubble__title" id="zm-bubble-title">{$zementBubble.strings.title}</h2>
            <button type="button" class="zm-bubble__icon-button" data-zm-bubble-close
                aria-label="{$zementBubble.strings.close}" title="{$zementBubble.strings.close}">
                <i class="material-icons" aria-hidden="true">close</i>
            </button>
        </header>
        <div class="zm-bubble__body" data-zm-bubble-body></div>
    </section>

    <button type="button" class="zm-bubble__toggle" data-zm-bubble-toggle
        aria-controls="zm-bubble-panel" aria-expanded="false" aria-label="{$zementBubble.strings.open}">
        <i class="material-icons" aria-hidden="true">chat_bubble_outline</i>
        <span class="zm-bubble__toggle-text" aria-hidden="true">{$zementBubble.strings.short}</span>
    </button>
</div>
