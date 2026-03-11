<?php

namespace QD\peakwms\domains\salesOrder;

use QD\order\plugin\Data;
use craft\elements\Address;
use craft\commerce\elements\Order;
use craft\commerce\Plugin as Commerce;

class AddressModel
{
    public function __construct(
        public readonly string $customerName,
        public readonly string $address1,
        public readonly string $postalCode,
        public readonly string $city,
        public readonly string $country,
        public readonly string $email,
        public readonly string $phone
    ) {
    }

    public static function fromAddress(Address $address, Order $order): AddressModel
    {
        $shippingGroup = $order->shippingMethod ? $order->shippingMethod->getShippingGroup() : null;
        $addressFullName = $address->fullName;
        if ($shippingGroup == Data::SHIPPING_GROUP_STORAGE) {
            $storeAddress = Commerce::getInstance()->getStores()->getStoreBySiteId($order->orderSiteId)->getSettings()->locationAddress;
            $address = $storeAddress ?: $address;
        }

        //PeakWMS requires addressLine1, postalCode and locality to be set
        // If not set, we will use '---' as a placeholder
        return new AddressModel(
            customerName: $addressFullName ?? '---',
            address1: $address->addressLine1 ?? '---',
            postalCode: $address->postalCode ?? '---',
            city: $address->locality ?? '---',
            country: $address->countryCode ?? '',
            email: $order->email ?? '',
            phone: $address->phone ?? ''
        );
    }

    public static function fromEmpty(): AddressModel
    {
        return new AddressModel(
            customerName: '',
            address1: '',
            postalCode: '',
            city: '',
            country: '',
            email: '',
            phone: ''
        );
    }
}
