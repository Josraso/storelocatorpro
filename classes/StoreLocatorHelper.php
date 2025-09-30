<?php

/**
 * Store Locator Pro - Helper Class
 * Utilities for geocoding, image processing, and data validation
 */
class StoreLocatorHelper
{
    /**
     * Geocode an address using Google Maps API or OpenStreetMap
     * 
     * @param string $address Full address
     * @return array|false ['lat' => float, 'lng' => float, 'place_id' => string] or false
     */
    public static function geocodeAddress($address)
    {
        $api_key = Configuration::get('STORELOCATORPRO_GOOGLE_API_KEY');
        
        if ($api_key) {
            return self::geocodeWithGoogle($address, $api_key);
        } else {
            return self::geocodeWithOSM($address);
        }
    }

    /**
     * Geocode using Google Maps API
     */
    protected static function geocodeWithGoogle($address, $api_key)
    {
        $url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query([
            'address' => $address,
            'key' => $api_key
        ]);

        $response = Tools::file_get_contents($url);
        $data = json_decode($response, true);

        if ($data['status'] === 'OK' && !empty($data['results'][0])) {
            $result = $data['results'][0];
            return [
                'lat' => $result['geometry']['location']['lat'],
                'lng' => $result['geometry']['location']['lng'],
                'place_id' => $result['place_id']
            ];
        }

        return false;
    }

    /**
     * Geocode using OpenStreetMap Nominatim (free, no API key)
     */
    protected static function geocodeWithOSM($address)
    {
        $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
            'q' => $address,
            'format' => 'json',
            'limit' => 1
        ]);

        $context = stream_context_create([
            'http' => [
                'header' => 'User-Agent: PrestaShop-StoreLocatorPro/2.0'
            ]
        ]);

        $response = @file_get_contents($url, false, $context);
        if (!$response) {
            return false;
        }

        $data = json_decode($response, true);

        if (!empty($data[0])) {
            return [
                'lat' => (float)$data[0]['lat'],
                'lng' => (float)$data[0]['lon'],
                'place_id' => $data[0]['osm_id']
            ];
        }

        return false;
    }

    /**
     * Process and save store image
     * 
     * @param int $id_store Store ID
     * @param array $file Uploaded file array from $_FILES
     * @return bool Success
     */
    public static function saveStoreImage($id_store, $file)
    {
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            return false;
        }

        $upload_dir = _PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/';
        
        // Create directory if not exists
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Validate image
        if (!ImageManager::isRealImage($file['tmp_name'], $file['type'])) {
            return false;
        }

        // Save original
        $destination = $upload_dir . $id_store . '.jpg';
        if (!ImageManager::resize($file['tmp_name'], $destination, 800, 600)) {
            return false;
        }

        // Create thumbnail
        $thumb_destination = $upload_dir . $id_store . '_thumb.jpg';
        ImageManager::resize($file['tmp_name'], $thumb_destination, 400, 300);

        return true;
    }

    /**
     * Calculate distance between two coordinates (Haversine formula)
     * 
     * @param float $lat1 Latitude 1
     * @param float $lng1 Longitude 1
     * @param float $lat2 Latitude 2
     * @param float $lng2 Longitude 2
     * @return float Distance in kilometers
     */
    public static function calculateDistance($lat1, $lng1, $lat2, $lng2)
    {
        $earth_radius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earth_radius * $c;
    }

    /**
     * Format distance for display
     * 
     * @param float $km Distance in kilometers
     * @return string Formatted distance
     */
    public static function formatDistance($km)
    {
        if ($km < 1) {
            return round($km * 1000) . ' m';
        }
        return round($km, 1) . ' km';
    }

    /**
     * Validate and sanitize phone number
     * 
     * @param string $phone Phone number
     * @return string|false Sanitized phone or false
     */
    public static function sanitizePhone($phone)
    {
        $phone = preg_replace('/[^0-9+\-\(\)\s]/', '', $phone);
        return !empty($phone) ? $phone : false;
    }

    /**
     * Parse hours string to structured format
     * 
     * @param string $hours Raw hours text
     * @return array Structured hours
     */
    public static function parseHours($hours)
    {
        $days = [
            'monday' => 'Lunes',
            'tuesday' => 'Martes',
            'wednesday' => 'Miércoles',
            'thursday' => 'Jueves',
            'friday' => 'Viernes',
            'saturday' => 'Sábado',
            'sunday' => 'Domingo'
        ];

        $structured = [];
        $lines = explode("\n", $hours);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            foreach ($days as $key => $name) {
                if (stripos($line, $name) !== false) {
                    $structured[$key] = $line;
                    break;
                }
            }
        }

        return $structured;
    }

    /**
     * Export stores to CSV
     * 
     * @param array $stores Array of stores
     * @return string CSV content
     */
    public static function exportToCSV($stores)
    {
        $csv = "ID,Name,Address,City,State,Postcode,Phone,Email,Latitude,Longitude\n";

        foreach ($stores as $store) {
            $csv .= sprintf(
                '"%s","%s","%s","%s","%s","%s","%s","%s","%s","%s"' . "\n",
                $store['id_store'],
                $store['name'],
                $store['address'],
                $store['city'],
                $store['state'],
                $store['postcode'],
                $store['phone'],
                $store['email'],
                $store['latitude'],
                $store['longitude']
            );
        }

        return $csv;
    }

    /**
     * Import stores from CSV
     * 
     * @param string $csv_file Path to CSV file
     * @return array ['success' => int, 'errors' => array]
     */
    public static function importFromCSV($csv_file)
    {
        $success = 0;
        $errors = [];

        if (!file_exists($csv_file)) {
            return ['success' => 0, 'errors' => ['File not found']];
        }

        $handle = fopen($csv_file, 'r');
        $header = fgetcsv($handle);

        while (($data = fgetcsv($handle)) !== false) {
            try {
                $store = new StoreLocatorProStore();
                $store->name = $data[1];
                $store->address = $data[2];
                $store->city = $data[3];
                $store->state = $data[4];
                $store->postcode = $data[5];
                $store->phone = $data[6];
                $store->email = $data[7];
                $store->latitude = $data[8];
                $store->longitude = $data[9];
                $store->active = 1;

                if ($store->add()) {
                    $success++;
                } else {
                    $errors[] = "Failed to import: " . $data[1];
                }
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }
        }

        fclose($handle);

        return ['success' => $success, 'errors' => $errors];
    }

    /**
     * Generate sitemap for stores
     * 
     * @param array $stores Array of stores
     * @param Context $context
     * @return string XML sitemap
     */
    public static function generateSitemap($stores, $context)
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($stores as $store) {
            $url = $context->link->getModuleLink(
                'storelocatorpro',
                'stores',
                ['id_store' => $store['id_store']]
            );

            $xml .= '<url>' . "\n";
            $xml .= '  <loc>' . htmlspecialchars($url) . '</loc>' . "\n";
            $xml .= '  <lastmod>' . date('Y-m-d', strtotime($store['date_upd'])) . '</lastmod>' . "\n";
            $xml .= '  <changefreq>weekly</changefreq>' . "\n";
            $xml .= '  <priority>0.8</priority>' . "\n";
            $xml .= '</url>' . "\n";
        }

        $xml .= '</urlset>';

        return $xml;
    }

    /**
     * Log activity
     * 
     * @param string $message Log message
     * @param int $severity 1=info, 2=warning, 3=error, 4=critical
     */
    public static function log($message, $severity = 1)
    {
        PrestaShopLogger::addLog(
            'StoreLocatorPro: ' . $message,
            $severity,
            null,
            'StoreLocatorProStore'
        );
    }
}