<?php

namespace common\components\espen;

use Yii;
use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\caching\CacheInterface;
use yii\di\Instance;
use yii\httpclient\Client;
use yii\httpclient\Exception as HttpClientException;

/**
 * Thin, cached, read-only client for the ESPEN API (https://espenjapapi.afro.who.int/api).
 *
 * Usage: Yii::$app->espen->countries(); Yii::$app->espen->dataAll([...]);
 */
class EspenClient extends Component
{
    public $baseUrl = 'https://espenjapapi.afro.who.int/api';
    public $apiKey;
    /** @var int seconds */
    public $timeout = 60;
    /** @var string|CacheInterface|false cache component id, or false to disable */
    public $cache = 'cache';
    /** @var int seconds; ESPEN says once a day is plenty for the same data */
    public $cacheTtl = 21600;
    /** @var int rows per request when paging /data */
    public $pageSize = 1000;
    /** @var int safety stop when paging */
    public $maxRows = 250000;
    /** @var int retries for network errors and 5xx */
    public $retries = 2;
    /** @var string|null path to a PEM CA bundle for TLS verification; null = PHP/curl default */
    public $caBundle;
    /** @var bool keep true. false disables certificate checks and exposes the key to interception (local dev only). */
    public $verifySsl = true;

    private $_http;

    public function init()
    {
        parent::init();
        if (empty($this->apiKey)) {
            throw new InvalidConfigException('ESPEN API key is empty. Set ESPEN_API_KEY in .env.');
        }
        if (!$this->verifySsl && defined('YII_ENV_PROD') && YII_ENV_PROD) {
            throw new InvalidConfigException('ESPEN verifySsl cannot be disabled when YII_ENV is prod.');
        }
        if ($this->cache) {
            $this->cache = Instance::ensure($this->cache, CacheInterface::class);
        }
    }

    // ---------------------------------------------------------------- endpoints

    /** GET /data_endpoints: which datasets exist and what permission each needs. */
    public function dataEndpoints($refresh = false)
    {
        return $this->rows($this->get('/data_endpoints', [], $refresh));
    }

    /** GET /data, one page only (pass limit/offset yourself). */
    public function data(array $params, $refresh = false)
    {
        return $this->rows($this->get('/data', $params, $refresh));
    }

    /**
     * GET /data, following limit/offset until a short page comes back.
     * Cached as one assembled result.
     */
    public function dataAll(array $params, $refresh = false)
    {
        $params = $this->clean($params);
        unset($params['limit'], $params['offset']);
        $key = $this->cacheKey('data-all', $params);

        if (!$refresh && ($hit = $this->cacheGet($key)) !== false) {
            return $hit;
        }

        $rows = [];
        $offset = 0;
        do {
            $page = $this->rows($this->request('/data', array_merge($params, [
                'limit' => $this->pageSize,
                'offset' => $offset,
            ])));
            $rows = array_merge($rows, $page);
            $offset += $this->pageSize;
            if (count($rows) >= $this->maxRows) {
                Yii::warning('ESPEN /data paging stopped at maxRows=' . $this->maxRows, __METHOD__);
                break;
            }
        } while (count($page) === $this->pageSize);

        $this->cacheSet($key, $rows);
        return $rows;
    }

    /** GET /countries. The payload is an object; the country rows sit under its `countries` key. */
    public function countries(array $filters = [], $refresh = false)
    {
        $payload = $this->get('/countries', $filters, $refresh);
        if (is_array($payload) && isset($payload['countries']) && is_array($payload['countries'])) {
            return $this->rows($payload['countries']);
        }
        return $this->rows($payload);
    }

    public function japs(array $filters = [], $refresh = false)
    {
        return $this->rows($this->get('/japs', $filters, $refresh));
    }

    /** GET /japs/{id}; id may be numeric or a slug such as ghana-2026. */
    public function jap($idOrSlug, $refresh = false)
    {
        $rows = $this->rows($this->get('/japs/' . rawurlencode((string)$idOrSlug), [], $refresh));
        return isset($rows[0]) ? $rows[0] : [];
    }

    public function shipments(array $filters = [], $refresh = false)
    {
        return $this->rows($this->get('/shipments', $filters, $refresh));
    }

    public function cartographies(array $filters = [], $refresh = false)
    {
        return $this->rows($this->get('/cartographies', $filters, $refresh));
    }

    /** GET /maps: returns the raw {categories, geojson} payload. */
    public function maps(array $params, $refresh = false)
    {
        return $this->get('/maps', $params, $refresh);
    }

    /** [iso2 => "Name (ISO2)"] for dropdowns. */
    public function countryOptions()
    {
        $out = [];
        foreach ($this->countries() as $row) {
            $iso = static::pick($row, ['iso2']);
            $name = static::pick($row, ['country', 'name']);
            if ($iso) {
                $out[$iso] = $name ? "$name ($iso)" : $iso;
            }
        }
        asort($out);
        return $out;
    }

