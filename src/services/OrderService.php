<?php

namespace QD\peakwms\services;

use Craft;
use QD\peakwms\PeakWMS;
use QD\shop\config\Data;
use craft\events\ModelEvent;
use craft\commerce\elements\Order;
use craft\commerce\models\Transaction;
use craft\commerce\Plugin as Commerce;
use craft\commerce\errors\RefundException;
use craft\commerce\events\OrderStatusEvent;
use QD\commerce\quickpay\Plugin as Quickpay;

class OrderService
{

    /**
     * Handles the order after save event
     *
     * @param \craft\commerce\events\ModelEvent $event
     *
     * @return void
     */
    public static function handleOrderAfterSave(ModelEvent $event): void
    {
        try {
            $request = Craft::$app->getRequest();
            if (!str_contains($request->getAbsoluteUrl(), '/admin/')) return; // TODO: This is a TEMP fix, since ->getCpRequest() is not working correctly

            $order = $event->sender;
            if (!$order) return;
            if (!$order->isCompleted) return;

            $status = $order->orderStatus;
            if (!$status) return;

            $settings = PeakWMS::getInstance()->getSettings();
            if (!in_array($status->handle, $settings->orderStatusesToUpdate ?? [])) return;

            QueueService::syncSalesOrder($order->id);
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * Handles the order status change event
     *
     * @param \craft\commerce\events\OrderStatusEvent $event
     *
     * @return void
     */
    public static function handleStatusChange(OrderStatusEvent $event): void
    {
        try {
            $order = $event->order;
            if (!$order) return;
            if (!$order->isCompleted) return;

            $history = $event->orderHistory;
            if (!$history) return;

            $newOrderStatus = $history->newStatus;
            if (!$newOrderStatus) return;

            $statusHandle = $newOrderStatus->handle;
            $settings = PeakWMS::getInstance()->getSettings();

            // Push
            $pushStatuses = $settings->orderStatusesToPush ?? [];
            $cancelledStatuses = $settings->cancelledStatus ?? [];
            $posStatuses = $settings->posStatus ?? [];

            switch (true) {
                // PUSH
                case in_array($statusHandle, $pushStatuses):
                    QueueService::syncSalesOrder($order->id);
                    break;

                // Cancelled
                case in_array($statusHandle, $cancelledStatuses):
                    QueueService::cancelSalesOrder($order->id);
                    break;

                // POS
                // Adjust POS stock in PeakWMS with the adjustStockInStore endpoint
                case in_array($statusHandle, $posStatuses):
                    QueueService::adjustStockInStore($order->id);
                    break;

                default:
                    break;
            }
        } catch (\Throwable $th) {
            return;
        }
    }

    /**
     * Handles a PeakWMS triggered refund
     *
     *
     * @return void
     */
    public static function handleRefund($orderId): void
    {

        $order = Order::find()->id($orderId)->one();
        // Payment
        // Get the current transaction
        $transaction = $order->getLastTransaction();
        $type = $transaction->type;
        $status = $transaction->status;

        // If redirect, skip
        //? If the latest transaction is redirect, the order was never handled by quickpay
        if ($status == Data::TRANSACTION_STATUS_REDIRECT) return;

        // If the transaction is a refund, skip
        //? If the last transaction is already  a refund, we have nothing further to do
        if ($type == Data::TRANSACTION_TYPE_REFUND) return;

        // Handle transaction type
        switch ($type) {
            // If the order has not yet been captured, cancel the transaction
            case Data::TRANSACTION_TYPE_AUTH:
                self::_cancel($transaction);
                break;

            // If the order has been captured, refund the transaction
            case Data::TRANSACTION_TYPE_CAPTURE:
                self::_refund($transaction);
                break;
        }
    }

    /**
     * Refund transaction
     *
     * @param Transaction $transaction
     * @return void
     */
    private static function _refund(Transaction $transaction): void
    {
        if ($transaction->canRefund()) {
            $amount = $transaction->getRefundableAmount();
            $note = 'Ordre anulleret';

            try {
                $child = Commerce::getInstance()->getPayments()->refundTransaction($transaction, $amount, $note);

                if ($child->status == Data::TRANSACTION_STATUS_SUCCESS || $child->status == Data::TRANSACTION_STATUS_PROCESSING) {
                    $child->order->updateOrderPaidInformation();
                }
            } catch (RefundException $exception) {
            }
        }
    }

    /**
     * Cancel transaction
     *
     * @param Transaction $transaction
     * @return void
     */
    private static function _cancel(Transaction $transaction): void
    {
        $order = $transaction->getOrder();
        $gateway = $order->getGateway();

        $api = Quickpay::$plugin->getApi();
        $api->setGateway($gateway);
        $api->post("/payments/{$transaction->reference}/cancel");
    }
}
