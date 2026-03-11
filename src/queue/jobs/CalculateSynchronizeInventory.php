<?php

namespace QD\peakwms\queue\jobs;

use Craft;
use Exception;
use craft\queue\BaseJob;
use QD\peakwms\services\PeakAPI;
use craft\commerce\elements\Variant;
use QD\peakwms\queue\jobs\StockAdjust;
use craft\commerce\enums\InventoryUpdateQuantityType;

class CalculateSynchronizeInventory extends BaseJob
{
    public int $pageSize = 250;
    
    public function execute($queue): void
    {
        $peakWmsStock = PeakAPI::getStock($this->pageSize);
        $totalRecords = $peakWmsStock->totalRecords;
        $allStockData = $peakWmsStock->data;

        $numberOfPages = ceil($totalRecords / $this->pageSize);

        $lastRecord = end($peakWmsStock->data);
        $lastId = $lastRecord->id ?? null;
        if(!$lastId) {
            throw new \Exception('Failed to get last ID from PeakWMS stock data');
            return;
        }

        for ($i = 0; $i < $numberOfPages - 1; $i++) {
            $peakWmsStock = PeakAPI::getStock($this->pageSize, $lastId);
            $allStockData = array_merge($allStockData, $peakWmsStock->data);

            $lastRecord = end($peakWmsStock->data);
            if(!$lastRecord) {
                continue;
            }
            $lastId = $lastRecord->id;
        }

        $formattedStockData = $this->getFormattedStockData($allStockData);

        foreach ($formattedStockData as $stockData) {
            
            // Check if the variant exists in Craft CMS
            $variant = Variant::find()->sku($stockData['sku'])->one();
            if (!$variant) {
                continue;
            }

            // Check if the stock is already synchronized
            if ($variant->stock == $stockData['quantity']) {
                continue;
            }

            Craft::$app->getQueue()->push(new StockAdjust(
                [
                    'variantId' => $variant->id,
                    'adjustedQuantity' => $stockData['quantity'],
                    // When the stock is adjusted manually, we just want to set the stock to the new value
                    'adjustmentType' => InventoryUpdateQuantityType::SET
                ],
                4000
            ));
        }
    }

    private function getFormattedStockData($allStockData)
    {
        $formattedStockData = [];
        foreach ($allStockData as $stockData) {
            $itemNumber = $stockData->itemNumber;
            $quantity = $stockData->quantity;
        
            if (isset($formattedStockData[$itemNumber])) {
                // If the itemNumber already exists, add to the stock
                $formattedStockData[$itemNumber]['quantity'] += $quantity;
            } else {
                // If it's a new itemNumber, create a new entry
                $formattedStockData[$itemNumber] = [
                    'peakId' => $stockData->id,
                    'productId' => $stockData->productId,
                    'variantId' => $stockData->variantId,
                    'quantity' => $quantity,
                    'sku' => $itemNumber,
                ];
            }
        }

        return $formattedStockData;
    }

    protected function defaultDescription(): string
    {
        return "PeakWMS: Calculating stock synchronization";
    }
}
