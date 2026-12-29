<?php
/**
 * Store Locator Pro Module
 * Advanced store locator with proximity search, filters, and multi-language support
 *
 * @author josra
 * @copyright 2025
 * @license Academic Free License 3.0
 * @version 2.1.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/StorelocatorproUpdater.php';
require_once _PS_MODULE_DIR_ . 'storelocatorpro/classes/StoreLocatorProStore.php';
require_once _PS_MODULE_DIR_ . 'storelocatorpro/classes/StoreLocatorHelper.php';

class StoreLocatorPro extends Module
{
    public function __construct()
    {
        $this->name = 'storelocatorpro';
        $this->tab = 'front_office_features';
        $this->version = '2.1.0';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => _PS_VERSION_
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Store Locator Pro');
        $this->description = $this->l('Advanced store locator with proximity search, filters, and multi-language support');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall? All stores data will be deleted.');
    }

    /**
     * Install module
     */
    public function install()
    {
        // Include install SQL
        include dirname(__FILE__) . '/sql/install.php';

        // Set default configuration
        Configuration::updateValue('STORELOCATORPRO_ZOOM', 6);
        Configuration::updateValue('STORELOCATORPRO_CENTER_LAT', 40.4168);
        Configuration::updateValue('STORELOCATORPRO_CENTER_LNG', -3.7038);
        Configuration::updateValue('STORELOCATORPRO_GEOLOCATION', 1);
        Configuration::updateValue('STORELOCATORPRO_DEFAULT_RADIUS', 25);
        Configuration::updateValue('STORELOCATORPRO_GOOGLE_API_KEY', '');

        return parent::install() &&
            $this->registerHook('header') &&
            $this->registerHook('displayHeader') &&
            $this->registerHook('displayNav2') &&
            $this->getUpdater()->registerHooks();
    }

    /**
     * Uninstall module
     */
    public function uninstall()
    {
        // Avisar al servidor de actualizaciones (nunca impide desinstalar)
        $this->getUpdater()->notifyUninstall();
        Configuration::deleteByName('STORELOCATORPRO_UPD_TS');
        Configuration::deleteByName('STORELOCATORPRO_UPD_INFO');
        Configuration::deleteByName('STORELOCATORPRO_UPD_SU');
        Configuration::deleteByName('STORELOCATORPRO_UPD_LT');

        // Include uninstall SQL
        include dirname(__FILE__) . '/sql/uninstall.php';

        return parent::uninstall();
    }

    /**
     * Module configuration page
     */
    public function getContent()
    {
        $updater = $this->getUpdater();
        $output = $updater->processRequest();

        // Handle form submission
        if (Tools::isSubmit('submitStoreLocatorProConfig')) {
            $this->postProcess();
            $output .= $this->displayConfirmation($this->l('Settings updated successfully'));
        }

        // Display admin panel
        $forms = $this->displayForm() . $this->displayStoresList();

        // Panel de actualizaciones: arriba si hay versión nueva, abajo si no
        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $forms
            : $output . $forms . $panel;
    }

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

    /**
     * Process configuration form
     */
    protected function postProcess()
    {
        Configuration::updateValue('STORELOCATORPRO_ZOOM', (int)Tools::getValue('STORELOCATORPRO_ZOOM'));
        Configuration::updateValue('STORELOCATORPRO_CENTER_LAT', (float)Tools::getValue('STORELOCATORPRO_CENTER_LAT'));
        Configuration::updateValue('STORELOCATORPRO_CENTER_LNG', (float)Tools::getValue('STORELOCATORPRO_CENTER_LNG'));
        Configuration::updateValue('STORELOCATORPRO_GEOLOCATION', (int)Tools::getValue('STORELOCATORPRO_GEOLOCATION'));
        Configuration::updateValue('STORELOCATORPRO_DEFAULT_RADIUS', (int)Tools::getValue('STORELOCATORPRO_DEFAULT_RADIUS'));
        Configuration::updateValue('STORELOCATORPRO_GOOGLE_API_KEY', Tools::getValue('STORELOCATORPRO_GOOGLE_API_KEY'));

        // Clear cache
        StoreLocatorProStore::clearModuleCache();
    }

    /**
     * Display configuration form
     */
    protected function displayForm()
    {
        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('General Settings'),
                    'icon' => 'icon-cogs'
                ],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->l('Default Map Zoom'),
                        'name' => 'STORELOCATORPRO_ZOOM',
                        'size' => 3,
                        'desc' => $this->l('Zoom level (1-18). Default: 6')
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Map Center Latitude'),
                        'name' => 'STORELOCATORPRO_CENTER_LAT',
                        'size' => 20,
                        'desc' => $this->l('Default center latitude. Example: 40.4168')
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Map Center Longitude'),
                        'name' => 'STORELOCATORPRO_CENTER_LNG',
                        'size' => 20,
                        'desc' => $this->l('Default center longitude. Example: -3.7038')
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable Geolocation'),
                        'name' => 'STORELOCATORPRO_GEOLOCATION',
                        'is_bool' => true,
                        'values' => [
                            [
                                'id' => 'active_on',
                                'value' => 1,
                                'label' => $this->l('Yes')
                            ],
                            [
                                'id' => 'active_off',
                                'value' => 0,
                                'label' => $this->l('No')
                            ]
                        ],
                        'desc' => $this->l('Allow users to search stores near their location')
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Default Proximity Radius (km)'),
                        'name' => 'STORELOCATORPRO_DEFAULT_RADIUS',
                        'size' => 5,
                        'desc' => $this->l('Default radius for proximity search. Default: 25 km')
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Google Maps API Key (Optional)'),
                        'name' => 'STORELOCATORPRO_GOOGLE_API_KEY',
                        'size' => 50,
                        'desc' => $this->l('For enhanced geocoding. Leave empty to use free OpenStreetMap')
                    ]
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'class' => 'btn btn-default pull-right'
                ]
            ]
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitStoreLocatorProConfig';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = [
            'fields_value' => [
                'STORELOCATORPRO_ZOOM' => Configuration::get('STORELOCATORPRO_ZOOM'),
                'STORELOCATORPRO_CENTER_LAT' => Configuration::get('STORELOCATORPRO_CENTER_LAT'),
                'STORELOCATORPRO_CENTER_LNG' => Configuration::get('STORELOCATORPRO_CENTER_LNG'),
                'STORELOCATORPRO_GEOLOCATION' => Configuration::get('STORELOCATORPRO_GEOLOCATION'),
                'STORELOCATORPRO_DEFAULT_RADIUS' => Configuration::get('STORELOCATORPRO_DEFAULT_RADIUS'),
                'STORELOCATORPRO_GOOGLE_API_KEY' => Configuration::get('STORELOCATORPRO_GOOGLE_API_KEY')
            ],
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id
        ];

        return $helper->generateForm([$fields_form]);
    }

    /**
     * Display stores list in admin
     */
    protected function displayStoresList()
    {
        $stores = StoreLocatorProStore::getAllStores(false, 1, 100);
        $total_stores = StoreLocatorProStore::countStores(false);

        $this->context->smarty->assign([
            'stores' => $stores,
            'total_stores' => $total_stores,
            'module_dir' => $this->_path,
            'frontend_url' => $this->context->link->getModuleLink('storelocatorpro', 'stores'),
            'add_store_link' => $this->context->link->getAdminLink('AdminModules', true) . 
                '&configure=' . $this->name . '&action=addStore'
        ]);

        return $this->display(__FILE__, 'views/templates/admin/stores_list.tpl');
    }

    /**
     * Hook header
     */
    public function hookHeader($params)
    {
        // Add CSS/JS only on store locator pages
        if ($this->context->controller instanceof StoreLocatorProStoresModuleFrontController) {
            $this->context->controller->addCSS($this->_path . 'views/css/storelocatorpro.css');
            $this->context->controller->addJS($this->_path . 'views/js/storelocatorpro.js');
        }
    }

    /**
     * Hook display header
     */
    public function hookDisplayHeader($params)
    {
        return $this->hookHeader($params);
    }

    /**
     * Hook display nav2 - Add link to store locator
     */
    public function hookDisplayNav2($params)
    {
        $this->context->smarty->assign([
            'store_locator_url' => $this->context->link->getModuleLink('storelocatorpro', 'stores')
        ]);

        return $this->display(__FILE__, 'views/templates/hook/nav_link.tpl');
    }

    /**
     * Get module path URI
     */
    public function getPathUri()
    {
        return $this->_path;
    }

    /**
     * Add admin tab
     */
    public function installTab()
    {
        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = 'AdminStoreLocatorPro';
        $tab->name = [];
        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[$lang['id_lang']] = 'Store Locator Pro';
        }
        $tab->id_parent = (int)Tab::getIdFromClassName('AdminParentShipping');
        $tab->module = $this->name;

        return $tab->add();
    }

    /**
     * Remove admin tab
     */
    public function uninstallTab()
    {
        $id_tab = (int)Tab::getIdFromClassName('AdminStoreLocatorPro');
        if ($id_tab) {
            $tab = new Tab($id_tab);
            return $tab->delete();
        }
        return true;
    }
}