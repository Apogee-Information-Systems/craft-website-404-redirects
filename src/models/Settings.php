<?php

namespace Apogee\Website404Redirects\models;

use craft\base\Model;

/**
 * Plugin settings (stored in project config under `plugins.website-404-redirects.settings`).
 */
class Settings extends Model
{
    public bool $enabled = true;
    public bool $normalizeLowercase = true;
    public int $maxPathLength = 512;
    public int $defaultRedirectStatus = 301;

    /** Comma-separated HTTP methods that may trigger DB redirects. */
    public string $redirectMethods = 'GET, HEAD';

    /** Comma-separated HTTP methods that may be logged as 404 hits. */
    public string $logMethods = 'GET, HEAD';

    /** One pattern per line. `*` matches anything (including slashes). */
    public string $excludePatterns = "admin\nadmin/*\nactions/*\ncpresources/*\ncdn-cgi/*\nwebsite-404-redirects\nwebsite-404-redirects/*\nfavicon.ico\nrobots.txt\nsitemap.xml\n*.css\n*.js\n*.map\n*.ico\n*.png\n*.jpg\n*.jpeg\n*.gif\n*.webp\n*.svg\n*.woff\n*.woff2\n*.ttf\n*.eot";

    public bool $allowExternalRedirects = false;

    /** One host per line or comma-separated. */
    public string $allowedExternalHosts = '';

    public int $cacheTtl = 3600;

    /** Also write a warning line to Craft's log for each logged 404. */
    public bool $logToCraftLog = true;

    public function defineRules(): array
    {
        return [
            [['maxPathLength', 'cacheTtl'], 'integer', 'min' => 1],
            [['defaultRedirectStatus'], 'in', 'range' => [301, 302, 307, 308]],
            [['enabled', 'normalizeLowercase', 'allowExternalRedirects', 'logToCraftLog'], 'boolean'],
        ];
    }

    /**
     * @return string[]
     */
    public function excludePatternList(): array
    {
        return $this->linesToList($this->excludePatterns);
    }

    /**
     * @return string[]
     */
    public function redirectMethodList(): array
    {
        return array_map('strtoupper', $this->linesToList($this->redirectMethods, true));
    }

    /**
     * @return string[]
     */
    public function logMethodList(): array
    {
        return array_map('strtoupper', $this->linesToList($this->logMethods, true));
    }

    /**
     * @return string[]
     */
    public function allowedExternalHostList(): array
    {
        $hosts = array_map('strtolower', $this->linesToList($this->allowedExternalHosts, true));

        return array_values(array_filter($hosts));
    }

    /**
     * @return string[]
     */
    private function linesToList(string $value, bool $commaToo = false): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $value) ?: [];
        $out = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if ($commaToo) {
                foreach (explode(',', $line) as $part) {
                    $part = trim($part);
                    if ($part !== '') {
                        $out[] = $part;
                    }
                }
            } else {
                $out[] = $line;
            }
        }

        return $out;
    }
}
