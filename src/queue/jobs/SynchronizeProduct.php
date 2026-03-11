<?php

namespace QD\peakwms\queue\jobs;

use craft\queue\BaseJob;
use QD\shop\config\Data;
use QD\peakwms\services\PeakAPI;
use craft\commerce\elements\Variant;
use QD\peakwms\domains\product\ProductModel;
use QD\peakwms\domains\response\ErrorResponseModel;

class SynchronizeProduct extends BaseJob
{
    public int $variantId;

    public function execute($queue): void
    {
        $variant = Variant::find()
            ->with(['variantImages', 'product.brand', 'product.supplier'])
            ->id($this->variantId)
            ->one();

        if (!$variant) return;
        
        if ($variant->product->type->handle !== Data::PRODUCT_TYPE_PRODUCT) return;

        $peakProduct = ProductModel::fromVariant($variant);

        $response = PeakAPI::getProduct($variant->sku);
        if ($response && !$response instanceof ErrorResponseModel) {
            PeakAPI::updateProduct($peakProduct);
            return;
        }

        PeakAPI::createProduct($peakProduct);
    }

    protected function defaultDescription(): string
    {
        return "PeakWMS: Synchronizing product: $this->variantId";
    }
}
