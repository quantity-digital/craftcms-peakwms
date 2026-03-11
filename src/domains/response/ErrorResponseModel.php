<?php

namespace QD\peakwms\domains\response;

use craft\base\Model;

class ErrorResponseModel extends Model
{
    public function __construct(
        public readonly string $message,
        public readonly string $messageKey,
        public readonly string $errorCode,
        public readonly bool $translateParams
    ) {
    }

    public static function fromResponse(object $response)
    {
        return new ErrorResponseModel(
            message: $response->message ?? '',
            messageKey: $response->messageKey ?? '',
            errorCode: $response->errorCode ?? '',
            translateParams: $response->translateParams ?? false
        );
    }


    public static function fromValidationError(string $statusCode, string $message)
    {
        return new ErrorResponseModel(
            message: $message ?? '',
            messageKey: $statusCode ?? '',
            errorCode: $statusCode ?? '',
            translateParams: false
        );
    }


    public static function fromEmptyResponse(object $response)
    {
        return new ErrorResponseModel(
            message: $response->getStatusCode() ?? 'Something went wrong',
            messageKey: $response->messageKey ?? 'Something went wrong',
            errorCode: $response->getStatusCode() ?? '',
            translateParams: false
        );
    }
}
