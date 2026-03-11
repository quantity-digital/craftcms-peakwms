<?php

namespace QD\peakwms\services;

use Craft;
use QD\shop\config\Data;
use craft\base\Component;
use craft\events\ModelEvent;
use craft\commerce\Plugin as Commerce;
use QD\peakwms\queue\jobs\SynchronizeProduct;

class VariantService extends Component
{
    /**
     * Handles the variant after save event
     *
     * @param \craft\events\ModelEvent $event
     *
     * @return void
     */
    public static function afterSave(ModelEvent $event): void
    {
        try {
            $variant = $event->sender;

            if ($variant->product->isDraft) return;

            if ($variant->product->type->handle !== Data::PRODUCT_TYPE_PRODUCT) return;

            $primaryStore = Commerce::getInstance()->getStores()->getPrimaryStore();
            if ($variant->storeId !== $primaryStore->id) return;


            Craft::$app->getQueue()->push(new SynchronizeProduct(['variantId' => $variant->id]));
        } catch (\Throwable $th) {
        }
    }

    /**
     * Handles the variant after delete event
     *
     * @param \craft\events\ModelEvent $event
     *
     * @return void
     */
    public static function afterDelete($event): void
    {
        try {
            $variant = $event->sender;

            if ($variant->product->type->handle !== Data::PRODUCT_TYPE_PRODUCT) return;

            $primaryStore = Commerce::getInstance()->getStores()->getPrimaryStore();
            if ($variant->storeId !== $primaryStore->id) return;

            QueueService::deleteProduct($variant->product->id, $variant->id);
        } catch (\Throwable $th) {
        }
    }
}
