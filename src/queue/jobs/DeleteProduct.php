<?php

namespace QD\peakwms\queue\jobs;

use craft\queue\BaseJob;
use QD\shop\config\Data;
use QD\peakwms\services\PeakAPI;
use craft\commerce\elements\Variant;
use QD\peakwms\domains\product\ProductModel;
use QD\peakwms\domains\response\ErrorResponseModel;

class DeleteProduct extends BaseJob
{
    public int $productId;
    public int $variantId;

    public function execute($queue): void
    {
        PeakAPI::deleteProduct($this->productId, $this->variantId);
    }

    protected function defaultDescription(): string
    {
        return "PeakWMS: Deleting variant: $this->variantId";
    }
}
