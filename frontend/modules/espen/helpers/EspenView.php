<?php

namespace frontend\modules\espen\helpers;

use frontend\modules\espen\Module;
use Yii;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/** Static view helpers so the .php views stay expression-only. Markup is Bootstrap 5. */
class EspenView
{
    /** Renders the filter inputs described by a controller's filterSpec(), one responsive grid cell each. */
    public static function filterFields(array $spec, array $values)
    {
        $out = '';
        foreach ($spec as $name => $f) {
            $type = isset($f['type']) ? $f['type'] : 'text';
            $id = 'f-' . $name;
            $label = (isset($f['label']) ? $f['label'] : $name) . (!empty($f['required']) ? ' *' : '');
            $value = isset($values[$name]) ? $values[$name] : '';

            if (in_array($type, ['select', 'country', 'country_name'], true)) {
                $input = Html::dropDownList($name, $value, isset($f['options']) ? $f['options'] : [], [
                    'id' => $id, 'prompt' => '—', 'class' => 'form-select',
                ]);
            } else {
                $input = Html::input($type === 'year' ? 'number' : 'text', $name, $value, [
                    'id' => $id, 'class' => 'form-control', 'min' => $type === 'year' ? 1990 : null,
                ]);
            }
            $out .= Html::tag('div',
                Html::label($label, $id, ['class' => 'form-label small mb-1']) . $input,
                ['class' => 'col-12 col-sm-6 col-lg-3']
            );
        }
        return $out;
    }

    /** Registers the page's grid config for js/espen-grid.js. */
    public static function registerGrid(View $view, $dataUrl, $viewUrl, $autoload, $exportName)
    {
        $cfg = [
            'dataUrl' => $dataUrl,
            'viewUrl' => $viewUrl,
            'autoload' => (bool)$autoload,
            'exportName' => $exportName,
            'form' => '#espen-filters',
            'table' => '#espen-table',
            'status' => '#espen-status',
        ];
        $view->registerCss(
            '.espen-grid .dt-buttons{flex-wrap:wrap;gap:.25rem}'
            // one line per row keeps heights even; collapsed child rows (td.child) still wrap
            . '.espen-grid table.dataTable>tbody>tr>td:not(.child){white-space:nowrap;max-width:22rem;overflow:hidden;text-overflow:ellipsis}'
            . '.espen-grid .dtr-data{white-space:normal;word-break:break-word}'
        );
        $view->registerJs('EspenGrid.init(' . Json::htmlEncode($cfg) . ');');
    }

    /** Home page: one card per endpoint listed in Module::endpoints(). */
    public static function homeCards()
    {
        $out = '';
        foreach (Module::endpoints() as $e) {
            $out .= '<div class="col-12 col-md-6 col-xl-4"><div class="card h-100 shadow-sm">'
                . '<div class="card-body">'
                . '<h2 class="h5 card-title">' . Html::encode($e['title']) . '</h2>'
                . '<p class="card-text text-body-secondary">' . Html::encode($e['description']) . '</p>'
                . Html::a('Open', $e['route'], ['class' => 'btn btn-outline-primary stretched-link'])
                . '</div>'
                . '<div class="card-footer small text-body-secondary"><code>' . Html::encode($e['source']) . '</code></div>'
                . '</div></div>';
        }
        return $out;
    }

    /** Shown to guests when the module requires login. */
    public static function loginNotice()
    {
        $module = Yii::$app->getModule('espen');
        if (!$module || !$module->requireLogin || !Yii::$app->user->isGuest) {
            return '';
        }
        return '<div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">'
            . '<span>Log in to browse ESPEN data.</span>'
            . Html::a('Log in', ['/site/login'], ['class' => 'btn btn-sm btn-primary'])
            . '</div>';
    }

    /** Every attribute of a record; nested arrays/objects become nested tables, URLs become links. */
    public static function record($value)
    {
        if ($value === null) {
            return '<span class="text-body-secondary">—</span>';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_scalar($value)) {
            $text = (string)$value;
            if (preg_match('#^https?://#i', $text)) {
                return Html::a(Html::encode($text), $text, [
                    'target' => '_blank', 'rel' => 'noopener noreferrer', 'class' => 'text-break',
                ]);
            }
            return Html::encode($text);
        }
        if ($value === []) {
            return '<span class="text-body-secondary">empty</span>';
        }

        $isList = array_keys($value) === range(0, count($value) - 1);
        if ($isList && count(array_filter($value, 'is_scalar')) === count($value)) {
            return Html::encode(implode(', ', array_map('strval', $value)));
        }

        $rows = '';
        foreach ($value as $k => $v) {
            $rows .= '<tr><th scope="row" class="w-25 bg-body-tertiary align-top">' . Html::encode((string)$k) . '</th>'
                . '<td class="text-break">' . self::record($v) . '</td></tr>';
        }
        return '<table class="table table-sm table-bordered mb-0">' . $rows . '</table>';
    }

    public static function json($value)
    {
        return Html::encode(json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
