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
            'country' => ['label' => 'Country (name)', 'type' => 'text'],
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
        return ['id', 'po_number'];
    }

    protected function autoload()
    {
        return false;
    }
}
