<?php

declare(strict_types=1);

namespace londonelectricaldistributors\electricalcalc\twig;

use londonelectricaldistributors\electricalcalc\services\ElectricalPhysicsService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ElectricalPhysicsTwigExtension extends AbstractExtension
{
    public function __construct(private readonly ElectricalPhysicsService $service)
    {
    }

    /** @return array<int, TwigFunction> */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('led_ohms_law', [$this->service, 'ohmsLaw']),
            new TwigFunction('led_power_current', [$this->service, 'powerCurrent']),
            new TwigFunction('led_pfc', [$this->service, 'powerFactorCorrection']),
            new TwigFunction('led_ring_final', [$this->service, 'ringFinalContinuity']),
            new TwigFunction('led_conduit_fill', [$this->service, 'conduitFill']),
            new TwigFunction('led_voltage_drop', [$this->service, 'voltageDrop']),
            new TwigFunction('led_adiabatic_csa', [$this->service, 'adiabaticCsa']),
            new TwigFunction('led_electrical_widget', [$this->service, 'renderWidget'], ['is_safe' => ['html']]),
        ];
    }
}
