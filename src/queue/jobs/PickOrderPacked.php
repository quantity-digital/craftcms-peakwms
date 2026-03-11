<?php

namespace QD\peakwms\queue\jobs;

use QD\peakwms\PeakWMS;
use craft\queue\BaseJob;
use QD\peakwms\services\WebhookService;

class PickOrderPacked extends BaseJob
{
    public string $orderId;

    public function execute($queue): void
    {
        try {
            WebhookService::pickOrderPacked($this->orderId);
        } catch (\Throwable $th) {
            throw $th;
        }

        return;
    }

    protected function defaultDescription(): string
    {
        return "PeakWMS: Moving order: $this->orderId to packed status";
    }
}
