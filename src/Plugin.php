<?php

declare(strict_types=1);

namespace londonelectricaldistributors\electricalcalc;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\web\twig\variables\CraftVariable;
use londonelectricaldistributors\electricalcalc\services\ElectricalPhysicsService;
use londonelectricaldistributors\electricalcalc\twig\ElectricalPhysicsTwigExtension;
use londonelectricaldistributors\electricalcalc\variables\ElectricalPhysicsVariable;
use yii\base\Event;

class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
    public bool $hasCpSettings = false;
    public bool $hasCpSection = false;

    public function init(): void
    {
        parent::init();

        $this->setComponents([
            'physics' => ElectricalPhysicsService::class,
        ]);

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            function (Event $event): void {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('ukElectricalCalc', ElectricalPhysicsVariable::class);
            }
        );

        if (Craft::$app->getRequest()->getIsSiteRequest()) {
            Craft::$app->getView()->registerTwigExtension(
                new ElectricalPhysicsTwigExtension($this->getPhysics())
            );
        }
    }

    public function getPhysics(): ElectricalPhysicsService
    {
        /** @var ElectricalPhysicsService $service */
        $service = $this->get('physics');
        return $service;
    }
}
