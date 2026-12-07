<?php

namespace frontend\modules\espen\controllers;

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

    protected function idAttributes()
    {
        return ['iso2'];
    }
}
