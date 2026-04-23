<?php

namespace QD\peakwms\queue\jobs;

use craft\commerce\elements\Order;
use craft\queue\BaseJob;
use QD\peakwms\services\PeakAPI;

class AdjustStockInStore extends BaseJob
{
    public int $orderId;

    public function execute($queue): void
    {
        $order = Order::find()->id($this->orderId)->one();
        if(!$order) throw new \Exception("Order with ID $this->orderId not found");

        $lineItems = $order->getLineItems();
        if(!$lineItems || empty($lineItems)) throw new \Exception("Order with ID $this->orderId has no line items");

        foreach($lineItems as $item){
            $sku = $item->getPurchasable()->sku;
            $adjustedQuantity = -($item->qty);

            try {
                PeakAPI::adjustStockInStore($sku, $adjustedQuantity);
            } catch (\Throwable $th) {
                throw $th;
            }
        }
       
        return;
    }

    protected function defaultDescription(): string
    {
        return "PeakWMS: Adjusting stock in store for order ID $this->orderId";
    }
}
