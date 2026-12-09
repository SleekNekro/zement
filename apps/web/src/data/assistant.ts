/**
 * Burbuja del asistente en la web (components/layout/AssistantBubble.astro): textos en los 8
 * idiomas. En la web el asistente orienta por sistema y lleva a la tienda; las respuestas las da el
 * mismo asistente de la tienda (módulo zementcommerce, controlador assistant).
 */
import type { Locale } from '../i18n/locales';

export interface AssistantStrings {
  open: string;
  short: string;
  title: string;
  close: string;
  intro: string;
  introSystem: string;
  note: string;
  privacy: string;
  label: string;
  placeholder: string;
  send: string;
  reset: string;
  typing: string;
  handoff: string;
  email: string;
  phone: string;
  mailSubject: string;
  shop: string;
  planner: string;
  products: string;
  error: string;
}

export const assistantStrings: Record<Locale, AssistantStrings> = {
  es: {
    open: 'Pregunta al asistente',
    short: 'Asistente',
    title: 'Asistente Zement',
    close: 'Cerrar el asistente',
    intro:
      'Hola, soy el asistente de Zement. Cuéntame dónde quieres el microcemento (suelo, pared, baño, exterior) y te digo qué sistema y qué productos necesitas.',
    introSystem:
      'Hola, soy el asistente de Zement. ¿Dudas con el sistema de microcemento? Pregúntame por las capas, el soporte o el acabado y te digo qué necesitas para tu proyecto.',
    note: 'Te contesta una IA con la información técnica de Zement y puede equivocarse: para tu obra, confírmalo con el equipo.',
    privacy: 'Privacidad',
    label: 'Tu pregunta',
    placeholder: 'Escribe tu pregunta…',
    send: 'Enviar',
    reset: 'Nueva conversación',
    typing: 'Escribiendo…',
    handoff: 'Para esto mejor habla con el equipo:',
    email: 'Escríbenos',
    phone: 'Llámanos',
    mailSubject: 'Consulta desde el asistente de la web',
    shop: 'Ir a la tienda',
    planner: 'Calcula tu proyecto',
    products: 'En la tienda',
    error: 'Ahora mismo no puedo contestar. Escríbenos a info@zement.es y te respondemos.',
  },
  en: {
    open: 'Ask the assistant',
    short: 'Assistant',
    title: 'Zement assistant',
    close: 'Close the assistant',
    intro:
      "Hi, I'm the Zement assistant. Tell me where you want microcement (floor, wall, bathroom, outdoors) and I'll tell you which system and products you need.",
    introSystem:
      "Hi, I'm the Zement assistant. Questions about the microcement system? Ask me about the layers, the substrate or the finish and I'll tell you what your project needs.",
    note: "An AI answers using Zement's technical information and can make mistakes: check with the team before you start your job.",
    privacy: 'Privacy',
    label: 'Your question',
    placeholder: 'Type your question…',
    send: 'Send',
    reset: 'New conversation',
    typing: 'Typing…',
    handoff: "For this, it's best to talk to the team:",
    email: 'Email us',
    phone: 'Call us',
    mailSubject: 'Question from the website assistant',
    shop: 'Go to the shop',
    planner: 'Plan your project',
    products: 'In the shop',
    error: "I can't answer right now. Write to us at info@zement.es and we'll reply.",
  },
  de: {
    open: 'Fragen Sie den Assistenten',
    short: 'Assistent',
    title: 'Zement-Assistent',
    close: 'Assistenten schließen',
    intro:
      'Hallo, ich bin der Zement-Assistent. Sagen Sie mir, wo der Mikrozement hin soll (Boden, Wand, Bad, außen), und ich nenne Ihnen das passende System und die Produkte.',
    introSystem:
      'Hallo, ich bin der Zement-Assistent. Fragen zum Mikrozement-System? Fragen Sie mich nach den Schichten, dem Untergrund oder dem Finish, und ich sage Ihnen, was Ihr Projekt braucht.',
    note: 'Es antwortet eine KI mit den technischen Informationen von Zement und kann sich irren: Klären Sie Ihr Projekt mit dem Team ab.',
    privacy: 'Datenschutz',
    label: 'Ihre Frage',
    placeholder: 'Schreiben Sie Ihre Frage…',
    send: 'Senden',
    reset: 'Neues Gespräch',
    typing: 'Schreibt…',
    handoff: 'Dafür sprechen Sie am besten mit dem Team:',
    email: 'Schreiben Sie uns',
    phone: 'Rufen Sie uns an',
    mailSubject: 'Anfrage über den Assistenten der Website',
    shop: 'Zum Shop',
    planner: 'Projekt berechnen',
    products: 'Im Shop',
    error: 'Ich kann gerade nicht antworten. Schreiben Sie uns an info@zement.es, wir melden uns.',
  },
  fr: {
    open: 'Posez votre question à l’assistant',
    short: 'Assistant',
    title: 'Assistant Zement',
    close: 'Fermer l’assistant',
    intro:
      'Bonjour, je suis l’assistant Zement. Dites-moi où vous voulez du microciment (sol, mur, salle de bains, extérieur) et je vous indique le système et les produits nécessaires.',
    introSystem:
      'Bonjour, je suis l’assistant Zement. Des questions sur le système de microciment ? Interrogez-moi sur les couches, le support ou la finition et je vous dis ce qu’il faut pour votre projet.',
    note: 'Une IA vous répond à partir des informations techniques de Zement et peut se tromper : pour votre chantier, vérifiez auprès de l’équipe.',
    privacy: 'Confidentialité',
    label: 'Votre question',
    placeholder: 'Écrivez votre question…',
    send: 'Envoyer',
    reset: 'Nouvelle conversation',
    typing: 'En train d’écrire…',
    handoff: 'Pour cela, mieux vaut parler à l’équipe :',
    email: 'Écrivez-nous',
    phone: 'Appelez-nous',
    mailSubject: 'Question depuis l’assistant du site',
    shop: 'Aller à la boutique',
    planner: 'Calculez votre projet',
    products: 'En boutique',
    error:
      'Je ne peux pas répondre pour le moment. Écrivez-nous à info@zement.es et nous vous répondrons.',
  },
  it: {
    open: 'Chiedi all’assistente',
    short: 'Assistente',
    title: 'Assistente Zement',
    close: 'Chiudi l’assistente',
    intro:
      'Ciao, sono l’assistente di Zement. Dimmi dove vuoi il microcemento (pavimento, parete, bagno, esterno) e ti dico quale sistema e quali prodotti ti servono.',
    introSystem:
      'Ciao, sono l’assistente di Zement. Dubbi sul sistema di microcemento? Chiedimi degli strati, del supporto o della finitura e ti dico cosa serve al tuo progetto.',
    note: 'Ti risponde un’IA con le informazioni tecniche di Zement e può sbagliare: per il tuo cantiere, verifica con il team.',
    privacy: 'Privacy',
    label: 'La tua domanda',
    placeholder: 'Scrivi la tua domanda…',
    send: 'Invia',
    reset: 'Nuova conversazione',
    typing: 'Sta scrivendo…',
    handoff: 'Per questo è meglio parlare con il team:',
    email: 'Scrivici',
    phone: 'Chiamaci',
    mailSubject: 'Domanda dall’assistente del sito',
    shop: 'Vai al negozio',
    planner: 'Calcola il tuo progetto',
    products: 'Nel negozio',
    error: 'Ora non riesco a rispondere. Scrivici a info@zement.es e ti risponderemo.',
  },
  pl: {
    open: 'Zapytaj asystenta',
    short: 'Asystent',
    title: 'Asystent Zement',
    close: 'Zamknij asystenta',
    intro:
      'Cześć, jestem asystentem Zement. Napisz, gdzie chcesz mikrocement (podłoga, ściana, łazienka, na zewnątrz), a powiem ci, jaki system i jakie produkty są potrzebne.',
    introSystem:
      'Cześć, jestem asystentem Zement. Pytania o system mikrocementu? Zapytaj o warstwy, podłoże lub wykończenie, a powiem ci, czego potrzebuje twój projekt.',
    note: 'Odpowiada AI na podstawie informacji technicznych Zement i może się mylić: przed pracami potwierdź to z zespołem.',
    privacy: 'Prywatność',
    label: 'Twoje pytanie',
    placeholder: 'Napisz pytanie…',
    send: 'Wyślij',
    reset: 'Nowa rozmowa',
    typing: 'Pisze…',
    handoff: 'W tej sprawie najlepiej porozmawiaj z zespołem:',
    email: 'Napisz do nas',
    phone: 'Zadzwoń',
    mailSubject: 'Pytanie z asystenta strony',
    shop: 'Przejdź do sklepu',
    planner: 'Oblicz swój projekt',
    products: 'W sklepie',
    error: 'Nie mogę teraz odpowiedzieć. Napisz do nas na info@zement.es, odpiszemy.',
  },
  no: {
    open: 'Spør assistenten',
    short: 'Assistent',
    title: 'Zement-assistent',
    close: 'Lukk assistenten',
    intro:
      'Hei, jeg er Zement-assistenten. Fortell meg hvor du vil ha mikrosement (gulv, vegg, bad, ute), så sier jeg hvilket system og hvilke produkter du trenger.',
    introSystem:
      'Hei, jeg er Zement-assistenten. Spørsmål om mikrosementsystemet? Spør meg om lagene, underlaget eller finishen, så sier jeg hva prosjektet ditt trenger.',
    note: 'Det er en KI som svarer ut fra Zements tekniske informasjon, og den kan ta feil: sjekk med teamet før du starter.',
    privacy: 'Personvern',
    label: 'Spørsmålet ditt',
    placeholder: 'Skriv spørsmålet ditt…',
    send: 'Send',
    reset: 'Ny samtale',
    typing: 'Skriver…',
    handoff: 'Dette er det best å ta med teamet:',
    email: 'Skriv til oss',
    phone: 'Ring oss',
    mailSubject: 'Spørsmål fra assistenten på nettsiden',
    shop: 'Gå til butikken',
    planner: 'Beregn prosjektet ditt',
    products: 'I butikken',
    error: 'Jeg kan ikke svare akkurat nå. Skriv til oss på info@zement.es, så svarer vi.',
  },
  fi: {
    open: 'Kysy avustajalta',
    short: 'Avustaja',
    title: 'Zement-avustaja',
    close: 'Sulje avustaja',
    intro:
      'Hei, olen Zementin avustaja. Kerro, mihin haluat mikrosementtiä (lattia, seinä, kylpyhuone, ulkotilat), niin kerron, mikä järjestelmä ja mitkä tuotteet tarvitset.',
    introSystem:
      'Hei, olen Zementin avustaja. Kysyttävää mikrosementtijärjestelmästä? Kysy kerroksista, alustasta tai pintakäsittelystä, niin kerron, mitä projektisi tarvitsee.',
    note: 'Vastaukset antaa tekoäly Zementin teknisten tietojen pohjalta, ja se voi erehtyä: varmista työmaasi asiat tiimiltä.',
    privacy: 'Tietosuoja',
    label: 'Kysymyksesi',
    placeholder: 'Kirjoita kysymyksesi…',
    send: 'Lähetä',
    reset: 'Uusi keskustelu',
    typing: 'Kirjoittaa…',
    handoff: 'Tästä kannattaa puhua tiimin kanssa:',
    email: 'Kirjoita meille',
    phone: 'Soita meille',
    mailSubject: 'Kysymys verkkosivun avustajasta',
    shop: 'Siirry kauppaan',
    planner: 'Laske projektisi',
    products: 'Kaupassa',
    error:
      'En pysty vastaamaan juuri nyt. Kirjoita meille osoitteeseen info@zement.es, niin vastaamme.',
  },
};
