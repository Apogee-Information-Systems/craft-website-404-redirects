<?php

namespace Apogee\Website404Redirects\services;

use Apogee\Website404Redirects\Plugin;
use Apogee\Website404Redirects\records\Website404Redirect;
use Craft;
use InvalidArgumentException;
use yii\base\Component;
use yii\db\IntegrityException;

/**
 * Core 404 redirect + hit logging logic.
 */
class Website404RedirectService extends Component
{
    /**
     * @return array{redirect_to: string, redirect_status: int}|null
     */
    public function redirectForPath(string $path, ?string $method = null): ?array
    {
        $plugin = Plugin::getInstance();
        $settings = $plugin->getSettings();

        if (!$settings->enabled) {
            return null;
        }

        if ($method !== null && !in_array(strtoupper($method), $settings->redirectMethodList(), true)) {
            return null;
        }

        $normalized = $this->normalizeOrNull($path);
        if ($normalized === null) {
            return null;
        }

        if ($this->pathMatchesExcludePatterns($normalized)) {
            return null;
        }

        $rule = $plugin->getRedirectCache()->lookup($normalized);
        if ($rule !== null) {
            return $rule;
        }

        /** @var Website404Redirect|null $row */
        $row = Website404Redirect::find()
            ->where(['path' => $normalized, 'isIgnored' => false])
            ->andWhere(['not', ['redirectTo' => null]])
            ->one();

        if (!$row || trim((string)$row->redirectTo) === '') {
            return null;
        }

        return [
            'redirect_to' => (string)$row->redirectTo,
            'redirect_status' => (int)($row->redirectStatus ?: $settings->defaultRedirectStatus),
        ];
    }

    public function shouldLogHit(string $path, ?string $method = null): bool
    {
        $settings = Plugin::getInstance()->getSettings();

        if (!$settings->enabled) {
            return false;
        }

        if ($method !== null && !in_array(strtoupper($method), $settings->logMethodList(), true)) {
            return false;
        }

        if ($method !== null && !in_array(strtoupper($method), array_merge(
            $settings->redirectMethodList(),
            $settings->logMethodList()
        ), true)) {
            return false;
        }

        return !$this->pathMatchesExcludePatterns($path);
    }

    public function recordHit(string $path, ?string $referer = null): void
    {
        $normalized = $this->normalizeOrNull($path);
        if ($normalized === null) {
            return;
        }

        if ($this->pathIsIgnored($normalized)) {
            return;
        }

        $settings = Plugin::getInstance()->getSettings();
        $now = date('Y-m-d H:i:s');
        $referer = $this->truncateReferer($referer);
        $db = Craft::$app->getDb();

        $updated = $db->createCommand(
            'UPDATE {{%website_404_redirects}}
             SET [[hitCount]] = [[hitCount]] + 1, [[lastSeenAt]] = :now, [[lastReferer]] = :referer, [[dateUpdated]] = :now
             WHERE [[path]] = :path AND [[isIgnored]] = 0',
            [
                ':now' => $now,
                ':referer' => $referer,
                ':path' => $normalized,
            ]
        )->execute();

        if ($updated > 0) {
            return;
        }

        if ($this->pathIsIgnored($normalized)) {
            return;
        }

        try {
            $record = new Website404Redirect();
            $record->path = $normalized;
            $record->hitCount = 1;
            $record->firstSeenAt = $now;
            $record->lastSeenAt = $now;
            $record->redirectStatus = (int)$settings->defaultRedirectStatus;
            $record->isIgnored = false;
            $record->lastReferer = $referer;
            $record->save(false);
        } catch (IntegrityException) {
            // Concurrent insert — increment the row that won the race.
            $db->createCommand(
                'UPDATE {{%website_404_redirects}}
                 SET [[hitCount]] = [[hitCount]] + 1, [[lastSeenAt]] = :now, [[lastReferer]] = :referer, [[dateUpdated]] = :now
                 WHERE [[path]] = :path AND [[isIgnored]] = 0',
                [
                    ':now' => $now,
                    ':referer' => $referer,
                    ':path' => $normalized,
                ]
            )->execute();
        }
    }

    public function isExcluded(string $path, ?string $method = null): bool
    {
        $settings = Plugin::getInstance()->getSettings();

        if ($method !== null && !in_array(strtoupper($method), array_merge(
            $settings->redirectMethodList(),
            $settings->logMethodList()
        ), true)) {
            return true;
        }

        return $this->pathMatchesExcludePatterns($path);
    }

    public function pathMatchesExcludePatterns(string $path): bool
    {
        $settings = Plugin::getInstance()->getSettings();
        $checkPath = ltrim($path, '/');

        foreach ($settings->excludePatternList() as $pattern) {
            $pattern = ltrim($pattern, '/');
            if ($pattern === '') {
                continue;
            }
            if (fnmatch($pattern, $checkPath, FNM_CASEFOLD)) {
                return true;
            }
        }

        return false;
    }

    public function normalizeOrNull(string $path): ?string
    {
        try {
            return Plugin::getInstance()->getPathNormalizer()->normalize($path);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function pathIsIgnored(string $path): bool
    {
        return Website404Redirect::find()
            ->where(['path' => $path, 'isIgnored' => true])
            ->exists();
    }

    public function truncateReferer(?string $referer): ?string
    {
        if ($referer === null) {
            return null;
        }

        $referer = trim($referer);
        if ($referer === '') {
            return null;
        }

        return mb_substr($referer, 0, 2048);
    }
}
