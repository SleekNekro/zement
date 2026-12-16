import type { Locale } from '../i18n/locales';

const DEFAULT_SHOP_URL = 'http://localhost:8090';

/** Rutas de la tienda que dependen del idioma (URLs amigables de PrestaShop). */
const shopRoutes = {
  // «Calcula tu proyecto» (módulo zementcommerce, controlador planner): la misma ruta en todos los idiomas.
  planner: {
    es: 'calculadora',
    en: 'calculadora',
    de: 'calculadora',
    fr: 'calculadora',
    it: 'calculadora',
    pl: 'calculadora',
    no: 'calculadora',
    fi: 'calculadora',
  },
  // Área de cliente (Mi cuenta: pedidos, direcciones, cálculos y vídeos; las facturas salen de Gespymes). Sin sesión, la tienda pide entrar.
  account: {
    es: 'mi-cuenta',
    en: 'my-account',
    de: 'mein-Konto',
    fr: 'mon-compte',
    it: 'account',
    pl: 'moje-konto',
    no: 'min-konto',
    fi: 'asiakastilini',
  },
  login: {
    es: 'iniciar-sesion',
    en: 'login',
    de: 'anmeldung',
    fr: 'connexion',
    it: 'login',
    pl: 'logowanie',
    no: 'login',
    fi: 'kirjaudu',
  },
  search: {
    es: 'busqueda',
    en: 'search',
    de: 'suche',
    fr: 'recherche',
    it: 'ricerca',
    pl: 'szukaj',
    no: 'sok',
    fi: 'etsi',
  },
  register: {
    es: 'registro',
    en: 'registration',
    de: 'Registrierung',
    fr: 'inscription',
    it: 'registrazione',
    pl: 'rejestracja',
    no: 'registrering',
    fi: 'rekisteroityminen',
  },
} as const satisfies Record<string, Record<Locale, string>>;

export type ShopRoute = keyof typeof shopRoutes;

/**
 * URL de una ruta concreta de la tienda en el idioma indicado. Para productos y familias, usar
 * los enlaces estables «z/p/<clave>» y «z/c/<familia>» (claves de apps/tienda/catalog/catalog.json),
 * no las URL con identificador de PrestaShop, que cambian entre instalaciones.
 */
export function shopPathUrl(locale: Locale, path: string): string {
  const base = (import.meta.env.PUBLIC_TIENDA_URL ?? DEFAULT_SHOP_URL).replace(/\/$/, '');
  const prefix = locale === 'es' ? '' : `/${locale}`;
  return `${base}${prefix}/${path.replace(/^\//, '')}`;
}

/**
 * URL de la tienda PrestaShop en el idioma indicado.
 * PrestaShop 9.2 sirve el idioma por defecto (es) sin prefijo y el resto con /<iso>/.
 */
export function shopUrl(locale: Locale, route?: ShopRoute, query?: string): string {
  const base = (import.meta.env.PUBLIC_TIENDA_URL ?? DEFAULT_SHOP_URL).replace(/\/$/, '');
  const prefix = locale === 'es' ? '' : `/${locale}`;
  const path = route ? shopRoutes[route][locale] : '';
  const search = query ? `?${new URLSearchParams({ s: query }).toString()}` : '';
  return `${base}${prefix}/${path}${search}`;
}
