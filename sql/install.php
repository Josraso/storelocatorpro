<?php
/**
 * Tablas y servicios por defecto. Devuelve true o false (el motivo queda en el registro).
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

$engine = ' ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4';
$sql = array();

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_store` (
    `id_store` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(255) NOT NULL,
    `address` varchar(255) NOT NULL,
    `city` varchar(100) NOT NULL,
    `state` varchar(100) DEFAULT NULL,
    `postcode` varchar(20) NOT NULL DEFAULT \'\',
    `id_country` int(11) NOT NULL DEFAULT 0,
    `phone` varchar(50) DEFAULT NULL,
    `email` varchar(100) DEFAULT NULL,
    `latitude` decimal(10,8) DEFAULT NULL,
    `longitude` decimal(11,8) DEFAULT NULL,
    `place_id` varchar(255) DEFAULT NULL,
    `features` varchar(500) DEFAULT NULL,
    `schedule` text DEFAULT NULL,
    `active` tinyint(1) NOT NULL DEFAULT 1,
    `date_add` datetime NOT NULL,
    `date_upd` datetime NOT NULL,
    PRIMARY KEY (`id_store`),
    KEY `active` (`active`),
    KEY `city` (`city`)
)' . $engine;

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_store_lang` (
    `id_store` int(11) NOT NULL,
    `id_lang` int(11) NOT NULL,
    `hours` text DEFAULT NULL,
    `description` text DEFAULT NULL,
    PRIMARY KEY (`id_store`, `id_lang`)
)' . $engine;

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_feature` (
    `id_feature` int(11) NOT NULL AUTO_INCREMENT,
    `code` varchar(50) NOT NULL,
    `icon` varchar(100) DEFAULT NULL,
    `active` tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_feature`),
    UNIQUE KEY `code` (`code`)
)' . $engine;

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_feature_lang` (
    `id_feature` int(11) NOT NULL,
    `id_lang` int(11) NOT NULL,
    `name` varchar(100) NOT NULL,
    PRIMARY KEY (`id_feature`, `id_lang`)
)' . $engine;

$features = array(
    'parking' => array('es' => 'Parking', 'en' => 'Parking', 'fr' => 'Parking', 'pt' => 'Estacionamento'),
    'wifi' => array('es' => 'WiFi gratuito', 'en' => 'Free WiFi', 'fr' => 'WiFi gratuit', 'pt' => 'WiFi gratuito'),
    'wheelchair' => array('es' => 'Accesible en silla de ruedas', 'en' => 'Wheelchair accessible', 'fr' => 'Accessible en fauteuil roulant', 'pt' => 'Acessível a cadeira de rodas'),
    'delivery' => array('es' => 'Servicio a domicilio', 'en' => 'Home delivery', 'fr' => 'Livraison à domicile', 'pt' => 'Entrega ao domicílio'),
    'pickup' => array('es' => 'Recogida en tienda', 'en' => 'Store pickup', 'fr' => 'Retrait en magasin', 'pt' => 'Recolha na loja'),
    'atm' => array('es' => 'Cajero automático', 'en' => 'ATM', 'fr' => 'Distributeur automatique', 'pt' => 'Multibanco'),
    'restroom' => array('es' => 'Baños públicos', 'en' => 'Public restrooms', 'fr' => 'Toilettes publiques', 'pt' => 'Casas de banho'),
);
foreach ($features as $code => $names) {
    $sql[] = 'INSERT IGNORE INTO `' . _DB_PREFIX_ . 'storelocatorpro_feature` (`code`, `active`) VALUES (\'' . pSQL($code) . '\', 1)';
    foreach (Language::getLanguages(false) as $lang) {
        $name = isset($names[$lang['iso_code']]) ? $names[$lang['iso_code']] : $names['en'];
        $sql[] = 'INSERT IGNORE INTO `' . _DB_PREFIX_ . 'storelocatorpro_feature_lang` (`id_feature`, `id_lang`, `name`)
            SELECT `id_feature`, ' . (int) $lang['id_lang'] . ', \'' . pSQL($name) . '\'
            FROM `' . _DB_PREFIX_ . 'storelocatorpro_feature` WHERE `code` = \'' . pSQL($code) . '\'';
    }
}

foreach ($sql as $query) {
    if (!Db::getInstance()->execute($query)) {
        PrestaShopLogger::addLog('storelocatorpro: no se pudo instalar. ' . Db::getInstance()->getMsgError() . ' en: ' . $query, 3);

        return false;
    }
}

return true;
