/**
 * La gama del sistema de microcemento en la página de sistema: las cuatro familias (SystemFamilies)
 * y cómo se combinan base, acabado y protección, con la receta de cada zona (SystemCombine).
 *
 * Fuente: el manual técnico (10/12 y 14/12/2026), que manda sobre catálogo y fichas, tal como lo
 * recoge apps/tienda/catalog/planner.json (capas, preparación, protección y zonas); los textos de
 * familia salen de apps/tienda/catalog/catalog.json. Si cambia una regla en planner.json, cambiarla
 * aquí también. Cada texto lleva los 8 idiomas; un valor «TODO…» se muestra como pendiente.
 */
import type { Locale } from '../i18n/locales';

type Localized = Record<Locale, string>;

export interface RangeFamily {
  name: string;
  /** Cómo es: en polvo, listo al uso, bicomponente, autonivelante. */
  kind: Localized;
  /** Cómo se trabaja en obra. */
  how: Localized;
  /** Granos de la familia (nombres de producto: no se traducen). */
  grades: string;
  /** Dónde encaja dentro del sistema. */
  use: Localized;
  /** Familia en la tienda: enlace estable «z/c/<clave de catalog.json>». */
  shopPath: string;
}

export interface RangeRule {
  title: Localized;
  text: Localized;
}

export interface RangeZone {
  zone: Localized;
  base: Localized;
  finish: Localized;
  protection: Localized;
}

export interface RangeText {
  familiesTitle: string;
  familiesText: string;
  gradesLabel: string;
  useLabel: string;
  familyCta: string;
  combineTitle: string;
  combineText: string;
  zonesTitle: string;
  zonesText: string;
  zoneLabel: string;
  baseLabel: string;
  finishLabel: string;
  protectionLabel: string;
}

export const rangeText: Record<Locale, RangeText> = {
  es: {
    familiesTitle: 'Cuatro formas de trabajarlo',
    familiesText:
      'La base y el acabado se hacen con microcemento Zement, que tiene cuatro familias. En nuestras recetas la base es en polvo; el acabado lo eliges según la zona y cómo prefieras trabajar.',
    gradesLabel: 'Granos',
    useLabel: 'Dónde encaja',
    familyCta: 'Ver la familia',
    combineTitle: 'Cómo se combinan',
    combineText:
      'Base, acabado y protección no se mezclan al azar: estas son las reglas que seguimos en cada obra.',
    zonesTitle: 'Qué usar en cada zona',
    zonesText:
      'La receta de partida para cada superficie. El soporte y la obra pueden cambiarla: si dudas, pregúntanos.',
    zoneLabel: 'Zona',
    baseLabel: 'Base',
    finishLabel: 'Acabado',
    protectionLabel: 'Protección',
  },
  en: {
    familiesTitle: 'Four ways to work with it',
    familiesText:
      'The base and the finish are made with Zement microcement, which comes in four families. In our recipes the base is powder; you choose the finish by area and by how you prefer to work.',
    gradesLabel: 'Grades',
    useLabel: 'Where it fits',
    familyCta: 'See the family',
    combineTitle: 'How they combine',
    combineText:
      'Base, finish and protection are not combined at random: these are the rules we follow on every job.',
    zonesTitle: 'What to use in each area',
    zonesText:
      'The starting recipe for each surface. The substrate and the job may change it: if in doubt, ask us.',
    zoneLabel: 'Area',
    baseLabel: 'Base',
    finishLabel: 'Finish',
    protectionLabel: 'Protection',
  },
  de: {
    familiesTitle: 'Vier Arten, damit zu arbeiten',
    familiesText:
      'Grund- und Deckschicht entstehen aus Zement-Mikrozement, den es in vier Familien gibt. In unseren Rezepten ist die Grundschicht aus Pulver; die Deckschicht wählen Sie je nach Bereich und Arbeitsweise.',
    gradesLabel: 'Körnungen',
    useLabel: 'Einsatz',
    familyCta: 'Zur Familie',
    combineTitle: 'Wie sie zusammenpassen',
    combineText:
      'Grundschicht, Deckschicht und Schutz werden nicht beliebig kombiniert: Diese Regeln befolgen wir auf jeder Baustelle.',
    zonesTitle: 'Was in welchem Bereich',
    zonesText:
      'Das Ausgangsrezept für jede Fläche. Untergrund und Baustelle können es ändern: Fragen Sie uns im Zweifel.',
    zoneLabel: 'Bereich',
    baseLabel: 'Grundschicht',
    finishLabel: 'Deckschicht',
    protectionLabel: 'Schutz',
  },
  fr: {
    familiesTitle: 'Quatre façons de le travailler',
    familiesText:
      'La base et la finition se font avec le microciment Zement, décliné en quatre familles. Dans nos recettes, la base est en poudre ; vous choisissez la finition selon la zone et votre façon de travailler.',
    gradesLabel: 'Granulométries',
    useLabel: 'Où il s’utilise',
    familyCta: 'Voir la famille',
    combineTitle: 'Comment ils se combinent',
    combineText:
      'Base, finition et protection ne se combinent pas au hasard : voici les règles que nous suivons sur chaque chantier.',
    zonesTitle: 'Quoi utiliser dans chaque zone',
    zonesText:
      'La recette de départ pour chaque surface. Le support et le chantier peuvent la modifier : en cas de doute, demandez-nous.',
    zoneLabel: 'Zone',
    baseLabel: 'Base',
    finishLabel: 'Finition',
    protectionLabel: 'Protection',
  },
  it: {
    familiesTitle: 'Quattro modi di lavorarlo',
    familiesText:
      'La base e la finitura si realizzano con il microcemento Zement, disponibile in quattro famiglie. Nelle nostre ricette la base è in polvere; la finitura la scegli in base alla zona e a come preferisci lavorare.',
    gradesLabel: 'Granulometrie',
    useLabel: 'Dove si usa',
    familyCta: 'Vedi la famiglia',
    combineTitle: 'Come si combinano',
    combineText:
      'Base, finitura e protezione non si combinano a caso: queste sono le regole che seguiamo in ogni cantiere.',
    zonesTitle: 'Cosa usare in ogni zona',
    zonesText:
      'La ricetta di partenza per ogni superficie. Il supporto e il cantiere possono cambiarla: nel dubbio, chiedici.',
    zoneLabel: 'Zona',
    baseLabel: 'Base',
    finishLabel: 'Finitura',
    protectionLabel: 'Protezione',
  },
  pl: {
    familiesTitle: 'Cztery sposoby pracy',
    familiesText:
      'Warstwę bazową i wykończeniową wykonuje się z mikrocementu Zement, dostępnego w czterech rodzinach. W naszych recepturach baza jest z proszku; wykończenie wybierasz według strefy i sposobu pracy.',
    gradesLabel: 'Uziarnienie',
    useLabel: 'Zastosowanie',
    familyCta: 'Zobacz rodzinę',
    combineTitle: 'Jak się je łączy',
    combineText:
      'Bazy, wykończenia i ochrony nie łączy się przypadkowo: oto zasady, których trzymamy się na każdej budowie.',
    zonesTitle: 'Co zastosować w każdej strefie',
    zonesText:
      'Wyjściowa receptura dla każdej powierzchni. Podłoże i budowa mogą ją zmienić: w razie wątpliwości zapytaj nas.',
    zoneLabel: 'Strefa',
    baseLabel: 'Baza',
    finishLabel: 'Wykończenie',
    protectionLabel: 'Ochrona',
  },
  no: {
    familiesTitle: 'Fire måter å jobbe med det på',
    familiesText:
      'Grunnlaget og overflaten lages med Zement mikrosement, som finnes i fire familier. I våre oppskrifter er grunnlaget pulver; overflaten velger du etter område og hvordan du foretrekker å jobbe.',
    gradesLabel: 'Kornstørrelser',
    useLabel: 'Hvor det passer',
    familyCta: 'Se familien',
    combineTitle: 'Slik kombineres de',
    combineText:
      'Grunnlag, overflate og beskyttelse kombineres ikke tilfeldig: Dette er reglene vi følger på hver jobb.',
    zonesTitle: 'Hva du bruker i hvert område',
    zonesText:
      'Utgangsoppskriften for hver flate. Underlaget og jobben kan endre den: Spør oss hvis du er i tvil.',
    zoneLabel: 'Område',
    baseLabel: 'Grunnlag',
    finishLabel: 'Overflate',
    protectionLabel: 'Beskyttelse',
  },
  fi: {
    familiesTitle: 'Neljä tapaa työstää',
    familiesText:
      'Pohja- ja pintakerros tehdään Zement-mikrosementistä, jota on neljää tuoteperhettä. Resepteissämme pohja on jauhetta; pinnan valitset tilan ja työtavan mukaan.',
    gradesLabel: 'Raekoot',
    useLabel: 'Käyttökohde',
    familyCta: 'Katso tuoteperhe',
    combineTitle: 'Miten ne yhdistetään',
    combineText:
      'Pohjaa, pintaa ja suojausta ei yhdistetä sattumanvaraisesti: näitä sääntöjä noudatamme jokaisessa kohteessa.',
    zonesTitle: 'Mitä käyttää missäkin',
    zonesText:
      'Lähtöresepti jokaiselle pinnalle. Alusta ja kohde voivat muuttaa sitä: kysy meiltä, jos olet epävarma.',
    zoneLabel: 'Tila',
    baseLabel: 'Pohja',
    finishLabel: 'Pinta',
    protectionLabel: 'Suojaus',
  },
};

