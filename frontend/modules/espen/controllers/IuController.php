<?php

namespace frontend\modules\espen\controllers;

use common\components\espen\EspenApiException;
use common\components\espen\EspenClient;

/**
 * GET /data at implementation-unit level, one disease at a time. All of these are open to every key.
 * We address each dataset with table_name (from the guide's appendix) so there is no ambiguity
 * with the forecast / progress / MDA datasets that share disease=<x>&level=iu.
 */
class IuController extends BaseEndpointController
{
    /** disease => [label, table_name] */
    const DATASETS = [
        'lf' => ['Lymphatic filariasis', 'Afro_IU_LF_data'],
        'oncho' => ['Onchocerciasis', 'Afro_IU_Oncho_data'],
        'loa' => ['Loiasis', 'Afro_IU_Loa_data'],
        'sch' => ['Schistosomiasis', 'Afro_IU_SCH_data'],
        'sth' => ['Soil-transmitted helminthiasis', 'Afro_IU_STH_data'],
        'trachoma' => ['Trachoma', 'Afro_IU_Trachoma_data'],
        'coendemicity' => ['Co-endemicity', 'Afro_IU_Coendemicity_data'],
    ];

    protected function title()
    {
        return 'Implementation units (IU)';
    }

    protected function filterSpec()
    {
        $options = [];
        foreach (self::DATASETS as $disease => $def) {
            $options[$disease] = $def[0];
        }
        return [
            'disease' => ['label' => 'Disease', 'type' => 'select', 'options' => $options, 'required' => true],
            'iso2' => ['label' => 'Country', 'type' => 'country', 'required' => true],
            'year' => ['label' => 'Year', 'type' => 'year'],
        ];
    }

    protected function fetchRows(array $filters)
    {
        $disease = isset($filters['disease']) ? $filters['disease'] : '';
        if (!isset(self::DATASETS[$disease])) {
            throw new EspenApiException('Unknown disease.', 400);
        }
        // A country is mandatory for every dataset that has one; the API answers 400 without it.
        return $this->api()->dataAll(array_merge($filters, [
            'level' => 'iu',
            'table_name' => self::DATASETS[$disease][1],
        ]));
    }

    protected function autoload()
    {
        return false;
    }

    /** IU ids repeat across years, so the row id is IU + year. Column names are assumed (see README). */
    protected function idOf(array $row)
    {
        $iu = EspenClient::pick($row, ['IU_ID', 'iu_code']);
        $year = EspenClient::pick($row, ['Year']);
        if ($iu !== null && is_scalar($iu)) {
            return $iu . ($year !== null && is_scalar($year) ? '~' . $year : '');
        }
        return parent::idOf($row);
    }
}
