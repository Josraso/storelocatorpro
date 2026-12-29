<?php
/**
 * Tienda física del localizador.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class StoreLocatorProStore extends ObjectModel
{
    public $id_store;
    public $name;
    public $address;
    public $city;
    public $state;
    public $postcode;
    public $id_country;
    public $phone;
    public $email;
    public $latitude;
    public $longitude;
    public $place_id;
    /** @var string JSON con los códigos de servicio */
    public $features;
    /** @var string JSON del horario (StoreLocatorSchedule) */
    public $schedule;
    public $active = 1;
    public $date_add;
    public $date_upd;
    /** @var string|array notas del horario, por idioma */
    public $hours;
    /** @var string|array */
    public $description;

    public static $definition = array(
        'table' => 'storelocatorpro_store',
        'primary' => 'id_store',
        'multilang' => true,
        'fields' => array(
            'name' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 255),
            'address' => array('type' => self::TYPE_STRING, 'validate' => 'isAddress', 'required' => true, 'size' => 255),
            'city' => array('type' => self::TYPE_STRING, 'validate' => 'isCityName', 'required' => true, 'size' => 100),
            'state' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 100),
            'postcode' => array('type' => self::TYPE_STRING, 'validate' => 'isPostCode', 'size' => 20),
            'id_country' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'phone' => array('type' => self::TYPE_STRING, 'validate' => 'isPhoneNumber', 'size' => 50),
            'email' => array('type' => self::TYPE_STRING, 'validate' => 'isEmail', 'size' => 100),
            'latitude' => array('type' => self::TYPE_FLOAT, 'validate' => 'isCoordinate', 'allow_null' => true),
            'longitude' => array('type' => self::TYPE_FLOAT, 'validate' => 'isCoordinate', 'allow_null' => true),
            'place_id' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 255),
            'features' => array('type' => self::TYPE_STRING, 'size' => 500),
            'schedule' => array('type' => self::TYPE_STRING, 'size' => 1000),
            'active' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'date_add' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'date_upd' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),

            'hours' => array('type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'),
            'description' => array('type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'),
        ),
    );

    /**
     * Crea las columnas que falten (el módulo se actualiza a menudo subiendo archivos).
     */
    public static function ensureSchema()
    {
        $db = Db::getInstance();
        $table = _DB_PREFIX_ . 'storelocatorpro_store';
        $columns = array();
        foreach ((array) $db->executeS('SHOW COLUMNS FROM `' . $table . '`', true, false) as $row) {
            if (isset($row['Field'])) {
                $columns[] = $row['Field'];
            }
        }
        if (!$columns) {
            return false;
        }

        $ok = true;
        if (!in_array('id_country', $columns)) {
            $ok = $db->execute('ALTER TABLE `' . $table . '` ADD `id_country` int(11) NOT NULL DEFAULT 0 AFTER `postcode`') && $ok;
            $ok = $db->execute('UPDATE `' . $table . '` SET `id_country` = ' . (int) Configuration::get('PS_COUNTRY_DEFAULT')) && $ok;
        }
        if (!in_array('schedule', $columns)) {
            $ok = $db->execute('ALTER TABLE `' . $table . '` ADD `schedule` text DEFAULT NULL AFTER `features`') && $ok;
        }

        return $ok;
    }

    /**
     * Coordenada tal como la admite el modelo, o null si no es válida.
     */
    public static function cleanCoordinate($value, $max)
    {
        $value = str_replace(',', '.', trim((string) $value));
        if ($value === '' || !is_numeric($value) || abs((float) $value) > $max) {
            return null;
        }

        return number_format((float) $value, 8, '.', '');
    }

    /** Asigna las dos coordenadas; si falta una o ambas son 0, la tienda queda sin ubicar */
    public function setCoordinates($latitude, $longitude)
    {
        $lat = self::cleanCoordinate($latitude, 90);
        $lng = self::cleanCoordinate($longitude, 180);
        $ok = $lat !== null && $lng !== null && ((float) $lat != 0 || (float) $lng != 0);
        $this->latitude = $ok ? $lat : null;
        $this->longitude = $ok ? $lng : null;

        return $ok;
    }

    public function hasCoordinates()
    {
        return $this->latitude !== null && $this->longitude !== null
            && ((float) $this->latitude != 0 || (float) $this->longitude != 0);
    }

    /** Dirección completa para el geocodificador */
    public function getFullAddress()
    {
        $country = $this->id_country
            ? (string) Country::getNameById((int) Configuration::get('PS_LANG_DEFAULT'), (int) $this->id_country)
            : '';

        return implode(', ', array_filter(array_map('trim', array(
            (string) $this->address,
            trim($this->postcode . ' ' . $this->city),
            (string) $this->state,
            $country,
        ))));
    }

    /** @return array códigos de servicio */
    public static function decodeFeatures($json)
    {
        $list = $json ? json_decode((string) $json, true) : null;

        return is_array($list) ? array_values(array_filter($list, 'is_string')) : array();
    }

    /**
     * Servicios activos: código => nombre en el idioma (o en el idioma por defecto).
     */
    public static function getAvailableFeatures($id_lang)
    {
        $rows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
            'SELECT f.`code`, COALESCE(fl.`name`, fd.`name`, f.`code`) AS `name`
            FROM `' . _DB_PREFIX_ . 'storelocatorpro_feature` f
            LEFT JOIN `' . _DB_PREFIX_ . 'storelocatorpro_feature_lang` fl
                ON fl.`id_feature` = f.`id_feature` AND fl.`id_lang` = ' . (int) $id_lang . '
            LEFT JOIN `' . _DB_PREFIX_ . 'storelocatorpro_feature_lang` fd
                ON fd.`id_feature` = f.`id_feature` AND fd.`id_lang` = ' . (int) Configuration::get('PS_LANG_DEFAULT') . '
            WHERE f.`active` = 1
            ORDER BY f.`id_feature`'
        );
        $features = array();
        foreach ($rows ?: array() as $row) {
            $features[$row['code']] = $row['name'];
        }

        return $features;
    }

    /** Servicios que tiene al menos una tienda visible (los demás no se ofrecen como filtro) */
    public static function getUsedFeatures($id_lang)
    {
        $used = array();
        $rows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
            'SELECT DISTINCT `features` FROM `' . _DB_PREFIX_ . 'storelocatorpro_store` WHERE `active` = 1 AND `features` <> \'\''
        );
        foreach ($rows ?: array() as $row) {
            foreach (self::decodeFeatures($row['features']) as $code) {
                $used[$code] = true;
            }
        }

        return array_intersect_key(self::getAvailableFeatures($id_lang), $used);
    }

    /** ¿Alguna tienda visible tiene horario por días? */
    public static function hasSchedules()
    {
        return (bool) Db::getInstance(_PS_USE_SQL_SLAVE_)->getValue(
            'SELECT `id_store` FROM `' . _DB_PREFIX_ . 'storelocatorpro_store` WHERE `active` = 1 AND `schedule` <> \'\''
        );
    }

    /** Condición SQL: todas las palabras tienen que aparecer en algún campo de la tienda */
    protected static function searchCondition($search)
    {
        $conditions = array();
        $words = preg_split('/[\s,]+/u', trim((string) $search), -1, PREG_SPLIT_NO_EMPTY);
        foreach (array_slice($words ?: array(), 0, 8) as $word) {
            $like = '\'%' . pSQL(str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $word)) . '%\'';
            $fields = array();
            foreach (array('name', 'address', 'city', 'state', 'postcode') as $field) {
                $fields[] = 's.`' . $field . '` LIKE ' . $like;
            }
            $conditions[] = '(' . implode(' OR ', $fields) . ')';
        }

        return $conditions ? implode(' AND ', $conditions) : '1';
    }

    /**
     * Búsqueda única para la página y el AJAX: texto, servicios, abiertas ahora y cercanía.
     *
     * @param array $criteria search, features, open_now, lat, lng, radius
     *
     * @return array stores (todas las que cumplen, en orden) y nearest (true si no había
     *               ninguna en el radio y se devuelven las más cercanas)
     */
    public static function find(array $criteria, $id_lang)
    {
        $rows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
            'SELECT s.*, sl.`hours`, sl.`description`
            FROM `' . _DB_PREFIX_ . 'storelocatorpro_store` s
            LEFT JOIN `' . _DB_PREFIX_ . 'storelocatorpro_store_lang` sl
                ON sl.`id_store` = s.`id_store` AND sl.`id_lang` = ' . (int) $id_lang . '
            WHERE s.`active` = 1 AND ' . self::searchCondition(isset($criteria['search']) ? $criteria['search'] : '') . '
            ORDER BY s.`city`, s.`name`, s.`id_store`'
        );

        $wanted = !empty($criteria['features']) ? (array) $criteria['features'] : array();
        $near = isset($criteria['lat'], $criteria['lng']);
        $stores = array();
        foreach ($rows ?: array() as $row) {
            if ($wanted && array_diff($wanted, self::decodeFeatures($row['features']))) {
                continue;
            }
            if (!empty($criteria['open_now'])) {
                $status = StoreLocatorSchedule::status($row['schedule']);
                if (!$status || !$status['open']) {
                    continue;
                }
            }
            if ($near) {
                if ((float) $row['latitude'] == 0 && (float) $row['longitude'] == 0) {
                    continue;
                }
                $row['distance'] = StoreLocatorHelper::calculateDistance($criteria['lat'], $criteria['lng'], (float) $row['latitude'], (float) $row['longitude']);
            }
            $stores[] = $row;
        }

        $nearest = false;
        if ($near) {
            usort($stores, array('StoreLocatorProStore', 'compareDistance'));
            $inside = array();
            foreach ($stores as $row) {
                if ($row['distance'] <= $criteria['radius']) {
                    $inside[] = $row;
                }
            }
            if (!$inside && $stores) {
                $nearest = true;
                $inside = array_slice($stores, 0, 3);
            }
            $stores = $inside;
        }

        return array('stores' => $stores, 'nearest' => $nearest);
    }

    public static function compareDistance($a, $b)
    {
        if ($a['distance'] == $b['distance']) {
            return 0;
        }

        return $a['distance'] < $b['distance'] ? -1 : 1;
    }

    /** Listado del back-office */
    public static function adminList($search, $page, $limit)
    {
        $where = self::searchCondition($search);
        $db = Db::getInstance();
        $total = (int) $db->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'storelocatorpro_store` s WHERE ' . $where);
        $pages = max(1, (int) ceil($total / $limit));
        $page = min(max(1, (int) $page), $pages);
        $rows = $db->executeS(
            'SELECT s.* FROM `' . _DB_PREFIX_ . 'storelocatorpro_store` s WHERE ' . $where . '
            ORDER BY s.`city`, s.`name`, s.`id_store`
            LIMIT ' . (($page - 1) * (int) $limit) . ', ' . (int) $limit
        );

        return array('stores' => $rows ?: array(), 'total' => $total, 'page' => $page, 'pages' => $pages);
    }

    /** Tiendas sin coordenadas: cuántas, o la siguiente a partir de un ID */
    public static function countWithoutCoordinates()
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'storelocatorpro_store` WHERE ' . self::NO_COORDINATES);
    }

    public static function nextWithoutCoordinates($after)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT `id_store` FROM `' . _DB_PREFIX_ . 'storelocatorpro_store`
            WHERE ' . self::NO_COORDINATES . ' AND `id_store` > ' . (int) $after . ' ORDER BY `id_store`'
        );
    }

    const NO_COORDINATES = '(`latitude` IS NULL OR `longitude` IS NULL OR (`latitude` = 0 AND `longitude` = 0))';

    /**
     * Revisa los datos con las reglas del modelo, con mensajes que se entienden.
     *
     * @return string motivo del error, o vacío si todo es correcto
     */
    public function findError()
    {
        $labels = array(
            'name' => 'el nombre', 'address' => 'la dirección', 'postcode' => 'el código postal', 'city' => 'la ciudad',
            'state' => 'la provincia', 'phone' => 'el teléfono', 'email' => 'el email', 'schedule' => 'el horario',
            'features' => 'la lista de servicios', 'hours' => 'el texto de notas del horario', 'description' => 'la descripción',
        );
        foreach ($labels as $field => $label) {
            $rule = self::$definition['fields'][$field];
            foreach (is_array($this->$field) ? $this->$field : array($this->$field) as $value) {
                $value = (string) $value;
                if ($value === '') {
                    if (!empty($rule['required'])) {
                        return 'Falta ' . $label . '.';
                    }
                    continue;
                }
                if (isset($rule['size']) && Tools::strlen($value) > $rule['size']) {
                    return 'Es demasiado largo ' . $label . ': como mucho ' . $rule['size'] . ' caracteres.';
                }
                if (isset($rule['validate']) && !call_user_func(array('Validate', $rule['validate']), $value)) {
                    return 'No es válido ' . $label . ': «' . Tools::substr($value, 0, 80) . '». Revisa si tiene símbolos o letras que no tocan.';
                }
            }
        }

        // Red de seguridad: lo que exija además PrestaShop (campos obligatorios añadidos, etc.)
        $error = $this->validateFields(false, true);
        if ($error === true) {
            $error = $this->validateFieldsLang(false, true);
        }

        return $error === true ? '' : strip_tags((string) $error);
    }

    public function delete()
    {
        if (!parent::delete()) {
            return false;
        }
        StoreLocatorHelper::deleteImage($this->id);

        return true;
    }
}
