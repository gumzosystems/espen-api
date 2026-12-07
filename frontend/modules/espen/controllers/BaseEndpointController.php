<?php

namespace frontend\modules\espen\controllers;

use common\components\espen\EspenApiException;
use common\components\espen\EspenClient;
use Yii;
use yii\filters\AccessControl;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Shared behaviour for every ESPEN endpoint controller:
 *   index  -> page with filters + DataTables grid
 *   data   -> JSON {columns: [...], data: [[id, ...cells], ...]} that feeds the grid
 *   view   -> every attribute of one record
 *
 * A concrete controller only says what to fetch (fetchRows) and which filters to offer (filterSpec).
 */
abstract class BaseEndpointController extends Controller
{
    /** Page title. */
    abstract protected function title();

    /** @return array[] list of row arrays from the API */
    abstract protected function fetchRows(array $filters);

    /**
     * Filters shown above the grid: name => ['label' =>, 'type' => text|year|select|country,
     * 'options' => [value => label] (select), 'required' => bool].
     * Names are passed straight through to the API as query parameters.
     */
    protected function filterSpec()
    {
        return [];
    }

    /** Candidate columns that identify a row (first non-empty wins). */
    protected function idAttributes()
    {
        return ['id'];
    }

    /** Load the grid on page open (false for datasets that are big or need a country first). */
    protected function autoload()
    {
        return true;
    }

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        if ($this->module->requireLogin) {
            $behaviors['access'] = [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ];
        }
        return $behaviors;
    }

    public function actionIndex()
    {
        $values = $this->readFilters();

        return $this->render('@frontend/modules/espen/views/shared/grid', [
            'title' => $this->title(),
            'filters' => $this->resolvedFilterSpec(),
            'values' => $values,
            'dataUrl' => Url::to(['data']),
            'viewUrl' => Url::to(['view']),
            'autoload' => $this->autoload() || $values !== [],
            'exportName' => $this->id,
        ]);
    }

    public function actionData()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $filters = $this->readFilters();

        foreach ($this->filterSpec() as $name => $spec) {
            if (!empty($spec['required']) && !isset($filters[$name])) {
                $label = isset($spec['label']) ? $spec['label'] : $name;
                return $this->fail(400, "Please choose a value for “{$label}”.");
            }
        }

        try {
            $rows = $this->fetchRows($filters);
        } catch (EspenApiException $e) {
            return $this->failFrom($e);
        }

        // Column set = union of (flattened) keys; rows are sent as positional arrays so column names
        // containing dots or odd characters can never confuse DataTables' data-path syntax.
        $columns = [];
        $flats = [];
        $ids = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : ['value' => $row];
            $ids[] = $this->idOf($row);
            $flat = $this->dropHidden($this->flattenRow($row));
            foreach ($flat as $k => $_) {
                $columns[$k] = true;
            }
            $flats[] = $flat;
        }
        $columns = array_keys($columns);

        $data = [];
        foreach ($flats as $i => $flat) {
            $line = [$ids[$i]];
            foreach ($columns as $c) {
                $line[] = $this->cell(array_key_exists($c, $flat) ? $flat[$c] : null);
            }
            $data[] = $line;
        }

        return ['columns' => array_map('strval', $columns), 'data' => $data];
    }

    public function actionView($id)
    {
        $filters = $this->readFilters();
        try {
            $record = $this->findRecord((string)$id, $filters);
        } catch (EspenApiException $e) {
            throw new HttpException($this->httpStatus($e), $e->getMessage());
        }

        return $this->render('@frontend/modules/espen/views/shared/record', [
            'title' => $this->title(),
            'id' => $id,
            'record' => $record,
            'backUrl' => Url::to(array_merge(['index'], $filters)),
        ]);
    }

    /** Default: re-use the (cached) list and pick the row. Override when the API has a by-id endpoint. */
    protected function findRecord($id, array $filters)
    {
        foreach ($this->fetchRows($filters) as $row) {
            if (is_array($row) && $this->idOf($row) === $id) {
                return $row;
            }
        }
        throw new NotFoundHttpException('Record not found for the given filters.');
    }

    protected function idOf(array $row)
    {
        $v = EspenClient::pick($row, $this->idAttributes());
        if ($v !== null && is_scalar($v)) {
            return (string)$v;
        }
        return md5(json_encode($row));
    }

    /** @return EspenClient */
    protected function api()
    {
        return Yii::$app->espen;
    }

    // ---------------------------------------------------------------- helpers

    protected function readFilters()
    {
        $out = [];
        foreach (array_keys($this->filterSpec()) as $name) {
            $v = Yii::$app->request->get($name);
            if (is_scalar($v) && trim((string)$v) !== '') {
                $out[$name] = trim((string)$v);
            }
        }
        return $out;
    }

    /** Fills 'country' filters with the ISO2 dropdown (falls back to a text box if /countries fails). */
    protected function resolvedFilterSpec()
    {
        $spec = $this->filterSpec();
        foreach ($spec as $name => $f) {
            $type = isset($f['type']) ? $f['type'] : 'text';
            if (!in_array($type, ['country', 'country_name'], true)) {
                continue;
            }
            try {
                $options = $type === 'country' ? $this->api()->countryOptions() : $this->api()->countryNameOptions();
            } catch (\Throwable $e) {
                Yii::warning('Country list unavailable: ' . $e->getMessage(), __METHOD__);
                $options = [];
            }
            $spec[$name]['options'] = $options;
            if (!$options) {
                $spec[$name]['type'] = 'text';
            }
        }
        return $spec;
    }

    /** fnmatch patterns of (flattened) columns to leave out of the grid; the view page still shows them. */
    protected function hiddenColumns()
    {
        return [];
    }

    private function dropHidden(array $flat)
    {
        $patterns = $this->hiddenColumns();
        if (!$patterns) {
            return $flat;
        }
        foreach (array_keys($flat) as $k) {
            foreach ($patterns as $p) {
                if (fnmatch($p, (string)$k)) {
                    unset($flat[$k]);
                    break;
                }
            }
        }
        return $flat;
    }

    /** One level only: {lf: {endemicity: 0}} becomes `lf.endemicity`. Lists and deeper structures stay JSON. */
    protected function flattenRow(array $row)
    {
        $out = [];
        foreach ($row as $k => $v) {
            $isMap = is_array($v) && $v !== [] && array_keys($v) !== range(0, count($v) - 1);
            $shallow = $isMap && array_filter($v, function ($x) {
                return $x !== null && !is_scalar($x);
            }) === [];
            if ($shallow) {
                foreach ($v as $k2 => $v2) {
                    $out[$k . '.' . $k2] = $v2;
                }
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    protected function cell($v)
    {
        if ($v === null) {
            return '';
        }
        if (is_bool($v)) {
            return $v ? 'true' : 'false';
        }
        if (is_scalar($v)) {
            return $v;
        }
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function httpStatus(EspenApiException $e)
    {
        return in_array($e->statusCode, [400, 403, 404], true) ? $e->statusCode : 502;
    }

    private function fail($status, $message, array $extra = [])
    {
        Yii::$app->response->statusCode = $status;
        return array_merge(['message' => $message], $extra);
    }

    private function failFrom(EspenApiException $e)
    {
        $message = $e->getMessage();
        if ($e->statusCode === 401) {
            // our key is wrong, which is a server problem, not something the visitor can fix
            Yii::error('ESPEN rejected the configured API key (401).', __METHOD__);
            $message = 'The server could not authenticate with the ESPEN API. Please contact the administrator.';
        } elseif ($e->statusCode === 400 && $e->getSupportedFilters()) {
            $message .= ' Supported filters: ' . json_encode($e->getSupportedFilters(), JSON_UNESCAPED_UNICODE);
        } elseif ($e->statusCode === 0 || $e->statusCode >= 500) {
            Yii::error($e->getMessage(), __METHOD__);
        }
        return $this->fail($this->httpStatus($e), $message);
    }
}
