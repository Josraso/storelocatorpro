<?php

require_once _PS_MODULE_DIR_ . 'storelocatorpro/classes/StoreLocatorProStore.php';

/**
 * Store Locator Pro - Front Controller
 * Enhanced with pagination, filters, proximity search, and error handling
 */
class StoreLocatorProStoresModuleFrontController extends ModuleFrontController
{
    const ITEMS_PER_PAGE = 12;
    const MAX_PROXIMITY_RADIUS = 100; // km

    public function initContent()
    {
        parent::initContent();

        try {
            // Handle AJAX requests
            if (Tools::isSubmit('ajax')) {
                $this->processAjaxRequest();
                return;
            }

            // Get parameters
            $page = (int)Tools::getValue('page', 1);
            $search = Tools::getValue('search', '');
            $mode = Tools::getValue('mode', 'all'); // all, search, proximity
            
            // Proximity search parameters
            $userLat = Tools::getValue('lat');
            $userLng = Tools::getValue('lng');
            $radius = (int)Tools::getValue('radius', 25);

            $stores = [];
            $totalStores = 0;

            // Determine search mode
            if ($mode === 'proximity' && $userLat && $userLng) {
                $stores = $this->getProximityStores($userLat, $userLng, $radius);
                $totalStores = count($stores);
            } elseif (!empty($search)) {
                $filters = $this->buildFilters();
                $stores = StoreLocatorProStore::searchStores(
                    $search, 
                    $page, 
                    self::ITEMS_PER_PAGE,
                    $filters,
                    $this->context->language->id
                );
                $totalStores = StoreLocatorProStore::countStores(true, $search);
            } else {
                $stores = StoreLocatorProStore::getAllStores(
                    true, 
                    $page, 
                    self::ITEMS_PER_PAGE,
                    $this->context->language->id
                );
                $totalStores = StoreLocatorProStore::countStores(true);
            }

            // Calculate pagination
            $totalPages = ceil($totalStores / self::ITEMS_PER_PAGE);

            $this->context->smarty->assign([
                'stores' => $stores,
                'search' => $search,
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_stores' => $totalStores,
                'items_per_page' => self::ITEMS_PER_PAGE,
                'mode' => $mode,
                'user_lat' => $userLat,
                'user_lng' => $userLng,
                'radius' => $radius,
                'map_zoom' => Configuration::get('STORELOCATORPRO_ZOOM', 6),
                'map_center_lat' => Configuration::get('STORELOCATORPRO_CENTER_LAT', 40.4168),
                'map_center_lng' => Configuration::get('STORELOCATORPRO_CENTER_LNG', -3.7038),
                'module_dir' => $this->module->getPathUri(),
                'ajax_url' => $this->context->link->getModuleLink('storelocatorpro', 'stores', ['ajax' => 1]),
                'available_features' => StoreLocatorProStore::getAvailableFeatures(),
                'enable_geolocation' => Configuration::get('STORELOCATORPRO_GEOLOCATION', 1)
            ]);

            $this->setTemplate('module:storelocatorpro/views/templates/front/stores.tpl');

        } catch (Exception $e) {
            PrestaShopLogger::addLog(
                'StoreLocatorPro Error: ' . $e->getMessage(),
                3,
                null,
                'StoreLocatorProStore'
            );
            
            $this->context->smarty->assign([
                'error_message' => $this->module->l('An error occurred while loading stores. Please try again.', 'stores')
            ]);
        }
    }

    /**
     * Process AJAX requests
     */
    protected function processAjaxRequest()
    {
        $action = Tools::getValue('action');
        
        header('Content-Type: application/json');
        
        try {
            switch ($action) {
                case 'search':
                    $this->ajaxSearch();
                    break;
                    
                case 'proximity':
                    $this->ajaxProximity();
                    break;
                    
                case 'get_store':
                    $this->ajaxGetStore();
                    break;
                    
                default:
                    $this->jsonResponse(['error' => 'Invalid action'], 400);
            }
        } catch (Exception $e) {
            PrestaShopLogger::addLog(
                'StoreLocatorPro AJAX Error: ' . $e->getMessage(),
                3,
                null,
                'StoreLocatorProStore'
            );
            
            $this->jsonResponse([
                'error' => 'An error occurred processing your request'
            ], 500);
        }
    }

