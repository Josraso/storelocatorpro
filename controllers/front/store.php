<?php
/**
 * Ficha de una tienda, con datos estructurados para Google.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class StoreLocatorProStoreModuleFrontController extends ModuleFrontController
{
    /** @var array tienda preparada para la plantilla */
    protected $store;

    /** @var string */
    protected $schema = '';

    public function init()
    {
        parent::init();
        // Después de init(): ahí se fija el idioma de la visita
        $this->loadStore((int) Tools::getValue('id_store'));
    }

    protected function loadStore($id_store)
    {
        $id_lang = (int) $this->context->language->id;
        $model = $id_store ? new StoreLocatorProStore($id_store, $id_lang) : null;
        if (!$model || !Validate::isLoadedObject($model) || !$model->active) {
            Tools::redirect($this->context->link->getPageLink('pagenotfound'));
            exit;
        }

        $row = array('id_store' => (int) $model->id);
        foreach (array('name', 'address', 'city', 'state', 'postcode', 'id_country', 'phone', 'email', 'latitude', 'longitude', 'features', 'schedule', 'hours', 'description') as $field) {
            $row[$field] = $model->$field;
        }
        $this->store = $this->module->presentStore($row, StoreLocatorProStore::getAvailableFeatures($id_lang));
        $this->schema = $this->buildSchema($row);
    }

    protected function buildSchema(array $row)
    {
        $iso = $row['id_country'] ? (string) Country::getIsoById((int) $row['id_country']) : '';
        $data = array(
            '@context' => 'https://schema.org',
            '@type' => 'Store',
            '@id' => $this->store['url'],
            'url' => $this->store['url'],
            'name' => $row['name'],
            'address' => array_filter(array(
                '@type' => 'PostalAddress',
                'streetAddress' => $row['address'],
                'postalCode' => $row['postcode'],
                'addressLocality' => $row['city'],
                'addressRegion' => $row['state'],
                'addressCountry' => $iso,
            )),
            'telephone' => $this->store['phone'],
            'email' => $this->store['email'],
            'image' => $this->store['image'],
            'description' => trim(strip_tags($this->store['description'])),
            'openingHoursSpecification' => StoreLocatorSchedule::toSchemaOrg($row['schedule']),
        );
        if ($this->store['located']) {
            $data['geo'] = array('@type' => 'GeoCoordinates', 'latitude' => $this->store['lat'], 'longitude' => $this->store['lng']);
        }

        return json_encode(array_filter($data), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function setMedia()
    {
        parent::setMedia();
        $this->module->registerFrontAssets($this);
        Media::addJsDef(array('slpConfig' => $this->module->getFrontConfig()));
    }

    public function initContent()
    {
        parent::initContent();
        $settings = StoreLocatorPro::getSettings();
        $marker = array_intersect_key($this->store, array_flip(array('id', 'name', 'address', 'lat', 'lng')));
        $this->context->smarty->assign(array(
            'slp_store' => $this->store,
            'slp_schema' => $this->schema,
            'slp_markers' => json_encode($this->store['located'] ? array($marker) : array(), JSON_HEX_TAG | JSON_HEX_AMP),
            'slp_color' => $settings['STORELOCATORPRO_COLOR'],
            'slp_all_url' => $this->context->link->getModuleLink('storelocatorpro', 'stores'),
        ));
        $this->setTemplate('module:storelocatorpro/views/templates/front/store.tpl');
    }

    public function getTemplateVarPage()
    {
        $page = parent::getTemplateVarPage();
        $page['meta']['title'] = $this->store['name'] . ' - ' . Configuration::get('PS_SHOP_NAME');
        $description = trim(preg_replace('/\s+/', ' ', strip_tags($this->store['description'])));
        $page['meta']['description'] = Tools::substr($description !== '' ? $description : $this->store['name'] . '. ' . $this->store['address'], 0, 160);
        $page['canonical'] = $this->store['url'];

        return $page;
    }

    public function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = array(
            'title' => $this->module->l('Our stores', 'store'),
            'url' => $this->context->link->getModuleLink('storelocatorpro', 'stores'),
        );
        $breadcrumb['links'][] = array('title' => $this->store['name'], 'url' => $this->store['url']);

        return $breadcrumb;
    }
}
