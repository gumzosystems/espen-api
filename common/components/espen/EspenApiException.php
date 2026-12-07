<?php

namespace common\components\espen;

use yii\base\Exception;

/**
 * Raised for any non-2xx answer (or transport failure) from the ESPEN API.
 * $statusCode is the upstream HTTP status, or 0 when the API was unreachable.
 */
class EspenApiException extends Exception
{
    /** @var int */
    public $statusCode = 0;

    /** @var array decoded JSON error body, when there was one */
    public $payload = [];

    public function __construct($message = '', $statusCode = 0, array $payload = [], $previous = null)
    {
        parent::__construct($message, (int)$statusCode, $previous);
        $this->statusCode = (int)$statusCode;
        $this->payload = $payload;
    }

    public function getName()
    {
        return 'ESPEN API error';
    }

    /** On a 400 the API lists the filters the dataset does support. */
    public function getSupportedFilters()
    {
        return isset($this->payload['supported_filters']) ? $this->payload['supported_filters'] : [];
    }
}
