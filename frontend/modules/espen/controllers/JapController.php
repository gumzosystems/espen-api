<?php

namespace frontend\modules\espen\controllers;

use yii\web\NotFoundHttpException;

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

    protected function idAttributes()
    {
        return ['id', 'slug', 'name'];
    }

    /** The API has a by-id endpoint, so use it instead of re-reading the list. */
    protected function findRecord($id, array $filters)
    {
        $jap = $this->api()->jap($id);
        if (!$jap) {
            throw new NotFoundHttpException('JAP not found.');
        }
        return $jap;
    }
}
