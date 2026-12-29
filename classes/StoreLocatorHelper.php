<?php
/**
 * Geocodificación, distancias, imágenes y CSV del localizador.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class StoreLocatorHelper
{
    const CSV_COLUMNS = 'id_store;name;address;postcode;city;state;country;phone;email;latitude;longitude;services;schedule;schedule_notes;description;active';

    /* ------------------------------------------------------------------ */
    /* Geocodificación                                                     */
    /* ------------------------------------------------------------------ */

    /**
     * Coordenadas de una dirección: con Google si hay clave, si no con OpenStreetMap.
     *
     * @return array|string array(lat, lng) o el motivo del fallo
     */
    public static function geocodeAddress($address)
    {
        if (trim($address) === '') {
            return 'La dirección está vacía.';
        }

        $key = trim((string) Configuration::get('STORELOCATORPRO_GOOGLE_API_KEY'));
        if ($key !== '') {
            $data = self::getJson('https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query(array('address' => $address, 'key' => $key)));
            if (!is_array($data)) {
                return 'Google no responde: ' . $data;
            }
            if (isset($data['status']) && $data['status'] === 'ZERO_RESULTS') {
                return 'Google no encuentra la dirección «' . $address . '».';
            }
            if (!isset($data['results'][0]['geometry']['location']['lat'], $data['results'][0]['geometry']['location']['lng'])) {
                return 'Google ha rechazado la consulta: ' . (isset($data['status']) ? $data['status'] : 'sin estado')
                    . (!empty($data['error_message']) ? ' (' . $data['error_message'] . ')' : '') . '.';
            }

            return array(
                (float) $data['results'][0]['geometry']['location']['lat'],
                (float) $data['results'][0]['geometry']['location']['lng'],
            );
        }

        $data = self::getJson('https://nominatim.openstreetmap.org/search?' . http_build_query(array('q' => $address, 'format' => 'json', 'limit' => 1)));
        if (!is_array($data)) {
            return 'OpenStreetMap no responde: ' . $data;
        }
        if (!isset($data[0]['lat'], $data[0]['lon'])) {
            return 'OpenStreetMap no encuentra la dirección «' . $address . '».';
        }

        return array((float) $data[0]['lat'], (float) $data[0]['lon']);
    }

    /**
     * @return array|string JSON decodificado o motivo del fallo
     */
    protected static function getJson($url)
    {
        $agent = 'PrestaShop-StoreLocatorPro/2.2';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_USERAGENT => $agent,
            ));
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            if ($raw === false) {
                return $error . '.';
            }
            if ($code !== 200) {
                return 'código ' . $code . '.';
            }
        } else {
            $raw = @file_get_contents($url, false, stream_context_create(array('http' => array('header' => 'User-Agent: ' . $agent, 'timeout' => 10))));
            if ($raw === false) {
                return 'sin conexión desde el servidor.';
            }
        }
        $data = json_decode($raw, true);

        return is_array($data) ? $data : 'la respuesta no es válida.';
    }

    /** Distancia en km (Haversine) */
    public static function calculateDistance($lat1, $lng1, $lat2, $lng2)
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = pow(sin($dLat / 2), 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * pow(sin($dLng / 2), 2);

        return 12742 * asin(min(1, sqrt($a)));
    }

    public static function formatDistance($km)
    {
        return $km < 1 ? max(10, (int) round($km * 100) * 10) . ' m' : str_replace('.', ',', (string) round($km, $km < 10 ? 1 : 0)) . ' km';
    }

    /* ------------------------------------------------------------------ */
    /* Imágenes                                                            */
    /* ------------------------------------------------------------------ */

    protected static function imagePath($id_store)
    {
        return _PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/' . (int) $id_store . '.jpg';
    }

    /** URL de la imagen, o cadena vacía si la tienda no tiene */
    public static function imageUrl($id_store)
    {
        $file = self::imagePath($id_store);

        return file_exists($file)
            ? Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . 'modules/storelocatorpro/views/img/stores/' . (int) $id_store . '.jpg?' . (int) filemtime($file)
            : '';
    }

    /**
     * @return true|string true o el motivo del fallo
     */
    public static function saveImage($id_store, array $file)
    {
        if (!empty($file['error'])) {
            return in_array((int) $file['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE))
                ? 'La imagen supera el tamaño máximo que admite el servidor (' . ini_get('upload_max_filesize') . ').'
                : 'La imagen no se ha subido bien (error ' . (int) $file['error'] . ' de PHP).';
        }
        if ($error = ImageManager::validateUpload($file, 8000000)) {
            return $error;
        }
        $size = @getimagesize($file['tmp_name']);
        if (!$size || !$size[0] || !$size[1]) {
            return 'El archivo no es una imagen válida.';
        }
        $target = self::imagePath($id_store);
        if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0755, true)) {
            return 'No se puede crear la carpeta ' . dirname($target) . ' (permisos).';
        }

        // Como mucho 1200 px por lado, sin deformar ni añadir bordes
        $ratio = min(1, 1200 / max($size[0], $size[1]));
        if (!ImageManager::resize($file['tmp_name'], $target, max(1, (int) round($size[0] * $ratio)), max(1, (int) round($size[1] * $ratio)), 'jpg', true)) {
            return 'No se ha podido guardar la imagen en ' . dirname($target) . ' (permisos, o imagen demasiado grande para la memoria de PHP).';
        }

        return true;
    }

    public static function deleteImage($id_store)
    {
        $file = self::imagePath($id_store);
        foreach (array($file, str_replace('.jpg', '_thumb.jpg', $file)) as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* CSV                                                                 */
    /* ------------------------------------------------------------------ */

    /** Todas las tiendas en CSV (UTF-8 con BOM y punto y coma: Excel lo abre bien) */
    public static function exportCsv($id_lang)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT s.*, sl.`hours`, sl.`description`, c.`iso_code`
            FROM `' . _DB_PREFIX_ . 'storelocatorpro_store` s
            LEFT JOIN `' . _DB_PREFIX_ . 'storelocatorpro_store_lang` sl ON sl.`id_store` = s.`id_store` AND sl.`id_lang` = ' . (int) $id_lang . '
            LEFT JOIN `' . _DB_PREFIX_ . 'country` c ON c.`id_country` = s.`id_country`
            ORDER BY s.`id_store`'
        );
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, explode(';', self::CSV_COLUMNS), ';', '"', '\\');
        foreach ($rows ?: array() as $row) {
            fputcsv($handle, array(
                $row['id_store'], $row['name'], $row['address'], $row['postcode'], $row['city'], $row['state'], $row['iso_code'],
                $row['phone'], $row['email'], $row['latitude'], $row['longitude'],
                implode(',', StoreLocatorProStore::decodeFeatures($row['features'])),
                StoreLocatorSchedule::toText($row['schedule']),
                $row['hours'], $row['description'], (int) $row['active'],
            ), ';', '"', '\\');
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF" . $csv;
    }

    /**
     * Importa el CSV. Actualiza la tienda si coincide el id_store (o nombre, dirección y ciudad)
     * y si no, la crea. Solo toca las columnas que trae el archivo.
     *
     * @return array created, updated, errors (textos con la línea y el motivo)
     */
    public static function importCsv($file, $id_lang)
    {
        $result = array('created' => 0, 'updated' => 0, 'errors' => array());
        $content = (string) Tools::file_get_contents($file);
        if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
            $content = substr($content, 3);
        }
        // Excel en español guarda en Windows-1252
        if (!preg_match('//u', $content)) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $first = strtok($content, "\r\n");
        if ($first === false) {
            $result['errors'][] = 'El archivo está vacío.';

            return $result;
        }
        $separator = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'w+');
        fwrite($handle, str_replace("\r", "\n", str_replace("\r\n", "\n", $content)));
        rewind($handle);
        $header = array_map('trim', array_map('strtolower', (array) fgetcsv($handle, 0, $separator, '"', '\\')));
        foreach (array('name', 'address', 'city') as $required) {
            if (!in_array($required, $header)) {
                $result['errors'][] = 'Falta la columna «' . $required . '» en la primera línea del archivo.';
            }
        }
        if ($result['errors']) {
            return $result;
        }

        $known = array_keys(StoreLocatorProStore::getAvailableFeatures($id_lang));
        $line = 1;
        while (($data = fgetcsv($handle, 0, $separator, '"', '\\')) !== false) {
            ++$line;
            if ($data === array(null) || trim(implode('', $data)) === '') {
                continue;
            }
            $row = array();
            foreach ($header as $i => $column) {
                $row[$column] = isset($data[$i]) ? trim($data[$i]) : '';
            }
            $outcome = self::importRow($row, $id_lang, $known);
            if ($outcome === 'created' || $outcome === 'updated') {
                ++$result[$outcome];
            } else {
                $result['errors'][] = 'Fila ' . $line . ' (' . ($row['name'] !== '' ? $row['name'] : 'sin nombre') . '): ' . $outcome;
            }
        }
        fclose($handle);

        return $result;
    }

    protected static function importRow(array $row, $id_lang, array $known)
    {
        $id = !empty($row['id_store']) ? (int) $row['id_store'] : 0;
        if (!$id) {
            $id = (int) Db::getInstance()->getValue(
                'SELECT `id_store` FROM `' . _DB_PREFIX_ . 'storelocatorpro_store`
                WHERE `name` = \'' . pSQL($row['name']) . '\' AND `address` = \'' . pSQL($row['address']) . '\' AND `city` = \'' . pSQL($row['city']) . '\''
            );
        }
        $store = $id ? new StoreLocatorProStore($id) : null;
        $exists = $store && Validate::isLoadedObject($store);
        if (!$exists) {
            $store = new StoreLocatorProStore();
            $store->id_country = (int) Configuration::get('PS_COUNTRY_DEFAULT');
        }

        foreach (array('name', 'address', 'postcode', 'city', 'state', 'phone', 'email') as $field) {
            if (isset($row[$field])) {
                $store->$field = $row[$field];
            }
        }
        if (!empty($row['country'])) {
            $country = strlen($row['country']) === 2
                ? (int) Country::getByIso(strtoupper($row['country']))
                : (int) Country::getIdByName($id_lang, $row['country']);
            if (!$country) {
                return 'no existe el país «' . $row['country'] . '» en la tienda.';
            }
            $store->id_country = $country;
        }
        if (isset($row['latitude'], $row['longitude'])) {
            if (!$store->setCoordinates($row['latitude'], $row['longitude']) && ($row['latitude'] !== '' || $row['longitude'] !== '')) {
                return 'las coordenadas «' . $row['latitude'] . ' / ' . $row['longitude'] . '» no son válidas.';
            }
        }
        if (isset($row['services'])) {
            $codes = array_values(array_unique(array_filter(array_map('trim', explode(',', strtolower($row['services']))), 'strlen')));
            if ($unknown = array_diff($codes, $known)) {
                return 'servicio desconocido: ' . implode(', ', $unknown) . '. Valen: ' . implode(', ', $known) . '.';
            }
            $store->features = $codes ? json_encode($codes) : '';
        }
        if (isset($row['schedule'])) {
            $schedule = StoreLocatorSchedule::fromText($row['schedule']);
            if ($schedule === false) {
                return 'el horario «' . $row['schedule'] . '» no es válido. Ejemplo: 1=09:00-14:00,17:00-20:30|6=10:00-14:00 (1 es lunes y 7 domingo).';
            }
            $store->schedule = $schedule;
        }
        foreach (array('schedule_notes' => 'hours', 'description' => 'description') as $column => $field) {
            if (isset($row[$column])) {
                $values = is_array($store->$field) ? $store->$field : array();
                if ($exists) {
                    $values[(int) $id_lang] = $row[$column];
                } else {
                    foreach (Language::getLanguages(false) as $lang) {
                        $values[(int) $lang['id_lang']] = $row[$column];
                    }
                }
                $store->$field = $values;
            }
        }
        if (isset($row['active']) && $row['active'] !== '') {
            $store->active = in_array(strtolower($row['active']), array('0', 'no', 'false')) ? 0 : 1;
        }

        $error = $store->findError();
        if ($error !== '') {
            return $error;
        }

        try {
            if (!$store->save()) {
                return 'la base de datos no la ha guardado: ' . Db::getInstance()->getMsgError();
            }
        } catch (Exception $e) {
            return $e->getMessage();
        }

        return $exists ? 'updated' : 'created';
    }
}
