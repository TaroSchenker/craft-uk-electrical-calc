<?php

declare(strict_types=1);

namespace londonelectricaldistributors\electricalcalc\variables;

use londonelectricaldistributors\electricalcalc\Plugin;
use londonelectricaldistributors\electricalcalc\services\ElectricalPhysicsService;
use Twig\Markup;

class ElectricalPhysicsVariable
{
    private ElectricalPhysicsService $service;

    public function __construct(?ElectricalPhysicsService $service = null)
    {
        $this->service = $service ?? Plugin::getInstance()->getPhysics();
    }

    /** @return array<string, mixed> */
    public function ohmsLaw(float $voltageV, float $currentA): array
    {
        return $this->service->ohmsLaw($voltageV, $currentA);
    }

    /** @return array<string, mixed> */
    public function powerCurrent(string $phase, float $voltageV, float $powerKw, float $powerFactor = 1.0): array
    {
        return $this->service->powerCurrent($phase, $voltageV, $powerKw, $powerFactor);
    }

    /** @return array<string, mixed> */
    public function powerFactorCorrection(float $realPowerKw, float $initialPf, float $targetPf): array
    {
        return $this->service->powerFactorCorrection($realPowerKw, $initialPf, $targetPf);
    }

    /** @return array<string, mixed> */
    public function ringFinalContinuity(float $r1, float $rn, float $r2): array
    {
        return $this->service->ringFinalContinuity($r1, $rn, $r2);
    }

    /** @return array<string, mixed> */
    public function conduitFill(float $conduitIdMm, float $cableOdMm, int $cableCount): array
    {
        return $this->service->conduitFill($conduitIdMm, $cableOdMm, $cableCount);
    }

    /** @return array<string, mixed> */
    public function voltageDrop(float $mvPerAM, float $currentA, float $lengthM, float $supplyVoltageV = 230.0): array
    {
        return $this->service->voltageDrop($mvPerAM, $currentA, $lengthM, $supplyVoltageV);
    }

    /** @return array<string, mixed> */
    public function adiabaticCsa(float $faultCurrentA, float $timeS, float $kFactor): array
    {
        return $this->service->adiabaticCsa($faultCurrentA, $timeS, $kFactor);
    }

    public function render(string $theme = 'paper'): Markup|string
    {
        $html = $this->service->renderWidget($theme);
        if (class_exists(Markup::class)) {
            return new Markup($html, 'UTF-8');
        }
        return $html;
    }
}
