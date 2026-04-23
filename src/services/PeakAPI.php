<?php

namespace QD\peakwms\services;

use craft\helpers\App;
use GuzzleHttp\Client;
use craft\base\Component;
use GuzzleHttp\Exception\ClientException;
use QD\peakwms\domains\product\ProductModel;
use QD\peakwms\domains\response\ErrorResponseModel;
use QD\peakwms\domains\salesOrder\OrderModel;

class ApiClient
{
    public array $options;
    public readonly Client $client;
    private string $baseUri = 'https://api.peakwms.com/api/integration/v1';

    public function __construct()
    {
        $this->options = [
            'headers' => [
                'Authorization' => 'Bearer ' . App::env('PEAKWMS_API_KEY'),
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]
        ];
        $this->client = new Client([
            'base_uri' => 'https://api.peakwms.com/api/integration/v1',
        ]);
    }

    public function getBaseUri()
    {
        return $this->baseUri;
    }
}

class PeakAPI
{
    //* Util actions ========================================
    public static function pingApi()
    {
        $apiClient = new ApiClient();


        try {
            $response = $apiClient->client->get($apiClient->getBaseUri() . '/ping', $apiClient->options);
            return $response;
        } catch (ClientException $e) {
            $response = $e->getResponse();
            $responseBodyAsString = json_decode($response->getBody()->getContents());

            return ErrorResponseModel::fromResponse($responseBodyAsString);
        }
    }

    //* Webhook actions ========================================
    public static function getWebhooks()
    {
        $apiClient = new ApiClient();

        try {
            //Get
            $response = $apiClient->client->get($apiClient->getBaseUri() . '/webhook', $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function createWebhook($webhookInformation)
    {
        $apiClient = new ApiClient();
        $apiClient->options['json'] = $webhookInformation;

        try {
            //Post
            $response = $apiClient->client->post($apiClient->getBaseUri() . '/webhook', $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function deleteWebhook(string $webhookId)
    {
        $apiClient = new ApiClient();

        try {
            //Post
            $response = $apiClient->client->delete(
                $apiClient->getBaseUri() . "/webhook/$webhookId", 
                $apiClient->options
            );
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    //* Product actions ========================================

    public static function getProduct($productSku)
    {
        $apiClient = new ApiClient();

        try {
            //Get
            $response = $apiClient->client->get($apiClient->getBaseUri() . '/product/sku/' . $productSku, $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function createProduct(ProductModel $product)
    {
        $apiClient = new ApiClient();
        $apiClient->options['json'] = $product;

        try {
            //Post
            $response = $apiClient->client->post($apiClient->getBaseUri() . '/product', $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function updateProduct(ProductModel $product)
    {
        $apiClient = new ApiClient();
        $apiClient->options['json'] = $product;

        try {
            //Put
            $response = $apiClient->client->put($apiClient->getBaseUri() . '/product', $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    // When deleting a product in PeakWMS, the product is not actually deleted.
    // The product integration is only deleted and can be re-newed.
    public static function deleteProduct(int $productId, int $variantId)
    {
        $apiClient = new ApiClient();

        try {
            //Post
            $response = $apiClient->client->delete(
                $apiClient->getBaseUri() . "/product/$productId/$variantId", 
                $apiClient->options
            );
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    //* Order actions ========================================

    public static function getSalesOrder(string $orderId)
    {
        $apiClient = new ApiClient();

        try {
            //Get
            $response = $apiClient->client->get($apiClient->getBaseUri() . '/salesOrder/' . $orderId, $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function createSalesOrder(OrderModel $order): object
    {
        $apiClient = new ApiClient();
        $apiClient->options['json'] = $order;

        
        try {
            //Post
            $response = $apiClient->client->post($apiClient->getBaseUri() . '/salesOrder', $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function updateSalesOrder(OrderModel $order)
    {
        $apiClient = new ApiClient();
        $apiClient->options['json'] = $order;

        try {
            //Put
            $response = $apiClient->client->put(
                $apiClient->getBaseUri() . '/salesOrder/' . $order->orderId, 
                $apiClient->options
            );
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function cancelSalesOrder(string $orderId)
    {
        $apiClient = new ApiClient();

        try {
            //Put
            $response = $apiClient->client->put(
                $apiClient->getBaseUri() . '/salesOrder/' . $orderId . '/cancel', 
                $apiClient->options
            );
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function handleApiErrorResponse($response): ErrorResponseModel
    {
        $responseBodyAsString = json_decode($response->getBody()->getContents());

        if (!$responseBodyAsString) {
            return ErrorResponseModel::fromEmptyResponse($response);
        }

        if (isset($responseBodyAsString->errors) && $responseBodyAsString->errors) {
            return ErrorResponseModel::fromValidationError($response->getStatusCode(), json_encode($responseBodyAsString));
        }

        return ErrorResponseModel::fromResponse($responseBodyAsString);
    }

    //* Adjustment actions ========================================
    
    public static function getAdjustmentReasons()
    {
        $apiClient = new ApiClient();

        try {
            //Get
            $response = $apiClient->client->get($apiClient->getBaseUri() . '/adjustmentReason', $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    //* Inventory actions ========================================
    public static function getStock(int $pageSize = 250, int $lastId = null)
    {
        $apiClient = new ApiClient();
        $apiClient->options['query'] = [
            'pageSize' => $pageSize,
            'lastId' => $lastId,
        ];

        try {
            //Get
            $response = $apiClient->client->get($apiClient->getBaseUri() . '/stock/keySet', $apiClient->options);
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }

    public static function adjustStockInStore(string $sku, int $adjustedQuantity)
    {
        $payload = [
          'adjustedQuantity'   => $adjustedQuantity,
          'warehouseHostId'    => 1001,
          'adjustmentReasonId' => 10147,
        ];
        $apiClient = new ApiClient();
        $apiClient->options['json'] = $payload;

        try {
            //Put
            $response = $apiClient->client->post(
              $apiClient->getBaseUri() . '/stock/' . $sku . '/adjustStockInStore', 
              $apiClient->options
            );
            return json_decode($response->getBody()->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            return self::handleApiErrorResponse($response);
        }
    }
}