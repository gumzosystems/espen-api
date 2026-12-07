<?php

namespace frontend\assets;

use yii\web\AssetBundle;

/**
 * DataTables 2 (Bootstrap 5 skin) + Buttons (copy / csv / excel / pdf / print / column visibility)
 * + Responsive, from CDN. For production or offline use, vendor these (npm-asset via asset-packagist)
 * and point the urls at a published folder. Order matters: JSZip and pdfmake before buttons.html5.
 */
class DataTablesAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css',
        'https://cdn.datatables.net/buttons/3.2.0/css/buttons.bootstrap5.min.css',
        'https://cdn.datatables.net/responsive/3.0.3/css/responsive.bootstrap5.min.css',
    ];

    public $js = [
        'https://cdn.datatables.net/2.1.8/js/dataTables.min.js',
        'https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/dataTables.buttons.min.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/buttons.bootstrap5.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/buttons.html5.min.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/buttons.print.min.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/buttons.colVis.min.js',
        'https://cdn.datatables.net/responsive/3.0.3/js/dataTables.responsive.min.js',
        'https://cdn.datatables.net/responsive/3.0.3/js/responsive.bootstrap5.min.js',
        'js/espen-grid.js',
    ];

    public $depends = ['yii\web\JqueryAsset'];

    public function init()
    {
        parent::init();
        // the Buttons dropdowns (column visibility, page length) need Bootstrap's JS
        if (class_exists('yii\bootstrap5\BootstrapPluginAsset')) {
            $this->depends[] = 'yii\bootstrap5\BootstrapPluginAsset';
        }
    }
}
