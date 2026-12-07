<?php

namespace frontend\modules\espen\controllers;

use common\components\espen\EspenApiException;

/** GET /japs and /japs/{id}: Joint Application Packages and the status of their files. */
class JapController extends BaseEndpointController
{
    protected function title()
    {
        return 'Joint Application Packages (JAPs)';
    }

    protected function filterSpec()
    {
        return [
            'iso2' => ['label' => 'Country', 'type' => 'country'],
            'year' => ['label' => 'Year', 'type' => 'year'],
            'status' => ['label' => 'Status', 'type' => 'text'],
        ];
    }

    protected function fetchRows(array $filters)
    {
        return $this->api()->japs($filters);
    }

    /** Links and file lists are unreadable in a grid; they are on the view page. */
    protected function hiddenColumns()
    {
        return ['*url', 'epirfs'];
    }

    protected function idAttributes()
    {
        return ['id', 'slug', 'name'];
    }

    /** The API has a by-id endpoint, so use it; fall back to the cached list if it answers 404. */
    protected function findRecord($id, array $filters)
    {
        try {
            $jap = $this->api()->jap($id);
            if ($jap) {
                return $jap;
            }
        } catch (EspenApiException $e) {
            if ($e->statusCode !== 404) {
                throw $e;
            }
        }
        return parent::findRecord($id, $filters);
    }
}