    /** [name => name] for filters the API takes by country name (shipments, cartographies). */
    public function countryNameOptions()
    {
        $out = [];
        foreach ($this->countries() as $row) {
            $name = static::pick($row, ['country', 'name']);
            if ($name) {
                $out[$name] = $name;
            }
        }
        ksort($out);
        return $out;
    }

    // ---------------------------------------------------------------- plumbing

    /** Cached GET returning the decoded JSON payload. */
    public function get($path, array $params = [], $refresh = false)
    {
        $params = $this->clean($params);
        $key = $this->cacheKey($path, $params);

        if (!$refresh && ($hit = $this->cacheGet($key)) !== false) {
            return $hit;
        }
        $payload = $this->request($path, $params);
        $this->cacheSet($key, $payload);
        return $payload;
    }

    /**
     * Normalise a payload to a list of rows. /data returns a bare array; for the other
     * endpoints we also accept {data: [...]} and a single object (VERIFY with `yii espen/probe`).
     */
    public function rows($payload)
    {
        if (!is_array($payload) || $payload === []) {
            return [];
        }
        if (self::isList($payload)) {
            return $payload;
        }
        if (isset($payload['data']) && is_array($payload['data']) && count($payload) <= 4) {
            $inner = $payload['data'];
            return $inner === [] ? [] : (self::isList($inner) ? $inner : [$inner]);
        }
        return [$payload];
    }

    private static function isList(array $a)
    {
        return $a === [] || array_keys($a) === range(0, count($a) - 1);
    }

    /** Case-insensitive first-match lookup, because column casing varies per dataset. */
    public static function pick(array $row, array $names)
    {
        $lower = array_change_key_case($row, CASE_LOWER);
        foreach ($names as $name) {
            $k = strtolower($name);
            if (isset($lower[$k])) {
                return $lower[$k];
            }
        }
        return null;
    }

    private function request($path, array $params)
    {
        $params['api_key'] = $this->apiKey;
        $attempt = 0;

        while (true) {
            try {
                $response = $this->http()->get($path, $params)->send();
            } catch (HttpClientException $e) {
                if (++$attempt > $this->retries) {
                    throw new EspenApiException('ESPEN API unreachable: ' . $this->scrub($e->getMessage()), 0, [], $e);
                }
                usleep(250000 * $attempt);
                continue;
            }

            $code = (int)$response->statusCode;
            if ($code >= 500 && ++$attempt <= $this->retries) {
                usleep(250000 * $attempt);
                continue;
            }

            if ($response->isOk) {
                return $response->data;
            }

            try {
                $payload = is_array($response->data) ? $response->data : [];
            } catch (\Throwable $e) {
                $payload = [];
            }
            throw new EspenApiException($this->errorMessage($code, $payload), $code, $payload);
        }
    }

    private function errorMessage($code, array $payload)
    {
        $detail = isset($payload['error']) && is_string($payload['error']) ? $payload['error'] : '';
        switch ($code) {
            case 400:
                return $detail ?: 'A required filter is missing or not supported by this dataset.';
            case 401:
                return 'ESPEN API key is missing or not recognised.';
            case 403:
                return $detail ?: 'Access denied. This data needs a permission on the API key.';
            case 404:
                return 'No ESPEN dataset matches that combination.';
            default:
                return "ESPEN API returned HTTP $code.";
        }
    }

    private function http()
    {
        if ($this->_http === null) {
            $options = ['timeout' => $this->timeout];
            if ($this->caBundle) {
                $options[CURLOPT_CAINFO] = $this->caBundle;
            }
            if (!$this->verifySsl) {
                Yii::warning('ESPEN TLS verification is DISABLED.', __METHOD__);
                $options[CURLOPT_SSL_VERIFYPEER] = false;
                $options[CURLOPT_SSL_VERIFYHOST] = 0;
            }
            $this->_http = new Client([
                'baseUrl' => rtrim($this->baseUrl, '/'),
                'transport' => 'yii\httpclient\CurlTransport',
                'requestConfig' => [
                    'headers' => ['Accept' => 'application/json'],
                    'options' => $options,
                ],
                'responseConfig' => ['format' => Client::FORMAT_JSON],
            ]);
        }
        return $this->_http;
    }

    private function clean(array $params)
    {
        unset($params['api_key']);
        $params = array_filter($params, function ($v) {
            return $v !== null && $v !== '';
        });
        ksort($params);
        return $params;
    }

    /** The key fingerprint keeps caches apart if the key (and its permissions) is replaced. */
    private function cacheKey($scope, array $params)
    {
        return ['espen', substr(sha1($this->apiKey), 0, 8), $scope, $params];
    }

    private function cacheGet($key)
    {
        return $this->cache ? $this->cache->get($key) : false;
    }

    private function cacheSet($key, $value)
    {
        if ($this->cache) {
            $this->cache->set($key, $value, $this->cacheTtl);
        }
    }

    private function scrub($text)
    {
        return preg_replace('/api_key=[^&\s]+/i', 'api_key=***', (string)$text);
    }
}
