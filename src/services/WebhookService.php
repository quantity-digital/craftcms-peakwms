<?php

namespace QD\peakwms\services;

use Craft;
use QD\peakwms\PeakWMS;
use QD\shop\config\Data as ShopData;
use QD\peakwms\plugin\Data;
use QD\peakwms\services\PeakAPI;
use craft\commerce\elements\Order;
use craft\commerce\Plugin as Commerce;
use craft\commerce\records\InventoryItem;
use QD\peakwms\domains\response\ErrorResponseModel;
use craft\commerce\enums\InventoryUpdateQuantityType;
use craft\commerce\models\inventory\UpdateInventoryLevel;
use craft\commerce\collections\UpdateInventoryLevelCollection;

class WebhookService
{
    /**
     * Handles the order status change event
     *
     *
     * @return string
     */
    public static function createWebhooks()
    {
        $response = PeakApi::getWebhooks();
        
        // Could not get existing webhooks
        if ($response instanceof ErrorResponseModel) {
            return $response;
        }

        // Data was not returned or the returned webhooks array was empty
        if (!isset($response->data) && !count($response->data)) {
            return ErrorResponseModel::fromValidationError(500, 'No webhooks were returned from PeakWMS');
        }

        $peakWebhooks = array_combine(array_column($response->data, 'name'), $response->data);
        foreach (Data::WEBHOOKS_ARRAY as $localWebhook) {

            // Add the site base url to the webhook url
            $localWebhook['url'] = Craft::$app->getSites()->getPrimarySite()->getBaseUrl() . $localWebhook['url'];

            // Check if the webhook already exists in PeakWMS
            if (isset($peakWebhooks[$localWebhook['name']])) {
                continue;
            }

            // Create the webhook in PeakWMS
            $response = PeakApi::createWebhook($localWebhook);

            // Failed to create webhook
            if ($response instanceof ErrorResponseModel) {
                return $response;
            }
        }

        // All webhooks were created successfully
        return true;
    }

    /**
     * Adds a job to the queue to change order status to packed
     *
     * @param array $webhookData
     *
     * @return void
    */
    public static function pickOrderPacked(string $orderId): void
    {
        //Use webhookData parameter to get the order reference and update the order status to 'packed' status.
        if(!isset($orderId) && !$orderId){
            return;
        }
        
        $order = Order::find()->where(['id' => $orderId])->one();

        if (!$order) {
            Craft::error('Order not found: ' . $orderId, __METHOD__);
            return;
        }

        $settings = PeakWMS::getInstance()->getSettings();
        if(!isset($settings->packedStatus[0])){
            Craft::error('Packed status not set in settings', __METHOD__);
            return;
        }

        $packedStatus = Commerce::getInstance()->getOrderStatuses()->getOrderStatusByHandle($settings->packedStatus[0], $order->storeId);
        $completeStatus = Commerce::getInstance()->getOrderStatuses()->getOrderStatusByHandle(ShopData::ORDER_STATUS_COMPLETE, $order->storeId);

        // Update the order status to the packed status
        $order->orderStatusId = $packedStatus->id;

        // If the order has a total value of 0, overwrite the order status to completed
        // We move the order directly to completed
        if ($order->totalPrice == 0) {
            $order->orderStatusId = $completeStatus->id;
        }

        if (!Craft::$app->getElements()->saveElement($order)) {
            Craft::error('Failed to update order status for order: ' . $orderId, __METHOD__);
        }
    }

     /**
     * Adds a job to the queue to change order status to packed
     *
     * @param array $webhookData
     *
     * @return void
    */
    public static function stockAdjust(string $variantId, InventoryUpdateQuantityType $adjustmentType, int $adjustedQuantity)
    {
        $updates = [];

        $inventoryItem = InventoryItem::find()->where(['purchasableId' => $variantId])->one();
        if (!$inventoryItem) return;

        if($adjustmentType === InventoryUpdateQuantityType::SET){
            //* Committed
            $comitted = new UpdateInventoryLevel();
            $comitted->updateAction = InventoryUpdateQuantityType::SET;
            $comitted->quantity = 0;
            $comitted->type = 'committed';
            $comitted->inventoryItemId = $inventoryItem->id;
            // TODO: Get the inventory location id from default location
            $comitted->inventoryLocationId = 1;
            $comitted->note = 'PeakWMS: Reset committed';
            $updates[] = $comitted;

            $collection = UpdateInventoryLevelCollection::make($updates);
            if (!Commerce::getInstance()->getInventory()->executeUpdateInventoryLevels($collection)) {
                Craft::error('Failed to update inventory levels: ' . json_encode($collection), __METHOD__);
            }
        }

        //* OnHand
        $onHand = new UpdateInventoryLevel();
        $onHand->updateAction = $adjustmentType;
        $onHand->quantity = $adjustedQuantity;
        $onHand->type = 'onHand';
        $onHand->inventoryItemId = $inventoryItem->id;
        // TODO: Get the inventory location id from default location
        $onHand->inventoryLocationId = 1;
        $onHand->note = 'PeakWMS: Adjusted stock';
        $updates[] = $onHand;

        $collection = UpdateInventoryLevelCollection::make($updates);
        if (!Commerce::getInstance()->getInventory()->executeUpdateInventoryLevels($collection)) {
            Craft::error('Failed to update inventory levels: ' . json_encode($collection), __METHOD__);
        }

        return;
    }
}
