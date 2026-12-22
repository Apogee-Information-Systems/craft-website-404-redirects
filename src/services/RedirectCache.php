<?php

namespace Apogee\Website404Redirects\services;

use Apogee\Website404Redirects\Plugin;
use Apogee\Website404Redirects\records\Website404Redirect;
use Craft;
use yii\base\Component;

/**
 * Caches the active redirect map.
 */
class RedirectCache extends Component
{
    public const CACHE_KEY = 'website-404-redirects:active';

    /**
     * @return array<string, array{redirect_to: string, redirect_status: int}>
     */
    public function activeRedirects(): array
    {
        $settings = Plugin::getInstance()->getSettings();
        $ttl = max(1, (int)$settings->cacheTtl);

        return Craft::$app->getCache()->getOrSet(self::CACHE_KEY, function (): array {
            $rows = Website404Redirect::find()
                ->select(['path', 'redirectTo', 'redirectStatus'])
                ->where(['not', ['redirectTo' => null]])
                ->andWhere(['isIgnored' => false])
                ->asArray()
                ->all();

            $out = [];
            foreach ($rows as $row) {
                $to = trim((string)($row['redirectTo'] ?? ''));
                if ($to === '') {
                    continue;
                }
                $out[(string)$row['path']] = [
                    'redirect_to' => $to,
                    'redirect_status' => (int)($row['redirectStatus'] ?? 301),
                ];
            }

            return $out;
        }, $ttl);
    }

    /**
     * @return array{redirect_to: string, redirect_status: int}|null
     */
    public function lookup(string $path): ?array
    {
        $redirects = $this->activeRedirects();

        return $redirects[$path] ?? null;
    }

    public function forget(): void
    {
        Craft::$app->getCache()->delete(self::CACHE_KEY);
    }
}
