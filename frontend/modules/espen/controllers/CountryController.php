<?php

namespace frontend\modules\espen\controllers;

use common\components\espen\EspenClient;

/** GET /countries: ISO2 codes plus endemicity and programme status by disease. Open to every key. */
class CountryController extends BaseEndpointController
{
    protected function title()
    {
        return 'Countries';
    }

    protected function filterSpec()
    {
        return ['year' => ['label' => 'Year', 'type' => 'year']];
    }

    protected function fetchRows(array $filters)
    {
        return $this->api()->countries($filters);
    }

    /** Rows are one per country per year, so the id is iso2~year. */
    protected function idOf(array $row)
    {
        $iso = EspenClient::pick($row, ['iso2']);
        $year = EspenClient::pick($row, ['year']);
        return $iso !== null ? $iso . ($year !== null ? '~' . $year : '') : parent::idOf($row);
    }
}
