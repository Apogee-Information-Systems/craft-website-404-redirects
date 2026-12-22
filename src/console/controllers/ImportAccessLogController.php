<?php

namespace Apogee\Website404Redirects\console\controllers;

use Apogee\Website404Redirects\Plugin;
use Apogee\Website404Redirects\records\Website404Redirect;
use craft\console\Controller;
use craft\helpers\Console;
use DateTime;
use yii\console\ExitCode;

/**
 * Imports 404 hits from an Apache combined access log.
 */
class ImportAccessLogController extends Controller
{
    public bool $dryRun = false;

    public function options($actionID): array
    {
        return array_merge(parent::options($actionID), ['dryRun']);
    }

    /**
     * Imports 404 lines from an Apache access log into the 404 table.
     */
    public function actionIndex(string $file): int
    {
        if (!is_file($file) || !is_readable($file)) {
            $this->stderr("File not found or not readable: {$file}\n", Console::FG_RED);
            return ExitCode::USAGE;
        }

        $plugin = Plugin::getInstance();
        $settings = $plugin->getSettings();
        $logMethods = $settings->logMethodList();

        $aggregate = [];
        $scanned = 0;
        $matched404 = 0;

        $fh = fopen($file, 'r');
        if ($fh === false) {
            $this->stderr("Could not open {$file}\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        while (($line = fgets($fh)) !== false) {
            $scanned++;

            if (!preg_match('~^(\S+) \S+ \S+ \[([^\]]+)\] "(\S+) (\S+)(?: [^"]*)?" (\d{3}) \S+(?: "([^"]*)" "([^"]*)")?~', $line, $m)) {
                continue;
            }

            $tsRaw = $m[2];
            $method = strtoupper($m[3]);
            $uri = $m[4];
            $status = $m[5];
            $referer = $m[6] ?? '-';

            if ($status !== '404' || !in_array($method, $logMethods, true)) {
                continue;
            }

            $matched404++;

            $path = parse_url($uri, PHP_URL_PATH);
            if (!is_string($path) || $path === '') {
                continue;
            }

            $normalized = $plugin->getRedirects()->normalizeOrNull($path);
            if ($normalized === null || $plugin->getRedirects()->pathMatchesExcludePatterns($normalized)) {
                continue;
            }

            $dt = DateTime::createFromFormat('d/M/Y:H:i:s O', $tsRaw);
            $ts = $dt ? $dt->format('Y-m-d H:i:s') : null;
            $ref = ($referer && $referer !== '-') ? $plugin->getRedirects()->truncateReferer($referer) : null;

            if (!isset($aggregate[$normalized])) {
                $aggregate[$normalized] = ['hits' => 0, 'first' => null, 'last' => null, 'referer' => null];
            }

            $aggregate[$normalized]['hits']++;
            if ($ts !== null) {
                if ($aggregate[$normalized]['first'] === null || $ts < $aggregate[$normalized]['first']) {
                    $aggregate[$normalized]['first'] = $ts;
                }
                if ($aggregate[$normalized]['last'] === null || $ts > $aggregate[$normalized]['last']) {
                    $aggregate[$normalized]['last'] = $ts;
                }
            }
            if ($ref) {
                $aggregate[$normalized]['referer'] = $ref;
            }
        }

        fclose($fh);

        $created = 0;
        $updated = 0;
        $skippedIgnored = 0;

        foreach ($aggregate as $path => $data) {
            /** @var Website404Redirect|null $row */
            $row = Website404Redirect::find()->where(['path' => $path])->one();

            if ($row && $row->isIgnored) {
                $skippedIgnored++;
                continue;
            }

            if ($this->dryRun) {
                $row ? $updated++ : $created++;
                continue;
            }

            if ($row) {
                $row->hitCount = (int)$row->hitCount + (int)$data['hits'];
                if ($data['first'] && (!$row->firstSeenAt || $data['first'] < $row->firstSeenAt)) {
                    $row->firstSeenAt = $data['first'];
                }
                if ($data['last'] && (!$row->lastSeenAt || $data['last'] > $row->lastSeenAt)) {
                    $row->lastSeenAt = $data['last'];
                }
                if ($data['referer']) {
                    $row->lastReferer = $data['referer'];
                }
                $row->save(false);
                $updated++;
            } else {
                $row = new Website404Redirect();
                $row->path = $path;
                $row->hitCount = (int)$data['hits'];
                $row->firstSeenAt = $data['first'];
                $row->lastSeenAt = $data['last'];
                $row->redirectStatus = (int)$settings->defaultRedirectStatus;
                $row->isIgnored = false;
                $row->lastReferer = $data['referer'];
                $row->save(false);
                $created++;
            }
        }

        if (!$this->dryRun) {
            $plugin->getRedirectCache()->forget();
        }

        $prefix = $this->dryRun ? '[dry run] ' : '';
        $this->stdout(
            $prefix . "lines={$scanned} 404s={$matched404} paths=" . count($aggregate) . " created={$created} updated={$updated} ignored_skipped={$skippedIgnored}\n",
            Console::FG_GREEN
        );

        return ExitCode::OK;
    }
}