/** Las cuatro familias de microcemento, en el orden de la tienda. */
export const rangeFamilies: RangeFamily[] = [
  {
    name: 'Aqua Mix',
    kind: {
      es: 'En polvo · monocomponente',
      en: 'Powder · one-component',
      de: 'Pulver · einkomponentig',
      fr: 'En poudre · monocomposant',
      it: 'In polvere · monocomponente',
      pl: 'W proszku · jednoskładnikowy',
      no: 'Pulver · enkomponent',
      fi: 'Jauhe · yksikomponenttinen',
    },
    how: {
      es: 'Lo mezclas con agua en obra. Entre manos de la misma familia admite fresco sobre fresco, unas 2 h.',
      en: 'You mix it with water on site. Coats of the same family can go wet on wet, about 2 h apart.',
      de: 'Wird auf der Baustelle mit Wasser angemischt. Schichten derselben Familie gehen frisch in frisch, etwa 2 h Abstand.',
      fr: 'À mélanger avec de l’eau sur le chantier. Les couches de la même famille s’appliquent frais sur frais, à environ 2 h d’intervalle.',
      it: 'Lo misceli con acqua in cantiere. Le mani della stessa famiglia si applicano fresco su fresco, a circa 2 h l’una dall’altra.',
      pl: 'Mieszasz go z wodą na budowie. Warstwy tej samej rodziny nakłada się „mokre na mokre”, co około 2 h.',
      no: 'Blandes med vann på stedet. Strøk i samme familie kan legges vått i vått, med ca. 2 t mellom.',
      fi: 'Sekoitetaan veteen työmaalla. Saman perheen kerrokset voi levittää märkää märälle noin 2 h välein.',
    },
    grades: 'Basis Grob 0,6 · Basis 0,4 · Mittel 0,2 · Fein 0,02/0,06',
    use: {
      es: 'La base de toda preparación. Como acabado, sobre todo en exterior, fachadas, piscinas, paredes y encimeras.',
      en: 'The base of every preparation. As a finish, above all outdoors and on façades, pools, walls and worktops.',
      de: 'Die Grundlage jeder Vorbereitung. Als Deckschicht vor allem außen, an Fassaden, Pools, Wänden und Arbeitsplatten.',
      fr: 'La base de toute préparation. En finition, surtout en extérieur, façades, piscines, murs et plans de travail.',
      it: 'La base di ogni preparazione. Come finitura, soprattutto in esterno, facciate, piscine, pareti e piani di lavoro.',
      pl: 'Podstawa każdego przygotowania. Jako wykończenie głównie na zewnątrz, na elewacjach, w basenach, na ścianach i blatach.',
      no: 'Grunnlaget i all forberedelse. Som overflate særlig ute, på fasader, i basseng, på vegger og benkeplater.',
      fi: 'Jokaisen esikäsittelyn pohja. Pintana etenkin ulkona, julkisivuissa, altaissa, seinissä ja työtasoissa.',
    },
    shopPath: 'z/c/aqua-mix',
  },
  {
    name: 'Direkt 1K',
    kind: {
      es: 'Listo al uso · monocomponente',
      en: 'Ready to use · one-component',
      de: 'Gebrauchsfertig · einkomponentig',
      fr: 'Prêt à l’emploi · monocomposant',
      it: 'Pronto all’uso · monocomponente',
      pl: 'Gotowy do użycia · jednoskładnikowy',
      no: 'Bruksklar · enkomponent',
      fi: 'Käyttövalmis · yksikomponenttinen',
    },
    how: {
      es: 'Abres el cubo y aplicas: no hay mezclas en obra.',
      en: 'Open the tub and apply: no mixing on site.',
      de: 'Eimer öffnen und auftragen: kein Anmischen auf der Baustelle.',
      fr: 'Ouvrez le seau et appliquez : aucun mélange sur le chantier.',
      it: 'Apri il secchio e applichi: nessuna miscelazione in cantiere.',
      pl: 'Otwierasz wiadro i nakładasz: bez mieszania na budowie.',
      no: 'Åpne spannet og påfør: ingen blanding på stedet.',
      fi: 'Avaa ämpäri ja levitä: ei sekoitusta työmaalla.',
    },
    grades: 'Basis · Mittel · Fein',
    use: {
      es: 'El acabado habitual en paredes, baños, encimeras y suelos de interior.',
      en: 'The usual finish on walls, bathrooms, worktops and indoor floors.',
      de: 'Die übliche Deckschicht für Wände, Bäder, Arbeitsplatten und Innenböden.',
      fr: 'La finition habituelle des murs, salles de bains, plans de travail et sols intérieurs.',
      it: 'La finitura abituale per pareti, bagni, piani di lavoro e pavimenti interni.',
      pl: 'Typowe wykończenie ścian, łazienek, blatów i podłóg wewnętrznych.',
      no: 'Den vanlige overflaten på vegger, bad, benkeplater og innendørs gulv.',
      fi: 'Tavallinen pinta seinille, kylpyhuoneisiin, työtasoille ja sisälattioille.',
    },
    shopPath: 'z/c/direkt-1k',
  },
  {
    name: 'Direkt 2K',
    kind: {
      es: 'Listo al uso · bicomponente',
      en: 'Ready to use · two-component',
      de: 'Gebrauchsfertig · zweikomponentig',
      fr: 'Prêt à l’emploi · bicomposant',
      it: 'Pronto all’uso · bicomponente',
      pl: 'Gotowy do użycia · dwuskładnikowy',
      no: 'Bruksklar · tokomponent',
      fi: 'Käyttövalmis · kaksikomponenttinen',
    },
    how: {
      es: 'Pasta con endurecedor: se mezclan sus dos componentes antes de aplicar.',
      en: 'Paste with hardener: its two components are mixed before applying.',
      de: 'Paste mit Härter: Beide Komponenten werden vor dem Auftragen gemischt.',
      fr: 'Pâte avec durcisseur : ses deux composants se mélangent avant l’application.',
      it: 'Pasta con indurente: i due componenti si miscelano prima di applicare.',
      pl: 'Pasta z utwardzaczem: oba składniki miesza się przed nałożeniem.',
      no: 'Pasta med herder: de to komponentene blandes før påføring.',
      fi: 'Kovettimella varustettu massa: kaksi komponenttia sekoitetaan ennen levitystä.',
    },
    grades: 'Basis · Mittel · Fein',
    use: {
      es: 'Más dureza y adherencia para suelos de mucho uso: escaleras, garajes, suelos de baño y exterior.',
      en: 'More hardness and adhesion for heavily used floors: stairs, garages, bathroom floors and outdoors.',
      de: 'Mehr Härte und Haftung für stark beanspruchte Böden: Treppen, Garagen, Badböden und außen.',
      fr: 'Plus de dureté et d’adhérence pour les sols très sollicités : escaliers, garages, sols de salle de bains et extérieur.',
      it: 'Più durezza e adesione per pavimenti molto sollecitati: scale, garage, pavimenti del bagno ed esterno.',
      pl: 'Większa twardość i przyczepność dla mocno użytkowanych podłóg: schody, garaże, podłogi łazienek i na zewnątrz.',
      no: 'Mer hardhet og heft for gulv med mye bruk: trapper, garasjer, badegulv og ute.',
      fi: 'Lisää kovuutta ja tartuntaa kovassa käytössä oleville lattioille: portaat, autotallit, kylpyhuoneen lattiat ja ulkotilat.',
    },
    shopPath: 'z/c/direkt-2k',
  },
  {
    name: 'Direkt Pro 2K',
    kind: {
      es: 'Autonivelante · bicomponente',
      en: 'Self-levelling · two-component',
      de: 'Selbstnivellierend · zweikomponentig',
      fr: 'Autonivelant · bicomposant',
      it: 'Autolivellante · bicomponente',
      pl: 'Samopoziomujący · dwuskładnikowy',
      no: 'Selvutjevnende · tokomponent',
      fi: 'Itsestään tasoittuva · kaksikomponenttinen',
    },
    how: {
      es: 'Se vierte y se extiende solo. Una o dos manos, de 0,5 a 1 kg/m² cada una; kit de 14 + 1 kg.',
      en: 'Poured and self-spreading. One or two coats of 0.5 to 1 kg/m² each; 14 + 1 kg kit.',
      de: 'Wird gegossen und verläuft von selbst. Ein oder zwei Aufträge zu je 0,5 bis 1 kg/m²; Set mit 14 + 1 kg.',
      fr: 'Se coule et s’étale seul. Une ou deux couches de 0,5 à 1 kg/m² chacune ; kit de 14 + 1 kg.',
      it: 'Si versa e si stende da solo. Una o due mani da 0,5 a 1 kg/m² ciascuna; kit da 14 + 1 kg.',
      pl: 'Wylewa się go i sam się rozpływa. Jedna lub dwie warstwy po 0,5–1 kg/m²; zestaw 14 + 1 kg.',
      no: 'Helles ut og flyter av seg selv. Ett eller to strøk à 0,5–1 kg/m²; sett på 14 + 1 kg.',
      fi: 'Kaadetaan, ja se levittyy itsestään. Yksi tai kaksi kerrosta, kukin 0,5–1 kg/m²; 14 + 1 kg:n pakkaus.',
    },
    grades: 'Mittel · Fein',
    use: {
      es: 'Solo suelos de interior: una superficie continua y uniforme. No se usa en tabicas de escalera.',
      en: 'Indoor floors only: a continuous, even surface. Not used on stair risers.',
      de: 'Nur für Innenböden: eine durchgehende, gleichmäßige Fläche. Nicht für Setzstufen.',
      fr: 'Sols intérieurs uniquement : une surface continue et uniforme. Pas sur les contremarches.',
      it: 'Solo pavimenti interni: una superficie continua e uniforme. Non si usa sulle alzate delle scale.',
      pl: 'Tylko podłogi wewnętrzne: ciągła, równa powierzchnia. Nie stosuje się na podstopnicach.',
      no: 'Kun innendørs gulv: en sammenhengende, jevn flate. Brukes ikke på opptrinn.',
      fi: 'Vain sisälattioille: yhtenäinen, tasainen pinta. Ei portaiden nousupinnoille.',
    },
    shopPath: 'z/c/direkt-level-2k',
  },
];

