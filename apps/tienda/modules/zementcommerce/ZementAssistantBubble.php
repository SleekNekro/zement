<?php

/**
 * Burbuja del asistente en la tienda: botón flotante abajo a la derecha que abre el chat de
 * ZementAssistant. Se pinta en todas las páginas salvo el pago y la página de prueba del asistente,
 * y solo si el asistente puede contestar (clave de API o respuesta simulada).
 *
 * - views/js/assistant-bubble.js: el botón; el chat (views/js/assistant-chat.js) se carga al abrirlo.
 * - La conversación vive en el navegador (sessionStorage) mientras dura la sesión; el controlador
 *   assistant la recibe entera en cada mensaje, como antes.
 * - En la ficha de un producto, el chat manda su id: el asistente sabe qué producto se está viendo.
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementAssistant.php';

final class ZementAssistantBubble
{
    /** Controladores donde no sale: el pago y la página de prueba del propio asistente. */
    private const HIDDEN_ON = ['order', 'order-confirmation', 'assistant'];

    private const EMAIL = 'info@zement.es';
    private const PHONE = '+34 607 800 028';

    /** Textos del botón y del chat. {product}: nombre del producto de la ficha. */
    private const STRINGS = [
        'es' => [
            'open' => 'Pregunta al asistente',
            'short' => 'Asistente',
            'title' => 'Asistente Zement',
            'close' => 'Cerrar el asistente',
            'intro' => 'Hola, soy el asistente de Zement. Pregúntame por productos, sistemas, soportes o cantidades.',
            'introProduct' => 'Hola, soy el asistente de Zement. Estás viendo {product}: pregúntame lo que quieras sobre él o sobre tu proyecto.',
            'note' => 'Te contesta una IA con la información técnica de Zement y puede equivocarse: para tu obra, confírmalo con el equipo.',
            'privacy' => 'Privacidad',
            'label' => 'Tu pregunta',
            'placeholder' => 'Escribe tu pregunta…',
            'send' => 'Enviar',
            'reset' => 'Nueva conversación',
            'typing' => 'Escribiendo…',
            'handoff' => 'Para esto mejor habla con el equipo:',
            'email' => 'Escríbenos',
            'phone' => 'Llámanos',
            'mailSubject' => 'Consulta desde el asistente de la tienda',
        ],
        'en' => [
            'open' => 'Ask the assistant',
            'short' => 'Assistant',
            'title' => 'Zement assistant',
            'close' => 'Close the assistant',
            'intro' => 'Hi, I\'m the Zement assistant. Ask me about products, systems, substrates or quantities.',
            'introProduct' => 'Hi, I\'m the Zement assistant. You\'re looking at {product}: ask me anything about it or about your project.',
            'note' => 'An AI answers using Zement\'s technical information and can make mistakes: check with the team before you start your job.',
            'privacy' => 'Privacy',
            'label' => 'Your question',
            'placeholder' => 'Type your question…',
            'send' => 'Send',
            'reset' => 'New conversation',
            'typing' => 'Typing…',
            'handoff' => 'For this, it\'s best to talk to the team:',
            'email' => 'Email us',
            'phone' => 'Call us',
            'mailSubject' => 'Question from the shop assistant',
        ],
        'de' => [
            'open' => 'Frag den Assistenten',
            'short' => 'Assistent',
            'title' => 'Zement-Assistent',
            'close' => 'Assistenten schließen',
            'intro' => 'Hallo, ich bin der Zement-Assistent. Frag mich nach Produkten, Systemen, Untergründen oder Mengen.',
            'introProduct' => 'Hallo, ich bin der Zement-Assistent. Du siehst dir {product} an: Frag mich alles dazu oder zu deinem Projekt.',
            'note' => 'Es antwortet eine KI mit den technischen Informationen von Zement und kann sich irren: Klär dein Projekt mit dem Team ab.',
            'privacy' => 'Datenschutz',
            'label' => 'Deine Frage',
            'placeholder' => 'Schreib deine Frage…',
            'send' => 'Senden',
            'reset' => 'Neues Gespräch',
            'typing' => 'Schreibt…',
            'handoff' => 'Dafür sprichst du am besten mit dem Team:',
            'email' => 'Schreib uns',
            'phone' => 'Ruf uns an',
            'mailSubject' => 'Anfrage über den Shop-Assistenten',
        ],
        'fr' => [
            'open' => 'Posez votre question à l’assistant',
            'short' => 'Assistant',
            'title' => 'Assistant Zement',
            'close' => 'Fermer l’assistant',
            'intro' => 'Bonjour, je suis l’assistant Zement. Posez-moi vos questions sur les produits, les systèmes, les supports ou les quantités.',
            'introProduct' => 'Bonjour, je suis l’assistant Zement. Vous consultez {product} : posez-moi vos questions sur ce produit ou sur votre projet.',
            'note' => 'Une IA vous répond à partir des informations techniques de Zement et peut se tromper : pour votre chantier, vérifiez auprès de l’équipe.',
            'privacy' => 'Confidentialité',
            'label' => 'Votre question',
            'placeholder' => 'Écrivez votre question…',
            'send' => 'Envoyer',
            'reset' => 'Nouvelle conversation',
            'typing' => 'En train d’écrire…',
            'handoff' => 'Pour cela, mieux vaut parler à l’équipe :',
            'email' => 'Écrivez-nous',
            'phone' => 'Appelez-nous',
            'mailSubject' => 'Question depuis l’assistant de la boutique',
        ],
        'it' => [
            'open' => 'Chiedi all’assistente',
            'short' => 'Assistente',
            'title' => 'Assistente Zement',
            'close' => 'Chiudi l’assistente',
            'intro' => 'Ciao, sono l’assistente di Zement. Chiedimi di prodotti, sistemi, supporti o quantità.',
            'introProduct' => 'Ciao, sono l’assistente di Zement. Stai guardando {product}: chiedimi quello che vuoi su questo prodotto o sul tuo progetto.',
            'note' => 'Ti risponde un’IA con le informazioni tecniche di Zement e può sbagliare: per il tuo cantiere, verifica con il team.',
            'privacy' => 'Privacy',
            'label' => 'La tua domanda',
            'placeholder' => 'Scrivi la tua domanda…',
            'send' => 'Invia',
            'reset' => 'Nuova conversazione',
            'typing' => 'Sta scrivendo…',
            'handoff' => 'Per questo è meglio parlare con il team:',
            'email' => 'Scrivici',
            'phone' => 'Chiamaci',
            'mailSubject' => 'Domanda dall’assistente del negozio',
        ],
        'pl' => [
            'open' => 'Zapytaj asystenta',
            'short' => 'Asystent',
            'title' => 'Asystent Zement',
            'close' => 'Zamknij asystenta',
            'intro' => 'Cześć, jestem asystentem Zement. Zapytaj mnie o produkty, systemy, podłoża lub ilości.',
            'introProduct' => 'Cześć, jestem asystentem Zement. Oglądasz {product}: zapytaj mnie o ten produkt albo o swój projekt.',
            'note' => 'Odpowiada AI na podstawie informacji technicznych Zement i może się mylić: przed pracami potwierdź to z zespołem.',
            'privacy' => 'Prywatność',
            'label' => 'Twoje pytanie',
            'placeholder' => 'Napisz pytanie…',
            'send' => 'Wyślij',
            'reset' => 'Nowa rozmowa',
            'typing' => 'Pisze…',
            'handoff' => 'W tej sprawie najlepiej porozmawiaj z zespołem:',
            'email' => 'Napisz do nas',
            'phone' => 'Zadzwoń',
            'mailSubject' => 'Pytanie z asystenta sklepu',
        ],
        'no' => [
            'open' => 'Spør assistenten',
            'short' => 'Assistent',
            'title' => 'Zement-assistent',
            'close' => 'Lukk assistenten',
            'intro' => 'Hei, jeg er Zement-assistenten. Spør meg om produkter, systemer, underlag eller mengder.',
            'introProduct' => 'Hei, jeg er Zement-assistenten. Du ser på {product}: spør meg om produktet eller prosjektet ditt.',
            'note' => 'Det er en KI som svarer ut fra Zements tekniske informasjon, og den kan ta feil: sjekk med teamet før du starter.',
            'privacy' => 'Personvern',
            'label' => 'Spørsmålet ditt',
            'placeholder' => 'Skriv spørsmålet ditt…',
            'send' => 'Send',
            'reset' => 'Ny samtale',
            'typing' => 'Skriver…',
            'handoff' => 'Dette er det best å ta med teamet:',
            'email' => 'Skriv til oss',
            'phone' => 'Ring oss',
            'mailSubject' => 'Spørsmål fra butikkassistenten',
        ],
        'fi' => [
            'open' => 'Kysy avustajalta',
            'short' => 'Avustaja',
            'title' => 'Zement-avustaja',
            'close' => 'Sulje avustaja',
            'intro' => 'Hei, olen Zementin avustaja. Kysy minulta tuotteista, järjestelmistä, alustoista tai menekeistä.',
            'introProduct' => 'Hei, olen Zementin avustaja. Katselet tuotetta {product}: kysy siitä tai projektistasi mitä tahansa.',
            'note' => 'Vastaukset antaa tekoäly Zementin teknisten tietojen pohjalta, ja se voi erehtyä: varmista työmaasi asiat tiimiltä.',
            'privacy' => 'Tietosuoja',
            'label' => 'Kysymyksesi',
            'placeholder' => 'Kirjoita kysymyksesi…',
            'send' => 'Lähetä',
            'reset' => 'Uusi keskustelu',
            'typing' => 'Kirjoittaa…',
            'handoff' => 'Tästä kannattaa puhua tiimin kanssa:',
            'email' => 'Kirjoita meille',
            'phone' => 'Soita meille',
            'mailSubject' => 'Kysymys kaupan avustajasta',
        ],
    ];

    public function __construct(private readonly Context $context, private readonly Module $module)
    {
    }

    /** ¿Sale en esta página? */
    public function visible(): bool
    {
        $controller = $this->context->controller;
        $page = $controller instanceof ModuleFrontController
            ? (string) Tools::getValue('controller')
            : (string) ($controller->php_self ?? '');

        return !in_array($page, self::HIDDEN_ON, true) && (new ZementAssistant($this->context))->enabled();
    }

    /**
     * Configuración que lee views/js/assistant-bubble.js (atributo data-zm-bubble).
     *
     * @return array<string, mixed>
     */
    public function config(): array
    {
        $iso = (string) $this->context->language->iso_code;
        $strings = self::STRINGS[$iso] ?? self::STRINGS['en'];
        $product = $this->product();
        $errors = ZementAssistant::ERRORS[$iso] ?? ZementAssistant::ERRORS['es'];
        $chat = 'modules/' . $this->module->name . '/views/js/assistant-chat.js';

        return [
            'url' => $this->context->link->getModuleLink($this->module->name, 'assistant'),
            'chatScript' => $this->context->shop->getBaseURI() . $chat . '?v=' . (string) @filemtime(_PS_ROOT_DIR_ . '/' . $chat),
            'token' => Tools::getToken(false),
            'maxMessages' => ZementAssistant::MAX_MESSAGES,
            'maxChars' => ZementAssistant::MAX_CHARS,
            'product' => $product,
            'privacyUrl' => (string) Configuration::get('ZEMENT_PRIVACY_URL', (int) $this->context->language->id),
            'email' => self::EMAIL,
            'phone' => self::PHONE,
            'strings' => [
                ...$strings,
                'intro' => $product === null
                    ? $strings['intro']
                    : str_replace('{product}', $product['name'], $strings['introProduct']),
                'error' => str_replace('{email}', self::EMAIL, $errors['assistantError']),
            ],
        ];
    }

    /** @return array{id: int, name: string}|null producto de la ficha que se está viendo */
    private function product(): ?array
    {
        if (($this->context->controller->php_self ?? '') !== 'product') {
            return null;
        }
        $id = (int) Tools::getValue('id_product');
        $name = $id > 0 ? Product::getProductName($id, null, (int) $this->context->language->id) : '';

        return $name ? ['id' => $id, 'name' => (string) $name] : null;
    }
}
