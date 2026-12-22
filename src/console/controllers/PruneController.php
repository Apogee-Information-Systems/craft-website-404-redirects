<?php

namespace Apogee\Website404Redirects\console\controllers;

use Apogee\Website404Redirects\Plugin;
use Apogee\Website404Redirects\records\Website404Redirect;
use craft\console\Controller;
use craft\helpers\Console;
use yii\console\ExitCode;

/**
 * Prunes old unresolved 404 rows.
 */
class PruneController extends Controller
{
    public int $days = 90;

    public function options($actionID): array
    {
        return array_merge(parent::options($actionID), ['days']);
    }

    /**
     * Deletes unresolved, non-ignored rows last seen before the cutoff.
     */
    public function actionIndex(): int
    {
        $days = max(1, $this->days);
        $cutoff = date('Y-m-d H:i:s', time() - $days * 86400);

        $query = Website404Redirect::find()
            ->where(['isIgnored' => false])
            ->andWhere(['or', ['redirectTo' => null], ['redirectTo' => '']])
            ->andWhere(['<', 'lastSeenAt', $cutoff]);

        $rows = $query->all();
        $deleted = 0;

        /** @var Website404Redirect $row */
        foreach ($rows as $row) {
            if ($row->delete()) {
                $deleted++;
            }
        }

        if ($deleted > 0) {
            Plugin::getInstance()->getRedirectCache()->forget();
        }

        $this->stdout("Deleted {$deleted} unresolved row(s) older than {$days} day(s).\n", Console::FG_GREEN);

        return ExitCode::OK;
    }
}
