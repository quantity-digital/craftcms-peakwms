<?php

/**
 * PeakWMS Integration plugin for Craft Commerce 5.x & Craft CMS 5.x
 *
 * PeakWMS Integration for Craft Commerce
 *
 * @link      https://quantity.dk
 * @copyright Copyright (c) 2024 Quantity Digital A/S
 */

namespace QD\peakwms;

use Craft;
use yii\base\Event;
use craft\web\UrlManager;
use craft\services\Utilities;
use QD\peakwms\plugin\Routes;
use QD\peakwms\plugin\Services;
use craft\commerce\elements\Order;
use craft\base\Plugin as BasePlugin;
use craft\commerce\elements\Variant;
use QD\peakwms\services\OrderService;
use QD\peakwms\utilities\PeakUtility;
use craft\events\RegisterUrlRulesEvent;
use QD\peakwms\domains\models\Settings;
use QD\peakwms\services\VariantService;
use craft\commerce\services\OrderHistories;
use craft\events\RegisterComponentTypesEvent;

class PeakWMS extends BasePlugin
{
    use Routes;
    use Services;

    public static $plugin;
    public string $schemaVersion = "1.0.0";
    public bool $hasCpSettings = true;
    public bool $hasCpSection = false;

    public function init()
    {
        parent::init();
        Craft::setAlias('@QD/peakwms', __DIR__);

        self::$plugin = $this;

        $this->initComponents();
        $this->registerCpUrlRules();
        $this->registerEventListeners();
        $this->_registerWebhookRoutes();
    }

    /**
     * Creates and returns the model used to store the plugin’s settings.
     */
    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }

    /**
     * Registers CP URL rules event
     */
    private function registerCpUrlRules(): void
    {
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function (RegisterUrlRulesEvent $event) {
                $event->rules = array_merge(
                    [
                        'settings/plugins/commerce-peakwms' => 'commerce-peakwms/admin/edit',
                    ],
                    $event->rules
                );
            }
        );
    }

    protected function registerEventListeners()
    {
        //* UTILITY
        // Registrer PeakWMS CP utilities
        Event::on(
            Utilities::class,
            Utilities::EVENT_REGISTER_UTILITIES,
            function (RegisterComponentTypesEvent $event) {
                $event->types[] = PeakUtility::class;
            }
        );

        // On order after save event - sync order data to PeakWMS
        Event::on(Order::class, Order::EVENT_AFTER_SAVE, [OrderService::class, 'handleOrderAfterSave']);

        // On status change sync salesorder data to PeakWMS
        Event::on(OrderHistories::class, OrderHistories::EVENT_ORDER_STATUS_CHANGE, [OrderService::class, 'handleStatusChange']);

        // On variant save sync variant data to PeakWMS
        Event::on(Variant::class, Variant::EVENT_AFTER_SAVE, [VariantService::class, 'afterSave']);

        // On variant delete, delete the product integration in PeakWMS
        Event::on(Variant::class, Variant::EVENT_AFTER_DELETE, [VariantService::class, 'afterDelete']);

    }
}
