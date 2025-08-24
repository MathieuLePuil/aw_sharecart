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

class Aw_SharecartRestoreModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();

        $t = Tools::getValue('t');
        $s = Tools::getValue('s');
        if (!$t || !$s || $s !== Aw_sharecart::signToken($t)) {
            $this->errorAndRedirect($this->l('Invalid link.'));
            return;
        }

        $row = Db::getInstance()->getRow((new DbQuery())
            ->select('*')->from('aw_sharecart')->where('token="'.pSQL($t).'"'));
        if (!$row) {
            $this->errorAndRedirect($this->l('Link not found.'));
            return;
        }

        if (!empty($row['date_expire']) && strtotime($row['date_expire']) < time()) {
            $this->errorAndRedirect($this->l('This link has expired.'));
            return;
        }
        if ((int)$row['uses'] >= (int)$row['max_uses']) {
            $this->errorAndRedirect($this->l('This link reached its usage limit.'));
            return;
        }

        $data = json_decode($row['data_json'], true);
        if (!$data || empty($data['items'])) {
            $this->errorAndRedirect($this->l('Nothing to restore.'));
            return;
        }

        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart) || !$cart->id) {
            $cart = new Cart();
            $cart->id_shop = (int)$this->context->shop->id;
            $cart->id_lang = (int)$this->context->language->id;
            $cart->id_currency = (int)$data['currency'];
            $cart->id_customer = 0;
            $cart->add();
            $this->context->cart = $cart;
            $this->context->cookie->id_cart = (int)$cart->id;
        }

        $errors = [];
        foreach ($data['items'] as $it) {
            $idp = (int)$it['id_product'];
            $idpa = (int)$it['id_product_attribute'];
            $qty = max(1, (int)$it['quantity']);

            if (!Product::isAvailableWhenOutOfStock(Product::getQuantity($idp)) &&
                !StockAvailable::getQuantityAvailableByProduct($idp, $idpa, (int)$this->context->shop->id)) {
                $errors[] = sprintf($this->l('Product %d is no longer available.'), $idp);
                continue;
            }

            $cart->updateQty($qty, $idp, $idpa);
        }

        Db::getInstance()->update('aw_sharecart', ['uses' => ['type'=>'sql', 'value'=>'`uses`+1']], 'id_share='.(int)$row['id_share']);

        $url = $this->context->link->getPageLink('cart', true, (int)$this->context->language->id, ['action'=>'show']);
        if ($errors) {
            $this->context->controller->errors = $errors;
        } else {
            $this->context->controller->success[] = $this->module->l('Cart restored from shared link.', 'restore');
        }
        
        $this->redirectWithNotifications($url);
    }

    protected function errorAndRedirect($msg)
    {
        $this->context->controller->errors[] = $msg;
        $url = $this->context->link->getPageLink('cart', true);
        $this->redirectWithNotifications($url);
    }
}
