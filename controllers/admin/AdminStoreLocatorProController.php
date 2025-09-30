<?php

require_once _PS_MODULE_DIR_ . 'storelocatorpro/classes/StoreLocatorProStore.php';

class AdminStoreLocatorProController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'storelocatorpro_store';
        $this->className = 'StoreLocatorProStore';
        $this->identifier = 'id_store';
        $this->lang = false;

        parent::__construct();

        $this->fields_list = [
            'id_store' => [
                'title' => $this->l('ID'),
                'align' => 'center',
                'class' => 'fixed-width-xs'
            ],
            'name' => [
                'title' => $this->l('Nombre'),
                'filter_key' => 'a!name'
            ],
            'city' => [
                'title' => $this->l('Ciudad')
            ],
            'postcode' => [
                'title' => $this->l('CP')
            ],
            'phone' => [
                'title' => $this->l('Teléfono')
            ],
            'active' => [
                'title' => $this->l('Activa'),
                'active' => 'status',
                'type' => 'bool',
                'class' => 'fixed-width-sm',
                'align' => 'center',
                'ajax' => true
            ]
        ];

        $this->bulk_actions = [
            'delete' => [
                'text' => $this->l('Eliminar seleccionadas'),
                'icon' => 'icon-trash',
                'confirm' => $this->l('¿Eliminar las tiendas seleccionadas?')
            ]
        ];
    }

    public function setMedia($isNewTheme = false)
    {
        parent::setMedia($isNewTheme);
        
        $this->addCSS('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
        $this->addJS('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js');
        $this->addCSS(_MODULE_DIR_ . 'storelocatorpro/views/css/admin.css');
        $this->addJS(_MODULE_DIR_ . 'storelocatorpro/views/js/admin.js');
    }

    public function renderForm()
    {
        $this->fields_form = [
            'legend' => [
                'title' => $this->l('Datos de la Tienda'),
                'icon' => 'icon-building'
            ],
            'input' => [
                [
                    'type' => 'text',
                    'label' => $this->l('Nombre de la tienda'),
                    'name' => 'name',
                    'required' => true,
                    'col' => 6,
                    'desc' => $this->l('Nombre comercial')
                ],
                [
                    'type' => 'file',
                    'label' => $this->l('Logo/Imagen'),
                    'name' => 'image',
                    'display_image' => true,
                    'col' => 6,
                    'desc' => $this->l('Imagen para la ficha (JPG, PNG)')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Dirección'),
                    'name' => 'address',
                    'required' => true,
                    'col' => 8,
                    'desc' => $this->l('Calle, número. Ej: Calle Mayor, 15')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Código Postal'),
                    'name' => 'postcode',
                    'required' => true,
                    'col' => 2,
                    'desc' => $this->l('CP')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Ciudad'),
                    'name' => 'city',
                    'required' => true,
                    'col' => 5,
                    'desc' => $this->l('Ciudad o localidad')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Provincia'),
                    'name' => 'state',
                    'col' => 5,
                    'desc' => $this->l('Provincia o estado (opcional)')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Teléfono'),
                    'name' => 'phone',
                    'col' => 4,
                    'desc' => $this->l('Teléfono de contacto')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Email'),
                    'name' => 'email',
                    'col' => 4,
                    'desc' => $this->l('Email de la tienda')
                ],
                [
                    'type' => 'html',
                    'label' => $this->l('Buscar ubicación'),
                    'name' => 'map_search',
                    'html_content' => $this->renderMapSearch(),
                    'col' => 12
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Latitud'),
                    'name' => 'latitude',
                    'col' => 4,
                    'desc' => $this->l('Se autocompleta')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Longitud'),
                    'name' => 'longitude',
                    'col' => 4,
                    'desc' => $this->l('Se autocompleta')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Place ID'),
                    'name' => 'place_id',
                    'col' => 4,
                    'desc' => $this->l('Para Google Maps (opcional)')
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->l('Horario'),
                    'name' => 'hours',
                    'rows' => 5,
                    'cols' => 50,
                    'desc' => $this->l('Horario de apertura. Ej: Lunes a Viernes: 9:00-20:00')
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->l('Descripción'),
                    'name' => 'description',
                    'rows' => 4,
                    'cols' => 50,
                    'desc' => $this->l('Info extra: servicios, parking, etc.')
                ],
                [
                    'type' => 'switch',
                    'label' => $this->l('Visible'),
                    'name' => 'active',
                    'is_bool' => true,
                    'desc' => $this->l('Mostrar/ocultar en el localizador'),
                    'values' => [
                        [
                            'id' => 'active_on',
                            'value' => 1,
                            'label' => $this->l('Sí')
                        ],
                        [
                            'id' => 'active_off',
                            'value' => 0,
                            'label' => $this->l('No')
                        ]
                    ]
                ]
            ],
            'submit' => [
                'title' => $this->l('Guardar')
            ]
        ];

        if (!($obj = $this->loadObject(true))) {
            return;
        }

        if (isset($obj->id) && $obj->id) {
            $image = _PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/' . $obj->id . '.jpg';
            if (file_exists($image)) {
                $this->fields_value['image'] = ImageManager::thumbnail($image, $this->table.'_'.(int)$obj->id.'.'.$this->imageType, 350, $this->imageType, true, true);
            }
        }

        return parent::renderForm();
    }

    protected function renderMapSearch()
    {
        $lat = $this->object->latitude ? $this->object->latitude : 40.4168;
        $lng = $this->object->longitude ? $this->object->longitude : -3.7038;
        
        return '
        <div class="map-search-wrap">
            <div class="search-bar">
                <input type="text" id="mapSearchInput" class="form-control" placeholder="'.$this->l('Escribe: Calle, Número, Ciudad, País').'">
                <button type="button" id="mapSearchBtn" class="btn btn-primary">
                    <i class="icon-search"></i> '.$this->l('Buscar').'
                </button>
            </div>
            
            <div class="map-toggle-wrap">
                <button type="button" class="map-toggle" id="mapToggleBtn">
                    <i class="icon-map-marker"></i> '.$this->l('Ver Mapa').'
                    <i class="icon-chevron-down"></i>
                </button>
                <div class="map-content" id="mapContent" style="display:none;">
                    <div id="leafletMap"></div>
                    <p class="map-note"><i class="icon-info"></i> '.$this->l('Haz clic en el mapa para ajustar').'</p>
                </div>
            </div>
        </div>
        <script>
        var adminMapConfig = {
            lat: '.$lat.',
            lng: '.$lng.'
        };
        </script>';
    }

    public function postProcess()
    {
        if (Tools::isSubmit('submitAddstorelocatorpro_store')) {
            $id_store = (int)Tools::getValue('id_store');
            
            if (isset($_FILES['image']) && isset($_FILES['image']['tmp_name']) && !empty($_FILES['image']['tmp_name'])) {
                if ($error = ImageManager::validateUpload($_FILES['image'], 4000000)) {
                    $this->errors[] = $error;
                } else {
                    $file_name = $id_store ? $id_store : (Db::getInstance()->getValue('SELECT MAX(id_store) FROM '._DB_PREFIX_.'storelocatorpro_store') + 1);
                    
                    $target_dir = _PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/';
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0755, true);
                    }
                    
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_dir.$file_name.'.jpg')) {
                        $this->errors[] = $this->l('Error al subir imagen');
                    }
                }
            }
        }
        
        return parent::postProcess();
    }

    public function processDelete()
    {
        $object = $this->loadObject();
        if (Validate::isLoadedObject($object)) {
            $image = _PS_MODULE_DIR_ . 'storelocatorpro/views/img/stores/'.$object->id.'.jpg';
            if (file_exists($image)) {
                @unlink($image);
            }
        }
        return parent::processDelete();
    }
}