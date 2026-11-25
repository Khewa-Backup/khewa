<?php

if (!defined('_PS_VERSION_')) {
    exit;
}
 
 
class bulkremove extends Module
{
 

    public function __construct()
    {
        $this->name = "bulkremove";
        $this->tab = 'administration';
        $this->version = 1.0;
        $this->author = 'tom';
        $this->need_instance = 0;
        
        /**
         * Set $this->bootstrap to true if your module is compliant with bootstrap (PrestaShop 1.6)
         */
        $this->bootstrap = true; 
         
       
        $this->displayName = $this->l('bulkremove');
        $this->description = $this->l('bulkremove');

        $this->confirmUninstall = $this->l('Uninstall the module?'); 
         parent::__construct();
     }

    /**
     * Don't forget to create update methods if needed:
     * http://doc.prestashop.com/display/PS16/Enabling+the+Auto-Update
     */
    
    
    public function install()
    { 
        return (parent::install() && $this->registerHook('displayBackOfficeHeader')
               && $this->registerHook('actionCronJob') // Khewa PS 9.2: was displayHeader
               );  
    }
     
    // Khewa PS 9.2: the "South West" rule used to run on every shop page view (hookDisplayHeader).
    // It now runs once an hour from the Cron tasks module (cronjobs) through actionCronJob.
    public function hookActionCronJob()
    {
        $this->deactivateSouthWestOutOfStock();
    }

    // Khewa PS 9.2: tells the cronjobs module to run hookActionCronJob every hour
    public function getCronFrequency()
    {
        return array(
            'hour' => -1,
            'day' => -1,
            'month' => -1,
            'day_of_week' => -1,
        );
    }

