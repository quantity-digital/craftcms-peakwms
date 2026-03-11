<?php

namespace QD\peakwms\plugin;

use craft\events\RegisterUrlRulesEvent;
use craft\web\UrlManager;
use yii\base\Event;

trait Routes
{
    private function _registerWebhookRoutes()
    {
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_SITE_URL_RULES, function (RegisterUrlRulesEvent $event) {

            //Webhooks
            $event->rules['webhook/v1/peakwms/webhook/stock-adjust'] = 'commerce-peakwms/webhook/stock-adjust';
            $event->rules['webhook/v1/peakwms/webhook/pick-order-packed'] = 'commerce-peakwms/webhook/pick-order-packed';
            $event->rules['webhook/v1/peakwms/webhook/order-refunded'] = 'commerce-peakwms/webhook/order-refunded';

            //Cron
            $event->rules['cron/v1/peakwms/api/sync-stock'] = 'commerce-peakwms/api/sync-stock';

            //Export
            $event->rules['export/v1/api/get-peak-stock-export'] = 'commerce-peakwms/api/get-peak-stock-export';

            //Utils
            $event->rules['utils/v1/peakwms/api/sync-order/<id>'] = 'commerce-peakwms/api/sync-order';
        });
    }
}
