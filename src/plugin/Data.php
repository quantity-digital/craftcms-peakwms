<?php

namespace QD\peakwms\plugin;

use Craft;

abstract class Data
{
    //API statuses
    const SUCCESS_STATUS = 200;

    //PeakWMS product states
    const PRODUCT_STATE_ACTIVE = 0;
    const PRODUCT_STATE_PARTLY_ACTIVE = 1;
    const PRODUCT_STATE_NOT_ACTIVE = 2;

    //PeakWMS order statuses
    const STATUS_OPEN = 'Open';
    const STATUS_ON_HOLD = 'On hold';
    const STATUS_PACKED = 'Packed';
    const STATUS_EXPEDITED = 'Expedited';
    const STATUS_CANCELLED = 'Cancelled';

    //PeakWMS adjustment types
    const ADJUSTMENT_TYPE_SYNC = 'Sync';

    //PEAKWMS webhook objects
    const WEBHOOK_STOCK_ADJUST = [
        'name' => 100,
        'url' => 'webhook/v1/peakwms/webhook/stock-adjust'
    ];
    const WEBHOOK_PICK_ORDER_PACKED = [
        'name' => 102,
        'url' => 'webhook/v1/peakwms/webhook/pick-order-packed'
    ];

    const WEBHOOK_ORDER_REFUNDED = [
        'name' => 104,
        'url' => 'webhook/v1/peakwms/webhook/order-refunded'
    ];

    //Array of all PEAKWMS webhooks
    const WEBHOOKS_ARRAY = [self::WEBHOOK_STOCK_ADJUST, self::WEBHOOK_PICK_ORDER_PACKED, self::WEBHOOK_ORDER_REFUNDED];

    //Static product/variant ids
    const CIRCULAR_PACKAGING_PRODUCT_ID = 're-zip-product-id';
    const CIRCULAR_PACKAGING_VARIANT_ID = 're-zip-variant-id';

    const VOUCHER_PRODUCT_ID = 'voucher-product-id';
    const VOUCHER_VARIANT_ID = 'voucher-variant-id';

}
