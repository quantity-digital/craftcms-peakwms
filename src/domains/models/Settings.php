<?php

namespace QD\peakwms\domains\models;

use craft\base\Model;
use craft\commerce\Plugin as Commerce;

class Settings extends Model
{
    public array $orderStatusesToPush  = [];
    public array $orderStatusesToUpdate  = [];
    public array $cancelledStatus  = [];
    public array $packedStatus  = [];
    public array $posStatus  = [];

    /**
     * @return array
     */
    public function getOrderStatuses(): array
    {
        $orderStatuses = Commerce::getInstance()->getOrderStatuses()->getAllOrderStatuses();
        $options = [];
        foreach ($orderStatuses as $orderStatus) {
            $options[] = ['label' => $orderStatus->name, 'value' => $orderStatus->handle];
        }

        return $options;
    }
}
