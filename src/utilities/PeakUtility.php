<?php


namespace QD\peakwms\utilities;

use Craft;
use craft\base\Utility;

class PeakUtility extends Utility
{
    /**
     * @inheritdoc
     */
    public static function displayName(): string
    {
        return Craft::t('app', 'PeakWMS');
    }

    /**
     * @inheritdoc
     */
    public static function id(): string
    {
        return 'peak';
    }

    /**
     * @inheritdoc
     */
    public static function iconPath(): ?string
    {
        return Craft::getAlias('@appicons/search.svg');
    }

    /**
     * @inheritdoc
     */
    /**
     * @inheritdoc
     */
    public static function contentHtml(): string
    {
        $view = Craft::$app->getView();
        $isSyncing = 'complete';

        return $view->renderTemplate(
            'commerce-peakwms/utilities/peakwms',
            [
                'isSyncing' => $isSyncing,
            ]
        );
    }
}
