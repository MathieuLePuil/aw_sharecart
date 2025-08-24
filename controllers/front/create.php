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

class Aw_SharecartCreateModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();
        header('Content-Type: application/json; charset=utf-8');

        if (!Configuration::get(Aw_sharecart::CFG_ENABLED)) {
            die(json_encode(['status'=>'error','message'=>'disabled']));
        }

        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart) || !$cart->id) {
            die(json_encode(['status'=>'error','message'=>'no_cart']));
        }

        $products = $cart->getProducts();
        $items = [];
        foreach ($products as $p) {
            $items[] = [
                'id_product' => (int)$p['id_product'],
                'id_product_attribute' => (int)$p['id_product_attribute'],
                'quantity' => (int)$p['cart_quantity'],
            ];
        }
        if (!$items) {
            die(json_encode(['status'=>'error','message'=>'empty_cart']));
        }

        $payload = [
            'shop' => (int)$this->context->shop->id,
            'currency' => (int)$cart->id_currency,
            'items' => $items,
            'ts' => time(),
        ];

        $token = bin2hex(random_bytes(16));
        $signature = Aw_sharecart::signToken($token);
        $ttlDays = (int)Configuration::get(Aw_sharecart::CFG_TTL_DAYS, 14);
        $maxUses = (int)Configuration::get(Aw_sharecart::CFG_MAX_USES, 50);

        $insert = [
            'id_shop' => (int)$this->context->shop->id,
            'id_cart_source' => (int)$cart->id,
            'token' => pSQL($token),
            'signature' => pSQL($signature),
            'data_json' => pSQL(json_encode($payload)),
            'uses' => 0,
            'max_uses' => $maxUses,
            'date_add' => date('Y-m-d H:i:s'),
            'date_expire' => $ttlDays > 0 ? date('Y-m-d H:i:s', strtotime("+$ttlDays days")) : null,
        ];

        $ok = Db::getInstance()->insert('aw_sharecart', $insert);
        if (!$ok) {
            die(json_encode(['status'=>'error','message'=>'db_insert_fail']));
        }

        $link = $this->context->link->getModuleLink($this->module->name, 'restore', ['t'=>$token,'s'=>$signature]);

        die(json_encode(['status'=>'success','link'=>$link]));
    }
}
