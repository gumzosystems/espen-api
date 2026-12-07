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
<div class="espen-grid">
    <h1 class="h2 mb-3"><?= Html::encode($title) ?></h1>

    <form id="espen-filters" class="row g-2 align-items-end mb-3">
        <?= EspenView::filterFields($filters, $values) ?>
        <div class="col-12 col-sm-auto">
            <button type="submit" class="btn btn-primary w-100">Load</button>
        </div>
        <div class="col-12 col-sm">
            <span id="espen-status" class="small text-body-secondary" role="status"></span>
        </div>
    </form>

    <table id="espen-table" class="table table-striped table-hover w-100"></table>
</div>
