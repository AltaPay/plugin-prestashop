<?php
/**
 * AltaPay module for PrestaShop
 *
 * Copyright © 2020 AltaPay. All rights reserved.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
class AltapayCallbackopenModuleFrontController extends ModuleFrontController
{
    /**
     * If the payment state is "open", the order will not be created and plugin will
     * wait for the order created through notification callback.
     * Plugin will show the loader and redirect to success/failure page.
     */

    /**
     * Method for open callback
     *
     * @return void
     *
     * @throws AltapayXmlException
     */
    public function postProcess()
    {
        $postData = getAltaPayCallbackData();
        $checksum = !empty($postData['checksum']) ? $postData['checksum'] : '';
        $terminal_name = getTransactionTerminalByUniqueId($postData['shop_orderid']);
        // An unknown order id has no terminal and must not skip the checksum check
        if (empty($terminal_name)) {
            exit('Invalid request');
        }
        $secret = Altapay_Models_Terminal::getTerminalSecretByRemoteName($terminal_name);

        // When the terminal has a secret, the checksum is required, not only checked when present
        if (!empty($secret) && (empty($checksum) || !is_string($checksum) || !hash_equals(calculateChecksum($postData, $secret), $checksum))) {
            exit('Invalid request');
        }

        $callback = new API\PHP\Altapay\Api\Ecommerce\Callback($postData);
        $response = $callback->call();
        $shopOrderId = $response->shopOrderId;
        // Load the cart
        $cart = getCartFromUniqueId($shopOrderId);
        if (!Validate::isLoadedObject($cart)) {
            exit('Could not load cart - exiting');
        }

        $orderId = isset($postData['shop_orderid']) ? $postData['shop_orderid'] : '';

        $redirectUrl = $this->context->link->getModuleLink('altapay', 'callbackopenvalidate', ['order_id' => $orderId]);

        Tools::redirect($redirectUrl);
    }
}
