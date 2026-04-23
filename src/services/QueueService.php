<?php

namespace QD\peakwms\services;

use Craft;
use QD\peakwms\queue\jobs\AdjustStockInStore;
use QD\peakwms\queue\jobs\DeleteProduct;
use QD\peakwms\queue\jobs\SynchronizeSalesOrder;
use QD\peakwms\queue\order\CancelSalesOrder;

class QueueService
{
  public static function syncSalesOrder(int $id): void
  {
    Craft::$app->getQueue()->push(new SynchronizeSalesOrder(
      [
        'orderId' => $id
      ]
    ));
  }

  public static function cancelSalesOrder(int $id): void
  {
    Craft::$app->getQueue()->push(new CancelSalesOrder(
      [
        'orderId' => $id
      ]
    ));
  }

  public static function deleteProduct(int $productId, int $variantId): void
  {
    Craft::$app->getQueue()->push(new DeleteProduct(
      [
        'productId' => $productId,
        'variantId' => $variantId
      ]
    ));
  }

  public static function adjustStockInStore(int $orderId): void
  {
    Craft::$app->getQueue()->push(new AdjustStockInStore(
      [
        'orderId' => $orderId,
      ]
    ));
  }
}
