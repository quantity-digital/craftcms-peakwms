<?php

namespace QD\peakwms\assetbundles\PeakWMS;

use Craft;
use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * PeakWMSAsset AssetBundle
 *
 * AssetBundle represents a collection of asset files, such as CSS, JS, images.
 *
 */
class PeakWMSAsset extends AssetBundle
{
    // Public Methods
    // =========================================================================

    /**
     * Initializes the bundle.
     */
    public function init()
    {
        // define the path that your publishable resources live
        $this->sourcePath = '@QD/peakwms/assetbundles/PeakWMS/dist';

        // define the dependencies
        $this->depends = [
            CpAsset::class,
        ];
        
        $this->css = [
            'css/PeakWMS.css',
        ];

        parent::init();
    }
}
