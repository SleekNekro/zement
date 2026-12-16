<?php

/**
 * Clientes → Vídeos de aplicación: lista, alta y edición de los vídeos que ven los clientes con
 * acceso. El vídeo se sube desde aquí o, si pesa más que el límite de subida del servidor, se
 * copia por SFTP a la carpeta de subida (var/modules/zementaccount/inbox) y se elige en la lista.
 *
 * También recibe los botones de la ficha del cliente (?id_customer=…&zmAccess=grant|revoke|reset)
 * para dar o retirar el acceso a mano.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../zementaccount.php';

class AdminZementVideosController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = ZementAccountVideo::TABLE;
        $this->identifier = 'id_zementaccount_video';
        $this->className = ZementAccountVideo::class;
        $this->lang = true;
        $this->_defaultOrderBy = 'position';
        $this->_defaultOrderWay = 'ASC';

        parent::__construct();

        $this->fields_list = [
            'id_zementaccount_video' => ['title' => 'ID', 'class' => 'fixed-width-xs', 'align' => 'center'],
            'title' => ['title' => 'Título', 'filter_key' => 'b!title'],
            'position' => ['title' => 'Orden', 'class' => 'fixed-width-sm', 'align' => 'center'],
            'size' => ['title' => 'Tamaño', 'search' => false, 'callback' => 'formatSize', 'align' => 'text-right'],
            'active' => ['title' => 'Publicado', 'active' => 'status', 'type' => 'bool', 'align' => 'center'],
            'date_add' => ['title' => 'Subido', 'type' => 'datetime'],
        ];
        $this->addRowAction('edit');
        $this->addRowAction('delete');
        $this->bulk_actions = ['delete' => ['text' => 'Borrar los seleccionados', 'confirm' => '¿Borrar los vídeos seleccionados y sus ficheros?']];
    }

    public function init(): void
    {
        parent::init();
        if (Tools::getIsset('zmAccess')) {
            $this->processAccess();
        }
    }

    public function initPageHeaderToolbar(): void
    {
        if ($this->display !== 'edit' && $this->display !== 'add') {
            $this->page_header_toolbar_btn['new_video'] = [
                'href' => $this->context->link->getAdminLink(ZementAccount::ADMIN_TAB, true, [], ['add' . $this->table => 1]),
                'desc' => 'Añadir vídeo',
                'icon' => 'process-icon-new',
            ];
        }
        parent::initPageHeaderToolbar();
    }

    public function renderList(): string
    {
        $inbox = ZementAccountStorage::inbox();
        $intro = '<div class="alert alert-info">'
            . '<p>Los vídeos se ven en <strong>Mi cuenta → Vídeos de aplicación</strong>, solo para clientes con acceso: '
            . 'llega solo con su primera compra pagada, o se da a mano desde la ficha del cliente.</p>'
            . '<p>Formatos: MP4 (H.264 + AAC, el que se ve en todos los navegadores), WebM o MOV. Desde aquí se suben hasta '
            . '<strong>' . htmlspecialchars($this->uploadLimit()) . '</strong>; los más grandes, por SFTP a la carpeta '
            . '<code>var/modules/zementaccount/inbox/</code> de la tienda, y después «Añadir vídeo» y elegirlo en la lista.</p>'
            . ($inbox !== [] ? '<p><strong>En la carpeta de subida:</strong> ' . htmlspecialchars(implode(', ', $inbox)) . '</p>' : '')
            . '</div>';

        return $intro . parent::renderList();
    }

    public function renderForm(): string
    {
        /** @var ZementAccountVideo|null $video */
        $video = $this->loadObject(true) ?: null;
        $hasFile = $video !== null && $video->file !== '' && ZementAccountStorage::path((string) $video->file) !== null;
        $inbox = array_map(static fn (string $file): array => ['id' => $file, 'name' => $file], ZementAccountStorage::inbox());

        $this->fields_form = [
            'legend' => ['title' => 'Vídeo de aplicación', 'icon' => 'icon-film'],
            'input' => [
                ['type' => 'text', 'label' => 'Título', 'name' => 'title', 'lang' => true, 'required' => true, 'maxlength' => 160],
                ['type' => 'textarea', 'label' => 'Descripción', 'name' => 'description', 'lang' => true, 'autoload_rte' => true,
                    'desc' => 'Qué se ve en el vídeo, producto y paso. Opcional.'],
                ['type' => 'file', 'label' => $hasFile ? 'Cambiar el vídeo' : 'Vídeo', 'name' => 'video_file',
                    'desc' => ($hasFile ? 'Ahora: ' . $this->formatSize((string) $video->size) . '. ' : '')
                        . 'MP4, WebM o MOV, hasta ' . $this->uploadLimit() . '.'],
                ['type' => 'select', 'label' => 'O de la carpeta de subida (SFTP)', 'name' => 'inbox_file',
                    'options' => ['query' => array_merge([['id' => '', 'name' => $inbox === [] ? '(vacía)' : '—']], $inbox), 'id' => 'id', 'name' => 'name'],
                    'desc' => 'Ficheros copiados a var/modules/zementaccount/inbox/. Al guardar, se mueve a la carpeta de vídeos.'],
                ['type' => 'file', 'label' => 'Portada (opcional)', 'name' => 'poster_file',
                    'desc' => 'Imagen JPG, PNG o WebP que se ve antes de reproducir. Si no hay, el primer fotograma.'],
                ['type' => 'text', 'label' => 'Orden', 'name' => 'position', 'class' => 'fixed-width-sm',
                    'desc' => 'Los números bajos salen primero.'],
                ['type' => 'switch', 'label' => 'Publicado', 'name' => 'active', 'is_bool' => true, 'values' => [
                    ['id' => 'active_on', 'value' => 1, 'label' => 'Sí'],
                    ['id' => 'active_off', 'value' => 0, 'label' => 'No'],
                ]],
            ],
            'submit' => ['title' => 'Guardar'],
        ];
        $this->fields_value = ['inbox_file' => ''];
        if ($video === null || !$video->id) {
            $this->fields_value['active'] = 1;
            $this->fields_value['position'] = $this->nextPosition();
        }

        return parent::renderForm();
    }

    /**
     * Guarda el fichero nuevo (subido o de la carpeta de subida) antes de validar el vídeo, y
     * borra el anterior si se ha cambiado.
     */
    public function processSave()
    {
        $id = (int) Tools::getValue($this->identifier);
        $current = $id ? new ZementAccountVideo($id) : null;
        $replaced = [];
        // Los ficheros solo los pone este método, nunca el formulario.
        unset($_POST['file'], $_POST['mime'], $_POST['size'], $_POST['poster']);

        try {
            $video = $this->newVideoFile();
            if ($video !== null) {
                $_POST['file'] = $video['file'];
                $_POST['mime'] = $video['mime'];
                $_POST['size'] = $video['size'];
                $replaced[] = $current?->file;
            } elseif ($current === null || $current->file === '') {
                $this->errors[] = 'Falta el vídeo: súbelo o elígelo de la carpeta de subida.';
            }

            if (($_FILES['poster_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $poster = ZementAccountStorage::storeUpload($_FILES['poster_file'], ZementAccountStorage::IMAGE_TYPES);
                $_POST['poster'] = $poster['file'];
                $replaced[] = $current?->poster;
            }
        } catch (RuntimeException $exception) {
            $this->errors[] = $exception->getMessage();
        }

        if ($this->errors !== []) {
            $this->display = $id ? 'edit' : 'add';

            return false;
        }

        $result = parent::processSave();
        if ($result !== false && $this->errors === []) {
            foreach (array_filter($replaced) as $file) {
                ZementAccountStorage::remove((string) $file);
            }
        }

        return $result;
    }

    public function formatSize(string $bytes): string
    {
        $size = (float) $bytes;

        return $size >= 1073741824
            ? number_format($size / 1073741824, 1, ',', '.') . ' GB'
            : number_format($size / 1048576, 1, ',', '.') . ' MB';
    }

    /** @return array{file: string, mime: string, size: int}|null */
    private function newVideoFile(): ?array
    {
        if (($_FILES['video_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            return ZementAccountStorage::storeUpload($_FILES['video_file'], ZementAccountStorage::VIDEO_TYPES);
        }
        $inbox = (string) Tools::getValue('inbox_file');

        return $inbox !== '' ? ZementAccountStorage::takeFromInbox($inbox) : null;
    }

    /** Botones de la ficha del cliente: dar, retirar o volver al acceso automático. */
    private function processAccess(): void
    {
        $idCustomer = (int) Tools::getValue('id_customer');
        $customer = new Customer($idCustomer);
        if (!Validate::isLoadedObject($customer)) {
            $this->errors[] = 'Cliente no encontrado.';

            return;
        }
        if ($this->access('edit') !== true) {
            $this->errors[] = 'No tienes permiso para cambiar el acceso a los vídeos.';

            return;
        }

        $employee = (int) $this->context->employee->id;
        match ((string) Tools::getValue('zmAccess')) {
            'grant' => ZementAccountAccess::setManual($idCustomer, true, $employee),
            'revoke' => ZementAccountAccess::setManual($idCustomer, false, $employee),
            'reset' => ZementAccountAccess::reset($idCustomer),
            default => null,
        };

        $back = $this->context->link->getAdminLink('AdminCustomers', true, ['route' => 'admin_customers_view', 'customerId' => $idCustomer]);
        Tools::redirectAdmin($back);
    }

    private function nextPosition(): int
    {
        return 1 + (int) Db::getInstance()->getValue(
            'SELECT MAX(position) FROM `' . _DB_PREFIX_ . ZementAccountVideo::TABLE . '`'
        );
    }

    private function uploadLimit(): string
    {
        $limits = array_map(static fn (string $key): string => (string) ini_get($key), ['upload_max_filesize', 'post_max_size']);
        $bytes = array_map(static function (string $value): int {
            $number = (int) $value;

            return match (strtoupper(substr($value, -1))) {
                'G' => $number * 1073741824,
                'M' => $number * 1048576,
                'K' => $number * 1024,
                default => $number,
            };
        }, $limits);

        return $limits[(int) array_search(min($bytes), $bytes, true)];
    }
}
