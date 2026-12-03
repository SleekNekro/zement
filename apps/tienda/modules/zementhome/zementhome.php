<?php

/**
 * Portada de la tienda Zement, al estilo de una tienda clásica: bloque principal y, debajo, una
 * fila de productos de cada familia (los productos, a la vista). Además, en la cabecera de todas
 * las páginas (displayTop), el menú «☰ Compra por familia» con las familias y sus subfamilias,
 * que sustituye al menú lateral de ps_mainmenu (lo desengancha config/scripts/setup-home.php), y en
 * el pie (displayFooter) el asesoramiento con teléfono y correo y la columna «Tu cuenta».
 *
 * Solo usa contenido que ya existe en los 8 idiomas (nombres de familia y de producto,
 * imágenes de las fichas y cadenas traducidas de PrestaShop): no añade textos de marca.
 * Estilos en el tema hijo (apps/tienda/theme/zement/assets/css/zement.css).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Adapter\Image\ImageRetriever;
use PrestaShop\PrestaShop\Adapter\Presenter\Product\ProductListingPresenter;
use PrestaShop\PrestaShop\Adapter\Product\PriceFormatter;
use PrestaShop\PrestaShop\Adapter\Product\ProductColorsRetriever;

// Subfamilias como filtro de su familia (?sub=<clave>): clase común con el módulo zementcommerce.
if (is_file(_PS_MODULE_DIR_ . 'zementcommerce/ZementSubfamilies.php')) {
    require_once _PS_MODULE_DIR_ . 'zementcommerce/ZementSubfamilies.php';
}

class ZementHome extends Module
{
    /**
     * Orden de las familias en el catálogo de la portada, por su clave del catálogo
     * (ZEMENT_CATEGORIES). Las demás siguen en el orden del catálogo, y el menú «Compra por
     * familia» no cambia de orden.
     *
     * - Botones del filtro: Imprimaciones, Reparadores (morteros), Microcemento y Barnices
     *   (proteccion), el orden en que se aplican.
     * - Rejilla («Todos»): el microcemento primero, que es lo que más se busca, y después el mismo
     *   orden que los botones.
     */
    private const FILTER_FIRST = ['imprimaciones', 'morteros', 'microcemento', 'proteccion'];

    private const HOME_FIRST = ['microcemento', 'imprimaciones', 'morteros', 'proteccion'];

    /**
     * Textos de la portada en los 8 idiomas. El titular y la acción profesional son los de la web
     * de marca (apps/web: data/home.ts e i18n/translations/<iso>.ts → hero), para no contradecirla.
     */
    private const STRINGS = [
        'es' => ['title' => ['La materia', 'lo transforma todo.'], 'pro' => 'Solicitar acceso profesional', 'system' => 'Ver el sistema'],
        'en' => ['title' => ['Material', 'transforms everything.'], 'pro' => 'Request professional access', 'system' => 'See the system'],
        'de' => ['title' => ['Die Materie', 'verwandelt alles.'], 'pro' => 'Profi-Zugang beantragen', 'system' => 'Das System ansehen'],
        'fr' => ['title' => ['La matière', 'transforme tout.'], 'pro' => 'Demander un accès professionnel', 'system' => 'Voir le système'],
        'it' => ['title' => ['La materia', 'trasforma tutto.'], 'pro' => 'Richiedi l’accesso professionale', 'system' => 'Scopri il sistema'],
        'pl' => ['title' => ['Materiał', 'zmienia wszystko.'], 'pro' => 'Poproś o dostęp profesjonalny', 'system' => 'Zobacz system'],
        'no' => ['title' => ['Materialet', 'forandrer alt.'], 'pro' => 'Be om profesjonell tilgang', 'system' => 'Se systemet'],
        'fi' => ['title' => ['Materiaali', 'muuttaa kaiken.'], 'pro' => 'Hae ammattilaistiliä', 'system' => 'Tutustu järjestelmään'],
    ];

    /**
     * «Compra por familia» (menú de la cabecera) y número de productos de cada familia y
     * subfamilia, en los 8 idiomas.
     */
    private const FAMILY_STRINGS = [
        'es' => ['title' => 'Compra por familia', 'one' => '1 producto', 'many' => '%d productos'],
        'en' => ['title' => 'Shop by family', 'one' => '1 product', 'many' => '%d products'],
        'de' => ['title' => 'Nach Produktfamilie einkaufen', 'one' => '1 Produkt', 'many' => '%d Produkte'],
        'fr' => ['title' => 'Acheter par famille', 'one' => '1 produit', 'many' => '%d produits'],
        'it' => ['title' => 'Acquista per famiglia', 'one' => '1 prodotto', 'many' => '%d prodotti'],
        'pl' => ['title' => 'Kupuj według rodziny', 'one' => '1 produkt', 'many' => 'Produkty: %d'],
        'no' => ['title' => 'Handle etter familie', 'one' => '1 produkt', 'many' => '%d produkter'],
        'fi' => ['title' => 'Osta tuoteperheittäin', 'one' => '1 tuote', 'many' => '%d tuotetta'],
    ];

    /**
     * Banda «¿Eres profesional?» de la portada (tras la segunda familia), en los 8 idiomas. Sin
     * cifras de descuento: son internas. A una cuenta profesional ya aprobada no se le muestra.
     */
    private const PRO_BAND = [
        'es' => ['title' => '¿Eres profesional?', 'text' => 'Aplicadores y distribuidores: pide tu alta y, cuando la aprobemos, verás tu tarifa sin IVA en toda la tienda.', 'cta' => 'Pedir el alta profesional'],
        'en' => ['title' => 'Are you a professional?', 'text' => 'Applicators and distributors: request your account and, once we approve it, you will see your price list excluding VAT across the shop.', 'cta' => 'Request a professional account'],
        'de' => ['title' => 'Sind Sie Profi?', 'text' => 'Verarbeiter und Händler: Beantragen Sie Ihren Zugang – nach unserer Freigabe sehen Sie Ihre Preise ohne MwSt. im gesamten Shop.', 'cta' => 'Profi-Zugang beantragen'],
        'fr' => ['title' => 'Vous êtes professionnel ?', 'text' => 'Applicateurs et distributeurs : demandez votre accès ; une fois validé, vous verrez vos prix HT dans toute la boutique.', 'cta' => 'Demander un accès professionnel'],
        'it' => ['title' => 'Sei un professionista?', 'text' => 'Applicatori e distributori: richiedi l’accesso e, una volta approvato, vedrai i tuoi prezzi IVA esclusa in tutto il negozio.', 'cta' => 'Richiedi l’accesso professionale'],
        'pl' => ['title' => 'Jesteś profesjonalistą?', 'text' => 'Wykonawcy i dystrybutorzy: złóż wniosek, a po jego zatwierdzeniu zobaczysz swoje ceny netto w całym sklepie.', 'cta' => 'Poproś o dostęp profesjonalny'],
        'no' => ['title' => 'Er du profesjonell?', 'text' => 'Applikatører og forhandlere: be om tilgang, så ser du prisene dine uten mva. i hele butikken når vi har godkjent den.', 'cta' => 'Be om profesjonell tilgang'],
        'fi' => ['title' => 'Oletko ammattilainen?', 'text' => 'Asentajat ja jälleenmyyjät: hae ammattilaistiliä – kun hyväksymme sen, näet hintasi ilman arvonlisäveroa koko kaupassa.', 'cta' => 'Hae ammattilaistiliä'],
    ];

    /**
     * Pie de todas las páginas (displayFooter): asesoramiento con el teléfono y el correo, y la
     * columna «Tu cuenta», en los 8 idiomas (tono cercano en la tienda; formal en DE y FR).
     */
    private const FOOTER_STRINGS = [
        'es' => ['adviceTitle' => '¿Dudas con tu proyecto?', 'adviceText' => 'Llámanos o escríbenos: te ayudamos a elegir los productos y las cantidades.',
            'account' => 'Tu cuenta', 'signIn' => 'Iniciar sesión', 'register' => 'Crear cuenta', 'myAccount' => 'Mi cuenta', 'orders' => 'Mis pedidos', 'addresses' => 'Mis direcciones', 'cart' => 'Carrito', 'pro' => 'Alta profesional'],
        'en' => ['adviceTitle' => 'Questions about your project?', 'adviceText' => 'Call or email us: we will help you choose the products and quantities.',
            'account' => 'Your account', 'signIn' => 'Sign in', 'register' => 'Create an account', 'myAccount' => 'My account', 'orders' => 'My orders', 'addresses' => 'My addresses', 'cart' => 'Cart', 'pro' => 'Professional account'],
        'de' => ['adviceTitle' => 'Fragen zu Ihrem Projekt?', 'adviceText' => 'Rufen Sie uns an oder schreiben Sie uns: Wir helfen Ihnen bei der Wahl der Produkte und Mengen.',
            'account' => 'Ihr Konto', 'signIn' => 'Anmelden', 'register' => 'Konto erstellen', 'myAccount' => 'Mein Konto', 'orders' => 'Meine Bestellungen', 'addresses' => 'Meine Adressen', 'cart' => 'Warenkorb', 'pro' => 'Profi-Zugang'],
        'fr' => ['adviceTitle' => 'Des questions sur votre projet ?', 'adviceText' => 'Appelez-nous ou écrivez-nous : nous vous aidons à choisir les produits et les quantités.',
            'account' => 'Votre compte', 'signIn' => 'Se connecter', 'register' => 'Créer un compte', 'myAccount' => 'Mon compte', 'orders' => 'Mes commandes', 'addresses' => 'Mes adresses', 'cart' => 'Panier', 'pro' => 'Accès professionnel'],
        'it' => ['adviceTitle' => 'Dubbi sul tuo progetto?', 'adviceText' => 'Chiamaci o scrivici: ti aiutiamo a scegliere i prodotti e le quantità.',
            'account' => 'Il tuo account', 'signIn' => 'Accedi', 'register' => 'Crea un account', 'myAccount' => 'Il mio account', 'orders' => 'I miei ordini', 'addresses' => 'I miei indirizzi', 'cart' => 'Carrello', 'pro' => 'Accesso professionale'],
        'pl' => ['adviceTitle' => 'Masz pytania o swój projekt?', 'adviceText' => 'Zadzwoń lub napisz do nas: pomożemy Ci dobrać produkty i ilości.',
            'account' => 'Twoje konto', 'signIn' => 'Zaloguj się', 'register' => 'Załóż konto', 'myAccount' => 'Moje konto', 'orders' => 'Moje zamówienia', 'addresses' => 'Moje adresy', 'cart' => 'Koszyk', 'pro' => 'Dostęp profesjonalny'],
        'no' => ['adviceTitle' => 'Spørsmål om prosjektet ditt?', 'adviceText' => 'Ring eller skriv til oss, så hjelper vi deg med å velge produkter og mengder.',
            'account' => 'Din konto', 'signIn' => 'Logg inn', 'register' => 'Opprett konto', 'myAccount' => 'Min konto', 'orders' => 'Mine bestillinger', 'addresses' => 'Mine adresser', 'cart' => 'Handlekurv', 'pro' => 'Profesjonell tilgang'],
        'fi' => ['adviceTitle' => 'Kysyttävää projektistasi?', 'adviceText' => 'Soita tai kirjoita meille, niin autamme valitsemaan tuotteet ja määrät.',
            'account' => 'Oma tili', 'signIn' => 'Kirjaudu sisään', 'register' => 'Luo tili', 'myAccount' => 'Tilin tiedot', 'orders' => 'Omat tilaukset', 'addresses' => 'Omat osoitteet', 'cart' => 'Ostoskori', 'pro' => 'Ammattilaistili'],
    ];

    /**
     * Catálogo de la portada: título, filtro «Todos» y nombre del grupo de filtros (para lectores
     * de pantalla).
     */
    private const CATALOG_STRINGS = [
        'es' => ['title' => 'Productos', 'all' => 'Todos', 'filter' => 'Filtrar por familia'],
        'en' => ['title' => 'Products', 'all' => 'All', 'filter' => 'Filter by family'],
        'de' => ['title' => 'Produkte', 'all' => 'Alle', 'filter' => 'Nach Produktfamilie filtern'],
        'fr' => ['title' => 'Produits', 'all' => 'Tous', 'filter' => 'Filtrer par famille'],
        'it' => ['title' => 'Prodotti', 'all' => 'Tutti', 'filter' => 'Filtra per famiglia'],
        'pl' => ['title' => 'Produkty', 'all' => 'Wszystkie', 'filter' => 'Filtruj według rodziny'],
        'no' => ['title' => 'Produkter', 'all' => 'Alle', 'filter' => 'Filtrer etter familie'],
        'fi' => ['title' => 'Tuotteet', 'all' => 'Kaikki', 'filter' => 'Suodata tuoteperheen mukaan'],
    ];

    private const TEMPLATE = 'module:zementhome/views/templates/hook/home.tpl';

    private const MENU_TEMPLATE = 'module:zementhome/views/templates/hook/family-menu.tpl';

    private const FOOTER_TEMPLATE = 'module:zementhome/views/templates/hook/footer.tpl';

    /** Cambios de catálogo que vacían la caché de la portada. */
    public const CACHE_HOOKS = [
        'actionProductAdd',
        'actionProductUpdate',
        'actionProductDelete',
        'actionCategoryAdd',
        'actionCategoryUpdate',
        'actionCategoryDelete',
    ];

    public function __construct()
    {
        $this->name = 'zementhome';
        $this->tab = 'front_office_features';
        $this->version = '0.6.0';
        $this->author = 'Zement';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Zement · Portada';
        $this->description = 'Bloque principal y familias del catálogo en la portada, menú «Compra por familia» en la cabecera y asesoramiento y cuenta en el pie.';
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook(['displayHome', 'displayTop', 'displayFooter', ...self::CACHE_HOOKS])
            && $this->updatePosition((int) Hook::getIdByName('displayHome'), false, 1);
    }

    public function uninstall(): bool
    {
        $this->clearHomeCache();

        return parent::uninstall();
    }

    /**
     * La portada se cachea por idioma (y tienda y moneda, en getCacheId): sin caché eran
     * 8 consultas de productos en cada visita.
     */
    public function hookDisplayHome(): string
    {
        // La banda profesional cambia si el cliente ya es profesional: caché aparte.
        $isPro = $this->isProCustomer();
        $cacheId = $this->getCacheId('zementhome|' . ($isPro ? 'pro' : 'public'));

        if (!$this->isCached(self::TEMPLATE, $cacheId)) {
            $families = $this->homeOrder(
                $this->getFamilies((int) $this->context->language->id),
                self::HOME_FIRST
            );
            $iso = $this->context->language->iso_code;
            $strings = self::STRINGS[$iso] ?? self::STRINGS['en'];
            $this->context->smarty->assign([
                // Todas las familias con productos, en una sola rejilla con filtro por familia.
                'zementFamilies' => $families,
                // Las mismas familias, en el orden de los botones del filtro.
                'zementFilters' => $this->homeOrder($families, self::FILTER_FIRST),
                'zementCatalog' => (self::CATALOG_STRINGS[$iso] ?? self::CATALOG_STRINGS['en']) + [
                    'count' => array_sum(array_column($families, 'count')),
                ],
                'zementProBand' => $this->proBand($isPro),
                'zementHero' => [
                    'image' => $this->heroImage() ?? $families[0]['image'] ?? null,
                    'title' => $strings['title'],
                    'pro' => ['label' => $strings['pro'], 'url' => $this->context->link->getPageLink('registration')],
                    // Página del sistema de microcemento en la web, en este idioma (setup-home.php).
                    'system' => ['label' => $strings['system'], 'url' => (string) Configuration::get('ZEMENT_SYSTEM_URL', (int) $this->context->language->id)],
                ],
            ]);
        }

        return $this->fetch(self::TEMPLATE, $cacheId);
    }

    /** Cliente con sesión en un grupo profesional (ZEMENT_PRO_GROUPS, módulo zementpro). */
    private function isProCustomer(): bool
    {
        $customer = $this->context->customer;
        if (!$customer || !$customer->isLogged()) {
            return false;
        }
        $groups = array_map('intval', json_decode((string) Configuration::get('ZEMENT_PRO_GROUPS'), true) ?: []);

        return in_array((int) $customer->id_default_group, $groups, true);
    }

    /**
     * Banda «¿Eres profesional?»: al público, el alta con «Soy profesional» ya marcado. A quien ya
     * tiene cuenta profesional aprobada no se le muestra.
     *
     * @return array{title: string, text: string, cta: string, url: string}|null
     */
    private function proBand(bool $isPro): ?array
    {
        if ($isPro) {
            return null;
        }
        $strings = self::PRO_BAND[$this->context->language->iso_code] ?? self::PRO_BAND['en'];
        $link = $this->context->link;

        return ['title' => $strings['title'], 'text' => $strings['text'], 'cta' => $strings['cta'], 'url' => $link->getPageLink('registration', null, null, ['zm_pro' => 1]) . '#zm-pro'];
    }

    /**
     * Cabecera: menú «☰ Compra por familia» en todas las páginas, cacheado por idioma como la
     * portada (lo vacían los mismos ganchos de catálogo).
     */
    public function hookDisplayTop(): string
    {
        $cacheId = $this->getCacheId('zementhome-menu');

        if (!$this->isCached(self::MENU_TEMPLATE, $cacheId)) {
            $idLang = (int) $this->context->language->id;
            $familyStrings = self::FAMILY_STRINGS[$this->context->language->iso_code] ?? self::FAMILY_STRINGS['en'];
            $countLabel = fn (int $count): string => $count === 1
                ? $familyStrings['one']
                : sprintf($familyStrings['many'], $count);

            $items = [];
            foreach (Category::getChildren((int) Configuration::get('PS_HOME_CATEGORY'), $idLang, true) as $row) {
                $family = new Category((int) $row['id_category'], $idLang);
                $count = (int) $family->getProducts($idLang, 1, 1, null, null, true);
                if ($count === 0) {
                    continue;
                }
                $subfamilies = $this->getSubfamilies($family, $idLang);
                foreach ($subfamilies as &$subfamily) {
                    $subfamily['countLabel'] = $countLabel($subfamily['count']);
                }
                unset($subfamily);
                $items[] = [
                    'name' => $family->name,
                    'url' => $this->context->link->getCategoryLink($family),
                    'countLabel' => $countLabel($count),
                    'subfamilies' => $subfamilies,
                ];
            }

            $this->context->smarty->assign('zementFamilyMenu', [
                'title' => $familyStrings['title'],
                'items' => $items,
            ]);
        }

        return $this->fetch(self::MENU_TEMPLATE, $cacheId);
    }

    /**
     * Pie (displayFooter, lo pinta el tema en _partials/footer.tpl): asesoramiento con el teléfono
     * y el correo de la tienda, y la columna «Tu cuenta». Cambia con la sesión (con o sin cuenta,
     * profesional o no), así que no se cachea: son solo enlaces.
     */
    public function hookDisplayFooter(): string
    {
        $strings = self::FOOTER_STRINGS[$this->context->language->iso_code] ?? self::FOOTER_STRINGS['en'];
        $link = $this->context->link;
        $customer = $this->context->customer;
        $logged = $customer && $customer->isLogged();
        $company = json_decode((string) Configuration::get('ZEMENT_COMPANY'), true) ?: [];
        $phone = (string) ($company['phone'] ?? '');

        $account = $logged
            ? [
                ['label' => $strings['myAccount'], 'url' => $link->getPageLink('my-account')],
                ['label' => $strings['orders'], 'url' => $link->getPageLink('history')],
                ['label' => $strings['addresses'], 'url' => $link->getPageLink('addresses')],
            ]
            : [
                ['label' => $strings['signIn'], 'url' => $link->getPageLink('authentication')],
                ['label' => $strings['register'], 'url' => $link->getPageLink('registration')],
            ];
        $account[] = ['label' => $strings['cart'], 'url' => $link->getPageLink('cart', null, null, ['action' => 'show'])];
        // El alta profesional, a quien aún no es profesional: en el registro o, con sesión, en sus datos.
        if (!$this->isProCustomer()) {
            $account[] = ['label' => $strings['pro'], 'url' => $link->getPageLink($logged ? 'identity' : 'registration', null, null, ['zm_pro' => 1]) . '#zm-pro'];
        }

        $this->context->smarty->assign('zementFooter', [
            'adviceTitle' => $strings['adviceTitle'],
            'adviceText' => $strings['adviceText'],
            'phone' => $phone,
            'tel' => preg_replace('/[^0-9+]/', '', $phone),
            'email' => (string) Configuration::get('PS_SHOP_EMAIL'),
            'accountTitle' => $strings['account'],
            'account' => $account,
        ]);

        return $this->fetch(self::FOOTER_TEMPLATE);
    }

    public function hookActionProductAdd(): void
    {
        $this->clearHomeCache();
    }

    public function hookActionProductUpdate(): void
    {
        $this->clearHomeCache();
    }

    public function hookActionProductDelete(): void
    {
        $this->clearHomeCache();
    }

    public function hookActionCategoryAdd(): void
    {
        $this->clearHomeCache();
    }

    public function hookActionCategoryUpdate(): void
    {
        $this->clearHomeCache();
    }

    public function hookActionCategoryDelete(): void
    {
        $this->clearHomeCache();
    }

    /**
     * Foto del bloque principal: la del tema (assets/img/portada/hero.jpg, de la web de marca) o,
     * si no está, la primera foto de la primera familia.
     */
    private function heroImage(): ?string
    {
        $path = 'themes/' . _THEME_NAME_ . '/assets/img/portada/hero.jpg';
        $file = _PS_ROOT_DIR_ . '/' . $path;

        // ?v=<fecha del archivo>: al cambiar la foto cambia la dirección, y nadie ve la antigua en caché.
        return is_file($file) ? $this->context->link->getBaseLink() . $path . '?v=' . filemtime($file) : null;
    }

    private function clearHomeCache(): void
    {
        $this->_clearCache(self::TEMPLATE);
        $this->_clearCache(self::MENU_TEMPLATE);
    }

    /**
     * Ordena las familias para la portada: las de $first (claves de ZEMENT_CATEGORIES) delante, en
     * ese orden; el resto conserva el orden en que llegan (el del catálogo).
     *
     * @param list<array<string, mixed>> $families
     * @param list<string> $first
     *
     * @return list<array<string, mixed>>
     */
    private function homeOrder(array $families, array $first): array
    {
        $ids = json_decode((string) Configuration::get('ZEMENT_CATEGORIES'), true) ?: [];
        $rank = [];
        foreach ($first as $position => $key) {
            if (isset($ids[$key])) {
                $rank[(int) $ids[$key]] = $position;
            }
        }
        $ranked = array_filter($families, fn (array $family): bool => isset($rank[$family['id']]));
        usort($ranked, fn (array $a, array $b): int => $rank[$a['id']] <=> $rank[$b['id']]);
        $rest = array_filter($families, fn (array $family): bool => !isset($rank[$family['id']]));

        return [...$ranked, ...array_values($rest)];
    }

    /** @return list<array<string, mixed>> */
    private function getFamilies(int $idLang): array
    {
        $home = (int) Configuration::get('PS_HOME_CATEGORY');
        $link = $this->context->link;
        $families = [];

        foreach (Category::getChildren($home, $idLang, true) as $row) {
            $category = new Category((int) $row['id_category'], $idLang);
            $products = $category->getProducts($idLang, 1, 100, 'position', 'asc') ?: [];
            $image = null;

            foreach ($products as $product) {
                if (!empty($product['id_image']) && !str_ends_with((string) $product['id_image'], '-default')) {
                    // Imagen original (sin tipo): las miniaturas rellenan con blanco las fotos no
                    // cuadradas y aquí se recorta con object-fit.
                    $image = $link->getImageLink(
                        (string) $product['link_rewrite'],
                        (string) $product['id_image']
                    );
                    break;
                }
            }

            if ($products === []) {
                continue;
            }

            $families[] = [
                'id' => (int) $category->id,
                // Identificador del filtro de la portada y de la dirección (#microcemento).
                'slug' => (string) $category->link_rewrite,
                'name' => $category->name,
                'url' => $link->getCategoryLink($category),
                'count' => count($products),
                'image' => $image,
                'products' => $this->presentProducts($products),
            ];
        }

        return $families;
    }

    /**
     * Subfamilias visibles de una familia (las ocultas están desactivadas y no salen), con su
     * número de productos, para el menú «Compra por familia». Cada una lleva a la página de su
     * familia con el filtro aplicado (ZementSubfamilies), no a una página aparte.
     *
     * @return list<array{name: string, url: string, count: int}>
     */
    private function getSubfamilies(Category $family, int $idLang): array
    {
        $subfamilies = [];

        foreach (Category::getChildren((int) $family->id, $idLang, true) as $row) {
            $subfamily = new Category((int) $row['id_category'], $idLang);
            $count = (int) $subfamily->getProducts($idLang, 1, 1, null, null, true);

            if ($count > 0) {
                $subfamilies[] = [
                    'name' => $subfamily->name,
                    'url' => class_exists('ZementSubfamilies')
                        ? (ZementSubfamilies::url($this->context->link, (int) $subfamily->id) ?? $this->context->link->getCategoryLink($subfamily))
                        : $this->context->link->getCategoryLink($subfamily),
                    'count' => $count,
                ];
            }
        }

        return $subfamilies;
    }

    /**
     * Productos listos para la miniatura del tema (catalog/_partials/miniatures/product.tpl),
     * igual que los presenta ps_featuredproducts.
     *
     * @param list<array<string, mixed>> $rawProducts
     *
     * @return list<mixed>
     */
    private function presentProducts(array $rawProducts): array
    {
        $assembler = new ProductAssembler($this->context);
        $settings = (new ProductPresenterFactory($this->context))->getPresentationSettings();
        $presenter = new ProductListingPresenter(
            new ImageRetriever($this->context->link),
            $this->context->link,
            new PriceFormatter(),
            new ProductColorsRetriever(),
            $this->context->getTranslator()
        );

        return array_map(
            fn (array $product) => $presenter->present($settings, $product, $this->context->language),
            $assembler->assembleProducts($rawProducts)
        );
    }
}
