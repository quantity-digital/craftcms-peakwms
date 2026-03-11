<?php

namespace QD\peakwms\queue\jobs;

use Craft;
use craft\queue\BaseJob;
use craft\commerce\elements\Order;
use craft\commerce\records\LineItem;
use craft\commerce\enums\InventoryUpdateQuantityType;

class CalculateRefundableLineItems extends BaseJob
{
    public array $orderRefundedData;

    public function execute($queue): void
    {
        try {
            $order = Order::find()->id($this->orderRefundedData['orderId'])->one();

            if(!$order){
                return;
            }

            // Get the refunded line items from the webhook data
            $refundedLineItems = $this->orderRefundedData['orderLines'];
            if(empty($refundedLineItems)){ 
                return;
            }
            // Get the order line ids from the refunded line items to use in internal craft commerce query
            $refundedLineItemIds = array_map(function($item){
                return $item['orderLineId'];
            }, $refundedLineItems);

            // Get line items from craft commerce
            $lineItems = LineItem::find()->where(['id' => $refundedLineItemIds])->all();

            if(empty($lineItems)){
                return;
            }

            foreach ($lineItems as $key => $lineItem) {
                $ids = array_column($refundedLineItems, 'orderLineId');
                $index = array_search($lineItem->id, $ids);
                
                Craft::$app->getQueue()->push(new StockAdjust(
                    [
                        'variantId' => $lineItem->purchasableId,
                        'adjustedQuantity' => $refundedLineItems[$index]['quantityReturned'],
                        // When the stock is adjusted by a refund we just want to adjust the stock back by a specified amount
                        'adjustmentType' => InventoryUpdateQuantityType::ADJUST
                    ],
                    4000
                ));
            }

        } catch (\Throwable $th) {
            throw $th;
        }

        return;
    }

    protected function defaultDescription(): string
    {
        return "PeakWMS: Calculating refundable line items: " . $this->orderRefundedData['orderId'];
    }
}
