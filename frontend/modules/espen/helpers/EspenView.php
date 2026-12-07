<?php

namespace frontend\modules\espen\helpers;

use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/** Static view helpers so the .php views stay expression-only. */
class EspenView
{
    const INPUT = 'rounded border border-slate-300 bg-white px-3 py-2 text-sm';

    /** Renders the filter inputs described by a controller's filterSpec(). */
    public static function filterFields(array $spec, array $values)
    {
        $out = '';
        foreach ($spec as $name => $f) {
            $type = isset($f['type']) ? $f['type'] : 'text';
            $id = 'f-' . $name;
            $label = (isset($f['label']) ? $f['label'] : $name) . (!empty($f['required']) ? ' *' : '');
            $value = isset($values[$name]) ? $values[$name] : '';

            if (in_array($type, ['select', 'country'], true)) {
                $input = Html::dropDownList($name, $value, isset($f['options']) ? $f['options'] : [], [
                    'id' => $id,
                    'prompt' => '—',
                    'class' => self::INPUT,
                ]);
            } else {
                $input = Html::input($type === 'year' ? 'number' : 'text', $name, $value, [
                    'id' => $id,
                    'class' => self::INPUT,
                    'min' => $type === 'year' ? 1990 : null,
                ]);
            }
            $out .= Html::tag(
                'div',
                Html::label($label, $id, ['class' => 'mb-1 block text-xs font-medium text-slate-600']) . $input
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
            'autoload' => (bool) $autoload,
            'exportName' => $exportName,
            'form' => '#espen-filters',
            'table' => '#espen-table',
            'status' => '#espen-status',
        ];
        $view->registerJs('EspenGrid.init(' . Json::htmlEncode($cfg) . ');');
    }

    /** Every attribute of a record; nested arrays/objects become nested tables. */
    public static function record($value)
    {
        if ($value === null) {
            return '<span class="text-slate-400">—</span>';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_scalar($value)) {
            $text = (string) $value;
            if (preg_match('#^https?://#i', $text)) {
                return Html::a(Html::encode($text), $text, [
                    'target' => '_blank',
                    'rel' => 'noopener noreferrer',
                    'class' => 'break-all text-blue-600 hover:underline',
                ]);
            }
            return Html::encode($text);
        }
        if ($value === []) {
            return '<span class="text-slate-400">empty</span>';
        }

        $isList = array_keys($value) === range(0, count($value) - 1);
        if ($isList && count(array_filter($value, 'is_scalar')) === count($value)) {
            return Html::encode(implode(', ', array_map('strval', $value)));
        }

        $rows = '';
        foreach ($value as $k => $v) {
            $rows .= '<tr class="border-t border-slate-200">'
                . '<th class="w-1/4 bg-slate-50 px-3 py-2 text-left align-top font-medium text-slate-600">' . Html::encode((string) $k) . '</th>'
                . '<td class="px-3 py-2 align-top">' . self::record($v) . '</td></tr>';
        }
        return '<table class="w-full border-collapse text-sm">' . $rows . '</table>';
    }

    public static function json($value)
    {
        return Html::encode(json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
