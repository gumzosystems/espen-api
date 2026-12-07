<?php

namespace frontend\modules\espen\controllers;

use common\components\espen\EspenClient;

/**
 * GET /data_endpoints: the 100+ datasets /data can serve and the permission each needs.
 * Doubles as a self-service "what can our key read?" page.
 */
class DatasetController extends BaseEndpointController
{
    protected function title()
    {
        return 'Dataset catalogue';
    }

    protected function fetchRows(array $filters)
    {
        $rows = [];
        foreach ($this->api()->dataEndpoints() as $row) {
            $row['access'] = $this->describeAccess(isset($row['required_roles']) ? $row['required_roles'] : []);
            $rows[] = $row;
        }
        return $rows;
    }

    /** A table can serve more than one dataset (type / sub_type differ), so the id is table~type~sub_type. */
    protected function idOf(array $row)
    {
        $parts = [];
        foreach (['table', 'type', 'sub_type'] as $k) {
            $v = EspenClient::pick($row, [$k]);
            if ($v !== null && $v !== '') {
                $parts[] = $v;
            }
        }
        return $parts ? implode('~', $parts) : parent::idOf($row);
    }

    /** required_roles: [] open; [[]] nobody; otherwise a key needs one permission from EVERY group. */
    private function describeAccess($roles)
    {
        if (empty($roles)) {
            return 'Open';
        }
        $groups = [];
        foreach ($roles as $group) {
            if (empty($group)) {
                return 'Not available to any key';
            }
            $groups[] = implode(' or ', (array) $group);
        }
        return 'Needs ' . implode(' AND ', $groups);
    }
}
