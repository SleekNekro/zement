<?php

/**
 * Mi cuenta → Vídeos de aplicación (/mi-cuenta/videos). Con acceso, la lista de vídeos; sin él,
 * cómo conseguirlo (primera compra pagada).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../zementaccount.php';

class ZementAccountVideosModuleFrontController extends ModuleFrontController
{
    /** @var bool sin sesión, a la página de acceso */
    public $auth = true;

    /** @var bool */
    public $guestAllowed = false;

    public function init(): void
    {
        // Tras iniciar sesión, de vuelta aquí.
        $this->authRedirection = $this->context->link->getModuleLink('zementaccount', 'videos');
        parent::init();
    }

    public function initContent(): void
    {
        parent::initContent();

        $strings = ZementAccountStrings::forLanguage($this->context->language->iso_code);
        $status = ZementAccountAccess::status((int) $this->context->customer->id);
        $videos = [];
        if ($status === ZementAccountAccess::GRANTED) {
            foreach (ZementAccountVideo::published((int) $this->context->language->id) as $video) {
                $id = (int) $video['id'];
                $videos[] = [
                    'id' => $id,
                    'title' => (string) $video['title'],
                    'description' => (string) $video['description'],
                    'mime' => (string) $video['mime'],
                    'src' => $this->context->link->getModuleLink($this->module->name, 'video', ['id' => $id]),
                    'poster' => $video['poster'] !== ''
                        ? $this->context->link->getModuleLink($this->module->name, 'video', ['id' => $id, 'poster' => 1])
                        : '',
                ];
            }
        }

        $this->context->smarty->assign([
            'zementAccountStrings' => $strings,
            'zementVideoStatus' => $status,
            'zementVideos' => $videos,
            'zementShopUrl' => $this->context->link->getPageLink('index'),
            'zementContactUrl' => $this->context->link->getPageLink('contact'),
        ]);
        $this->setTemplate('module:' . $this->module->name . '/views/templates/front/videos.tpl');
    }

    public function getTemplateVarPage(): array
    {
        $page = parent::getTemplateVarPage();
        $page['meta']['title'] = ZementAccountStrings::forLanguage($this->context->language->iso_code)['videosLink'];
        $page['meta']['robots'] = 'noindex';

        return $page;
    }

    public function getBreadcrumbLinks(): array
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = $this->addMyAccountToBreadcrumb();
        $breadcrumb['links'][] = [
            'title' => ZementAccountStrings::forLanguage($this->context->language->iso_code)['videosLink'],
            'url' => $this->context->link->getModuleLink($this->module->name, 'videos'),
        ];

        return $breadcrumb;
    }
}
