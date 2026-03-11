<?php

namespace QD\peakwms\queue\jobs;

use craft\queue\BaseJob;
use QD\peakwms\services\PeakAPI;
use craft\commerce\elements\Order;
use yii\queue\RetryableJobInterface;
use QD\peakwms\domains\salesOrder\OrderModel;
use QD\peakwms\domains\response\ErrorResponseModel;

class SynchronizeSalesOrder extends BaseJob implements RetryableJobInterface
{
    public string $orderId;

    public function execute($queue): void
    {
        $order = Order::find()->id($this->orderId)->one();

        // Convert the Craft CMS OrderElement to a PeakWMS OrderModel
        $peakOrder = OrderModel::fromOrder($order);
        
        // If the order has no order lines, we do not send it to PeakWMS
        if(empty($peakOrder->orderLines)) return;

        $response = PeakAPI::getSalesOrder($this->orderId);
        if ($response && !$response instanceof ErrorResponseModel) {
            PeakAPI::updateSalesOrder($peakOrder);
            return;
        }

        PeakAPI::createSalesOrder($peakOrder);
    }

    public function getTtr()
    {
        return 180;
    }
    
    public function canRetry($attempt, $error)
    {
        return ($attempt < 5);
    }

    protected function defaultDescription(): string
    {
        return "PeakWMS: sync order: $this->orderId";
    }
}
