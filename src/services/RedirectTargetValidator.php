<?php

namespace Apogee\Website404Redirects\services;

use Apogee\Website404Redirects\Plugin;
use InvalidArgumentException;
use yii\base\Component;

/**
 * Validates redirect targets (local paths or allowlisted external URLs).
 */
class RedirectTargetValidator extends Component
{
    public function validate(?string $target, bool $required = false): ?string
    {
        if ($target === null || trim($target) === '') {
            if ($required) {
                throw new InvalidArgumentException('A redirect target is required.');
            }

            return null;
        }

        $target = trim($target);
        $settings = Plugin::getInstance()->getSettings();

        if (preg_match('/^\s*(javascript|data):/i', $target)) {
            throw new InvalidArgumentException('Invalid redirect URL.');
        }

        if (str_starts_with($target, '//')) {
            throw new InvalidArgumentException('Redirect URLs must be a site path (starting with /) or an allowed absolute URL.');
        }

        if (preg_match('#^https?://#i', $target)) {
            if (!$settings->allowExternalRedirects) {
                throw new InvalidArgumentException('External redirects are disabled. Use a path starting with /.');
            }

            $host = parse_url($target, PHP_URL_HOST);
            if ($host === null || $host === '' || !in_array(strtolower($host), $settings->allowedExternalHostList(), true)) {
                throw new InvalidArgumentException('This external host is not allowed.');
            }

            return $target;
        }

        if (!str_starts_with($target, '/')) {
            throw new InvalidArgumentException('Redirect target must start with / or be an allowed https URL.');
        }

        return Plugin::getInstance()->getPathNormalizer()->normalize($target);
    }
}
