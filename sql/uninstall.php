<?php

/**
 * Uninstallation SQL - Clean removal with transaction
 */

$sql = [];

// Eliminar todas las tablas del módulo
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_image`';
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_feature_lang`';
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_feature`';
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_store_lang`';
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_store`';

// Limpiar configuraciones
Configuration::deleteByName('STORELOCATORPRO_ZOOM');
Configuration::deleteByName('STORELOCATORPRO_CENTER_LAT');
Configuration::deleteByName('STORELOCATORPRO_CENTER_LNG');
Configuration::deleteByName('STORELOCATORPRO_GEOLOCATION');
Configuration::deleteByName('STORELOCATORPRO_DEFAULT_RADIUS');
Configuration::deleteByName('STORELOCATORPRO_GOOGLE_API_KEY');

// Limpiar caché
Cache::clean('storelocatorpro_*');

// Eliminar directorio de imágenes
$image_dir = _PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/';
if (is_dir($image_dir)) {
    $files = glob($image_dir . '*');
    foreach ($files as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

// Ejecutar con transacción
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
        'StoreLocatorPro Uninstallation Error: ' . $e->getMessage(),
        3,
        null,
        'Module',
        0,
        true
    );
    return false;
}