    // Switches off products whose short description says "South West"/"Southwest" and that have a stock row at 0
    // (same rule as before, done in one query instead of one query per product)
    public function deactivateSouthWestOutOfStock()
    {
        return Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'product_shop` ps SET ps.`active` = 0
             WHERE ps.`active` = 1
             AND ps.`id_product` IN (
                 SELECT pl.`id_product` FROM `' . _DB_PREFIX_ . 'product_lang` pl
                 WHERE pl.`description_short` LIKE \'%South West%\' OR pl.`description_short` LIKE \'%Southwest%\'
             )
             AND ps.`id_product` IN (
                 SELECT sa.`id_product` FROM `' . _DB_PREFIX_ . 'stock_available` sa WHERE sa.`quantity` = 0
             )'
        );
    }

    public function getContent()
    {
        /**
         * If values have been submitted in the form, process.
         */



        if (((bool) Tools::isSubmit('submit4')) == true) {
            $category_id_availability = Tools::getValue('category_id_availability');
            $product_avail = Tools::getValue('product_avail');

 
            $id_category = (int) $category_id_availability; // Khewa PS 9.2: number only
            $sql = 'SELECT * FROM `'._DB_PREFIX_.'category_product` WHERE id_category = '.$id_category;
            $products = DB::getInstance()->executeS($sql);
            foreach ($products as $item) {
                $id_product = $item['id_product'];

                    Db::getInstance()->update(
                        'stock_available',
                        array(
                            'out_of_stock' => (int) $product_avail,
                        ),
                        'id_product ='.(int) $id_product
                    );

            }




        }





        if (((bool) Tools::isSubmit('submit3')) == true) {
            $carriers = Tools::getValue('carrier_box');
            $category_id_carrier = Tools::getValue('category_id_carrier');


            $sql = 'SELECT * FROM `'._DB_PREFIX_.'category_product` WHERE id_category = '.(int) $category_id_carrier; // Khewa PS 9.2: number only

            $products = DB::getInstance()->executeS($sql);

            $id_shop = (int)Context::getContext()->shop->id;



            foreach ($products as $product) {
                $id_product = $product['id_product'];
                Db::getInstance()->delete(
                    'product_carrier',
                    'id_product ='.(int) $id_product
                );
            }

            foreach ($products as $product) {
                $id_product = $product['id_product'];

                foreach ((array) $carriers as $carrier_id) { // Khewa PS 9.2: no warning when none ticked


                    Db::getInstance()->insert(
                        'product_carrier',
                        array(
                            'id_shop' => (int) $id_shop,
                            'id_product' => (int) $id_product,
                            'id_carrier_reference' => (int) $carrier_id,
                        )
                    );
                }
            }
        }
        if (((bool) Tools::isSubmit('submit2')) == true) {
            $category_id_barcode = Tools::getValue('category_id_barcode');


            $id_category = (int) $category_id_barcode; // Khewa PS 9.2: number only
            $sql = 'SELECT * FROM `'._DB_PREFIX_.'category_product` WHERE id_category = '.$id_category;
            $products = DB::getInstance()->executeS($sql);

            foreach ($products as $item) {
                $id_product = $item['id_product'];
                Db::getInstance()->update(
                    'product',
                    array(
                        'upc' => '',
                    ),
                    'id_product ='.(int) $id_product
                );

                $sql = 'SELECT * FROM `'._DB_PREFIX_.'product_attribute` WHERE id_product = '.(int) $id_product;
                $product_attributes = DB::getInstance()->executeS($sql);

                foreach ($product_attributes as $item) {
                    $id_product_attribute = $item['id_product_attribute'];
                    Db::getInstance()->update(
                        'product_attribute',
                        array(
                            'upc' => '',
                        ),
                        'id_product_attribute ='.(int) $id_product_attribute
                    );
                }

            }
        }

        if (((bool) Tools::isSubmit('submit1')) == true) {
            $category_id_for_weights = Tools::getValue('category_id_for_weights');
            $weight = Tools::getValue('category_id_weight');
            $depth = Tools::getValue('category_id_depth');
            $width = Tools::getValue('category_id_width');
            $height =Tools::getValue('category_id_height');

            $id_category = (int) $category_id_for_weights; // Khewa PS 9.2: number only

            $sql = 'SELECT * FROM `'._DB_PREFIX_.'category_product` WHERE id_category = '.$id_category;
            $products = DB::getInstance()->executeS($sql);

            foreach ($products as $item) {
                $id_product = $item['id_product'];
                Db::getInstance()->update(
                    'product',
                    array(
                        'weight' => (float) $weight,
                        'depth' => (float) $depth,
                        'width' => (float) $width,
                        'height' => (float) $height,
                    ),
                    'id_product ='.(int) $id_product
                );
            }
        }

        return  $this->renderForm();
    }
    protected function renderForm()
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);

        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitsmartdhvcformModule';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = array(
            'fields_value' => array(
                //  'smartdhvcform_LIVE_MODE' => Configuration::get('smartdhvcform_LIVE_MODE', true),
                //default value for general settings
                'category_id_weight' => Configuration::get('category_id_weight'),
                'category_id_depth' => Configuration::get('category_id_depth'),
                'category_id_width' => Configuration::get('category_id_width'),
                'category_id_height' => Configuration::get('category_id_height'),
                'category_id_barcode' => Configuration::get('category_id_barcode'),
                'category_id_carrier' => Configuration::get('category_id_carrier'),
                'category_id_availability' => Configuration::get('category_id_availability'),
                'product_avail' => Configuration::get('product_avail'),
                'category_id_for_weights' => Configuration::get('category_id_for_weights'),
            ), /* Add values for your inputs */
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        );

        return $helper->generateForm(array($this->getConfigForm(), $this->getConfigForm2(), $this->getConfigForm3(), $this->getConfigForm4()));
    }

    protected function getConfigForm2()
    {


        return array(
            'form' => array(
                'legend' => array(
                    'title' => $this->l('Remove Barcodes'),
                    'icon' => '',
                ),
                'input' => array(
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l(''),
                        'name' => 'category_id_barcode',
                        'label' => $this->l('Enter your Category id'),
                    ),
                ),
                'submit' => array(
                    'title' => $this->l('Save'),
                    'name' => 'submit2',
                ),
            ),
        );
    }
    protected function getConfigForm3()
    {


//        $id_lang = (int)Context::getContext()->language->id;
        $sql = 'SELECT * FROM `'._DB_PREFIX_.'carrier` as c,`'._DB_PREFIX_.'carrier_lang` as cl WHERE cl.id_carrier = c.id_carrier  AND active = 1 AND deleted = 0';
        $carriers = DB::getInstance()->executeS($sql);

        $query = array();

$exist = array();
        $count = 0;
        foreach($carriers as $carrier){
 
            if (!in_array($carrier['id_carrier'], $exist))
              {
                        $query[$count]['id'] = $carrier['id_carrier'];
                        $query[$count]['name'] = $carrier['name'];
                        $query[$count]['val'] = $carrier['id_reference'];
              }
            
            
            $exist[] = $carrier['id_carrier'];
            $count++;
        }
//        var_dump($query);
//        die();

        return array(
            'form' => array(
                'legend' => array(
                    'title' => $this->l('Add carriers'),
                    'icon' => '',
                ),
                'input' => array(
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l(''),
                        'name' => 'category_id_carrier',
                        'label' => $this->l('Enter your Category id'),
                    ),
                    array(
                        'type' => 'checkbox',
                        'name' => 'carrier_box[]',
                        'values' => array(
                            'query' => $query,
                            'id' => 'id',
                            'name' => 'name',
                        ),
                    ),
                ),

                'submit' => array(
                    'title' => $this->l('Save'),
                    'name' => 'submit3',
                ),
            ),
        );
    }
    protected function getConfigForm4()
    {



//        var_dump($query);
//        die();

        return array(
            'form' => array(
                'legend' => array(
                    'title' => $this->l('Set Availability'),
                    'icon' => '',
                ),
                'input' => array(
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l(''),
                        'name' => 'category_id_availability',
                        'label' => $this->l('Enter your Category id'),
                    ),
                    array(
                        'type' => 'radio',
                        'label' => $this->l('Availability'),
                        'name' => 'product_avail',
                        'class' => 't',
                        'required'  => true,
                        'is_bool' => true,
                        'values' => array(
                            array(
                                'id' => 'deny',
                                'value' => 0,
                                'label' => $this->l('Deny orders')
                            ),
                            array(
                                'id' => 'allow',
                                'value' => 1,
                                'label' => $this->l('Allow orders')
                            ),
                            array(
                                'id' => 'default',
                                'value' => 2,
                                'label' => $this->l('Use default behavior')
                            )
                        ),
                    ),
                ),

                'submit' => array(
                    'title' => $this->l('Save'),
                    'name' => 'submit4',
                ),
            ),
        );
    }
    protected function getConfigForm()
    {

        return array(
            'form' => array(
                'legend' => array(
                    'title' => $this->l('Set Shipping Inputs'),
                    'icon' => '',
                ),
                'input' => array(
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l(''),
                        'name' => 'category_id_for_weights',
                        'label' => $this->l('Enter your Category id'),
                    ),array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l(''),
                        'name' => 'category_id_width',
                        'label' => $this->l('Enter width'),
                    ),array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l(''),
                        'name' => 'category_id_height',
                        'label' => $this->l('Enter height'),
                    ),array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l(''),
                        'name' => 'category_id_depth',
                        'label' => $this->l('Enter depth'),
                    ),array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l(''),
                        'name' => 'category_id_weight',
                        'label' => $this->l('Enter weight'),
                    ),
                ),
                'submit' => array(
                    'title' => $this->l('Save'),
                    'name' => 'submit1',
                ),
            ),
        );
    }
    /**
     * Load the configuration form
     */
    

    /**
     * Create the form that will be displayed in the configuration of your module.
     */
     

    // Khewa rule (since 2021): opening a copy of a product empties its UPC, so the copy does not keep the
    // original's barcode. On Save, wkinventory then gives each empty UPC a new 400... code.
    // Khewa PS 9.2 (26 Nov 2026):
    //  - 9.2's product page has no ?controller= in the URL, so the product id is read from the address;
    //  - a copy is named "copy of ..." in English and "copie de ..." in French: both are matched, in any language of this shop;
    //  - the product's own UPC is emptied too (products without sizes, like jewellery), not only the sizes' UPCs;
    //  - only products made in the last 2 days, and only a UPC that another product also uses, are emptied.
    //    So a copy's new codes are never emptied again, and an old product that still has "copy of" in a name is left alone.
    public function hookDisplayBackOfficeHeader()
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        if (!preg_match('#/sell/catalog/products(?:-v2)?/(\d+)/edit#', $uri, $m)
            && !(Tools::getValue('controller') == 'AdminProducts' && ($m = array(1 => (int) Tools::getValue('id_product'))) && $m[1])) {
            return '';
        }
        $id_product = (int) $m[1];
        $db = Db::getInstance();
        $p = _DB_PREFIX_;
        $id_shop = (int) $this->context->shop->id;

        $is_copy = (bool) $db->getValue(
            'SELECT 1 FROM `' . $p . 'product_lang` WHERE id_product = ' . $id_product
            . ($id_shop ? ' AND id_shop = ' . $id_shop : '')
            . " AND (`name` LIKE '%copy of%' OR `name` LIKE '%copie de%')"
        );
        $is_new = (bool) $db->getValue(
            'SELECT 1 FROM `' . $p . 'product` WHERE id_product = ' . $id_product
            . " AND date_add >= '" . pSQL(date('Y-m-d H:i:s', time() - 2 * 86400)) . "'"
        );
        if (!$is_copy || !$is_new) {
            return '';
        }

        // Is this UPC also used by another product (or another product's size)?
        $shared = function ($upc) use ($db, $p, $id_product) {
            $upc = pSQL($upc);

            return (bool) $db->getValue(
                "SELECT 1 FROM `{$p}product` WHERE upc = '$upc' AND id_product <> $id_product"
            ) || (bool) $db->getValue(
                "SELECT 1 FROM `{$p}product_attribute` WHERE upc = '$upc' AND id_product <> $id_product"
            );
        };

        $product_upc = (string) $db->getValue('SELECT upc FROM `' . $p . 'product` WHERE id_product = ' . $id_product);
        if ($product_upc !== '' && $shared($product_upc)) {
            $db->update('product', array('upc' => '', 'isbn' => ''), 'id_product = ' . $id_product);
        }
        $sizes = $db->executeS('SELECT id_product_attribute, upc FROM `' . $p . 'product_attribute` WHERE id_product = ' . $id_product . " AND upc <> ''");
        foreach ((array) $sizes as $size) {
            if ($shared($size['upc'])) {
                $db->update('product_attribute', array('upc' => '', 'isbn' => ''), 'id_product_attribute = ' . (int) $size['id_product_attribute']);
            }
        }

        return '';
    }

    public function hookBackOfficeHeader()
    {
        return $this->hookDisplayBackOfficeHeader();
    }

   
    
 

   
  
} 

