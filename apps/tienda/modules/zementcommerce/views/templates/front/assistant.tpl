{**
 * Chat de prueba del asistente (solo en modo desarrollo). La conversación vive en la página:
 * views/js/assistant.js manda los mensajes al controlador y pinta las respuestas.
 *}
{extends file='page.tpl'}

{block name='page_title'}Asistente Zement (prueba){/block}

{block name='page_content'}
    <div class="zm-assistant" data-zm-assistant='{$zementAssistantJson nofilter}'>
        <p class="zm-assistant__note">
            Página de prueba, solo en modo desarrollo. Contesta con las fichas técnicas, la web y el manual (data/assistant.md).
            {if !$zementAssistantEnabled}<strong>Sin clave de API ni respuesta simulada: configúralo en Módulos › Zement · Venta.</strong>{/if}
        </p>
        <ol class="zm-assistant__log" aria-live="polite" data-zm-log></ol>
        <form class="zm-assistant__form" data-zm-form>
            <label class="visually-hidden" for="zm-assistant-text">Mensaje</label>
            <textarea class="form-control" id="zm-assistant-text" rows="2" required data-zm-text></textarea>
            <button type="submit" class="btn btn-primary" data-zm-send>Enviar</button>
            <button type="button" class="btn btn-outline-primary" data-zm-reset>Empezar de nuevo</button>
        </form>
    </div>
{/block}
