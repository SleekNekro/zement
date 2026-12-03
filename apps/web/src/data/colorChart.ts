/**
 * Carta de colores NCS para bases cementicias (Zement Color Lab): 100 colores y sus notas, en los
 * 8 idiomas. Los 50 primeros son los de la ficha técnica de Zement Color Lab, ya extraída en
 * apps/tienda/catalog/products/zement-color-lab.json (los mismos que elige la tienda); los 50
 * siguientes, una selección ampliada (03/12/2026) de tonos NCS habituales en microcemento: grises,
 * grises cálidos, piedras, arenas, tierras y algún verde o azul apagado. Todos se fabrican bajo
 * pedido (primera nota).
 *
 * Los hex son una aproximación en pantalla del color NCS (datos de producto, no colores de la
 * interfaz). Los de la selección ampliada se calcularon: los grises (-N), interpolando entre los
 * grises de la ficha; el resto, con la conversión NCS → RGB de w3color corregida con el error que
 * esa conversión da en los 4 colores de la ficha más cercanos.
 */
import type { Locale } from '../i18n/locales';

export interface ColorSwatch {
  /** Código NCS, p. ej. «S 0500-N». */
  code: string;
  /** Aproximación en pantalla. */
  hex: string;
}

export const colorChart: ColorSwatch[] = [
  { code: 'S 0500-N', hex: '#f0ece7' },
  { code: 'S 1502-Y', hex: '#d2cac0' },
  { code: 'S 3000-N', hex: '#aaa9a5' },
  { code: 'S 5502-B', hex: '#6d7174' },
  { code: 'S 7500-N', hex: '#494846' },
  { code: 'S 8500-N', hex: '#2a2927' },
  { code: 'S 0505-Y10R', hex: '#f4eed5' },
  { code: 'S 0515-G90Y', hex: '#f7e7b4' },
  { code: 'S 1010-Y20R', hex: '#e5d6b0' },
  { code: 'S 1505-Y30R', hex: '#d6c8b5' },
  { code: 'S 2030-Y20R', hex: '#d5a466' },
  { code: 'S 3030-Y20R', hex: '#bd7f55' },
  { code: 'S 1020-Y30R', hex: '#f3c493' },
  { code: 'S 1020-Y40R', hex: '#e8b8a8' },
  { code: 'S 2005-Y40R', hex: '#c7b9ae' },
  { code: 'S 3010-Y30R', hex: '#b49881' },
  { code: 'S 4005-Y20R', hex: '#8e847b' },
  { code: 'S 4010-Y10R', hex: '#a18d73' },
  { code: 'S 0502-Y50R', hex: '#efe8dd' },
  { code: 'S 1002-Y50R', hex: '#e1d9d0' },
  { code: 'S 1002-R', hex: '#dedad5' },
  { code: 'S 0505-Y70R', hex: '#f4e4da' },
  { code: 'S 0510-R', hex: '#f2dbd4' },
  { code: 'S 2010-Y90R', hex: '#c6ada5' },
  { code: 'S 3020-Y70R', hex: '#bf9181' },
  { code: 'S 4010-Y70R', hex: '#9c8377' },
  { code: 'S 4020-Y90R', hex: '#99706a' },
  { code: 'S 2002-R50B', hex: '#bebec1' },
  { code: 'S 1020-R60B', hex: '#c3c4dc' },
  { code: 'S 1015-R80B', hex: '#bcd0de' },
  { code: 'S 0530-R90B', hex: '#9acbe6' },
  { code: 'S 3010-B', hex: '#8ea1a9' },
  { code: 'S 2040-R90B', hex: '#5b98bf' },
  { code: 'S 0510-G20Y', hex: '#dfe9d6' },
  { code: 'S 0907-G60Y', hex: '#dfdec7' },
  { code: 'S 1002-G50Y', hex: '#ddddd4' },
  { code: 'S 1510-G80Y', hex: '#d1cba9' },
  { code: 'S 0530-G50Y', hex: '#dbe192' },
  { code: 'S 3030-G70Y', hex: '#a3995c' },
  { code: 'S 4010-G90Y', hex: '#968b70' },
  { code: 'S 0560-Y', hex: '#fdc62a' },
  { code: 'S 1070-Y', hex: '#f5b700' },
  { code: 'S 4050-Y', hex: '#95701e' },
  { code: 'S 6010-Y50R', hex: '#71584b' },
  { code: 'S 6005-Y80R', hex: '#6d615e' },
  { code: 'S 3050-Y70R', hex: '#ad4f35' },
  { code: 'S 4050-Y80R', hex: '#833324' },
  { code: 'S 1080-R', hex: '#b41f2b' },
  { code: 'S 1060-R30B', hex: '#c85d97' },
  { code: 'S 2040-R30B', hex: '#b67597' },
  // Selección ampliada (no está en la ficha ni en la tienda).
  { code: 'S 1000-N', hex: '#e2dfda' },
  { code: 'S 1500-N', hex: '#d4d1cd' },
  { code: 'S 2000-N', hex: '#c6c4bf' },
  { code: 'S 2500-N', hex: '#b8b6b2' },
  { code: 'S 3500-N', hex: '#9f9e9a' },
  { code: 'S 4000-N', hex: '#949390' },
  { code: 'S 4500-N', hex: '#8a8985' },
  { code: 'S 5000-N', hex: '#7f7e7b' },
  { code: 'S 5500-N', hex: '#747370' },
  { code: 'S 6000-N', hex: '#696866' },
  { code: 'S 6500-N', hex: '#5f5e5b' },
  { code: 'S 7000-N', hex: '#545351' },
  { code: 'S 8000-N', hex: '#3a3836' },
  { code: 'S 0502-Y', hex: '#f4f2e5' },
  { code: 'S 1002-Y', hex: '#e0ddd4' },
  { code: 'S 2002-Y', hex: '#c4c2b9' },
  { code: 'S 3502-Y', hex: '#a49d95' },
  { code: 'S 4502-Y', hex: '#88807a' },
  { code: 'S 5502-Y', hex: '#74736f' },
  { code: 'S 6502-Y', hex: '#605d58' },
  { code: 'S 7502-Y', hex: '#4d4a46' },
  { code: 'S 1005-Y20R', hex: '#e1dac7' },
  { code: 'S 2005-Y20R', hex: '#c7bdaf' },
  { code: 'S 3005-Y20R', hex: '#b2a597' },
  { code: 'S 5005-Y20R', hex: '#80786f' },
  { code: 'S 7005-Y20R', hex: '#57524b' },
  { code: 'S 2010-Y30R', hex: '#c7b79e' },
  { code: 'S 3005-Y50R', hex: '#b2a095' },
  { code: 'S 5010-Y30R', hex: '#83705f' },
  { code: 'S 6010-Y30R', hex: '#705e4f' },
  { code: 'S 0510-Y30R', hex: '#f3e1bf' },
  { code: 'S 1015-Y20R', hex: '#eacfa8' },
  { code: 'S 2020-Y30R', hex: '#d3a985' },
  { code: 'S 2010-Y10R', hex: '#c6b99c' },
  { code: 'S 3020-Y40R', hex: '#bb9073' },
  { code: 'S 4020-Y60R', hex: '#9e7d68' },
  { code: 'S 5020-Y50R', hex: '#856850' },
  { code: 'S 5030-Y70R', hex: '#845743' },
  { code: 'S 6020-Y70R', hex: '#6d4b3d' },
  { code: 'S 1502-B', hex: '#c8cecc' },
  { code: 'S 2502-B', hex: '#b1b8b7' },
  { code: 'S 3502-B', hex: '#9c9f9f' },
  { code: 'S 4502-B', hex: '#838384' },
  { code: 'S 7502-B', hex: '#4a4b4a' },
  { code: 'S 1502-G', hex: '#c9cdc3' },
  { code: 'S 3502-G', hex: '#9b9f98' },
  { code: 'S 3010-G50Y', hex: '#aaaa88' },
  { code: 'S 5010-G50Y', hex: '#78775e' },
  { code: 'S 4010-B10G', hex: '#7a8d90' },
  { code: 'S 5010-R90B', hex: '#656c80' },
];

