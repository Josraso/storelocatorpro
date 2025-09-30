<?php

/**
 * Installation SQL with multi-language support and better indexes
 */

$sql = [];

// Tabla principal de tiendas
$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_store` (
    `id_store` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(255) NOT NULL,
    `address` varchar(255) NOT NULL,
    `city` varchar(100) NOT NULL,
    `state` varchar(100) DEFAULT NULL,
    `postcode` varchar(20) NOT NULL,
    `phone` varchar(50) DEFAULT NULL,
    `email` varchar(100) DEFAULT NULL,
    `latitude` decimal(10,8) DEFAULT NULL,
    `longitude` decimal(11,8) DEFAULT NULL,
    `place_id` varchar(255) DEFAULT NULL,
    `features` varchar(500) DEFAULT NULL COMMENT "JSON array of features",
    `active` tinyint(1) NOT NULL DEFAULT 1,
    `date_add` datetime NOT NULL,
    `date_upd` datetime NOT NULL,
    PRIMARY KEY (`id_store`),
    KEY `active` (`active`),
    KEY `city` (`city`),
    KEY `postcode` (`postcode`),
    KEY `coordinates` (`latitude`, `longitude`),
    KEY `search_idx` (`city`, `postcode`, `name`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabla de idiomas (para hours y description)
$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_store_lang` (
    `id_store` int(11) NOT NULL,
    `id_lang` int(11) NOT NULL,
    `hours` text DEFAULT NULL,
    `description` text DEFAULT NULL,
    PRIMARY KEY (`id_store`, `id_lang`),
    KEY `id_lang` (`id_lang`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabla de características/filtros
$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_feature` (
    `id_feature` int(11) NOT NULL AUTO_INCREMENT,
    `code` varchar(50) NOT NULL,
    `icon` varchar(100) DEFAULT NULL,
    `active` tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_feature`),
    UNIQUE KEY `code` (`code`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_feature_lang` (
    `id_feature` int(11) NOT NULL,
    `id_lang` int(11) NOT NULL,
    `name` varchar(100) NOT NULL,
    PRIMARY KEY (`id_feature`, `id_lang`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabla de imágenes adicionales
$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_image` (
    `id_image` int(11) NOT NULL AUTO_INCREMENT,
    `id_store` int(11) NOT NULL,
    `position` int(11) NOT NULL DEFAULT 0,
    `cover` tinyint(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id_image`),
    KEY `id_store` (`id_store`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Insertar características por defecto
$default_features = [
    ['parking', 'shopping_basket'],
    ['wifi', 'wifi'],
    ['wheelchair', 'accessible'],
    ['delivery', 'local_shipping'],
    ['pickup', 'store'],
    ['atm', 'atm'],
    ['restroom', 'wc']
];

foreach ($default_features as $feature) {
    $sql[] = 'INSERT IGNORE INTO `' . _DB_PREFIX_ . 'storelocatorpro_feature` 
              (`code`, `icon`, `active`) 
              VALUES ("' . pSQL($feature[0]) . '", "' . pSQL($feature[1]) . '", 1);';
}

// Traducir características por defecto para idiomas instalados
$languages = Language::getLanguages(false);
$translations = [
    'parking' => ['es' => 'Parking disponible', 'en' => 'Parking available', 'fr' => 'Parking disponible'],
    'wifi' => ['es' => 'WiFi gratuito', 'en' => 'Free WiFi', 'fr' => 'WiFi gratuit'],
    'wheelchair' => ['es' => 'Acceso para sillas de ruedas', 'en' => 'Wheelchair accessible', 'fr' => 'Accessible en fauteuil roulant'],
    'delivery' => ['es' => 'Servicio a domicilio', 'en' => 'Home delivery', 'fr' => 'Livraison à domicile'],
    'pickup' => ['es' => 'Recogida en tienda', 'en' => 'Store pickup', 'fr' => 'Retrait en magasin'],
    'atm' => ['es' => 'Cajero automático', 'en' => 'ATM available', 'fr' => 'Distributeur automatique'],
    'restroom' => ['es' => 'Baños públicos', 'en' => 'Public restrooms', 'fr' => 'Toilettes publiques']
];

foreach ($languages as $lang) {
    $iso_code = $lang['iso_code'];
    foreach ($translations as $code => $trans) {
        $name = isset($trans[$iso_code]) ? $trans[$iso_code] : $trans['en'];
        $sql[] = 'INSERT IGNORE INTO `' . _DB_PREFIX_ . 'storelocatorpro_feature_lang` 
                  (`id_feature`, `id_lang`, `name`) 
                  SELECT f.id_feature, ' . (int)$lang['id_lang'] . ', "' . pSQL($name) . '"
                  FROM `' . _DB_PREFIX_ . 'storelocatorpro_feature` f 
                  WHERE f.code = "' . pSQL($code) . '";';
    }
}

// Ejecutar con transacción y rollback
$db = Db::getInstance();
$db->execute('START TRANSACTION;');

try {
    foreach ($sql as $query) {
        if (!$db->execute($query)) {
            throw new Exception('Query failed: ' . $query);
        }
    }
    $db->execute('COMMIT;');
    return true;
} catch (Exception $e) {
    $db->execute('ROLLBACK;');
    PrestaShopLogger::addLog(
        'StoreLocatorPro Installation Error: ' . $e->getMessage(),
        3,
        null,
        'Module',
        0,
        true
    );
    return false;
}