<?php

namespace frontend\modules\espen\controllers;

use common\components\espen\EspenClient;

/**
 * GET /data?disease=all&level=country&type=summary (table Afro_Country_Summary_NTDs).
 * Open to every key; a country is mandatory, exactly as in the guide's example.
 */
class SummaryController extends BaseEndpointController
{
    protected function title()
    {
        return 'Country summary';
    }

    protected function filterSpec()
    {
        return [
            'iso2' => ['label' => 'Country', 'type' => 'country', 'required' => true],
            'year' => ['label' => 'Year', 'type' => 'year'],
        ];
    }

    protected function fetchRows(array $filters)
    {
        return $this->api()->dataAll(array_merge($filters, [
            'disease' => 'all',
            'level' => 'country',
            'type' => 'summary',
        ]));
    }

    protected function autoload()
    {
        return false;
    }

    /** One row per country and year. The catalogue names the columns ADMIN0ISO2 and Year. */
    protected function idOf(array $row)
    {
        $iso = EspenClient::pick($row, ['ADMIN0ISO2', 'iso2']);
        $year = EspenClient::pick($row, ['Year']);
        if ($iso !== null && is_scalar($iso)) {
            return $iso . ($year !== null && is_scalar($year) ? '~' . $year : '');
        }
        return parent::idOf($row);
    }
}
