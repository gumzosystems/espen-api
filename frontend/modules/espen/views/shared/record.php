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
<div class="mx-auto max-w-5xl p-4">
    <a href="<?= Html::encode($backUrl) ?>" class="text-sm text-blue-600 hover:underline">← Back to list</a>
    <h1 class="mb-4 mt-2 text-2xl font-semibold"><?= Html::encode($title) ?> <span class="text-slate-400">· <?= Html::encode($id) ?></span></h1>

    <div class="overflow-x-auto rounded border border-slate-200">
        <?= EspenView::record($record) ?>
    </div>

    <details class="mt-4 text-sm">
        <summary class="cursor-pointer text-slate-600">Raw JSON</summary>
        <pre class="mt-2 overflow-x-auto rounded bg-slate-900 p-3 text-xs text-slate-100"><?= EspenView::json($record) ?></pre>
    </details>
</div>
