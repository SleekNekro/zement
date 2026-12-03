/**
 * Fotos de la sección «Acabados» de la página de sistema (SystemFinishes.astro): obras y texturas
 * propias (assets/fotos/acabados/, origen en su README). Cada foto lleva su pie en los 8 idiomas.
 */
import type { ImageMetadata } from 'astro';
import type { Locale } from '../i18n/locales';
import stairs from '../assets/fotos/acabados/obra-escalera.jpg';
import floorDoor from '../assets/fotos/acabados/obra-suelo-puerta.jpg';
import floorTable from '../assets/fotos/acabados/obra-suelo-mesa.jpg';
import clouded from '../assets/fotos/acabados/textura-veladuras.jpg';
import rough from '../assets/fotos/acabados/textura-rugosa.jpg';
import rivets from '../assets/fotos/acabados/textura-remaches.jpg';
import floral from '../assets/fotos/acabados/textura-relieve-floral.jpg';
import stencil from '../assets/fotos/acabados/textura-plantilla.jpg';
import crocodile from '../assets/fotos/acabados/textura-cocodrilo.jpg';
import rust from '../assets/fotos/acabados/textura-oxido.jpg';
import gold from '../assets/fotos/acabados/textura-metalico-oro.jpg';

export interface FinishPhoto {
  src: ImageMetadata;
  label: Record<Locale, string>;
  /** Encuadre del recorte (object-position) cuando el centro no enseña lo importante. */
  position?: string;
}

/** Obras: la superficie en su sitio (escalera, suelos). */
export const finishWork: FinishPhoto[] = [
  {
    src: stairs,
    label: {
      es: 'Escalera: peldaños y pared',
      en: 'Staircase: treads and wall',
      de: 'Treppe: Stufen und Wand',
      fr: 'Escalier : marches et mur',
      it: 'Scala: gradini e parete',
      pl: 'Schody: stopnie i ściana',
      no: 'Trapp: trinn og vegg',
      fi: 'Portaat: askelmat ja seinä',
    },
  },
  {
    src: floorDoor,
    label: {
      es: 'Suelo continuo',
      en: 'Seamless floor',
      de: 'Fugenloser Boden',
      fr: 'Sol continu',
      it: 'Pavimento continuo',
      pl: 'Posadzka bez fug',
      no: 'Sømløst gulv',
      fi: 'Saumaton lattia',
    },
  },
  {
    src: floorTable,
    label: {
      es: 'Suelo de comedor',
      en: 'Dining-room floor',
      de: 'Boden im Essbereich',
      fr: 'Sol de salle à manger',
      it: 'Pavimento della sala da pranzo',
      pl: 'Posadzka w jadalni',
      no: 'Gulv i spisestue',
      fi: 'Ruokailutilan lattia',
    },
  },
];

/** Texturas: de liso a relieve y metálico. */
export const finishTextures: FinishPhoto[] = [
  {
    src: clouded,
    label: {
      es: 'Veladuras',
      en: 'Clouded',
      de: 'Wolkig',
      fr: 'Nuagé',
      it: 'Velature',
      pl: 'Laserunek',
      no: 'Skyet',
      fi: 'Pilvimäinen',
    },
  },
  {
    src: rough,
    label: {
      es: 'Rugoso',
      en: 'Rough',
      de: 'Rau',
      fr: 'Rugueux',
      it: 'Ruvido',
      pl: 'Chropowaty',
      no: 'Ru',
      fi: 'Karhea',
    },
  },
  {
    src: rivets,
    // Los remaches están en los bordes: el recorte vertical va a la izquierda para que se vean.
    position: 'left center',
    label: {
      es: 'Relieve de remaches',
      en: 'Riveted relief',
      de: 'Nietenrelief',
      fr: 'Relief à rivets',
      it: 'Rilievo con rivetti',
      pl: 'Relief z nitami',
      no: 'Relieff med nagler',
      fi: 'Niittireliefi',
    },
  },
  {
    src: floral,
    label: {
      es: 'Relieve floral',
      en: 'Floral relief',
      de: 'Blumenrelief',
      fr: 'Relief floral',
      it: 'Rilievo floreale',
      pl: 'Relief kwiatowy',
      no: 'Blomsterrelieff',
      fi: 'Kukkareliefi',
    },
  },
  {
    src: stencil,
    label: {
      es: 'Relieves con plantilla',
      en: 'Stencilled reliefs',
      de: 'Schablonenreliefs',
      fr: 'Reliefs au pochoir',
      it: 'Rilievi a stencil',
      pl: 'Reliefy z szablonu',
      no: 'Sjablongrelieff',
      fi: 'Sapluunareliefit',
    },
  },
  {
    src: crocodile,
    label: {
      es: 'Piel de cocodrilo',
      en: 'Crocodile skin',
      de: 'Krokodilleder',
      fr: 'Peau de crocodile',
      it: 'Pelle di coccodrillo',
      pl: 'Skóra krokodyla',
      no: 'Krokodilleskinn',
      fi: 'Krokotiilinnahka',
    },
  },
  {
    src: rust,
    label: {
      es: 'Metálico óxido',
      en: 'Rust metallic',
      de: 'Metallic Rost',
      fr: 'Métallisé rouille',
      it: 'Metallico ruggine',
      pl: 'Metaliczny rdzawy',
      no: 'Metallisk rust',
      fi: 'Metallinen ruoste',
    },
  },
  {
    src: gold,
    label: {
      es: 'Metálico oro',
      en: 'Gold metallic',
      de: 'Metallic Gold',
      fr: 'Métallisé or',
      it: 'Metallico oro',
      pl: 'Metaliczny złoty',
      no: 'Metallisk gull',
      fi: 'Metallinen kulta',
    },
  },
];
