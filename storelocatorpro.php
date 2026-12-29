<?php
/**
 * Store Locator Pro: localizador de tiendas físicas con mapa, buscador,
 * tiendas cercanas, horarios y ficha por tienda.
 *
 * @author josra
 * @copyright 2025
 * @license Academic Free License 3.0
 * @version 2.2.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/StorelocatorproUpdater.php';
require_once dirname(__FILE__) . '/classes/StoreLocatorSchedule.php';
require_once dirname(__FILE__) . '/classes/StoreLocatorHelper.php';
require_once dirname(__FILE__) . '/classes/StoreLocatorProStore.php';

class StoreLocatorPro extends Module
{
    const ADMIN_PER_PAGE = 50;

    public function __construct()
    {
        $this->name = 'storelocatorpro';
        $this->tab = 'front_office_features';
        $this->version = '2.2.0';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);
        $this->bootstrap = true;
        // Con esto las dos páginas salen en Tráfico y SEO para ponerles URL amigable y título
        $this->controllers = array('stores', 'store');

        parent::__construct();

        $this->displayName = $this->l('Store Locator Pro');
        $this->description = $this->l('Advanced store locator with proximity search, filters, and multi-language support');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall? All stores data will be deleted.');
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        if (!include dirname(__FILE__) . '/sql/install.php') {
            $this->_errors[] = 'No se han podido crear las tablas del módulo. El motivo está en Parámetros avanzados > Registros.';

            return false;
        }
        foreach (self::defaultSettings() as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        return parent::install()
            && $this->registerHook('displayNav2')
            && $this->registerHook('gSitemapAppendUrls')
            && $this->getUpdater()->registerHooks();
    }

    public function uninstall()
    {
        // Avisar al servidor de actualizaciones (nunca impide desinstalar)
        $this->getUpdater()->notifyUninstall();
        Configuration::deleteByName('STORELOCATORPRO_UPD_TS');
        Configuration::deleteByName('STORELOCATORPRO_UPD_INFO');
        Configuration::deleteByName('STORELOCATORPRO_UPD_SU');
        Configuration::deleteByName('STORELOCATORPRO_UPD_LT');

        if (!parent::uninstall()) {
            return false;
        }
        foreach (array_keys(self::defaultSettings()) as $key) {
            Configuration::deleteByName($key);
        }

        return (bool) include dirname(__FILE__) . '/sql/uninstall.php';
    }

    /** Restablecer el módulo conservando los datos: no se borra ninguna tienda */
    public function reset()
    {
        return true;
    }

    /** Paso a la 2.2.0 desde cualquier versión anterior */
    public function upgradeTo220()
    {
        // La plantilla antigua cargaba el CSS y el JS por estos hooks; ahora lo hace cada página
        foreach (array('header', 'displayHeader') as $hook) {
            if ($this->isRegisteredInHook($hook)) {
                $this->unregisterHook($hook);
            }
        }
        // La gestión de tiendas está ahora en la configuración del módulo
        $id_tab = (int) Tab::getIdFromClassName('AdminStoreLocatorPro');
        if ($id_tab) {
            $tab = new Tab($id_tab);
            $tab->delete();
        }
        @unlink(dirname(__FILE__) . '/controllers/admin/AdminStoreLocatorProController.php');

        $installed = include dirname(__FILE__) . '/sql/install.php';

        return $installed
            && StoreLocatorProStore::ensureSchema()
            && $this->installControllers()
            && ($this->isRegisteredInHook('gSitemapAppendUrls') || $this->registerHook('gSitemapAppendUrls'))
            && $this->getUpdater()->registerHooks();
    }

    /* ------------------------------------------------------------------ */
    /* Ajustes                                                             */
    /* ------------------------------------------------------------------ */

    public static function defaultSettings()
    {
        return array(
            'STORELOCATORPRO_ZOOM' => 6,
            'STORELOCATORPRO_CENTER_LAT' => '40.4168',
            'STORELOCATORPRO_CENTER_LNG' => '-3.7038',
            'STORELOCATORPRO_GEOLOCATION' => 1,
            'STORELOCATORPRO_DEFAULT_RADIUS' => 25,
            'STORELOCATORPRO_PER_PAGE' => 12,
            'STORELOCATORPRO_COLOR' => '#4c51bf',
            'STORELOCATORPRO_GOOGLE_API_KEY' => '',
        );
    }

    public static function getSettings()
    {
        $settings = self::defaultSettings();
        foreach ($settings as $key => $default) {
            $value = Configuration::get($key);
            if ($value !== false && $value !== null && $value !== '') {
                $settings[$key] = $value;
            }
        }

        return $settings;
    }

    /* ------------------------------------------------------------------ */
    /* Actualizador                                                        */
    /* ------------------------------------------------------------------ */

    public function getUpdater()
    {
        return new StorelocatorproUpdater($this);
    }

    /** Aviso periódico al servidor de actualizaciones (solo en el back-office) */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /* ------------------------------------------------------------------ */
    /* Front                                                               */
    /* ------------------------------------------------------------------ */

    public function hookDisplayNav2($params)
    {
        $this->context->smarty->assign('store_locator_url', $this->context->link->getModuleLink($this->name, 'stores'));

        return $this->display(__FILE__, 'views/templates/hook/nav_link.tpl');
    }

    /** Fichas de tienda en el sitemap de Google (módulo gsitemap) */
    public function hookGSitemapAppendUrls($params)
    {
        $id_lang = isset($params['lang']['id_lang']) ? (int) $params['lang']['id_lang'] : (int) $this->context->language->id;
        $links = array(array(
            'type' => 'module',
            'page' => 'module',
            'link' => $this->context->link->getModuleLink($this->name, 'stores', array(), null, $id_lang),
            'image' => false,
        ));
        $found = StoreLocatorProStore::find(array(), $id_lang);
        foreach ($found['stores'] as $store) {
            $links[] = array(
                'type' => 'module',
                'page' => 'module',
                'lastmod' => $store['date_upd'],
                'link' => $this->context->link->getModuleLink($this->name, 'store', array('id_store' => (int) $store['id_store']), null, $id_lang),
                'image' => false,
            );
        }

        return $links;
    }

    /** CSS, JS y mapa de las dos páginas del localizador */
    public function registerFrontAssets($controller)
    {
        $path = 'modules/' . $this->name . '/views/';
        $controller->registerStylesheet('module-slp-leaflet', $path . 'lib/leaflet/leaflet.css', array('media' => 'all', 'priority' => 150));
        $controller->registerStylesheet('module-slp', $path . 'css/storelocatorpro.css', array('media' => 'all', 'priority' => 160));
        $controller->registerJavascript('module-slp-leaflet', $path . 'lib/leaflet/leaflet.js', array('position' => 'bottom', 'priority' => 150));
        $controller->registerJavascript('module-slp', $path . 'js/storelocatorpro.js', array('position' => 'bottom', 'priority' => 160));
    }

    /** Datos del mapa para el JS del front */
    public function getFrontConfig()
    {
        $settings = self::getSettings();

        return array(
            'url' => $this->context->link->getModuleLink($this->name, 'stores'),
            'zoom' => (int) $settings['STORELOCATORPRO_ZOOM'],
            'lat' => (float) $settings['STORELOCATORPRO_CENTER_LAT'],
            'lng' => (float) $settings['STORELOCATORPRO_CENTER_LNG'],
            'texts' => array(
                'details' => $this->l('View details'),
                'directions' => $this->l('Get directions'),
                'error' => $this->l('The stores could not be loaded. Please try again.'),
                'geo_unsupported' => $this->l('Your browser cannot share your location. Search by city or postcode instead.'),
                'geo_denied' => $this->l('Location permission is blocked. Allow it in your browser, or search by city or postcode.'),
                'geo_failed' => $this->l('We could not get your location. Search by city or postcode instead.'),
                'you' => $this->l('You are here'),
            ),
        );
    }

    /** Nombres de los días, 1 = lunes */
    public function getDayNames()
    {
        return array(
            1 => $this->l('Monday'),
            2 => $this->l('Tuesday'),
            3 => $this->l('Wednesday'),
            4 => $this->l('Thursday'),
            5 => $this->l('Friday'),
            6 => $this->l('Saturday'),
            7 => $this->l('Sunday'),
        );
    }

    /**
     * Prepara una tienda (fila de StoreLocatorProStore::find) para las plantillas.
     */
    public function presentStore(array $row, array $features)
    {
        $id = (int) $row['id_store'];
        $located = $row['latitude'] !== null && $row['longitude'] !== null && ((float) $row['latitude'] != 0 || (float) $row['longitude'] != 0);
        $point = $located ? (float) $row['latitude'] . ',' . (float) $row['longitude'] : '';
        $country = $row['id_country'] ? (string) Country::getNameById((int) $this->context->language->id, (int) $row['id_country']) : '';
        $address = implode(', ', array_filter(array($row['address'], trim($row['postcode'] . ' ' . $row['city']), $row['state'])));

        $names = array();
        foreach (StoreLocatorProStore::decodeFeatures($row['features']) as $code) {
            if (isset($features[$code])) {
                $names[] = $features[$code];
            }
        }

        $days = $this->getDayNames();
        $hours = array();
        foreach (StoreLocatorSchedule::decode($row['schedule']) as $day => $ranges) {
            $parts = array();
            foreach ($ranges as $range) {
                $parts[] = $range[0] === $range[1] ? $this->l('24 hours') : $range[0] . ' - ' . $range[1];
            }
            $hours[] = array(
                'day' => $days[$day],
                'text' => $parts ? implode(' / ', $parts) : $this->l('Closed'),
                'today' => $day === (int) date('N'),
            );
        }

        $status = StoreLocatorSchedule::status($row['schedule']);
        $status_text = '';
        if ($status && $status['open']) {
            $status_text = $status['allday'] ? $this->l('Open 24 hours') : sprintf($this->l('Open now, closes at %s'), $status['until']);
        } elseif ($status) {
            $status_text = $this->l('Closed now');
            if ($status['from'] !== '') {
                $status_text = $status['day']
                    ? sprintf($this->l('Closed now, opens %1$s at %2$s'), $days[$status['day']], $status['from'])
                    : sprintf($this->l('Closed now, opens at %s'), $status['from']);
            }
        }

        return array(
            'id' => $id,
            'name' => $row['name'],
            'address' => $address,
            'country' => $country,
            'phone' => (string) $row['phone'],
            'phone_link' => preg_replace('/[^+0-9]/', '', (string) $row['phone']),
            'email' => (string) $row['email'],
            'image' => StoreLocatorHelper::imageUrl($id),
            'url' => $this->context->link->getModuleLink($this->name, 'store', array('id_store' => $id)),
            'directions' => 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($located ? $point : $address . ($country !== '' ? ', ' . $country : '')),
            'located' => $located,
            'lat' => (float) $row['latitude'],
            'lng' => (float) $row['longitude'],
            'distance' => isset($row['distance']) ? StoreLocatorHelper::formatDistance($row['distance']) : '',
            'features' => $names,
            'hours' => $hours,
            'notes' => trim((string) $row['hours']),
            'description' => trim((string) $row['description']),
            'open' => $status ? $status['open'] : null,
            'status' => $status_text,
        );
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    /**
     * URL completa de la configuración. En PS 9 es la ruta Symfony (la única que acepta POST);
     * en 1.7 y 8, la clásica, porque ahí la ruta redirige y perdería el POST.
     */
    public function getModuleUrl(array $extra = array())
    {
        if (version_compare(_PS_VERSION_, '9.0.0', '>=')) {
            return $this->context->link->getAdminLink('AdminModules', true, array_merge(
                array('route' => 'admin_module_configure_action', 'module_name' => $this->name),
                $extra
            ));
        }

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . basename(_PS_ADMIN_DIR_) . '/index.php?' . http_build_query(array_merge(
            array('controller' => 'AdminModules', 'configure' => $this->name, 'token' => Tools::getAdminTokenLite('AdminModules')),
            $extra
        ));
    }

    public function getContent()
    {
        StoreLocatorProStore::ensureSchema();
        if (Tools::getIsset('slp_geocode')) {
            $this->jsonGeocode();
        }
        if (Tools::getIsset('slp_export')) {
            $this->sendCsv();
        }

        $updater = $this->getUpdater();
        $output = $updater->processRequest();
        $this->loadAdminAssets();

        if (Tools::isSubmit('submitStoreLocatorProConfig')) {
            $output .= $this->saveSettings();
        }
        if (Tools::isSubmit('submitSlpStore')) {
            $error = $this->saveStore();

            // Si ha ido bien ya se ha redirigido al listado
            return $output . $this->displayError($error) . $this->renderStoreForm(true);
        }
        if (Tools::getIsset('slp_edit')) {
            return $output . $this->renderStoreForm(false);
        }
        if (Tools::isSubmit('submitSlpImport')) {
            $output .= $this->importStores();
        }
        if (Tools::isSubmit('slp_delete')) {
            $output .= $this->deleteStore((int) Tools::getValue('slp_delete'));
        }
        if (Tools::isSubmit('slp_toggle')) {
            $output .= $this->toggleStore((int) Tools::getValue('slp_toggle'));
        }
        $output .= $this->savedMessage();

        $forms = $this->renderList() . $this->renderSettings();

        // Panel de actualizaciones: arriba si hay versión nueva, abajo si no
        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $forms
            : $output . $forms . $panel;
    }

    protected function loadAdminAssets()
    {
        $controller = $this->context->controller;
        $controller->addCSS($this->_path . 'views/lib/leaflet/leaflet.css');
        $controller->addCSS($this->_path . 'views/css/admin.css');
        $controller->addJS($this->_path . 'views/lib/leaflet/leaflet.js');
        $controller->addJS($this->_path . 'views/js/admin.js');
    }

    protected function savedMessage()
    {
        switch (Tools::getValue('slp_conf')) {
            case 'ok':
                return $this->displayConfirmation('Tienda guardada.');
            case 'nogeo':
                return $this->displayConfirmation('Tienda guardada.')
                    . $this->displayWarning('No se han encontrado las coordenadas de esa dirección, así que la tienda no sale en el mapa. Edítala y márcala a mano en el mapa.');
        }

        return '';
    }

    /* --- Listado ------------------------------------------------------- */

    protected function renderList()
    {
        $search = trim((string) Tools::getValue('slp_q'));
        $list = StoreLocatorProStore::adminList($search, (int) Tools::getValue('slp_page', 1), self::ADMIN_PER_PAGE);

        $stores = array();
        foreach ($list['stores'] as $row) {
            $stores[] = array(
                'id' => (int) $row['id_store'],
                'name' => $row['name'],
                'address' => $row['address'],
                'city' => trim($row['postcode'] . ' ' . $row['city']),
                'state' => $row['state'],
                'phone' => $row['phone'],
                'active' => (bool) $row['active'],
                'located' => $row['latitude'] !== null && $row['longitude'] !== null && ((float) $row['latitude'] != 0 || (float) $row['longitude'] != 0),
                'schedule' => (bool) StoreLocatorSchedule::decode($row['schedule']),
                'image' => StoreLocatorHelper::imageUrl($row['id_store']),
                'edit_url' => $this->getModuleUrl(array('slp_edit' => (int) $row['id_store'])),
            );
        }

        $pages = array();
        for ($i = 1; $list['pages'] > 1 && $i <= $list['pages']; ++$i) {
            $pages[$i] = $this->getModuleUrl(array('slp_page' => $i, 'slp_q' => $search));
        }

        $this->context->smarty->assign(array(
            'slp_stores' => $stores,
            'slp_total' => $list['total'],
            'slp_page' => $list['page'],
            'slp_pages' => $pages,
            'slp_q' => $search,
            'slp_url' => $this->getModuleUrl(),
            'slp_list_url' => $this->getModuleUrl(array('slp_page' => $list['page'], 'slp_q' => $search)),
            'slp_add_url' => $this->getModuleUrl(array('slp_edit' => 0)),
            'slp_export_url' => $this->getModuleUrl(array('slp_export' => 1)),
            'slp_geocode_url' => $this->getModuleUrl(array('slp_geocode' => 1)),
            'slp_front_url' => $this->context->link->getModuleLink($this->name, 'stores'),
            'slp_missing' => StoreLocatorProStore::countWithoutCoordinates(),
            'slp_services' => StoreLocatorProStore::getAvailableFeatures((int) $this->context->language->id),
            'slp_columns' => str_replace(';', '; ', StoreLocatorHelper::CSV_COLUMNS),
            'slp_lang_name' => $this->context->language->name,
        ));

        return $this->display(__FILE__, 'views/templates/admin/stores_list.tpl');
    }

    protected function deleteStore($id_store)
    {
        $store = new StoreLocatorProStore($id_store);
        if (!Validate::isLoadedObject($store)) {
            return $this->displayError('La tienda ' . $id_store . ' ya no existe.');
        }
        $name = $store->name;

        return $store->delete()
            ? $this->displayConfirmation('Tienda «' . Tools::safeOutput($name) . '» borrada.')
            : $this->displayError('No se ha podido borrar la tienda: ' . Tools::safeOutput(Db::getInstance()->getMsgError()));
    }

    protected function toggleStore($id_store)
    {
        $store = new StoreLocatorProStore($id_store);
        if (!Validate::isLoadedObject($store)) {
            return $this->displayError('La tienda ' . $id_store . ' ya no existe.');
        }
        $active = $store->active ? 0 : 1;
        $ok = Db::getInstance()->update('storelocatorpro_store', array('active' => $active, 'date_upd' => date('Y-m-d H:i:s')), '`id_store` = ' . (int) $id_store);

        return $ok
            ? $this->displayConfirmation('La tienda «' . Tools::safeOutput($store->name) . '» ' . ($active ? 'ya se ve' : 'ya no se ve') . ' en la web.')
            : $this->displayError('No se ha podido cambiar la visibilidad: ' . Tools::safeOutput(Db::getInstance()->getMsgError()));
    }

    /* --- Formulario de tienda ------------------------------------------ */

    protected function adminDayNames()
    {
        return array(1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo');
    }

    /**
     * Guarda la tienda y vuelve al listado.
     *
     * @return string motivo del error
     */
    protected function saveStore()
    {
        $id = (int) Tools::getValue('slp_id');
        $store = $id ? new StoreLocatorProStore($id) : new StoreLocatorProStore();
        if ($id && !Validate::isLoadedObject($store)) {
            return 'La tienda ' . $id . ' ya no existe.';
        }

        $before = $id ? $store->getFullAddress() : '';
        foreach (array('name', 'address', 'postcode', 'city', 'state', 'phone', 'email') as $field) {
            $store->$field = trim((string) Tools::getValue($field));
        }
        $store->id_country = (int) Tools::getValue('id_country');
        $store->active = (int) (bool) Tools::getValue('active');

        $features = Tools::getValue('slp_features');
        $features = array_values(array_intersect(
            is_array($features) ? $features : array(),
            array_keys(StoreLocatorProStore::getAvailableFeatures((int) $this->context->language->id))
        ));
        $store->features = $features ? json_encode($features) : '';

        $schedule = StoreLocatorSchedule::fromPost(Tools::getValue('slp_schedule'), $this->adminDayNames());
        if (!is_array($schedule)) {
            return $schedule;
        }
        $store->schedule = StoreLocatorSchedule::encode($schedule);

        foreach (array('hours', 'description') as $field) {
            $values = array();
            foreach (Language::getLanguages(false) as $lang) {
                $values[(int) $lang['id_lang']] = trim((string) Tools::getValue($field . '_' . (int) $lang['id_lang']));
            }
            $store->$field = $values;
        }

        $latitude = trim((string) Tools::getValue('latitude'));
        $longitude = trim((string) Tools::getValue('longitude'));
        // Si cambia la dirección y no se han tocado las coordenadas, las antiguas ya no valen
        $moved = $id && $before !== $store->getFullAddress()
            && $latitude === (string) Tools::getValue('slp_old_lat') && $longitude === (string) Tools::getValue('slp_old_lng');
        if (!$store->setCoordinates($latitude, $longitude) && ($latitude !== '' || $longitude !== '')) {
            return 'Las coordenadas no son válidas: la latitud va de -90 a 90 y la longitud de -180 a 180.';
        }

        $error = $store->findError();
        if ($error !== '') {
            return Tools::safeOutput($error);
        }

        $conf = 'ok';
        if ($moved || !$store->hasCoordinates()) {
            $point = StoreLocatorHelper::geocodeAddress($store->getFullAddress());
            if (is_array($point)) {
                $store->setCoordinates($point[0], $point[1]);
            } elseif (!$store->hasCoordinates()) {
                $conf = 'nogeo';
            }
        }

        // La imagen se comprueba antes de guardar para no dejar la tienda a medias
        $upload = isset($_FILES['slp_image']) && (int) $_FILES['slp_image']['error'] !== UPLOAD_ERR_NO_FILE ? $_FILES['slp_image'] : null;
        try {
            if (!$store->save()) {
                return 'La base de datos no ha guardado la tienda: ' . Tools::safeOutput(Db::getInstance()->getMsgError());
            }
        } catch (Exception $e) {
            return 'No se ha podido guardar la tienda: ' . Tools::safeOutput($e->getMessage());
        }
        if ($upload) {
            $saved = StoreLocatorHelper::saveImage($store->id, $upload);
            if ($saved !== true) {
                // La tienda ya existe: el formulario sigue sobre ella para no duplicarla
                $_POST['slp_id'] = $store->id;

                return 'Los datos de la tienda se han guardado, pero la imagen no. ' . $saved;
            }
        } elseif (Tools::getValue('slp_image_delete')) {
            StoreLocatorHelper::deleteImage($store->id);
        }

        Tools::redirectAdmin($this->getModuleUrl(array('slp_conf' => $conf)));
        exit;
    }

    protected function renderStoreForm($submitted)
    {
        $id = (int) ($submitted ? Tools::getValue('slp_id') : Tools::getValue('slp_edit'));
        $store = $id ? new StoreLocatorProStore($id) : new StoreLocatorProStore();
        if ($id && !Validate::isLoadedObject($store)) {
            return $this->displayError('La tienda ' . $id . ' ya no existe.') . $this->renderList();
        }
        if (!$id) {
            $store->id_country = (int) Configuration::get('PS_COUNTRY_DEFAULT');
        }

        $values = array('slp_id' => $id, 'slp_old_lat' => (string) $store->latitude, 'slp_old_lng' => (string) $store->longitude);
        foreach (array('name', 'address', 'postcode', 'city', 'state', 'id_country', 'phone', 'email', 'latitude', 'longitude', 'active') as $field) {
            $values[$field] = (string) ($submitted ? Tools::getValue($field) : $store->$field);
        }
        $languages = $this->getFormLanguages();
        foreach (array('hours', 'description') as $field) {
            foreach ($languages as $lang) {
                $id_lang = (int) $lang['id_lang'];
                $stored = is_array($store->$field) && isset($store->{$field}[$id_lang]) ? $store->{$field}[$id_lang] : '';
                $values[$field][$id_lang] = $submitted ? Tools::getValue($field . '_' . $id_lang) : $stored;
            }
        }

        if ($submitted) {
            $features = Tools::getValue('slp_features');
            $features = is_array($features) ? $features : array();
            $posted = Tools::getValue('slp_schedule');
        } else {
            $features = StoreLocatorProStore::decodeFeatures($store->features);
            $posted = array();
            foreach (StoreLocatorSchedule::decode($store->schedule) as $day => $ranges) {
                foreach ($ranges as $i => $range) {
                    $posted[$day][$i] = array('o' => $range[0], 'c' => $range[1]);
                }
            }
        }
        $schedule = array();
        foreach ($this->adminDayNames() as $day => $name) {
            $ranges = array();
            for ($i = 0; $i < StoreLocatorSchedule::MAX_RANGES; ++$i) {
                $ranges[$i] = array(
                    'o' => isset($posted[$day][$i]['o']) ? (string) $posted[$day][$i]['o'] : '',
                    'c' => isset($posted[$day][$i]['c']) ? (string) $posted[$day][$i]['c'] : '',
                );
            }
            $schedule[$day] = array('name' => Tools::ucfirst($name), 'ranges' => $ranges);
        }

        $settings = self::getSettings();
        $this->context->smarty->assign(array(
            'slp_schedule' => $schedule,
            'slp_services' => StoreLocatorProStore::getAvailableFeatures((int) $this->context->language->id),
            'slp_checked' => $features,
            'slp_image' => $id ? StoreLocatorHelper::imageUrl($id) : '',
            'slp_geocode_url' => $this->getModuleUrl(array('slp_geocode' => 1)),
            'slp_center' => array('lat' => (float) $settings['STORELOCATORPRO_CENTER_LAT'], 'lng' => (float) $settings['STORELOCATORPRO_CENTER_LNG'], 'zoom' => (int) $settings['STORELOCATORPRO_ZOOM']),
        ));

        $form = array('form' => array(
            'legend' => array('title' => $id ? 'Editar tienda' : 'Añadir tienda', 'icon' => 'icon-map-marker'),
            'input' => array(
                array('type' => 'hidden', 'name' => 'slp_id'),
                array('type' => 'hidden', 'name' => 'slp_old_lat'),
                array('type' => 'hidden', 'name' => 'slp_old_lng'),
                array('type' => 'text', 'label' => 'Nombre', 'name' => 'name', 'required' => true, 'col' => 6),
                array('type' => 'text', 'label' => 'Dirección', 'name' => 'address', 'required' => true, 'col' => 6, 'desc' => 'Calle y número. Ejemplo: Calle Mayor, 15'),
                array('type' => 'text', 'label' => 'Código postal', 'name' => 'postcode', 'col' => 2),
                array('type' => 'text', 'label' => 'Ciudad', 'name' => 'city', 'required' => true, 'col' => 4),
                array('type' => 'text', 'label' => 'Provincia', 'name' => 'state', 'col' => 4),
                array('type' => 'select', 'label' => 'País', 'name' => 'id_country', 'col' => 4, 'options' => array(
                    'query' => Country::getCountries((int) $this->context->language->id, false),
                    'id' => 'id_country',
                    'name' => 'name',
                )),
                $this->htmlInput('Ubicación en el mapa', 'slp_map', 'form_map.tpl'),
                array('type' => 'text', 'label' => 'Latitud', 'name' => 'latitude', 'col' => 3, 'desc' => 'Si dejas las coordenadas vacías, se buscan con la dirección al guardar.'),
                array('type' => 'text', 'label' => 'Longitud', 'name' => 'longitude', 'col' => 3),
                array('type' => 'text', 'label' => 'Teléfono', 'name' => 'phone', 'col' => 4),
                array('type' => 'text', 'label' => 'Email', 'name' => 'email', 'col' => 4),
                $this->htmlInput('Horario', 'slp_hours', 'form_schedule.tpl'),
                array('type' => 'textarea', 'label' => 'Notas del horario', 'name' => 'hours', 'lang' => true, 'rows' => 3, 'col' => 6, 'desc' => 'Opcional. Por ejemplo: festivos cerrado, agosto solo mañanas.'),
                $this->htmlInput('Servicios', 'slp_features_box', 'form_features.tpl'),
                array('type' => 'textarea', 'label' => 'Descripción', 'name' => 'description', 'lang' => true, 'rows' => 5, 'col' => 6),
                $this->htmlInput('Imagen', 'slp_image_box', 'form_image.tpl'),
                $this->switchInput('Visible en la web', 'active'),
            ),
            'submit' => array('title' => 'Guardar tienda'),
            'buttons' => array(array('href' => $this->getModuleUrl(), 'title' => 'Volver al listado', 'icon' => 'process-icon-back')),
        ));

        return $this->renderHelperForm($form, 'submitSlpStore', $values);
    }

    protected function htmlInput($label, $name, $template)
    {
        return array(
            'type' => 'html',
            'label' => $label,
            'name' => $name,
            'col' => 9,
            'html_content' => $this->display(__FILE__, 'views/templates/admin/' . $template),
        );
    }

    protected function switchInput($label, $name, $desc = '')
    {
        return array(
            'type' => 'switch',
            'label' => $label,
            'name' => $name,
            'is_bool' => true,
            'desc' => $desc,
            'values' => array(
                array('id' => $name . '_on', 'value' => 1, 'label' => 'Sí'),
                array('id' => $name . '_off', 'value' => 0, 'label' => 'No'),
            ),
        );
    }

    protected function getFormLanguages()
    {
        $default = (int) Configuration::get('PS_LANG_DEFAULT');
        $languages = Language::getLanguages(false);
        foreach ($languages as &$lang) {
            $lang['is_default'] = (int) ((int) $lang['id_lang'] === $default);
        }

        return $languages;
    }

    protected function renderHelperForm(array $form, $submit, array $values)
    {
        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->module = $this;
        $helper->table = $this->name;
        $helper->identifier = 'id_module';
        $helper->submit_action = $submit;
        $helper->languages = $this->getFormLanguages();
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        // La URL ya lleva el token
        $helper->currentIndex = $this->getModuleUrl();
        $helper->token = '';
        $helper->tpl_vars = array(
            'fields_value' => $values,
            'languages' => $helper->languages,
            'id_language' => (int) $this->context->language->id,
        );

        return $helper->generateForm(array($form));
    }

    /* --- Ajustes ------------------------------------------------------- */

    protected function renderSettings()
    {
        $values = self::getSettings();
        if (Tools::isSubmit('submitStoreLocatorProConfig')) {
            foreach ($values as $key => $value) {
                $values[$key] = Tools::getValue($key, $value);
            }
        }

        return $this->renderHelperForm(array('form' => array(
            'legend' => array('title' => 'Ajustes', 'icon' => 'icon-cogs'),
            'input' => array(
                array('type' => 'text', 'label' => 'Latitud del centro del mapa', 'name' => 'STORELOCATORPRO_CENTER_LAT', 'col' => 3, 'desc' => 'Solo se usa si no hay tiendas que enseñar; con tiendas, el mapa se ajusta a ellas.'),
                array('type' => 'text', 'label' => 'Longitud del centro del mapa', 'name' => 'STORELOCATORPRO_CENTER_LNG', 'col' => 3),
                array('type' => 'text', 'label' => 'Zoom del mapa', 'name' => 'STORELOCATORPRO_ZOOM', 'col' => 2, 'desc' => 'De 1 (mundo) a 18 (calle).'),
                $this->switchInput('Botón «Tiendas cerca de mí»', 'STORELOCATORPRO_GEOLOCATION', 'El navegador pide permiso al cliente. Necesita que la tienda vaya por https.'),
                array('type' => 'text', 'label' => 'Radio por defecto', 'name' => 'STORELOCATORPRO_DEFAULT_RADIUS', 'col' => 2, 'suffix' => 'km', 'desc' => 'El cliente puede cambiarlo.'),
                array('type' => 'text', 'label' => 'Tiendas por página', 'name' => 'STORELOCATORPRO_PER_PAGE', 'col' => 2),
                array('type' => 'color', 'label' => 'Color principal', 'name' => 'STORELOCATORPRO_COLOR'),
                array('type' => 'text', 'label' => 'Clave de Google Geocoding', 'name' => 'STORELOCATORPRO_GOOGLE_API_KEY', 'col' => 6, 'desc' => 'Opcional. Sin clave, las direcciones se buscan gratis con OpenStreetMap.'),
            ),
            'submit' => array('title' => 'Guardar ajustes'),
        )), 'submitStoreLocatorProConfig', $values);
    }

    protected function saveSettings()
    {
        $errors = array();
        $lat = StoreLocatorProStore::cleanCoordinate(Tools::getValue('STORELOCATORPRO_CENTER_LAT'), 90);
        $lng = StoreLocatorProStore::cleanCoordinate(Tools::getValue('STORELOCATORPRO_CENTER_LNG'), 180);
        if ($lat === null || $lng === null) {
            $errors[] = 'El centro del mapa no es válido: la latitud va de -90 a 90 y la longitud de -180 a 180.';
        }
        $ranges = array(
            'STORELOCATORPRO_ZOOM' => array(1, 18, 'El zoom'),
            'STORELOCATORPRO_DEFAULT_RADIUS' => array(1, 500, 'El radio'),
            'STORELOCATORPRO_PER_PAGE' => array(1, 100, 'El número de tiendas por página'),
        );
        foreach ($ranges as $key => $range) {
            $value = Tools::getValue($key);
            if (!Validate::isUnsignedInt($value) || $value < $range[0] || $value > $range[1]) {
                $errors[] = $range[2] . ' tiene que ser un número entre ' . $range[0] . ' y ' . $range[1] . '.';
            }
        }
        $color = trim((string) Tools::getValue('STORELOCATORPRO_COLOR'));
        if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) {
            $errors[] = 'El color tiene que ir en formato #rrggbb.';
        }
        if ($errors) {
            return $this->displayError(implode('<br>', $errors));
        }

        foreach (array_keys($ranges) as $key) {
            Configuration::updateValue($key, (int) Tools::getValue($key));
        }
        Configuration::updateValue('STORELOCATORPRO_CENTER_LAT', $lat);
        Configuration::updateValue('STORELOCATORPRO_CENTER_LNG', $lng);
        Configuration::updateValue('STORELOCATORPRO_COLOR', $color);
        Configuration::updateValue('STORELOCATORPRO_GEOLOCATION', (int) (bool) Tools::getValue('STORELOCATORPRO_GEOLOCATION'));
        Configuration::updateValue('STORELOCATORPRO_GOOGLE_API_KEY', trim((string) Tools::getValue('STORELOCATORPRO_GOOGLE_API_KEY')));

        return $this->displayConfirmation('Ajustes guardados.');
    }

    /* --- CSV y coordenadas --------------------------------------------- */

    protected function cleanOutput()
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }

    protected function sendCsv()
    {
        $csv = StoreLocatorHelper::exportCsv((int) $this->context->language->id);
        $this->cleanOutput();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="tiendas-' . date('Y-m-d') . '.csv"');
        die($csv);
    }

    protected function importStores()
    {
        $file = isset($_FILES['slp_csv']) ? $_FILES['slp_csv'] : null;
        if (!$file || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return $this->displayError('Elige primero un archivo CSV.');
        }
        if (!empty($file['error']) || !is_uploaded_file($file['tmp_name'])) {
            return $this->displayError('El archivo no se ha subido bien (error ' . (int) $file['error'] . ' de PHP). Puede superar el máximo del servidor, ' . ini_get('upload_max_filesize') . '.');
        }

        $result = StoreLocatorHelper::importCsv($file['tmp_name'], (int) $this->context->language->id);
        $html = '';
        if ($result['created'] || $result['updated']) {
            $html .= $this->displayConfirmation('Importación terminada: ' . (int) $result['created'] . ' tiendas nuevas y ' . (int) $result['updated'] . ' actualizadas.');
        }
        if ($result['errors']) {
            $shown = array_map(array('Tools', 'safeOutput'), array_slice($result['errors'], 0, 50));
            $more = count($result['errors']) - count($shown);
            $html .= $this->displayError('No se han importado estas filas:<br>' . implode('<br>', $shown) . ($more > 0 ? '<br>… y ' . $more . ' más.' : ''));
        }

        return $html !== '' ? $html : $this->displayWarning('El archivo no tiene ninguna tienda.');
    }

    /**
     * AJAX del back-office: busca una dirección, o ubica la siguiente tienda sin coordenadas.
     */
    protected function jsonGeocode()
    {
        if (Tools::getIsset('slp_address')) {
            $point = StoreLocatorHelper::geocodeAddress(trim((string) Tools::getValue('slp_address')));
            $answer = is_array($point) ? array('ok' => true, 'lat' => $point[0], 'lng' => $point[1]) : array('ok' => false, 'error' => $point);
        } else {
            $id = StoreLocatorProStore::nextWithoutCoordinates((int) Tools::getValue('slp_after'));
            if (!$id) {
                $answer = array('ok' => true, 'done' => true);
            } else {
                $store = new StoreLocatorProStore($id);
                $point = StoreLocatorHelper::geocodeAddress($store->getFullAddress());
                $answer = array('ok' => false, 'done' => false, 'id' => $id, 'name' => $store->name, 'error' => is_array($point) ? '' : $point);
                if (is_array($point) && $store->setCoordinates($point[0], $point[1])) {
                    $answer['ok'] = Db::getInstance()->update('storelocatorpro_store', array(
                        'latitude' => pSQL($store->latitude),
                        'longitude' => pSQL($store->longitude),
                        'date_upd' => date('Y-m-d H:i:s'),
                    ), '`id_store` = ' . (int) $id);
                    if (!$answer['ok']) {
                        $answer['error'] = 'La base de datos no ha guardado las coordenadas: ' . Db::getInstance()->getMsgError();
                    }
                }
            }
        }
        $this->cleanOutput();
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode($answer));
    }
}
