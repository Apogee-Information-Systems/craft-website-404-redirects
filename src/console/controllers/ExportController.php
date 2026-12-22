<?php

namespace Apogee\Website404Redirects\console\controllers;

use Apogee\Website404Redirects\records\Website404Redirect;
use craft\console\Controller;
use craft\helpers\Console;
use yii\console\ExitCode;

/**
 * Exports the 404 table to CSV.
 */
class ExportController extends Controller
{
    public ?string $out = null;

    public function options($actionID): array
    {
        return array_merge(parent::options($actionID), ['out']);
    }

    /**
     * Exports all 404 rows as CSV (stdout or --out=file.csv).
     */
    public function actionIndex(): int
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, [
            'path',
            'hitCount',
            'firstSeenAt',
            'lastSeenAt',
            'redirectTo',
            'redirectStatus',
            'isIgnored',
            'notes',
            'lastReferer',
            'dateCreated',
            'dateUpdated',
        ]);

        /** @var Website404Redirect $row */
        foreach (Website404Redirect::find()->orderBy(['hitCount' => SORT_DESC, 'id' => SORT_ASC])->all() as $row) {
            fputcsv($fh, [
                $row->path,
                $row->hitCount,
                $row->firstSeenAt,
                $row->lastSeenAt,
                $row->redirectTo,
                $row->redirectStatus,
                $row->isIgnored ? '1' : '0',
                $row->notes,
                $row->lastReferer,
                $row->dateCreated,
                $row->dateUpdated,
            ]);
        }

        rewind($fh);
        $csv = (string)stream_get_contents($fh);
        fclose($fh);

        if ($this->out) {
            file_put_contents($this->out, $csv);
            $this->stdout("Wrote {$this->out}\n", Console::FG_GREEN);
        } else {
            $this->stdout($csv);
        }

        return ExitCode::OK;
    }
}
