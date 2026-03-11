<?php


namespace QD\peakwms\controllers;

use Craft;
use craft\web\Controller;
use craft\commerce\elements\Variant;
use QD\peakwms\services\OrderService;
use QD\peakwms\queue\jobs\StockAdjust;
use QD\peakwms\queue\jobs\PickOrderPacked;
use craft\commerce\enums\InventoryUpdateQuantityType;
use QD\peakwms\queue\jobs\CalculateRefundableLineItems;

class WebhookController extends Controller
{
    // Disable CSRF validation for the entire controller
    public $enableCsrfValidation = false;
    public  array|int|bool $allowAnonymous = true;

    public function actionStockAdjust()
    {
        try {
            $stockAdjustData = $this->request->getBodyParams();
            
            if(empty($stockAdjustData)) return;
            if($stockAdjustData['variantId'] == 're-zip-variant-id') return;

            // Check if the stockAdjustData['quantity'] - (the amount available to sell) - is the same as the current stock of the variant
            // If it is, we don't need to adjust the stock
            $variant = Variant::findOne($stockAdjustData['variantId']);
            if($variant && $variant->stock === $stockAdjustData['quantity']) return;

            // If it isnt, we need to adjust the stock
            Craft::$app->getQueue()->push(new StockAdjust(
                [
                    'variantId' => $stockAdjustData['variantId'],
                    'adjustedQuantity' => $stockAdjustData['quantity'],
                    // When the stock is adjusted manually, we just want to set the stock to the new value
                    'adjustmentType' => InventoryUpdateQuantityType::SET
                ],
                4000
            ));
            
            return true;

        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function actionPickOrderPacked()
    {
        try {
            $pickOrderPackedData = $this->request->getBodyParams();
            if(empty($pickOrderPackedData)){
                return;
            }
            if(!isset($pickOrderPackedData['orderId']) && !$pickOrderPackedData['orderId']){
                return;
            }

            Craft::$app->getQueue()->push(new PickOrderPacked(
                [
                    'orderId' => $pickOrderPackedData['orderId'],
                ],
                4000
            ));

            return true;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function actionOrderRefunded()
    {
        try {
            
            $orderRefundedData = $this->request->getBodyParams();
            
            if(empty($orderRefundedData)){
                return;
            }

            Craft::$app->getQueue()->push(new CalculateRefundableLineItems(
                [
                    'orderRefundedData' => $orderRefundedData,
                ],
                4000
            ));

            // Lastly we need to refund the customer in craft commerce
            OrderService::handleRefund($orderRefundedData['orderId']);
            
            return true;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
