<?php

namespace QD\peakwms\domains\salesOrder;

use QD\peakwms\plugin\Data;
use craft\commerce\models\LineItem;
use craft\commerce\elements\Variant;
use QD\frontend\viewmodels\global\GlobalRepository;


class LineItemModel
{
    public function __construct(
        public readonly string $orderLineId,
        public readonly string $quantityRequested,
        public readonly string $productId,
        public readonly string $variantId,
        public readonly float $salesPricePiece,
    ) {}

    public static function fromLineItem(LineItem $lineItem): LineItemModel
    {
        return new LineItemModel(
            orderLineId: (string)$lineItem->id ?? '',
            quantityRequested: (string)$lineItem->qty ?? '',
            productId: (string)$lineItem->snapshot['product']['id'] ?? '',
            variantId: (string)$lineItem->purchasableId ?? '',
            salesPricePiece: $lineItem->salePrice ?? $lineItem->price,
        );
    }

    public static function fromVoucherLineItem(LineItem $lineItem): LineItemModel
    {
        return new LineItemModel(
            orderLineId: (string)$lineItem->id ?? '',
            quantityRequested: (string)$lineItem->qty ?? '',
            productId: Data::VOUCHER_PRODUCT_ID,
            variantId: Data::VOUCHER_VARIANT_ID,
            salesPricePiece: $lineItem->salePrice ?? $lineItem->price,
        );
    }

    public static function fromBundleLineItem(LineItem $lineItem, Variant $bundleVariant, int $count, int $index): LineItemModel
    {
        $exVatPrice = $lineItem->total - $lineItem->tax;
        $exVatUnitPrice = $exVatPrice / $count;

        return new LineItemModel(
            orderLineId: (string)$lineItem->id ? $lineItem->id . '-' . ($index + 1) : '',
            quantityRequested: (string)$lineItem->qty ?? '',
            productId: (string)$bundleVariant->product->id  ?? '',
            variantId: (string)$bundleVariant->id ?? '',
            salesPricePiece: $exVatUnitPrice,
        );
    }

    public static function fromCircular(): LineItemModel
    {
        $global = GlobalRepository::commerce();

        return new LineItemModel(
            orderLineId: Data::CIRCULAR_PACKAGING_VARIANT_ID,
            quantityRequested: 1,
            productId: Data::CIRCULAR_PACKAGING_PRODUCT_ID,
            variantId: Data::CIRCULAR_PACKAGING_VARIANT_ID,
            salesPricePiece: $global->circularPackagingCost,
        );
    }

    public static function fromEmpty(): LineItemModel
    {
        return new LineItemModel(
            orderLineId: '',
            quantityRequested: '',
            productId: '',
            variantId: '',
            salesPricePiece: 0
        );
    }
}
