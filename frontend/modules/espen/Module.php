<?php

namespace frontend\modules\espen;

/**
 * ESPEN data browser. Routes: /espen/country, /espen/jap, /espen/shipment, /espen/iu, /espen/dataset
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
}
