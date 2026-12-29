<?php
/**
 * Página del localizador: buscador, filtros, mapa y listado.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class StoreLocatorProStoresModuleFrontController extends ModuleFrontController
{
    /** @var array criterios de búsqueda ya saneados */
    protected $criteria;

    /** @var int */
    protected $pageNumber = 1;

    public function setMedia()
    {
        parent::setMedia();
        $this->module->registerFrontAssets($this);
        Media::addJsDef(array('slpConfig' => $this->module->getFrontConfig()));
    }

    public function initContent()
    {
        $this->readRequest();

        // Misma búsqueda y mismas tarjetas que la página: solo cambia el envoltorio
        if (Tools::getIsset('slp_ajax')) {
            $this->respondAjax();
        }

        parent::initContent();

        $settings = StoreLocatorPro::getSettings();
        $id_lang = (int) $this->context->language->id;
        $radius = (int) $settings['STORELOCATORPRO_DEFAULT_RADIUS'];
        $radiuses = array_unique(array(5, 10, 25, 50, 100, 200, $radius));
        sort($radiuses);

        $data = $this->search();
        $this->context->smarty->assign($data);
        $this->context->smarty->assign(array(
            'slp_search' => $this->criteria['search'],
            'slp_selected' => $this->criteria['features'],
            'slp_open_now' => $this->criteria['open_now'],
            'slp_features' => StoreLocatorProStore::getUsedFeatures($id_lang),
            'slp_has_schedules' => StoreLocatorProStore::hasSchedules(),
            'slp_radiuses' => $radiuses,
            'slp_radius' => $radius,
            'slp_geolocation' => (bool) $settings['STORELOCATORPRO_GEOLOCATION'],
            'slp_color' => $settings['STORELOCATORPRO_COLOR'],
            'slp_hidden' => $this->hiddenInputs(),
        ));
        $this->setTemplate('module:storelocatorpro/views/templates/front/stores.tpl');
    }

    protected function readRequest()
    {
        $search = Tools::getValue('search', '');
        $features = Tools::getValue('features', array());
        $this->criteria = array(
            'search' => is_string($search) ? Tools::substr(trim($search), 0, 100) : '',
            'features' => is_array($features) ? array_slice(array_values(array_filter($features, 'is_string')), 0, 30) : array(),
            'open_now' => (bool) Tools::getValue('open_now'),
        );

        $lat = Tools::getValue('lat');
        $lng = Tools::getValue('lng');
        $lat = is_string($lat) ? StoreLocatorProStore::cleanCoordinate($lat, 90) : null;
        $lng = is_string($lng) ? StoreLocatorProStore::cleanCoordinate($lng, 180) : null;
        if ($lat !== null && $lng !== null) {
            $settings = StoreLocatorPro::getSettings();
            $radius = (int) Tools::getValue('radius', $settings['STORELOCATORPRO_DEFAULT_RADIUS']);
            $this->criteria['lat'] = (float) $lat;
            $this->criteria['lng'] = (float) $lng;
            $this->criteria['radius'] = min(500, max(1, $radius));
        }
        $this->pageNumber = max(1, (int) Tools::getValue('page', 1));
    }

    /**
     * Variables que usan las tarjetas y el mapa.
     */
    protected function search()
    {
        $settings = StoreLocatorPro::getSettings();
        $per_page = max(1, (int) $settings['STORELOCATORPRO_PER_PAGE']);
        $id_lang = (int) $this->context->language->id;

        $found = StoreLocatorProStore::find($this->criteria, $id_lang);
        $total = count($found['stores']);
        $pages = max(1, (int) ceil($total / $per_page));
        $this->pageNumber = min($this->pageNumber, $pages);

        $features = StoreLocatorProStore::getAvailableFeatures($id_lang);
        $stores = array();
        foreach (array_slice($found['stores'], ($this->pageNumber - 1) * $per_page, $per_page) as $row) {
            $stores[] = $this->module->presentStore($row, $features);
        }

        // El mapa enseña todas las que cumplen la búsqueda, no solo las de esta página
        $markers = array();
        foreach ($found['stores'] as $row) {
            if ((float) $row['latitude'] == 0 && (float) $row['longitude'] == 0) {
                continue;
            }
            $markers[] = array(
                'id' => (int) $row['id_store'],
                'name' => $row['name'],
                'address' => implode(', ', array_filter(array($row['address'], trim($row['postcode'] . ' ' . $row['city'])))),
                'lat' => (float) $row['latitude'],
                'lng' => (float) $row['longitude'],
                'url' => $this->context->link->getModuleLink('storelocatorpro', 'store', array('id_store' => (int) $row['id_store'])),
            );
        }

        $links = array();
        for ($i = 1; $pages > 1 && $i <= $pages; ++$i) {
            $links[$i] = $this->context->link->getModuleLink('storelocatorpro', 'stores', array_filter(array(
                'search' => $this->criteria['search'],
                'features' => $this->criteria['features'],
                'open_now' => $this->criteria['open_now'] ? 1 : 0,
                'page' => $i > 1 ? $i : 0,
            )));
        }

        return array(
            'slp_stores' => $stores,
            'slp_total' => $total,
            'slp_nearest' => $found['nearest'],
            'slp_page' => $this->pageNumber,
            'slp_pages' => $links,
            'slp_all_url' => $this->context->link->getModuleLink('storelocatorpro', 'stores'),
            'slp_markers' => json_encode($markers, JSON_HEX_TAG | JSON_HEX_AMP),
        );
    }

    protected function respondAjax()
    {
        try {
            $data = $this->search();
            $this->context->smarty->assign($data);
            $answer = array(
                'ok' => true,
                'html' => $this->context->smarty->fetch('module:storelocatorpro/views/templates/front/cards.tpl'),
                'markers' => json_decode($data['slp_markers'], true),
            );
        } catch (Exception $e) {
            PrestaShopLogger::addLog('storelocatorpro: ' . $e->getMessage(), 3);
            http_response_code(500);
            $answer = array('ok' => false);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('X-Robots-Tag: noindex');
        die(json_encode($answer));
    }

    /**
     * Sin URL amigables, la dirección lleva parámetros y un formulario GET los perdería.
     */
    protected function hiddenInputs()
    {
        $query = array();
        parse_str((string) parse_url($this->context->link->getModuleLink('storelocatorpro', 'stores'), PHP_URL_QUERY), $query);

        return array_filter($query, 'is_string');
    }

    public function getTemplateVarPage()
    {
        $page = parent::getTemplateVarPage();
        if (empty($page['meta']['title']) || $page['meta']['title'] === Configuration::get('PS_SHOP_NAME')) {
            $page['meta']['title'] = $this->module->l('Our stores', 'stores') . ' - ' . Configuration::get('PS_SHOP_NAME');
        }
        $page['canonical'] = $this->context->link->getModuleLink('storelocatorpro', 'stores', $this->pageNumber > 1 ? array('page' => $this->pageNumber) : array());
        if (Tools::getIsset('lat') || $this->criteria['search'] !== '' || $this->criteria['features'] || $this->criteria['open_now']) {
            $page['meta']['robots'] = 'noindex';
        }

        return $page;
    }

    public function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = array(
            'title' => $this->module->l('Our stores', 'stores'),
            'url' => $this->context->link->getModuleLink('storelocatorpro', 'stores'),
        );

        return $breadcrumb;
    }
}
