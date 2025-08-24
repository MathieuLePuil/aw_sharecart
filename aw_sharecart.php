<?php
/**
* 2025 AltumWeb
*
* NOTICE OF LICENSE
*
* This source file is subject to the Academic Free License (AFL 3.0)
* that is bundled with this package in the file LICENSE.txt.
* It is also available through the world-wide-web at this URL:
* http://opensource.org/licenses/afl-3.0.php
* If you did not receive a copy of the license and are unable to
* obtain it through the world-wide-web, please send an email
* to license@opensource.org so we can send you a copy immediately.
*
* DISCLAIMER
*
* Do not edit or add to this file if you wish to upgrade PrestaShop to newer
* versions in the future. If you wish to customize PrestaShop for your
* needs please refer to http://www.prestashop.com for more information.
*
*  @author    AltumWeb <contact@mathieulp.fr>
*  @copyright 2025 AltumWeb
*  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
*/

if (!defined('_PS_VERSION_')) {
    exit;
}

class Aw_sharecart extends Module
{
    const CFG_ENABLED   = 'AW_SHARECART_ENABLED';
    const CFG_TTL_DAYS  = 'AW_SHARECART_TTL_DAYS';
    const CFG_MAX_USES  = 'AW_SHARECART_MAX_USES';
    const CFG_SECRET    = 'AW_SHARECART_SECRET';

    public function __construct()
    {
        $this->name = 'aw_sharecart';
        $this->tab = 'others';
        $this->version = '1.0.0';
        $this->author = 'AltumWeb';
        $this->need_instance = 1;

        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Share Cart');
        $this->description = $this->l('Share your current cart with your friends.');

        $this->confirmUninstall = $this->l('Are you sure you want to uninstall this module?');

        $this->ps_versions_compliancy = array('min' => '1.7', 'max' => '9.99.99.99');
    }

    /**
     * Don't forget to create update methods if needed:
     * http://doc.prestashop.com/display/PS16/Enabling+the+Auto-Update
     */
    public function install()
    {
        include(dirname(__FILE__).'/sql/install.php');
        
        return parent::install()
            && Configuration::updateValue(self::CFG_ENABLED, 1)
            && Configuration::updateValue(self::CFG_TTL_DAYS, 14)
            && Configuration::updateValue(self::CFG_MAX_USES, 50)
            && Configuration::updateValue(self::CFG_SECRET, Tools::passwdGen(32))
            && $this->registerHook('header')
            && $this->registerHook('displayShoppingCartFooter');
    }

    public function uninstall()
    {
        Configuration::deleteByName(self::CFG_ENABLED);
        Configuration::deleteByName(self::CFG_TTL_DAYS);
        Configuration::deleteByName(self::CFG_MAX_USES);
        Configuration::deleteByName(self::CFG_SECRET);
        return parent::uninstall();
    }

    /**
     * Load the configuration form
     */
     public function getContent()
    {
        if (Tools::isSubmit('submitAw_sharecart')) {
            Configuration::updateValue(self::CFG_ENABLED, (int)Tools::getValue(self::CFG_ENABLED, 1));
            Configuration::updateValue(self::CFG_TTL_DAYS, max(1, (int)Tools::getValue(self::CFG_TTL_DAYS, 14)));
            Configuration::updateValue(self::CFG_MAX_USES, max(1, (int)Tools::getValue(self::CFG_MAX_USES, 50)));
        }

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitAw_sharecart';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            .'&configure='.$this->name.'&tab_module='.$this->tab.'&module_name='.$this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => [
                self::CFG_ENABLED => (int)Configuration::get(self::CFG_ENABLED, 1),
                self::CFG_TTL_DAYS => (int)Configuration::get(self::CFG_TTL_DAYS, 14),
                self::CFG_MAX_USES => (int)Configuration::get(self::CFG_MAX_USES, 50),
            ],
        ];

        return $helper->generateForm([[
            'form' => [
                'legend' => ['title' => $this->l('Settings'), 'icon' => 'icon-cogs'],
                'input' => [
                    ['type'=>'switch','label'=>$this->l('Enabled'),'name'=>self::CFG_ENABLED,'is_bool'=>true,
                     'values'=>[['id'=>'on','value'=>1,'label'=>$this->l('Enabled')],['id'=>'off','value'=>0,'label'=>$this->l('Disabled')]]],
                    ['type'=>'text','label'=>$this->l('Link expiration (days)'),'name'=>self::CFG_TTL_DAYS,'col'=>2],
                    ['type'=>'text','label'=>$this->l('Max link uses'),'name'=>self::CFG_MAX_USES,'col'=>2],
                ],
                'submit' => ['title'=>$this->l('Save')],
            ]
        ]]);
    }

    public function hookHeader()
    {
        if (!$this->isCartPage() || !Configuration::get(self::CFG_ENABLED)) return;
        $this->context->controller->registerJavascript(
            'aw_sharecart_js', 'modules/'.$this->name.'/views/js/front.js', ['position'=>'bottom','priority'=>150]
        );
        $this->context->controller->registerStylesheet(
            'aw_sharecart_css', 'modules/'.$this->name.'/views/css/front.css', ['media'=>'all','priority'=>150]
        );
        Media::addJsDef([
            'aw_sharecart_create_url' => $this->context->link->getModuleLink($this->name, 'create'),
        ]);
    }

    public function hookDisplayShoppingCartFooter($params)
    {
        if (!Configuration::get(self::CFG_ENABLED)) return '';
        $this->context->smarty->assign([
            'share_label' => $this->l('Share my cart'),
            'share_created_label' => $this->l('Share link created'),
            'restore_hint' => $this->l('Anyone with this link can load your cart (no personal data is shared).'),
        ]);
        return $this->fetch('module:'.$this->name.'/views/templates/hook/share_button.tpl');
    }

    protected function isCartPage(): bool
    {
        return in_array(Tools::getValue('controller'), ['cart','order']) || strpos($_SERVER['REQUEST_URI'], '/cart') !== false;
    }

    public static function signToken($token)
    {
        $secret = Configuration::get(self::CFG_SECRET);
        return hash_hmac('sha256', $token, $secret);
    }
}
