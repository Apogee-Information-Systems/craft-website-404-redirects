<?php

namespace Apogee\Website404Redirects\controllers;

use Apogee\Website404Redirects\Plugin;
use Apogee\Website404Redirects\records\Website404Redirect;
use Craft;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * CP: 404 log + redirect editor.
 */
class RedirectsController extends Controller
{
    public function actionIndex(): Response
    {
        $this->requirePermission('website404Redirects:manage');

        $request = Craft::$app->getRequest();
        $status = (string)$request->getQueryParam('status', 'all');
        $q = trim((string)$request->getQueryParam('q', ''));
        $page = max(1, (int)$request->getQueryParam('page', 1));
        $perPage = 100;

        $query = Website404Redirect::find();

        if ($q !== '') {
            $query->andWhere(['like', 'path', $q]);
        }

        switch ($status) {
            case 'redirected':
                $query->andWhere(['isIgnored' => false])
                    ->andWhere(['not', ['redirectTo' => null]])
                    ->andWhere(['!=', 'redirectTo', '']);
                break;
            case 'unresolved':
                $query->andWhere(['isIgnored' => false])
                    ->andWhere(['or', ['redirectTo' => null], ['redirectTo' => '']]);
                break;
            case 'ignored':
                $query->andWhere(['isIgnored' => true]);
                break;
            default:
                $status = 'all';
        }

        $total = (int)(clone $query)->count();
        $rows = $query
            ->orderBy(['hitCount' => SORT_DESC, 'lastSeenAt' => SORT_DESC, 'id' => SORT_DESC])
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->all();

        $counts = [
            'total' => (int)Website404Redirect::find()->count(),
            'unresolved' => (int)Website404Redirect::find()
                ->where(['isIgnored' => false])
                ->andWhere(['or', ['redirectTo' => null], ['redirectTo' => '']])
                ->count(),
            'redirected' => (int)Website404Redirect::find()
                ->where(['isIgnored' => false])
                ->andWhere(['not', ['redirectTo' => null]])
                ->andWhere(['!=', 'redirectTo', ''])
                ->count(),
            'ignored' => (int)Website404Redirect::find()->where(['isIgnored' => true])->count(),
        ];

        return $this->renderTemplate('website-404-redirects/index', [
            'rows' => $rows,
            'counts' => $counts,
            'status' => $status,
            'q' => $q,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => max(1, (int)ceil($total / $perPage)),
            'selectedSubnavItem' => 'log',
        ]);
    }

    public function actionEdit(?int $id = null): Response
    {
        $this->requirePermission('website404Redirects:manage');

        $record = $id ? Website404Redirect::findOne(['id' => $id]) : new Website404Redirect();
        if ($id && !$record) {
            throw new NotFoundHttpException('Redirect row not found.');
        }

        return $this->renderTemplate('website-404-redirects/_edit', [
            'record' => $record,
            'selectedSubnavItem' => 'log',
        ]);
    }

    public function actionSave(): Response
    {
        $this->requirePermission('website404Redirects:manage');
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $plugin = Plugin::getInstance();
        $id = (int)$request->getBodyParam('id', 0);
        $record = $id ? Website404Redirect::findOne(['id' => $id]) : new Website404Redirect();

        if (!$record) {
            throw new NotFoundHttpException('Redirect row not found.');
        }

        $backUrl = UrlHelper::cpUrl($record->id ? "website-404-redirects/{$record->id}" : 'website-404-redirects/new');

        try {
            if (!$record->id) {
                $path = $plugin->getPathNormalizer()->normalize((string)$request->getBodyParam('path', ''));
                if ($path === '/') {
                    throw new \InvalidArgumentException('Enter a path to watch (not /).');
                }
                if (Website404Redirect::find()->where(['path' => $path])->exists()) {
                    throw new \InvalidArgumentException('A row for that path already exists.');
                }
                $record->path = $path;
            }

            $record->redirectTo = $plugin->getTargetValidator()->validate((string)$request->getBodyParam('redirectTo', ''));

            $status = (int)$request->getBodyParam('redirectStatus', $plugin->getSettings()->defaultRedirectStatus);
            if (!in_array($status, [301, 302, 307, 308], true)) {
                $status = 301;
            }
            $record->redirectStatus = $status;
            $record->isIgnored = (bool)$request->getBodyParam('isIgnored', false);
            $notes = trim((string)$request->getBodyParam('notes', ''));
            $record->notes = $notes === '' ? null : $notes;

            $uid = Craft::$app->getUser()->getId();
            if ($uid) {
                if (!$record->id) {
                    $record->createdBy = $uid;
                }
                $record->updatedBy = $uid;
            }

            if (!$record->save()) {
                throw new \RuntimeException('Could not save: ' . json_encode($record->getErrors()));
            }
        } catch (\Throwable $e) {
            Craft::$app->getSession()->setFlash('error', $e->getMessage());
            return $this->redirect($backUrl);
        }

        $plugin->getRedirectCache()->forget();
        Craft::$app->getSession()->setFlash('notice', 'Saved.');

        return $this->redirect(UrlHelper::cpUrl("website-404-redirects/{$record->id}"));
    }

    public function actionDelete(): Response
    {
        $this->requirePermission('website404Redirects:manage');
        $this->requirePostRequest();

        $id = (int)Craft::$app->getRequest()->getBodyParam('id', 0);
        $record = $id ? Website404Redirect::findOne(['id' => $id]) : null;

        if ($record) {
            $record->delete();
            Plugin::getInstance()->getRedirectCache()->forget();
            Craft::$app->getSession()->setFlash('notice', 'Deleted.');
        }

        return $this->redirect(UrlHelper::cpUrl('website-404-redirects'));
    }
}
