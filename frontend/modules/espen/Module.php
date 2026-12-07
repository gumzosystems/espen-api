<?php

namespace frontend\modules\espen;

/**
 * ESPEN data browser. Routes: /espen/{country,summary,iu,jap,shipment,cartography,dataset}
 */
class Module extends \yii\base\Module
{
    public $controllerNamespace = 'frontend\modules\espen\controllers';
    public $defaultRoute = 'country';

    /**
     * ESPEN data is shared under agreements (see "Access permissions" in the partner guide),
     * so the browser is login-only by default. Set false only if your agreement allows public display.
     */
    public $requireLogin = true;

    /** Single source for the home page cards and the navbar dropdown. Add new controllers here. */
    public static function endpoints()
    {
        return [
            [
                'route' => ['/espen/country/index'],
                'title' => 'Countries',
                'description' => 'Endemicity and programme status by disease, per country and year.',
                'source' => 'GET /countries',
            ],
            [
                'route' => ['/espen/summary/index'],
                'title' => 'Country summary',
                'description' => 'Headline NTD summary per country and year, across all diseases.',
                'source' => 'GET /data (disease=all, level=country, type=summary)',
            ],
            [
                'route' => ['/espen/iu/index'],
                'title' => 'Implementation units',
                'description' => 'IU-level data for LF, oncho, loiasis, SCH, STH, trachoma and co-endemicity.',
                'source' => 'GET /data (level=iu)',
            ],
            [
                'route' => ['/espen/jap/index'],
                'title' => 'Joint Application Packages',
                'description' => 'Medicine request and reporting packages, with the status of their files.',
                'source' => 'GET /japs',
            ],
            [
                'route' => ['/espen/shipment/index'],
                'title' => 'Medicine shipments',
                'description' => 'Shipments by country, year, status and PO number.',
                'source' => 'GET /shipments',
            ],
            [
                'route' => ['/espen/cartography/index'],
                'title' => 'Boundaries',
                'description' => 'Administrative boundaries and implementation units by year: names, codes and population.',
                'source' => 'GET /cartographies',
            ],
            [
                'route' => ['/espen/dataset/index'],
                'title' => 'Dataset catalogue',
                'description' => 'Every dataset the API serves, and the permission each one needs.',
                'source' => 'GET /data_endpoints',
            ],
        ];
    }

    /** A yii\bootstrap5\Nav dropdown item for the navbar. */
    public static function navItem()
    {
        $items = [];
        foreach (static::endpoints() as $e) {
            $items[] = ['label' => $e['title'], 'url' => $e['route']];
        }
        return ['label' => 'ESPEN', 'items' => $items];
    }
}