/** Reglas para combinar base, acabado y protección (manual técnico, 10/12 y 14/12/2026). */
export const rangeRules: RangeRule[] = [
  {
    title: {
      es: 'La base, en polvo',
      en: 'A powder base',
      de: 'Grundschicht aus Pulver',
      fr: 'Une base en poudre',
      it: 'La base, in polvere',
      pl: 'Baza z proszku',
      no: 'Grunnlag av pulver',
      fi: 'Pohja jauheesta',
    },
    text: {
      es: 'En suelos y sobre azulejo, dos manos de Basis Grob 0,6 y una de Basis 0,4. En paredes, dos manos de Basis 0,4.',
      en: 'On floors and over tiles, two coats of Basis Grob 0,6 and one of Basis 0,4. On walls, two coats of Basis 0,4.',
      de: 'Auf Böden und auf Fliesen zwei Schichten Basis Grob 0,6 und eine Basis 0,4. An Wänden zwei Schichten Basis 0,4.',
      fr: 'Sur sols et sur carrelage, deux couches de Basis Grob 0,6 et une de Basis 0,4. Sur murs, deux couches de Basis 0,4.',
      it: 'Su pavimenti e su piastrelle, due mani di Basis Grob 0,6 e una di Basis 0,4. Su pareti, due mani di Basis 0,4.',
      pl: 'Na podłogach i na płytkach dwie warstwy Basis Grob 0,6 i jedna Basis 0,4. Na ścianach dwie warstwy Basis 0,4.',
      no: 'På gulv og over fliser to strøk Basis Grob 0,6 og ett Basis 0,4. På vegger to strøk Basis 0,4.',
      fi: 'Lattioilla ja laattojen päällä kaksi kerrosta Basis Grob 0,6:ta ja yksi Basis 0,4:ää. Seinillä kaksi kerrosta Basis 0,4:ää.',
    },
  },
  {
    title: {
      es: 'Del grano grueso al fino',
      en: 'From coarse to fine',
      de: 'Von grob zu fein',
      fr: 'Du gros grain au fin',
      it: 'Dal grano grosso al fine',
      pl: 'Od grubego do drobnego',
      no: 'Fra grovt til fint',
      fi: 'Karkeasta hienoon',
    },
    text: {
      es: 'Mittel va directo sobre Basis Grob. Fein necesita antes una mano de Basis 0,4 que cubra el árido grueso.',
      en: 'Mittel goes straight onto Basis Grob. Fein needs a coat of Basis 0,4 first to cover the coarse aggregate.',
      de: 'Mittel kommt direkt auf Basis Grob. Fein braucht vorher eine Schicht Basis 0,4, die das grobe Korn abdeckt.',
      fr: 'Mittel s’applique directement sur Basis Grob. Fein demande d’abord une couche de Basis 0,4 qui couvre le gros granulat.',
      it: 'Mittel va direttamente su Basis Grob. Fein richiede prima una mano di Basis 0,4 che copra l’inerte grosso.',
      pl: 'Mittel nakłada się bezpośrednio na Basis Grob. Fein wymaga najpierw warstwy Basis 0,4, która przykryje grube kruszywo.',
      no: 'Mittel legges rett på Basis Grob. Fein trenger først et strøk Basis 0,4 som dekker det grove tilslaget.',
      fi: 'Mittel levitetään suoraan Basis Grobin päälle. Fein tarvitsee ensin Basis 0,4 -kerroksen, joka peittää karkean kiviaineksen.',
    },
  },
  {
    title: {
      es: 'Tapaporos antes del 2K',
      en: 'Pore sealer before 2K',
      de: 'Porenschluss vor 2K',
      fr: 'Bouche-pores avant le 2K',
      it: 'Turapori prima del 2K',
      pl: 'Wypełniacz porów przed 2K',
      no: 'Poretetting før 2K',
      fi: 'Huokostäyte ennen 2K:ta',
    },
    text: {
      es: 'Sobre una base en polvo, antes de Direkt 2K o Direkt Pro 2K, una mano de Zement Latex Flex diluido 1:1 con agua, 24 h antes del acabado. Sin ella, el aire sale por el acabado y aparecen burbujas. No hace falta bajo Direkt 1K ni Aqua Mix.',
      en: 'Over a powder base, before Direkt 2K or Direkt Pro 2K, one coat of Zement Latex Flex diluted 1:1 with water, 24 h before the finish. Without it, air escapes through the finish and bubbles appear. Not needed under Direkt 1K or Aqua Mix.',
      de: 'Auf einer Pulver-Grundschicht vor Direkt 2K oder Direkt Pro 2K eine Schicht Zement Latex Flex, 1:1 mit Wasser verdünnt, 24 h vor der Deckschicht. Ohne sie tritt Luft durch die Deckschicht aus und es bilden sich Blasen. Unter Direkt 1K und Aqua Mix nicht nötig.',
      fr: 'Sur une base en poudre, avant Direkt 2K ou Direkt Pro 2K, une couche de Zement Latex Flex dilué 1:1 avec de l’eau, 24 h avant la finition. Sans elle, l’air s’échappe par la finition et des bulles apparaissent. Inutile sous Direkt 1K et Aqua Mix.',
      it: 'Su una base in polvere, prima di Direkt 2K o Direkt Pro 2K, una mano di Zement Latex Flex diluito 1:1 con acqua, 24 h prima della finitura. Senza, l’aria esce attraverso la finitura e compaiono bolle. Non serve sotto Direkt 1K né Aqua Mix.',
      pl: 'Na bazie z proszku, przed Direkt 2K lub Direkt Pro 2K, jedna warstwa Zement Latex Flex rozcieńczonego wodą 1:1, 24 h przed wykończeniem. Bez niej powietrze uchodzi przez wykończenie i pojawiają się pęcherze. Niepotrzebna pod Direkt 1K i Aqua Mix.',
      no: 'På et pulvergrunnlag, før Direkt 2K eller Direkt Pro 2K, ett strøk Zement Latex Flex fortynnet 1:1 med vann, 24 t før overflaten. Uten det slipper luft ut gjennom overflaten og det oppstår bobler. Trengs ikke under Direkt 1K eller Aqua Mix.',
      fi: 'Jauhepohjan päälle ennen Direkt 2K:ta tai Direkt Pro 2K:ta yksi kerros Zement Latex Flexiä 1:1 veteen laimennettuna, 24 h ennen pintaa. Ilman sitä ilma purkautuu pinnan läpi ja syntyy kuplia. Ei tarvita Direkt 1K:n eikä Aqua Mixin alla.',
    },
  },
  {
    title: {
      es: 'Efecto aguas',
      en: 'Clouded effect',
      de: 'Wolkeneffekt',
      fr: 'Effet nuagé',
      it: 'Effetto velature',
      pl: 'Efekt chmurek',
      no: 'Skyet effekt',
      fi: 'Pilvimäinen efekti',
    },
    text: {
      es: 'Para dar aguas sobre Direkt 2K o Direkt Pro 2K, una última mano de Fein Direkt 1K, lijada a mano con grano 220–240.',
      en: 'To add a clouded effect over Direkt 2K or Direkt Pro 2K, a final coat of Fein Direkt 1K, hand-sanded with 220–240 grit.',
      de: 'Für den Wolkeneffekt auf Direkt 2K oder Direkt Pro 2K eine letzte Schicht Fein Direkt 1K, von Hand mit Körnung 220–240 geschliffen.',
      fr: 'Pour un effet nuagé sur Direkt 2K ou Direkt Pro 2K, une dernière couche de Fein Direkt 1K, poncée à la main au grain 220–240.',
      it: 'Per l’effetto velature su Direkt 2K o Direkt Pro 2K, un’ultima mano di Fein Direkt 1K, carteggiata a mano con grana 220–240.',
      pl: 'Aby uzyskać efekt chmurek na Direkt 2K lub Direkt Pro 2K, ostatnia warstwa Fein Direkt 1K, szlifowana ręcznie papierem 220–240.',
      no: 'For skyet effekt på Direkt 2K eller Direkt Pro 2K, et siste strøk Fein Direkt 1K, håndslipt med korn 220–240.',
      fi: 'Pilvimäiseen efektiin Direkt 2K:n tai Direkt Pro 2K:n päälle viimeinen kerros Fein Direkt 1K:ta, käsin hiottuna karkeudella 220–240.',
    },
  },
  {
    title: {
      es: 'Protección al final',
      en: 'Protection last',
      de: 'Schutz zum Schluss',
      fr: 'La protection à la fin',
      it: 'La protezione alla fine',
      pl: 'Ochrona na końcu',
      no: 'Beskyttelse til slutt',
      fi: 'Suojaus viimeisenä',
    },
    text: {
      es: 'Si la última capa es en polvo, primero Zement Seal Pore. Después, Protect Aqua 2K: con rasqueta, de 3 a 5 manos; con rodillo o pistola, 2 o 3. Tras Aqua Mix, espera 24 h antes de Direkt o del barniz.',
      en: 'If the last coat is powder, Zement Seal Pore first. Then Protect Aqua 2K: 3 to 5 coats by squeegee; 2 or 3 by roller or spray. From Aqua Mix, wait 24 h before Direkt or the varnish.',
      de: 'Ist die letzte Schicht aus Pulver, zuerst Zement Seal Pore. Danach Protect Aqua 2K: mit dem Gummischieber 3 bis 5 Schichten, mit Rolle oder Spritzpistole 2 oder 3. Nach Aqua Mix 24 h warten vor Direkt oder dem Lack.',
      fr: 'Si la dernière couche est en poudre, d’abord Zement Seal Pore. Ensuite Protect Aqua 2K : de 3 à 5 couches à la raclette ; 2 ou 3 au rouleau ou au pistolet. Après Aqua Mix, 24 h avant Direkt ou le vernis.',
      it: 'Se l’ultimo strato è in polvere, prima Zement Seal Pore. Poi Protect Aqua 2K: da 3 a 5 mani a racla; 2 o 3 a rullo o a spruzzo. Da Aqua Mix, 24 h prima di Direkt o della vernice.',
      pl: 'Jeśli ostatnia warstwa jest z proszku, najpierw Zement Seal Pore. Potem Protect Aqua 2K: rakla 3–5 warstw; wałek lub pistolet 2 lub 3. Po Aqua Mix 24 h przed Direkt lub lakierem.',
      no: 'Er siste strøk pulver, først Zement Seal Pore. Deretter Protect Aqua 2K: 3 til 5 strøk med nal; 2 eller 3 med rull eller sprøyte. Etter Aqua Mix, 24 t før Direkt eller lakken.',
      fi: 'Jos viimeinen kerros on jauhetta, ensin Zement Seal Pore. Sitten Protect Aqua 2K: lastalla 3–5 kerrosta, telalla tai ruiskulla 2 tai 3. Aqua Mixin jälkeen 24 h ennen Direktiä tai lakkaa.',
    },
  },
  {
    title: {
      es: 'El color',
      en: 'Colour',
      de: 'Die Farbe',
      fr: 'La couleur',
      it: 'Il colore',
      pl: 'Kolor',
      no: 'Fargen',
      fi: 'Väri',
    },
    text: {
      es: 'Se pigmenta la última mano de base y siempre el acabado, con un bote de Zement Color Lab por cubo. Aqua Mix, Direkt 1K y Direkt 2K llevan cada uno su pigmento.',
      en: 'The last base coat and always the finish are tinted, with one tub of Zement Color Lab per pail. Aqua Mix, Direkt 1K and Direkt 2K each take their own pigment.',
      de: 'Eingefärbt werden die letzte Grundschicht und immer die Deckschicht, mit einer Dose Zement Color Lab pro Eimer. Aqua Mix, Direkt 1K und Direkt 2K haben jeweils ihr eigenes Pigment.',
      fr: 'On teinte la dernière couche de base et toujours la finition, avec un pot de Zement Color Lab par seau. Aqua Mix, Direkt 1K et Direkt 2K ont chacun leur pigment.',
      it: 'Si pigmenta l’ultima mano di base e sempre la finitura, con un barattolo di Zement Color Lab per secchio. Aqua Mix, Direkt 1K e Direkt 2K hanno ciascuno il proprio pigmento.',
      pl: 'Barwi się ostatnią warstwę bazy i zawsze wykończenie, jedną puszką Zement Color Lab na wiadro. Aqua Mix, Direkt 1K i Direkt 2K mają każdy własny pigment.',
      no: 'Siste grunnlagsstrøk og alltid overflaten farges, med én boks Zement Color Lab per spann. Aqua Mix, Direkt 1K og Direkt 2K har hver sitt pigment.',
      fi: 'Viimeinen pohjakerros ja aina pinta sävytetään, yksi purkki Zement Color Labia ämpäriä kohden. Aqua Mixillä, Direkt 1K:lla ja Direkt 2K:lla on kullakin oma pigmenttinsä.',
    },
  },
];

