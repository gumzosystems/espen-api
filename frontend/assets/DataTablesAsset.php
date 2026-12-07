<?php

namespace frontend\assets;

use yii\web\AssetBundle;

/**
 * DataTables 2 + Buttons (copy / csv / excel / pdf / print / column visibility), from CDN.
 * For production or offline use, vendor these (npm-asset via asset-packagist) and point the
 * urls at a published folder instead. Order matters: JSZip and pdfmake before buttons.html5.
 */
class DataTablesAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        '//unpkg.com/tailwindcss@^1.0/dist/tailwind.min.css',
        'https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css',
        'https://cdn.datatables.net/buttons/3.2.0/css/buttons.dataTables.min.css',
    ];

    public $js = [
        'https://cdn.datatables.net/2.1.8/js/dataTables.min.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/dataTables.buttons.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/buttons.html5.min.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/buttons.print.min.js',
        'https://cdn.datatables.net/buttons/3.2.0/js/buttons.colVis.min.js',
        'js/espen-grid.js',
    ];

    public $depends = ['yii\web\JqueryAsset'];
}
