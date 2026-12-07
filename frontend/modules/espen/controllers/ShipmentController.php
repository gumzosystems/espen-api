<?php

namespace frontend\modules\espen\controllers;

/** GET /shipments: medicine shipments (country, year, status, po_number). */
class ShipmentController extends BaseEndpointController
{
    protected function title()
    {
        return 'Medicine shipments';
    }

    protected function filterSpec()
    {
        return [
            'country' => ['label' => 'Country', 'type' => 'country_name'],
            'year' => ['label' => 'Year', 'type' => 'year'],
            'status' => ['label' => 'Status', 'type' => 'text'],
            'po_number' => ['label' => 'PO number', 'type' => 'text'],
        ];
    }

    protected function fetchRows(array $filters)
    {
        return $this->api()->shipments($filters);
    }

    protected function idAttributes()
    {
        return []; // no id column, and a PO can span several drugs, so the base class hashes the whole row
    }

    protected function autoload()
    {
        return false;
    }
}
