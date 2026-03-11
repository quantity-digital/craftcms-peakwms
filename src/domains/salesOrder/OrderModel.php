<?php

namespace QD\peakwms\domains\salesOrder;

use QD\shop\config\Data;
use QD\vouchers\Vouchers;
use craft\commerce\elements\Order;
use QD\peakwms\domains\salesOrder\AddressModel;

class OrderModel
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $forwarderProductId,
        public readonly string $parcelShopId,
        public readonly string $orderNumber,
        public readonly AddressModel $billingAddress,
        public readonly AddressModel $shippingAddress,
        public readonly float $shippingCost,
        public readonly array $orderLines,
        public readonly string $salesCurrency,
        public readonly float $totalSalesPrice,
        public readonly string $webshopComment,
        public readonly string $orderDateTime,
    ) {}

    public static function fromOrder(Order $order): OrderModel
    {
        $lineItems = [];

        // *LINEITEMS
        foreach ($order->lineItems as $lineItem) {

            // Handle the case where the order has bundle products.
            if ($lineItem->purchasable->product->type->handle == Data::PRODUCT_TYPE_BUNDLE) {
                // If the product is a bundle, we need to get the products in the bundle
                // and create a new orderline for each product in the bundle
                $products = $lineItem->purchasable->product->bundleProducts->all();
                $count = count($products) ?? 1;
                foreach ($products as $index => $bundleVariant) {
                    $lineItems[] = LineItemModel::fromBundleLineItem($lineItem, $bundleVariant, $count, $index);
                }
                continue;
            }

            if ($lineItem->purchasable->product->type->handle == Data::PRODUCT_TYPE_VOUCHER) {
                $lineItems[] = LineItemModel::fromVoucherLineItem($lineItem);
                continue;
            }

            // If the product is a subscription, we skip it as it is not supported by PeakWMS
            if ($lineItem->purchasable->product->type->handle == Data::PRODUCT_TYPE_SUBSCRIPTION) continue;

            $lineItems[] = LineItemModel::fromLineItem($lineItem);
        }

        // *ADJUSTMENTS
        if ($order->circularPackaging) {
            $lineItems[] = LineItemModel::fromCircular();
        }

        $orderNotes = $order->orderNotes ?? '';
        $codeNotes = Vouchers::getInstance()->getShipmondo()->getVoucherCodesNotes($order);
        if ($codeNotes && $orderNotes) {
            $orderNotes .= ' ********************************** ';
            $order->orderNotes .= $codeNotes;
        }

        if ($codeNotes && !$orderNotes) {
            $order->orderNotes = $codeNotes;
        }

        // Set the forwarder product id based on the shipping method. 
        // ForwarderProductID is a required field in the PeakWMS API and will define the shippingmethod and label that is printed
        return new OrderModel(
            orderId: $order->id,
            forwarderProductId: $order->shippingMethod->id ?? '',
            parcelShopId: $order->servicePointId ?? '',
            orderNumber: $order->reference,
            billingAddress: AddressModel::fromAddress($order->billingAddress, $order),
            shippingAddress: AddressModel::fromAddress($order->shippingAddress, $order),
            shippingCost: $order->totalShippingCost,
            orderLines: $lineItems,
            salesCurrency: $order->currency ?? 'DKK',
            totalSalesPrice: $order->getTotal() ?? 0,
            webshopComment: $order->orderNotes ?? '',
            orderDateTime: $order->dateOrdered->format('Y-m-d\TH:i:s.v\Z'),
        );
    }

    public static function fromEmpty(): OrderModel
    {
        return new OrderModel(
            orderId: 0,
            forwarderProductId: '',
            parcelShopId: '',
            orderNumber: '',
            billingAddress: AddressModel::fromEmpty(),
            shippingAddress: AddressModel::fromEmpty(),
            shippingCost: 0,
            orderLines: [],
            salesCurrency: '',
            totalSalesPrice: 0,
            webshopComment: '',
            orderDateTime: '',
        );
    }
}