    /**
     * AJAX search handler
     */
    protected function ajaxSearch()
    {
        $search = Tools::getValue('search', '');
        $page = (int)Tools::getValue('page', 1);
        $filters = $this->buildFilters();
        
        if (!empty($search)) {
            $stores = StoreLocatorProStore::searchStores(
                $search, 
                $page, 
                self::ITEMS_PER_PAGE,
                $filters,
                $this->context->language->id
            );
            $total = StoreLocatorProStore::countStores(true, $search);
        } else {
            $stores = StoreLocatorProStore::getAllStores(
                true, 
                $page, 
                self::ITEMS_PER_PAGE,
                $this->context->language->id
            );
            $total = StoreLocatorProStore::countStores(true);
        }

        $this->jsonResponse([
            'success' => true,
            'stores' => $stores,
            'total' => $total,
            'page' => $page,
            'total_pages' => ceil($total / self::ITEMS_PER_PAGE)
        ]);
    }

    /**
     * AJAX proximity search handler
     */
    protected function ajaxProximity()
    {
        $lat = Tools::getValue('lat');
        $lng = Tools::getValue('lng');
        $radius = min((int)Tools::getValue('radius', 25), self::MAX_PROXIMITY_RADIUS);

        if (!$lat || !$lng) {
            $this->jsonResponse(['error' => 'Invalid coordinates'], 400);
            return;
        }

        if (!StoreLocatorProStore::validateCoordinates($lat, $lng)) {
            $this->jsonResponse(['error' => 'Invalid coordinates range'], 400);
            return;
        }

        $stores = $this->getProximityStores($lat, $lng, $radius);

        $this->jsonResponse([
            'success' => true,
            'stores' => $stores,
            'total' => count($stores),
            'radius' => $radius
        ]);
    }

    /**
     * AJAX get single store
     */
    protected function ajaxGetStore()
    {
        $id_store = (int)Tools::getValue('id_store');
        
        if (!$id_store) {
            $this->jsonResponse(['error' => 'Invalid store ID'], 400);
            return;
        }

        $store = new StoreLocatorProStore($id_store, $this->context->language->id);
        
        if (!Validate::isLoadedObject($store) || !$store->active) {
            $this->jsonResponse(['error' => 'Store not found'], 404);
            return;
        }

        $this->jsonResponse([
            'success' => true,
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'address' => $store->address,
                'city' => $store->city,
                'state' => $store->state,
                'postcode' => $store->postcode,
                'phone' => $store->phone,
                'email' => $store->email,
                'latitude' => $store->latitude,
                'longitude' => $store->longitude,
                'hours' => $store->hours,
                'description' => $store->description,
                'features' => $store->getFeatures()
            ]
        ]);
    }

    /**
     * Get stores by proximity
     */
    protected function getProximityStores($lat, $lng, $radius)
    {
        return StoreLocatorProStore::getStoresByProximity(
            $lat, 
            $lng, 
            $radius, 
            50,
            $this->context->language->id
        );
    }

    /**
     * Build filters from request
     */
    protected function buildFilters()
    {
        $filters = [];
        
        // Feature filters
        $features = Tools::getValue('features');
        if (is_array($features) && !empty($features)) {
            $filters['features'] = array_map('pSQL', $features);
        }

        return $filters;
    }

    /**
     * Send JSON response
     */
    protected function jsonResponse($data, $status = 200)
    {
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    /**
     * Breadcrumb links
     */
    public function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = [
            'title' => $this->module->l('Our Stores', 'stores'),
            'url' => $this->context->link->getModuleLink('storelocatorpro', 'stores')
        ];
        return $breadcrumb;
    }

    /**
     * Set media (CSS/JS)
     */
    public function setMedia()
    {
        parent::setMedia();
        
        // Leaflet Map Library
        $this->addCSS('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', 'all', null, false);
        $this->addJS('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', false);
        
        // Module assets
        $this->addCSS($this->module->getPathUri() . 'views/css/storelocatorpro.css');
        $this->addJS($this->module->getPathUri() . 'views/js/storelocatorpro.js');
        
        // Pass configuration to JS
        Media::addJsDef([
            'storelocatorpro' => [
                'ajax_url' => $this->context->link->getModuleLink('storelocatorpro', 'stores', ['ajax' => 1]),
                'map_zoom' => (int)Configuration::get('STORELOCATORPRO_ZOOM', 6),
                'map_center' => [
                    'lat' => (float)Configuration::get('STORELOCATORPRO_CENTER_LAT', 40.4168),
                    'lng' => (float)Configuration::get('STORELOCATORPRO_CENTER_LNG', -3.7038)
                ],
                'enable_geolocation' => (bool)Configuration::get('STORELOCATORPRO_GEOLOCATION', 1),
                'translations' => [
                    'loading' => $this->module->l('Loading...', 'stores'),
                    'error' => $this->module->l('An error occurred', 'stores'),
                    'no_geolocation' => $this->module->l('Geolocation not available', 'stores'),
                    'distance' => $this->module->l('Distance', 'stores')
                ]
            ]
        ]);
    }
}