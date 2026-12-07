<?php

use frontend\modules\espen\helpers\EspenView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $title */
/** @var string $id */
/** @var array $record */
/** @var string $backUrl */

$this->title = $title . ' · ' . $id;
?>
<div class="espen-record">
    <a href="<?= Html::encode($backUrl) ?>" class="btn btn-sm btn-outline-secondary mb-2">← Back to list</a>
    <h1 class="h2 mb-3"><?= Html::encode($title) ?> <small class="text-body-secondary text-break">· <?= Html::encode($id) ?></small></h1>

    <div class="table-responsive border rounded">
        <?= EspenView::record($record) ?>
    </div>

    <details class="mt-3">
        <summary class="text-body-secondary">Raw JSON</summary>
        <pre class="mt-2 mb-0 p-3 rounded bg-body-tertiary small overflow-auto"><?= EspenView::json($record) ?></pre>
    </details>
</div>
