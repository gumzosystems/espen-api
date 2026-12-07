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
    public function actionProbe($iso2 = 'GH')
    {
        $api = Yii::$app->espen;
        $calls = [
            'countries' => function () use ($api) { return $api->countries([], true); },
            'data_endpoints' => function () use ($api) { return $api->dataEndpoints(true); },
            'japs' => function () use ($api) { return $api->japs(['iso2' => 'GH'], true); },
            'shipments' => function () use ($api) { return $api->shipments(['country' => 'Ghana'], true); },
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
            } catch (EspenApiException $e) {
                $failed++;
                $this->stderr(sprintf("%-16s HTTP %d | %s", $name, $e->statusCode, $e->getMessage()));
                if ($e->getSupportedFilters()) {
                    $this->stderr(' | supported_filters: ' . json_encode($e->getSupportedFilters()));
                }
                $this->stderr("\n");
            }
        }
        return $failed ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }
}
