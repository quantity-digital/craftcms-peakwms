<?php

namespace QD\peakwms\queue\order;

use craft\queue\BaseJob;
use QD\peakwms\services\PeakAPI;

class CancelSalesOrder extends BaseJob
{
  public int $orderId;

  public function execute($queue): void
  {
    if (!$this->orderId) return;
    PeakAPI::cancelSalesOrder((string) $this->orderId);
  }

  protected function defaultDescription(): string
  {
    return "PeakWMS: cancel order: $this->orderId";
  }
}