const floorBase: Localized = {
  es: 'Basis Grob 0,6 ×2 + Basis 0,4 ×1',
  en: 'Basis Grob 0,6 ×2 + Basis 0,4 ×1',
  de: 'Basis Grob 0,6 ×2 + Basis 0,4 ×1',
  fr: 'Basis Grob 0,6 ×2 + Basis 0,4 ×1',
  it: 'Basis Grob 0,6 ×2 + Basis 0,4 ×1',
  pl: 'Basis Grob 0,6 ×2 + Basis 0,4 ×1',
  no: 'Basis Grob 0,6 ×2 + Basis 0,4 ×1',
  fi: 'Basis Grob 0,6 ×2 + Basis 0,4 ×1',
};

const varnish: Localized = {
  es: 'Protect Aqua 2K',
  en: 'Protect Aqua 2K',
  de: 'Protect Aqua 2K',
  fr: 'Protect Aqua 2K',
  it: 'Protect Aqua 2K',
  pl: 'Protect Aqua 2K',
  no: 'Protect Aqua 2K',
  fi: 'Protect Aqua 2K',
};

/** Receta de partida por zona (planner.json → zones, pool y protection). */
export const rangeZones: RangeZone[] = [
  {
    zone: {
      es: 'Suelo interior',
      en: 'Indoor floor',
      de: 'Innenboden',
      fr: 'Sol intérieur',
      it: 'Pavimento interno',
      pl: 'Podłoga wewnętrzna',
      no: 'Innendørs gulv',
      fi: 'Sisälattia',
    },
    base: floorBase,
    finish: {
      es: 'Mittel o Fein: Direkt 1K, Direkt 2K, Aqua Mix o Direkt Pro 2K',
      en: 'Mittel or Fein: Direkt 1K, Direkt 2K, Aqua Mix or Direkt Pro 2K',
      de: 'Mittel oder Fein: Direkt 1K, Direkt 2K, Aqua Mix oder Direkt Pro 2K',
      fr: 'Mittel ou Fein : Direkt 1K, Direkt 2K, Aqua Mix ou Direkt Pro 2K',
      it: 'Mittel o Fein: Direkt 1K, Direkt 2K, Aqua Mix o Direkt Pro 2K',
      pl: 'Mittel lub Fein: Direkt 1K, Direkt 2K, Aqua Mix lub Direkt Pro 2K',
      no: 'Mittel eller Fein: Direkt 1K, Direkt 2K, Aqua Mix eller Direkt Pro 2K',
      fi: 'Mittel tai Fein: Direkt 1K, Direkt 2K, Aqua Mix tai Direkt Pro 2K',
    },
    protection: {
      es: 'Protect Aqua 2K a rasqueta, de 3 a 5 manos',
      en: 'Protect Aqua 2K by squeegee, 3 to 5 coats',
      de: 'Protect Aqua 2K mit Gummischieber, 3 bis 5 Schichten',
      fr: 'Protect Aqua 2K à la raclette, 3 à 5 couches',
      it: 'Protect Aqua 2K a racla, da 3 a 5 mani',
      pl: 'Protect Aqua 2K raklą, 3–5 warstw',
      no: 'Protect Aqua 2K med nal, 3 til 5 strøk',
      fi: 'Protect Aqua 2K lastalla, 3–5 kerrosta',
    },
  },
  {
    zone: {
      es: 'Pared',
      en: 'Wall',
      de: 'Wand',
      fr: 'Mur',
      it: 'Parete',
      pl: 'Ściana',
      no: 'Vegg',
      fi: 'Seinä',
    },
    base: {
      es: 'Basis 0,4 ×2; sobre azulejo, Basis Grob 0,6 ×2 + Basis 0,4 ×1',
      en: 'Basis 0,4 ×2; over tiles, Basis Grob 0,6 ×2 + Basis 0,4 ×1',
      de: 'Basis 0,4 ×2; auf Fliesen Basis Grob 0,6 ×2 + Basis 0,4 ×1',
      fr: 'Basis 0,4 ×2 ; sur carrelage, Basis Grob 0,6 ×2 + Basis 0,4 ×1',
      it: 'Basis 0,4 ×2; su piastrelle, Basis Grob 0,6 ×2 + Basis 0,4 ×1',
      pl: 'Basis 0,4 ×2; na płytkach Basis Grob 0,6 ×2 + Basis 0,4 ×1',
      no: 'Basis 0,4 ×2; over fliser Basis Grob 0,6 ×2 + Basis 0,4 ×1',
      fi: 'Basis 0,4 ×2; laattojen päällä Basis Grob 0,6 ×2 + Basis 0,4 ×1',
    },
    finish: {
      es: 'Fein o Mittel: Direkt 1K o Aqua Mix',
      en: 'Fein or Mittel: Direkt 1K or Aqua Mix',
      de: 'Fein oder Mittel: Direkt 1K oder Aqua Mix',
      fr: 'Fein ou Mittel : Direkt 1K ou Aqua Mix',
      it: 'Fein o Mittel: Direkt 1K o Aqua Mix',
      pl: 'Fein lub Mittel: Direkt 1K lub Aqua Mix',
      no: 'Fein eller Mittel: Direkt 1K eller Aqua Mix',
      fi: 'Fein tai Mittel: Direkt 1K tai Aqua Mix',
    },
    protection: {
      es: 'Protect Aqua 2K a pistola, 2 o 3 manos',
      en: 'Protect Aqua 2K by spray, 2 or 3 coats',
      de: 'Protect Aqua 2K mit Spritzpistole, 2 oder 3 Schichten',
      fr: 'Protect Aqua 2K au pistolet, 2 ou 3 couches',
      it: 'Protect Aqua 2K a spruzzo, 2 o 3 mani',
      pl: 'Protect Aqua 2K pistoletem, 2 lub 3 warstwy',
      no: 'Protect Aqua 2K med sprøyte, 2 eller 3 strøk',
      fi: 'Protect Aqua 2K ruiskulla, 2 tai 3 kerrosta',
    },
  },
  {
    zone: {
      es: 'Baño y ducha',
      en: 'Bathroom and shower',
      de: 'Bad und Dusche',
      fr: 'Salle de bains et douche',
      it: 'Bagno e doccia',
      pl: 'Łazienka i prysznic',
      no: 'Bad og dusj',
      fi: 'Kylpyhuone ja suihku',
    },
    base: {
      es: 'Paredes como en pared; suelo como en suelo interior',
      en: 'Walls as for walls; floor as for indoor floors',
      de: 'Wände wie bei Wänden; Boden wie beim Innenboden',
      fr: 'Murs comme pour les murs ; sol comme pour le sol intérieur',
      it: 'Pareti come per le pareti; pavimento come per il pavimento interno',
      pl: 'Ściany jak ściany; podłoga jak podłoga wewnętrzna',
      no: 'Vegger som for vegg; gulv som for innendørs gulv',
      fi: 'Seinät kuten seinissä; lattia kuten sisälattiassa',
    },
    finish: {
      es: 'Direkt 1K, preferente; en el suelo, también Direkt 2K',
      en: 'Direkt 1K preferred; on the floor, also Direkt 2K',
      de: 'Vorzugsweise Direkt 1K; am Boden auch Direkt 2K',
      fr: 'Direkt 1K de préférence ; au sol, aussi Direkt 2K',
      it: 'Preferibilmente Direkt 1K; a pavimento, anche Direkt 2K',
      pl: 'Najlepiej Direkt 1K; na podłodze także Direkt 2K',
      no: 'Helst Direkt 1K; på gulvet også Direkt 2K',
      fi: 'Mieluiten Direkt 1K; lattialla myös Direkt 2K',
    },
    protection: {
      es: 'TODO: confirmar el barniz para duchas',
      en: 'TODO: confirm the varnish for showers',
      de: 'TODO: Lack für Duschen bestätigen',
      fr: 'TODO : confirmer le vernis pour les douches',
      it: 'TODO: confermare la vernice per le docce',
      pl: 'TODO: potwierdzić lakier do pryszniców',
      no: 'TODO: bekreft lakken for dusjer',
      fi: 'TODO: vahvista suihkutilojen lakka',
    },
  },
  {
    zone: {
      es: 'Escalera',
      en: 'Staircase',
      de: 'Treppe',
      fr: 'Escalier',
      it: 'Scala',
      pl: 'Schody',
      no: 'Trapp',
      fi: 'Portaat',
    },
    base: floorBase,
    finish: {
      es: 'Direkt 2K, preferente: color continuo en huella y tabica y descuelga menos; o Direkt 1K',
      en: 'Direkt 2K preferred: even colour on treads and risers, and less sagging; or Direkt 1K',
      de: 'Vorzugsweise Direkt 2K: durchgehende Farbe auf Tritt- und Setzstufe, läuft weniger ab; oder Direkt 1K',
      fr: 'Direkt 2K de préférence : couleur continue sur marches et contremarches, et moins de coulures ; ou Direkt 1K',
      it: 'Preferibilmente Direkt 2K: colore continuo su pedate e alzate e cola meno; oppure Direkt 1K',
      pl: 'Najlepiej Direkt 2K: jednolity kolor na stopniach i podstopnicach, mniej spływa; lub Direkt 1K',
      no: 'Helst Direkt 2K: jevn farge på inntrinn og opptrinn, og renner mindre; eller Direkt 1K',
      fi: 'Mieluiten Direkt 2K: yhtenäinen väri askelmissa ja nousuissa, valuu vähemmän; tai Direkt 1K',
    },
    protection: varnish,
  },
  {
    zone: {
      es: 'Encimera y mobiliario',
      en: 'Worktop and furniture',
      de: 'Arbeitsplatte und Möbel',
      fr: 'Plan de travail et mobilier',
      it: 'Piano di lavoro e arredi',
      pl: 'Blat i meble',
      no: 'Benkeplate og møbler',
      fi: 'Työtaso ja kalusteet',
    },
    base: {
      es: 'Basis 0,4 ×2, sobre soporte rígido',
      en: 'Basis 0,4 ×2, on a rigid substrate',
      de: 'Basis 0,4 ×2, auf starrem Untergrund',
      fr: 'Basis 0,4 ×2, sur support rigide',
      it: 'Basis 0,4 ×2, su supporto rigido',
      pl: 'Basis 0,4 ×2, na sztywnym podłożu',
      no: 'Basis 0,4 ×2, på stivt underlag',
      fi: 'Basis 0,4 ×2, jäykälle alustalle',
    },
    finish: {
      es: 'Fein o Mittel: Direkt 1K o Aqua Mix',
      en: 'Fein or Mittel: Direkt 1K or Aqua Mix',
      de: 'Fein oder Mittel: Direkt 1K oder Aqua Mix',
      fr: 'Fein ou Mittel : Direkt 1K ou Aqua Mix',
      it: 'Fein o Mittel: Direkt 1K o Aqua Mix',
      pl: 'Fein lub Mittel: Direkt 1K lub Aqua Mix',
      no: 'Fein eller Mittel: Direkt 1K eller Aqua Mix',
      fi: 'Fein tai Mittel: Direkt 1K tai Aqua Mix',
    },
    protection: {
      es: 'Protect Aqua 2K a rodillo, 2 o 3 manos',
      en: 'Protect Aqua 2K by roller, 2 or 3 coats',
      de: 'Protect Aqua 2K mit Rolle, 2 oder 3 Schichten',
      fr: 'Protect Aqua 2K au rouleau, 2 ou 3 couches',
      it: 'Protect Aqua 2K a rullo, 2 o 3 mani',
      pl: 'Protect Aqua 2K wałkiem, 2 lub 3 warstwy',
      no: 'Protect Aqua 2K med rull, 2 eller 3 strøk',
      fi: 'Protect Aqua 2K telalla, 2 tai 3 kerrosta',
    },
  },
  {
    zone: {
      es: 'Garaje',
      en: 'Garage',
      de: 'Garage',
      fr: 'Garage',
      it: 'Garage',
      pl: 'Garaż',
      no: 'Garasje',
      fi: 'Autotalli',
    },
    base: floorBase,
    finish: {
      es: 'Mittel o Fein: Direkt 2K o Direkt 1K',
      en: 'Mittel or Fein: Direkt 2K or Direkt 1K',
      de: 'Mittel oder Fein: Direkt 2K oder Direkt 1K',
      fr: 'Mittel ou Fein : Direkt 2K ou Direkt 1K',
      it: 'Mittel o Fein: Direkt 2K o Direkt 1K',
      pl: 'Mittel lub Fein: Direkt 2K lub Direkt 1K',
      no: 'Mittel eller Fein: Direkt 2K eller Direkt 1K',
      fi: 'Mittel tai Fein: Direkt 2K tai Direkt 1K',
    },
    protection: {
      es: 'Protect Aqua 2K, 3 manos',
      en: 'Protect Aqua 2K, 3 coats',
      de: 'Protect Aqua 2K, 3 Schichten',
      fr: 'Protect Aqua 2K, 3 couches',
      it: 'Protect Aqua 2K, 3 mani',
      pl: 'Protect Aqua 2K, 3 warstwy',
      no: 'Protect Aqua 2K, 3 strøk',
      fi: 'Protect Aqua 2K, 3 kerrosta',
    },
  },
  {
    zone: {
      es: 'Suelo exterior',
      en: 'Outdoor floor',
      de: 'Außenboden',
      fr: 'Sol extérieur',
      it: 'Pavimento esterno',
      pl: 'Podłoga zewnętrzna',
      no: 'Utendørs gulv',
      fi: 'Ulkolattia',
    },
    base: floorBase,
    finish: {
      es: 'Mittel Aqua Mix o Mittel Direkt 2K',
      en: 'Mittel Aqua Mix or Mittel Direkt 2K',
      de: 'Mittel Aqua Mix oder Mittel Direkt 2K',
      fr: 'Mittel Aqua Mix ou Mittel Direkt 2K',
      it: 'Mittel Aqua Mix o Mittel Direkt 2K',
      pl: 'Mittel Aqua Mix lub Mittel Direkt 2K',
      no: 'Mittel Aqua Mix eller Mittel Direkt 2K',
      fi: 'Mittel Aqua Mix tai Mittel Direkt 2K',
    },
    protection: {
      es: 'Protect Aqua 2K a rasqueta, de 3 a 5 manos',
      en: 'Protect Aqua 2K by squeegee, 3 to 5 coats',
      de: 'Protect Aqua 2K mit Gummischieber, 3 bis 5 Schichten',
      fr: 'Protect Aqua 2K à la raclette, 3 à 5 couches',
      it: 'Protect Aqua 2K a racla, da 3 a 5 mani',
      pl: 'Protect Aqua 2K raklą, 3–5 warstw',
      no: 'Protect Aqua 2K med nal, 3 til 5 strøk',
      fi: 'Protect Aqua 2K lastalla, 3–5 kerrosta',
    },
  },
  {
    zone: {
      es: 'Fachada',
      en: 'Façade',
      de: 'Fassade',
      fr: 'Façade',
      it: 'Facciata',
      pl: 'Elewacja',
      no: 'Fasade',
      fi: 'Julkisivu',
    },
    base: {
      es: 'Basis Grob 0,6 ×1 + Basis 0,4 ×1',
      en: 'Basis Grob 0,6 ×1 + Basis 0,4 ×1',
      de: 'Basis Grob 0,6 ×1 + Basis 0,4 ×1',
      fr: 'Basis Grob 0,6 ×1 + Basis 0,4 ×1',
      it: 'Basis Grob 0,6 ×1 + Basis 0,4 ×1',
      pl: 'Basis Grob 0,6 ×1 + Basis 0,4 ×1',
      no: 'Basis Grob 0,6 ×1 + Basis 0,4 ×1',
      fi: 'Basis Grob 0,6 ×1 + Basis 0,4 ×1',
    },
    finish: {
      es: 'Mittel o Fein Aqua Mix ×2',
      en: 'Mittel or Fein Aqua Mix ×2',
      de: 'Mittel oder Fein Aqua Mix ×2',
      fr: 'Mittel ou Fein Aqua Mix ×2',
      it: 'Mittel o Fein Aqua Mix ×2',
      pl: 'Mittel lub Fein Aqua Mix ×2',
      no: 'Mittel eller Fein Aqua Mix ×2',
      fi: 'Mittel tai Fein Aqua Mix ×2',
    },
    protection: {
      es: 'Protect Repel, 1 o 2 manos; o Zement Seal Pore, 2 manos con 6 h entre ellas',
      en: 'Protect Repel, 1 or 2 coats; or Zement Seal Pore, 2 coats 6 h apart',
      de: 'Protect Repel, 1 oder 2 Schichten; oder Zement Seal Pore, 2 Schichten im Abstand von 6 h',
      fr: 'Protect Repel, 1 ou 2 couches ; ou Zement Seal Pore, 2 couches à 6 h d’intervalle',
      it: 'Protect Repel, 1 o 2 mani; oppure Zement Seal Pore, 2 mani a 6 h di distanza',
      pl: 'Protect Repel, 1 lub 2 warstwy; lub Zement Seal Pore, 2 warstwy w odstępie 6 h',
      no: 'Protect Repel, 1 eller 2 strøk; eller Zement Seal Pore, 2 strøk med 6 t mellom',
      fi: 'Protect Repel, 1 tai 2 kerrosta; tai Zement Seal Pore, 2 kerrosta 6 h välein',
    },
  },
  {
    zone: {
      es: 'Piscina',
      en: 'Swimming pool',
      de: 'Schwimmbecken',
      fr: 'Piscine',
      it: 'Piscina',
      pl: 'Basen',
      no: 'Svømmebasseng',
      fi: 'Uima-allas',
    },
    base: {
      es: 'Basis Grob 0,6 ×2, sin imprimación ni tapaporos',
      en: 'Basis Grob 0,6 ×2, without primer or pore sealer',
      de: 'Basis Grob 0,6 ×2, ohne Grundierung und Porenschluss',
      fr: 'Basis Grob 0,6 ×2, sans primaire ni bouche-pores',
      it: 'Basis Grob 0,6 ×2, senza primer né turapori',
      pl: 'Basis Grob 0,6 ×2, bez gruntu i wypełniacza porów',
      no: 'Basis Grob 0,6 ×2, uten primer og poretetting',
      fi: 'Basis Grob 0,6 ×2, ilman pohjustetta ja huokostäytettä',
    },
    finish: {
      es: 'Mittel Aqua Mix ×2: todo en polvo',
      en: 'Mittel Aqua Mix ×2: all powder',
      de: 'Mittel Aqua Mix ×2: alles aus Pulver',
      fr: 'Mittel Aqua Mix ×2 : tout en poudre',
      it: 'Mittel Aqua Mix ×2: tutto in polvere',
      pl: 'Mittel Aqua Mix ×2: wszystko z proszku',
      no: 'Mittel Aqua Mix ×2: alt pulver',
      fi: 'Mittel Aqua Mix ×2: kaikki jauheesta',
    },
    protection: {
      es: 'Protect Aqua 2K, una mano ligera diluida; llenar a los 28 días',
      en: 'Protect Aqua 2K, one light diluted coat; fill after 28 days',
      de: 'Protect Aqua 2K, eine dünne, verdünnte Schicht; nach 28 Tagen befüllen',
      fr: 'Protect Aqua 2K, une couche légère diluée ; remplir après 28 jours',
      it: 'Protect Aqua 2K, una mano leggera diluita; riempire dopo 28 giorni',
      pl: 'Protect Aqua 2K, jedna cienka rozcieńczona warstwa; napełniać po 28 dniach',
      no: 'Protect Aqua 2K, ett tynt, fortynnet strøk; fyll etter 28 dager',
      fi: 'Protect Aqua 2K, yksi ohut laimennettu kerros; täytä 28 päivän kuluttua',
    },
  },
];
