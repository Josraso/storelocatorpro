<?php
/**
 * Borra las tablas del módulo. Devuelve true o false.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

$ok = true;
foreach (array('store', 'store_lang', 'feature', 'feature_lang', 'image') as $table) {
    $ok = Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'storelocatorpro_' . $table . '`') && $ok;
}
foreach (glob(_PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/*.jpg') ?: array() as $file) {
    @unlink($file);
}

return $ok;
