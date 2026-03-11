<?php

namespace QD\peakwms\domains\product;

use QD\peakwms\plugin\Data;
use craft\commerce\elements\Variant;
use QD\frontend\viewmodels\global\GlobalRepository;

class ProductModel
{
    public function __construct(
        public readonly string $productId,
        public readonly string $variantId,
        public readonly string $itemNumber,
        public readonly string $ean,
        public readonly string $imagePath,
        public readonly string $brand,
        public readonly array $vendors,
        public readonly string $state,
        public readonly string $description,
        public readonly string $costPricePiece,
        public readonly string $salesPricePerPiece,
    ) {
    }

    public static function fromVariant(Variant $variant) : ProductModel
    {
        $vendors = [];
        foreach ($variant->product->supplier as $vendor) {
            $vendors[] = VendorModel::fromCategory($vendor);
        }

        try {
            if ($variant->costPrice) {
                // Convert cost price to DKK from USD
                $global = GlobalRepository::commerce();
                $exchangeRate = isset($global->exchangeRateUsd) ? $global->exchangeRateUsd : 7.5;
    
                $costPrice = str_replace(',', '.', $variant->costPrice);
                $dkCostPrice = (double)$costPrice * (double)$exchangeRate;
                $variant->costPrice = $dkCostPrice;
            }
        } catch (\Throwable $e) {
            throw new \Exception("Error converting cost price: " . $e->getMessage());
        }

        return new ProductModel(
            productId: $variant->productId,
            variantId: $variant->id,
            itemNumber: $variant->sku,
            ean: $variant->sku,
            imagePath: $variant->variantImages[0]->url ?? '',
            brand: $variant->product->brand[0]->title ?? '',
            vendors: $vendors ?? [],
            state: $variant->enabled ? Data::PRODUCT_STATE_ACTIVE : Data::PRODUCT_STATE_NOT_ACTIVE,
            description: $variant->title ? mb_strimwidth($variant->title, 0, 500, "...") : '',
            costPricePiece: $variant->costPrice ?? '',
            salesPricePerPiece: $variant->price ?? '',
        );
    }

    public static function fromEmpty() : ProductModel
    {
        return new ProductModel(
            productId: 0,
            variantId: 0,
            itemNumber: '',
            ean: '',
            imagePath: '',
            brand: '',
            vendors: [],
            state: '',
            description: '',
            costPricePiece: 0,
            salesPricePerPiece: 0,
        );
    }
}
