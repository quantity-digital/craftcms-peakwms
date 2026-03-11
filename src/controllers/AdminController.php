<?php


namespace QD\peakwms\controllers;


use Craft;
use craft\helpers\App;
use QD\peakwms\PeakWMS;
use craft\web\Controller;

class AdminController extends Controller
{

    /**
     * @inerhitdoc
     */
    public function beforeAction($action): bool
    {
        // $this->requireAdmin();
        return parent::beforeAction($action);
    }

    public function actionEdit()
    {
        $settings = PeakWMS::$plugin->settings;

        return $this->renderTemplate('commerce-peakwms/settings/index', [
            'settings' => $settings,
            'apiKey' => App::env('PEAKWMS_API_KEY'),
            'allowAdminChanges' => Craft::$app->getUser()->getIsAdmin() && Craft::$app->getConfig()->getGeneral()->allowAdminChanges,
        ]);
    }
}
