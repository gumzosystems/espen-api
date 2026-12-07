<?php

namespace frontend\modules\espen\controllers;

/**
 * GET /cartographies: administrative boundaries and implementation units for a year
 * (names, codes, population). `iu_code` matches the IU identifiers in the Data API.
 * Boundaries (geojson=true) are deliberately never requested here: responses are very large.
 */
class CartographyController extends BaseEndpointController
{
    protected function title()
    {
        return 'Boundaries (cartographies)';
    }

    protected function filterSpec()
    {
        return [
            'year' => ['label' => 'Year', 'type' => 'year', 'required' => true],
            'admin_level' => ['label' => 'Level', 'type' => 'select', 'options' => [
                'admin0' => 'Country (admin0)',
                'admin1' => 'Admin 1',
                'admin2' => 'Admin 2',
                'admin3' => 'Admin 3',
                'iu' => 'Implementation unit',
            ]],
            'admin0' => ['label' => 'Country', 'type' => 'country_name'],
            'iu_code' => ['label' => 'IU code', 'type' => 'text'],
        ];
    }

    protected function fetchRows(array $filters)
    {
        return $this->api()->cartographies($filters);
    }

    /** Rows without any of these (e.g. admin0/admin1 rows) get a row-hash id from the base class. */
    protected function idAttributes()
    {
        return ['iu_code', 'code', 'id'];
    }

    protected function autoload()
    {
        return false;
    }
}
