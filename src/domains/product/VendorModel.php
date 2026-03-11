<?php

namespace QD\peakwms\domains\product;

use craft\elements\Entry;
use QD\peakwms\plugin\Data;

class VendorModel
{
    public function __construct(
        public readonly string $name,
        public readonly string $vendorName,
        public readonly string $vendorItemNumber,
    ) {
    }

    public static function fromCategory(Entry $vendor) : VendorModel
    {
        return new VendorModel(
            name: $vendor->title,
            vendorName: $vendor->title,
            vendorItemNumber: $vendor->id,
        );
    }

    public static function fromEmpty() : VendorModel
    {
        return new VendorModel(
            name: '',
            vendorName: '',
            vendorItemNumber: '',
        );
    }
}
