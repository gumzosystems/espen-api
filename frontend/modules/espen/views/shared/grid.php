<?php

use frontend\assets\DataTablesAsset;
use frontend\modules\espen\helpers\EspenView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $title */
/** @var array $filters */
/** @var array $values */
/** @var string $dataUrl */
/** @var string $viewUrl */
/** @var bool $autoload */
/** @var string $exportName */

DataTablesAsset::register($this);
$this->title = $title;
EspenView::registerGrid($this, $dataUrl, $viewUrl, $autoload, $exportName);
?>
<div class="mx-auto max-w-screen-2xl p-4">
    <h1 class="mb-4 text-2xl font-semibold"><?= Html::encode($title) ?></h1>

    <form id="espen-filters" class="mb-4 flex flex-wrap items-end gap-3">
        <?= EspenView::filterFields($filters, $values) ?>
        <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Load</button>
        <span id="espen-status" class="text-sm text-slate-500"></span>
    </form>

    <table id="espen-table" class="display nowrap" style="width:100%"></table>
</div>
