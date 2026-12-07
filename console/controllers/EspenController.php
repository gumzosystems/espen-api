<?php

namespace console\controllers;

use common\components\espen\EspenApiException;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Smoke test: php yii espen/probe [iso2]
 * Prints row counts and column names per endpoint so you can confirm the real response shapes
 * (the partner guide documents parameters, not response fields).
 */
class EspenController extends Controller
{
    /** @var int 1 = also print the first row of each endpoint (truncated) */
    public $sample = 0;

    public function options($actionID)
    {
        return array_merge(parent::options($actionID), ['sample']);
    }

    public function actionProbe($iso2 = 'GH')
    {
        $api = Yii::$app->espen;
        $calls = [
            'countries' => function () use ($api) { return $api->countries([], true); },
            'data_endpoints' => function () use ($api) { return $api->dataEndpoints(true); },
            'japs' => function () use ($api) { return $api->japs(['iso2' => 'GH'], true); },
            'shipments' => function () use ($api) { return $api->shipments(['country' => 'Ghana'], true); },
            'summary' => function () use ($api, $iso2) {
                return $api->dataAll(['disease' => 'all', 'level' => 'country', 'type' => 'summary', 'iso2' => $iso2], true);
            },
            'cartographies' => function () use ($api) {
                return $api->cartographies(['year' => 2024, 'admin_level' => 'admin0'], true);
            },
            'iu (lf)' => function () use ($api, $iso2) {
                return $api->dataAll(['disease' => 'lf', 'level' => 'iu', 'iso2' => $iso2, 'table_name' => 'Afro_IU_LF_data'], true);
            },
        ];

        $failed = 0;
        foreach ($calls as $name => $call) {
            try {
                $rows = $call();
                $cols = $rows ? array_slice(array_keys((array)$rows[0]), 0, 25) : [];
                $this->stdout(sprintf("%-16s %6d rows | %s\n", $name, count($rows), implode(', ', $cols)));
                if ($this->sample && $rows) {
                    $this->stdout('    sample: ' . mb_substr(json_encode($rows[0], JSON_UNESCAPED_UNICODE), 0, 400) . "\n");
                }
            } catch (EspenApiException $e) {
                $failed++;
                $this->stderr(sprintf("%-16s HTTP %d | %s", $name, $e->statusCode, $e->getMessage()));
                if ($e->getSupportedFilters()) {
                    $this->stderr(' | supported_filters: ' . json_encode($e->getSupportedFilters()));
                }
                $this->stderr("\n");
            }
        }
        // Does /japs page by default? (exactly 10 rows is suspicious)
        try {
            $default = count($api->japs([], true));
            $big = count($api->rows($api->get('/japs', ['limit' => 1000, 'offset' => 0], true)));
            $this->stdout("japs paging: default=$default, limit=1000 -> $big\n");
        } catch (EspenApiException $e) {
            $this->stdout('japs paging: HTTP ' . $e->statusCode . ' ' . $e->getMessage() . ' ' . json_encode($e->getSupportedFilters()) . "\n");
        }

        // Are IU rows really for one country, and is IU_ID + Year unique?
        try {
            $rows = $api->dataAll(['disease' => 'lf', 'level' => 'iu', 'iso2' => $iso2, 'table_name' => 'Afro_IU_LF_data']);
            $ids = $countries = $years = [];
            foreach ($rows as $r) {
                $ids[\common\components\espen\EspenClient::pick($r, ['IU_ID']) . '~' . \common\components\espen\EspenClient::pick($r, ['Year'])] = 1;
                $countries[\common\components\espen\EspenClient::pick($r, ['ADMIN0ISO2'])] = 1;
                $years[\common\components\espen\EspenClient::pick($r, ['Year'])] = 1;
            }
            $this->stdout(sprintf("iu check: %d rows, %d distinct IU_ID~Year, countries [%s], years %d\n",
                count($rows), count($ids), implode(',', array_keys($countries)), count($years)));
        } catch (EspenApiException $e) {
            $this->stdout('iu check: HTTP ' . $e->statusCode . ' ' . $e->getMessage() . "\n");
        }

        return $failed ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }
}
