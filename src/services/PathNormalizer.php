<?php

namespace Apogee\Website404Redirects\services;

use Apogee\Website404Redirects\Plugin;
use InvalidArgumentException;
use yii\base\Component;

/**
 * Normalises request paths before storing/looking them up.
 */
class PathNormalizer extends Component
{
    public function normalize(string $path): string
    {
        $parsed = parse_url($path, PHP_URL_PATH);
        if (is_string($parsed)) {
            $path = $parsed;
        }

        $path = trim($path);

        if ($path === '') {
            $path = '/';
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/') ?: '/';
        }

        $settings = Plugin::getInstance()->getSettings();

        if ($settings->normalizeLowercase) {
            $path = $this->lowercasePath($path);
        }

        $maxLength = max(1, (int)$settings->maxPathLength);
        if (strlen($path) > $maxLength) {
            throw new InvalidArgumentException("Path exceeds maximum length of {$maxLength} characters.");
        }

        return $path;
    }

    private function lowercasePath(string $path): string
    {
        if ($path === '/') {
            return $path;
        }

        $segments = explode('/', trim($path, '/'));
        $segments = array_map(static fn(string $segment): string => strtolower($segment), $segments);

        return '/' . implode('/', $segments);
    }
}
