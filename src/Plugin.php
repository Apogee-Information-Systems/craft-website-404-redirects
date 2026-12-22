<?php

namespace Apogee\Website404Redirects;

use Apogee\Website404Redirects\models\Settings;
use Apogee\Website404Redirects\services\PathNormalizer;
use Apogee\Website404Redirects\services\RedirectCache;
use Apogee\Website404Redirects\services\RedirectTargetValidator;
use Apogee\Website404Redirects\services\Website404RedirectService;
use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\ExceptionEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\services\UserPermissions;
use craft\web\ErrorHandler;
use craft\web\UrlManager;
use yii\base\Event;
use yii\web\NotFoundHttpException;

/**
 * @property-read PathNormalizer $pathNormalizer
 * @property-read RedirectCache $redirectCache
 * @property-read RedirectTargetValidator $targetValidator
 * @property-read Website404RedirectService $redirects
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
    public bool $hasCpSection = true;
    public bool $hasCpSettings = true;

    public function init(): void
    {
        parent::init();

        $this->setComponents([
            'pathNormalizer' => PathNormalizer::class,
            'redirectCache' => RedirectCache::class,
            'targetValidator' => RedirectTargetValidator::class,
            'redirects' => Website404RedirectService::class,
        ]);

        $this->registerEvents();
    }

    public function getPathNormalizer(): PathNormalizer
    {
        return $this->get('pathNormalizer');
    }

    public function getRedirectCache(): RedirectCache
    {
        return $this->get('redirectCache');
    }

    public function getTargetValidator(): RedirectTargetValidator
    {
        return $this->get('targetValidator');
    }

    public function getRedirects(): Website404RedirectService
    {
        return $this->get('redirects');
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('website-404-redirects/settings', [
            'settings' => $this->getSettings(),
        ]);
    }

    public function getCpNavItem(): ?array
    {
        $item = parent::getCpNavItem();
        $item['label'] = '404 Redirects';
        $item['subnav'] = [
            'log' => ['label' => '404 Log', 'url' => 'website-404-redirects'],
            'settings' => ['label' => 'Settings', 'url' => 'settings/plugins/website-404-redirects'],
        ];

        return $item;
    }

    private function registerEvents(): void
    {
        Event::on(
            ErrorHandler::class,
            ErrorHandler::EVENT_BEFORE_HANDLE_EXCEPTION,
            function (ExceptionEvent $event): void {
                $this->handleException($event->exception);
            }
        );

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function (RegisterUrlRulesEvent $event): void {
                $event->rules['website-404-redirects'] = 'website-404-redirects/redirects/index';
                $event->rules['website-404-redirects/new'] = 'website-404-redirects/redirects/edit';
                $event->rules['website-404-redirects/<id:\d+>'] = 'website-404-redirects/redirects/edit';
            }
        );

        Event::on(
            UserPermissions::class,
            UserPermissions::EVENT_REGISTER_PERMISSIONS,
            function (RegisterUserPermissionsEvent $event): void {
                $event->permissions[] = [
                    'heading' => 'Website 404 Redirects',
                    'permissions' => [
                        'website404Redirects:manage' => ['label' => 'Manage 404 redirects'],
                    ],
                ];
            }
        );
    }

    private function handleException(\Throwable $exception): void
    {
        if (!$exception instanceof NotFoundHttpException) {
            return;
        }

        $settings = $this->getSettings();
        if (!$settings->enabled) {
            return;
        }

        $request = Craft::$app->getRequest();

        if (
            $request->getIsConsoleRequest() ||
            $request->getIsCpRequest() ||
            $request->getIsActionRequest()
        ) {
            return;
        }

        $path = $request->getPathInfo();
        $method = $request->getMethod();

        $rule = $this->getRedirects()->redirectForPath($path, $method);
        if ($rule !== null) {
            Craft::$app->getResponse()->redirect($rule['redirect_to'], $rule['redirect_status']);
            Craft::$app->end();
        }

        if ($this->getRedirects()->shouldLogHit($path, $method)) {
            $referer = $request->getHeaders()->get('Referer');
            if (is_array($referer)) {
                $referer = $referer[0] ?? null;
            }

            $this->getRedirects()->recordHit($path, $referer);

            if ($settings->logToCraftLog) {
                $displayPath = '/' . ltrim($path, '/');
                $message = '404 ' . $displayPath;
                if ($referer) {
                    $message .= " (referer: {$referer})";
                }
                Craft::warning($message, 'website-404-redirects');
            }
        }
    }
}
