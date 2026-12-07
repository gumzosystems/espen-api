<?php

use frontend\modules\espen\helpers\EspenView;

/** @var yii\web\View $this */

$this->title = 'ESPEN data browser';
?>
<div class="site-index">
    <div class="py-4 mb-4 border-bottom">
        <h1 class="display-6">ESPEN data browser</h1>
        <p class="lead text-body-secondary mb-0">
            Read-only access to neglected tropical disease data for the WHO African Region.
        </p>
    </div>

    <?= EspenView::loginNotice() ?>

    <div class="row g-3">
        <?= EspenView::homeCards() ?>
    </div>
</div>