/** Notas de la carta: otros colores bajo pedido y aviso de diferencias de tono. */
export const colorChartNotes: Record<Locale, string[]> = {
  es: [
    'Además de los colores de la carta, fabricamos cualquier color NCS bajo pedido.',
    'El color aplicado puede variar un poco respecto a la carta según el acabado, el secado, el espesor y la aplicación.',
  ],
  en: [
    'Beyond the colours in the chart, we make any NCS colour to order.',
    'The applied colour may vary slightly from the chart depending on the finish, drying, thickness and application.',
  ],
  de: [
    'Neben den Farben der Karte fertigen wir jeden NCS-Farbton auf Bestellung.',
    'Die aufgetragene Farbe kann je nach Oberfläche, Trocknung, Schichtdicke und Verarbeitung leicht von der Karte abweichen.',
  ],
  fr: [
    'En plus des couleurs du nuancier, nous fabriquons toute couleur NCS sur commande.',
    "La couleur appliquée peut légèrement varier par rapport au nuancier selon la finition, le séchage, l'épaisseur et l'application.",
  ],
  it: [
    'Oltre ai colori della cartella, produciamo qualsiasi colore NCS su ordinazione.',
    'Il colore applicato può variare leggermente rispetto alla cartella in base a finitura, essiccazione, spessore e applicazione.',
  ],
  pl: [
    'Poza kolorami z wzornika wykonujemy na zamówienie dowolny kolor NCS.',
    'Nałożony kolor może nieco różnić się od wzornika w zależności od wykończenia, schnięcia, grubości i sposobu nakładania.',
  ],
  no: [
    'I tillegg til fargene i kartet lager vi hvilken som helst NCS-farge på bestilling.',
    'Den påførte fargen kan avvike litt fra kartet avhengig av finish, tørking, tykkelse og påføring.',
  ],
  fi: [
    'Värikartan sävyjen lisäksi valmistamme minkä tahansa NCS-sävyn tilauksesta.',
    'Levitetty sävy voi poiketa hieman värikartasta pintakäsittelyn, kuivumisen, kerrospaksuuden ja levitystavan mukaan.',
  ],
};
