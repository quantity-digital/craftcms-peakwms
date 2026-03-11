<?php

namespace QD\peakwms\plugin;

use QD\peakwms\services\PeakAPI;
use QD\peakwms\services\OrderService;
use QD\peakwms\services\WebhookService;

trait Services
{
    private function initComponents()
    {
        $this->setComponents([
            'api' => PeakAPI::class,
            'order' => OrderService::class,
            'webhook' => WebhookService::class,
        ]);
    }

    public function getOrder(): OrderService
    {
        return $this->get('order');
    }
}
