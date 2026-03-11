<?php


namespace QD\peakwms\controllers;

use Craft;
use craft\web\Controller;
use QD\peakwms\services\PeakAPI;
use craft\commerce\elements\Order;
use craft\commerce\elements\Variant;
use QD\peakwms\services\QueueService;
use QD\peakwms\services\WebhookService;
use QD\peakwms\queue\jobs\SynchronizeProduct;
use QD\peakwms\domains\response\ErrorResponseModel;
use QD\peakwms\queue\jobs\CalculateSynchronizeInventory;

class ApiController extends Controller
{
    public function beforeAction($action): bool
    {
        // $this->requireAdmin();
        return parent::beforeAction($action);
    }

    public function actionSyncOrder($id)
    {
        if (!$id) return false;
        $order = Order::find()->id($id)->one();

        if(!$order) return false;
        QueueService::syncSalesOrder($order->id);
        
        return true;
    }

    public function actionSyncProducts()
    {
        $createWebhooksResponse = WebhookService::createWebhooks();

        // Failed to create one or more webhooks
        if ($createWebhooksResponse instanceof ErrorResponseModel) {
            $this->setFailFlash($createWebhooksResponse->message);
            return;
        }

        try {
            $variants = Variant::find()->ids();

            foreach ($variants as $variantId) {
                //Push queue job to add or update peakWMS product
                Craft::$app->getQueue()->push(new SynchronizeProduct(['variantId' => $variantId]));
            }

            return true;
        } catch (\Throwable $th) {
            $this->setFailFlash("Failed to start all product synchronizations to PeakWMS");
            throw $th;
        }

        $this->setSuccessFlash(Craft::t('site', 'Succefully started product synchronization to PeakWMS'));
    }

    public function actionPingApi()
    {
        $response = PeakAPI::pingApi();
        if ($response instanceof ErrorResponseModel) {
            $this->setFailFlash($response->message);
            return true;
        }

        $this->setSuccessFlash(Craft::t('site', 'Succefully connected to PeakWMS API'));
    }

    public function actionSyncStock()
    {
        try {
            Craft::$app->getQueue()->push(new CalculateSynchronizeInventory([
                'pageSize' => 250,
            ], 4000));

            return true;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function actionGetPeakStockExport()
    {
        $variants = Variant::find()->all();

        $csvArray[] = [
            'SKU',
            'Stock',
            'Bin',
        ];

        foreach ($variants as $variant) {
            $csvArray[] = [
                $variant->sku,
                $variant->stock,
                $variant->bin,
            ];
        }

        $filename = 'peakwms_stock_export_' . date('Y-m-d') . '.csv';
        $fh = fopen('php://output', 'w');
        ob_start();

        foreach ($csvArray as $fields) {
            fputcsv($fh, $fields);
        }

        fclose($fh);

        $string = ob_get_clean();
        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
        header("Content-type: text/csv");
        header("Content-Disposition: attachment; filename=$filename");
        exit($string);
    }
}
