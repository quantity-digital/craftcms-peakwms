<?php

namespace QD\peakwms\queue\jobs;

use Craft;
use craft\queue\BaseJob;
use QD\peakwms\services\WebhookService;
use craft\commerce\enums\InventoryUpdateQuantityType;

class StockAdjust extends BaseJob
{
    public string $variantId;
    public int $adjustedQuantity;
    public InventoryUpdateQuantityType $adjustmentType;

    public function execute($queue): void
    {
        $db = Craft::$app->getDb();
        $transaction = $db->beginTransaction();
        try {
            WebhookService::stockAdjust($this->variantId, $this->adjustmentType, $this->adjustedQuantity);
            $transaction->commit();
        } catch (\Throwable $th) {
            $transaction->rollBack();
            throw $th;
        }

        return;
    }

    protected function defaultDescription(): string
    {
        return "PeakWMS: Adjusting variant stock: $this->variantId";
    }
}
