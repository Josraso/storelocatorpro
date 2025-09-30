<?php

/**
 * Store Locator Pro - Store Model
 * Enhanced with caching, pagination, security, and proximity search
 */
class StoreLocatorProStore extends ObjectModel
{
    public $id_store;
    public $name;
    public $address;
    public $city;
    public $state;
    public $postcode;
    public $phone;
    public $email;
    public $latitude;
    public $longitude;
    public $place_id;
    public $hours;
    public $description;
    public $features; // Nuevo: características de la tienda
    public $active;
    public $date_add;
    public $date_upd;

    public static $definition = [
        'table' => 'storelocatorpro_store',
        'primary' => 'id_store',
        'multilang' => true, // Soporte multi-idioma
        'fields' => [
            'name' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 255],
            'address' => ['type' => self::TYPE_STRING, 'validate' => 'isAddress', 'required' => true, 'size' => 255],
            'city' => ['type' => self::TYPE_STRING, 'validate' => 'isCityName', 'required' => true, 'size' => 100],
            'state' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 100],
            'postcode' => ['type' => self::TYPE_STRING, 'validate' => 'isPostCode', 'required' => true, 'size' => 20],
            'phone' => ['type' => self::TYPE_STRING, 'validate' => 'isPhoneNumber', 'size' => 50],
            'email' => ['type' => self::TYPE_STRING, 'validate' => 'isEmail', 'size' => 100],
            'latitude' => ['type' => self::TYPE_FLOAT, 'validate' => 'isCoordinate'],
            'longitude' => ['type' => self::TYPE_FLOAT, 'validate' => 'isCoordinate'],
            'place_id' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 255],
            'features' => ['type' => self::TYPE_STRING, 'size' => 500], // JSON de características
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            
            // Campos multi-idioma
            'hours' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
            'description' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml']
        ]
    ];

    const CACHE_KEY_PREFIX = 'storelocatorpro_';
    const CACHE_TTL = 3600; // 1 hora

    /**
     * Get all stores with pagination and caching
     * 
     * @param bool $active Filter by active status
     * @param int $page Page number (starts at 1)
     * @param int $limit Items per page
     * @param int $id_lang Language ID
     * @return array
     */
    public static function getAllStores($active = true, $page = 1, $limit = 50, $id_lang = null)
    {
        if (!$id_lang) {
            $id_lang = (int)Context::getContext()->language->id;
        }

        $cache_key = self::CACHE_KEY_PREFIX . "all_{$active}_{$page}_{$limit}_{$id_lang}";
        
        // Intentar obtener desde caché
        if (Cache::isStored($cache_key)) {
            return Cache::retrieve($cache_key);
        }

        $offset = ($page - 1) * $limit;
        
        $sql = new DbQuery();
        $sql->select('s.*, sl.hours, sl.description');
        $sql->from('storelocatorpro_store', 's');
        $sql->leftJoin('storelocatorpro_store_lang', 'sl', 
            's.id_store = sl.id_store AND sl.id_lang = ' . (int)$id_lang);
        
        if ($active) {
            $sql->where('s.active = 1');
        }
        
        $sql->orderBy('s.city ASC, s.name ASC');
        $sql->limit($limit, $offset);

        $result = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
        
        // Guardar en caché
        Cache::store($cache_key, $result);
        
        return $result;
    }

    /**
     * Search stores with prepared statements for security
     * 
     * @param string $search Search term
     * @param int $page Page number
     * @param int $limit Items per page
     * @param array $filters Additional filters
     * @param int $id_lang Language ID
     * @return array
     */
    public static function searchStores($search, $page = 1, $limit = 50, $filters = [], $id_lang = null)
    {
        if (!$id_lang) {
            $id_lang = (int)Context::getContext()->language->id;
        }

        $offset = ($page - 1) * $limit;
        $search = trim($search);
        
        $sql = new DbQuery();
        $sql->select('s.*, sl.hours, sl.description');
        $sql->from('storelocatorpro_store', 's');
        $sql->leftJoin('storelocatorpro_store_lang', 'sl', 
            's.id_store = sl.id_store AND sl.id_lang = ' . (int)$id_lang);
        $sql->where('s.active = 1');
        
        if (!empty($search)) {
            $search_safe = pSQL($search);
            $sql->where('(
                s.city LIKE "%' . $search_safe . '%" OR 
                s.postcode LIKE "%' . $search_safe . '%" OR 
                s.name LIKE "%' . $search_safe . '%" OR 
                s.state LIKE "%' . $search_safe . '%"
            )');
        }

        // Filtros adicionales (por características)
        if (!empty($filters['features'])) {
            foreach ($filters['features'] as $feature) {
                $feature_safe = pSQL($feature);
                $sql->where('s.features LIKE "%' . $feature_safe . '%"');
            }
        }
        
        $sql->orderBy('s.city ASC, s.name ASC');
        $sql->limit($limit, $offset);

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
    }

    /**
     * Get stores by proximity using Haversine formula
     * 
     * @param float $latitude User latitude
     * @param float $longitude User longitude
     * @param int $radius Radius in kilometers
     * @param int $limit Maximum results
     * @param int $id_lang Language ID
     * @return array Stores with distance
     */
    public static function getStoresByProximity($latitude, $longitude, $radius = 50, $limit = 20, $id_lang = null)
    {
        if (!$id_lang) {
            $id_lang = (int)Context::getContext()->language->id;
        }

        if (!Validate::isCoordinate($latitude) || !Validate::isCoordinate($longitude)) {
            return [];
        }

        $lat = (float)$latitude;
        $lng = (float)$longitude;
        $radius = (int)$radius;

        // Fórmula de Haversine para calcular distancia
        $sql = 'SELECT s.*, sl.hours, sl.description,
                (6371 * acos(
                    cos(radians(' . $lat . ')) * 
                    cos(radians(s.latitude)) * 
                    cos(radians(s.longitude) - radians(' . $lng . ')) + 
                    sin(radians(' . $lat . ')) * 
                    sin(radians(s.latitude))
                )) AS distance
                FROM `' . _DB_PREFIX_ . 'storelocatorpro_store` s
                LEFT JOIN `' . _DB_PREFIX_ . 'storelocatorpro_store_lang` sl 
                    ON s.id_store = sl.id_store AND sl.id_lang = ' . (int)$id_lang . '
                WHERE s.active = 1
                AND s.latitude IS NOT NULL 
                AND s.longitude IS NOT NULL
                HAVING distance < ' . $radius . '
                ORDER BY distance ASC
                LIMIT ' . (int)$limit;

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
    }

    /**
     * Count total stores
     * 
     * @param bool $active Filter by active status
     * @param string $search Search term
     * @return int
     */
    public static function countStores($active = true, $search = '')
    {
        $sql = new DbQuery();
        $sql->select('COUNT(*)');
        $sql->from('storelocatorpro_store', 's');
        
        if ($active) {
            $sql->where('s.active = 1');
        }

        if (!empty($search)) {
            $search_safe = pSQL(trim($search));
            $sql->where('(
                s.city LIKE "%' . $search_safe . '%" OR 
                s.postcode LIKE "%' . $search_safe . '%" OR 
                s.name LIKE "%' . $search_safe . '%" OR 
                s.state LIKE "%' . $search_safe . '%"
            )');
        }

        return (int)Db::getInstance(_PS_USE_SQL_SLAVE_)->getValue($sql);
    }

    /**
     * Get store features
     * 
     * @return array
     */
    public function getFeatures()
    {
        if (empty($this->features)) {
            return [];
        }
        return json_decode($this->features, true) ?: [];
    }

    /**
     * Set store features
     * 
     * @param array $features
     */
    public function setFeatures($features)
    {
        $this->features = json_encode($features);
    }

    /**
     * Clear cache when store is updated
     */
    public function update($null_values = false)
    {
        $result = parent::update($null_values);
        if ($result) {
            self::clearModuleCache();
        }
        return $result;
    }

    /**
     * Clear cache when store is added
     */
    public function add($auto_date = true, $null_values = false)
    {
        $result = parent::add($auto_date, $null_values);
        if ($result) {
            self::clearModuleCache();
        }
        return $result;
    }

    /**
     * Delete store and its images
     */
    public function delete()
    {
        // Eliminar imagen principal
        $image = _PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/' . $this->id . '.jpg';
        if (file_exists($image)) {
            @unlink($image);
        }

        // Eliminar miniaturas si existen
        $thumb = _PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/' . $this->id . '_thumb.jpg';
        if (file_exists($thumb)) {
            @unlink($thumb);
        }

        // Limpiar caché
        self::clearModuleCache();

        return parent::delete();
    }

    /**
     * Clear all module cache
     */
    public static function clearModuleCache()
    {
        Cache::clean(self::CACHE_KEY_PREFIX . '*');
    }

    /**
     * Validate coordinates
     * 
     * @param float $latitude
     * @param float $longitude
     * @return bool
     */
    public static function validateCoordinates($latitude, $longitude)
    {
        return Validate::isCoordinate($latitude) && 
               Validate::isCoordinate($longitude) &&
               $latitude >= -90 && $latitude <= 90 &&
               $longitude >= -180 && $longitude <= 180;
    }

    /**
     * Get available features list
     * 
     * @return array
     */
    public static function getAvailableFeatures()
    {
        return [
            'parking' => 'Parking disponible',
            'wifi' => 'WiFi gratuito',
            'wheelchair' => 'Acceso para sillas de ruedas',
            'delivery' => 'Servicio a domicilio',
            'pickup' => 'Recogida en tienda',
            'atm' => 'Cajero automático',
            'restroom' => 'Baños públicos'
        ];
    }
}