<?php

declare(strict_types=1);

namespace londonelectricaldistributors\electricalcalc\services;

use InvalidArgumentException;

/**
 * Pure offline SI/IEC electrical physics service (zero regulatory tables).
 */
class ElectricalPhysicsService
{
    public const DISCLAIMER = 'Reference electrical physics calculator only — does not verify BS 7671 regulatory compliance or replace design/sign-off by a qualified electrician.';

    private static bool $assetsEmitted = false;

    public static function resetAssetState(): void
    {
        self::$assetsEmitted = false;
    }

    private function positive(float $val, string $name, float $max = 1e9): float
    {
        if (!is_finite($val) || $val <= 0.0 || $val > $max) {
            throw new InvalidArgumentException("{$name} must be finite and in (0, {$max}].");
        }
        return $val;
    }

    /** @return array<string, mixed> */
    public function ohmsLaw(float $voltageV, float $currentA): array
    {
        $v = $this->positive($voltageV, 'voltageV');
        $i = $this->positive($currentA, 'currentA');
        return [
            'voltage_v' => round($v, 4),
            'current_a' => round($i, 4),
            'resistance_ohm' => round($v / $i, 4),
            'power_w' => round($v * $i, 4),
            'formula' => 'R = V / I; P = V * I',
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /** @return array<string, mixed> */
    public function powerCurrent(string $phase, float $voltageV, float $powerKw, float $powerFactor = 1.0): array
    {
        $ph = strtolower(trim($phase));
        if (!in_array($ph, ['dc', 'single', 'three'], true)) {
            throw new InvalidArgumentException("phase must be 'dc', 'single', or 'three'.");
        }
        $v = $this->positive($voltageV, 'voltageV', 100000.0);
        $kw = $this->positive($powerKw, 'powerKw', 1000000.0);
        $pf = $this->positive($powerFactor, 'powerFactor', 1.0);
        if ($ph === 'dc' && abs($pf - 1.0) > 1e-9) {
            throw new InvalidArgumentException('DC circuits require powerFactor == 1.');
        }

        $kU = $ph === 'three' ? sqrt(3.0) * $v : $v;
        $amps = ($kw * 1000.0) / ($kU * $pf);
        $kva = $kw / $pf;
        $kvar = $kva * sqrt(max(0.0, (1.0 - $pf) * (1.0 + $pf)));

        return [
            'phase' => $ph,
            'voltage_v' => round($v, 2),
            'power_kw' => round($kw, 4),
            'power_factor' => round($pf, 4),
            'current_a' => round($amps, 4),
            'apparent_kva' => round($kva, 4),
            'reactive_kvar' => round($kvar, 4),
            'formula' => $ph === 'three' ? 'I = P / (sqrt(3) * V_LL * pf)' : 'I = P / (V * pf)',
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /** @return array<string, mixed> */
    public function powerFactorCorrection(float $realPowerKw, float $initialPf, float $targetPf): array
    {
        $p = $this->positive($realPowerKw, 'realPowerKw', 1000000.0);
        $pf1 = $this->positive($initialPf, 'initialPf', 1.0);
        $pf2 = $this->positive($targetPf, 'targetPf', 1.0);
        if ($pf2 < $pf1) {
            throw new InvalidArgumentException('targetPf must be >= initialPf.');
        }
        $qc = $p * (tan(acos($pf1)) - tan(acos($pf2)));
        $s1 = $p / $pf1;
        $s2 = $p / $pf2;
        return [
            'real_power_kw' => round($p, 3),
            'initial_pf' => round($pf1, 4),
            'target_pf' => round($pf2, 4),
            'initial_kva' => round($s1, 3),
            'target_kva' => round($s2, 3),
            'kva_reduction' => round($s1 - $s2, 3),
            'required_capacitor_kvar' => round($qc, 3),
            'formula' => 'Qc = P * (tan(acos(pf1)) - tan(acos(pf2)))',
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /** @return array<string, mixed> */
    public function ringFinalContinuity(float $r1, float $rn, float $r2): array
    {
        $r1 = $this->positive($r1, 'r1', 10.0);
        $rn = $this->positive($rn, 'rn', 10.0);
        $r2 = $this->positive($r2, 'r2', 10.0);
        return [
            'line_neutral_midpoint_ohm' => round(($r1 + $rn) / 4.0, 4),
            'line_cpc_midpoint_ohm' => round(($r1 + $r2) / 4.0, 4),
            'line_cpc_origin_ohm' => round(($r1 * $r2) / ($r1 + $r2), 4),
            'formula' => 'Midpoint = (r1 + r2) / 4; Origin = (r1 * r2) / (r1 + r2)',
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /** @return array<string, mixed> */
    public function conduitFill(float $conduitIdMm, float $cableOdMm, int $cableCount): array
    {
        $id = $this->positive($conduitIdMm, 'conduitIdMm', 1000.0);
        $od = $this->positive($cableOdMm, 'cableOdMm', 500.0);
        if ($cableCount < 1 || $cableCount > 10000) {
            throw new InvalidArgumentException('cableCount must be between 1 and 10000.');
        }
        $conduitArea = M_PI * $id * $id / 4.0;
        $cableArea = $cableCount * M_PI * $od * $od / 4.0;
        $fillPct = ($cableCount * $od * $od) / ($id * $id) * 100.0;
        return [
            'conduit_id_mm' => round($id, 2),
            'cable_count' => $cableCount,
            'conduit_area_mm2' => round($conduitArea, 2),
            'total_cable_area_mm2' => round($cableArea, 2),
            'fill_pct' => round($fillPct, 2),
            'formula' => 'Fill % = sum(n * d^2) / D^2 * 100',
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /** @return array<string, mixed> */
    public function voltageDrop(float $mvPerAM, float $currentA, float $lengthM, float $supplyVoltageV = 230.0): array
    {
        $mv = $this->positive($mvPerAM, 'mvPerAM', 1000.0);
        $i = $this->positive($currentA, 'currentA', 100000.0);
        $l = $this->positive($lengthM, 'lengthM', 10000.0);
        $v = $this->positive($supplyVoltageV, 'supplyVoltageV', 100000.0);
        $dropMv = $mv * $i * $l;
        $dropV = $dropMv / 1000.0;
        return [
            'mv_per_a_m' => round($mv, 3),
            'drop_mv' => round($dropMv, 2),
            'drop_v' => round($dropV, 3),
            'drop_pct' => round(($dropV / $v) * 100.0, 2),
            'load_voltage_v' => round($v - $dropV, 3),
            'formula' => 'mV = mV_per_A_m * I * L; V_drop = mV / 1000',
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /** @return array<string, mixed> */
    public function adiabaticCsa(float $faultCurrentA, float $timeS, float $kFactor): array
    {
        $fi = $this->positive($faultCurrentA, 'faultCurrentA', 1000000.0);
        $t = $this->positive($timeS, 'timeS', 100.0);
        $k = $this->positive($kFactor, 'kFactor', 1000.0);
        $i2t = $fi * $fi * $t;
        $s = sqrt($i2t) / $k;
        return [
            'let_through_i2t' => round($i2t, 2),
            'min_csa_mm2' => round($s, 4),
            'min_csa_mm2_rounded_up' => ceil($s * 1000.0) / 1000.0,
            'formula' => 'S = sqrt(I^2 * t) / k',
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /**
     * Render a self-contained offline interactive widget with ZERO frontend credit links
     * (0 <a> tags, 0 http(s):// URLs).
     */
    public function renderWidget(string $theme = 'paper'): string
    {
        $dark = strtolower(trim($theme)) === 'cobalt';
        $id = 'led-ec-' . bin2hex(random_bytes(4));
        $assets = '';
        if (!self::$assetsEmitted) {
            self::$assetsEmitted = true;
            $assets = <<<'HTML'
<style data-led-ec-style="1">
.led-ec-box{max-width:660px;border:1px solid #161d26;border-radius:6px;background:#faf7f0;color:#10151f;font-family:system-ui,-apple-system,sans-serif;overflow:hidden}
.led-ec-box.led-ec-dark{background:#0a2850;color:#f5efe6;border-color:#21457a}
.led-ec-hdr{background:#0a2850;color:#f5efe6;padding:12px 16px;border-bottom:3px solid #b3481a;display:flex;justify-content:space-between;align-items:center}
.led-ec-hdr h3{margin:0;font-size:15px;font-weight:700}
.led-ec-hdr span{font-size:11px;color:#d2dce8;font-family:ui-monospace,monospace}
.led-ec-tabs{display:flex;background:#071e3d;padding:5px 10px 0;gap:6px}
.led-ec-tab{border:0;background:transparent;color:#d2dce8;padding:7px 12px;font-size:12px;font-weight:600;cursor:pointer;border-radius:4px 4px 0 0}
.led-ec-tab.is-active{background:#faf7f0;color:#0a2850;border-top:2px solid #b3481a}
.led-ec-dark .led-ec-tab.is-active{background:#183661;color:#f5efe6}
.led-ec-body{padding:14px 16px}
.led-ec-pane{display:none}.led-ec-pane.is-active{display:block}
.led-ec-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:12px}
.led-ec-grid label{display:flex;flex-direction:column;gap:4px;font-size:11px;font-weight:600;color:#4f5968;min-width:0}
.led-ec-dark .led-ec-grid label{color:#d2dce8}
.led-ec-grid input,.led-ec-grid select{width:100%;min-width:0;box-sizing:border-box;padding:6px 8px;border:1px solid #a99f8d;border-radius:4px;background:#fff;color:#10151f;font-family:ui-monospace,monospace;font-size:13px}
.led-ec-res{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.led-ec-stat{background:#e8e1d2;border:1px solid #c5bcac;border-radius:4px;padding:8px 10px}
.led-ec-dark .led-ec-stat{background:#183661;border-color:#2b4e82}
.led-ec-stat small{display:block;font-size:10.5px;color:#4f5968;margin-bottom:2px}
.led-ec-dark .led-ec-stat small{color:#d2dce8}
.led-ec-stat strong{font-size:16px;color:#0a2850;font-family:ui-monospace,monospace}
.led-ec-dark .led-ec-stat strong{color:#f5efe6}
.led-ec-disc{margin-top:12px;padding-top:8px;border-top:1px solid #c5bcac;font-size:11px;color:#4f5968}
.led-ec-dark .led-ec-disc{border-color:#2b4e82;color:#d2dce8}
</style>
<script data-led-ec-script="1">
(function(){
  function initBox(box){
    if(box.dataset.ledInit) return; box.dataset.ledInit="1";
    box.querySelectorAll('.led-ec-tab').forEach(function(btn){
      btn.addEventListener('click',function(){
        box.querySelectorAll('.led-ec-tab').forEach(function(b){b.classList.remove('is-active');});
        box.querySelectorAll('.led-ec-pane').forEach(function(p){p.classList.remove('is-active');});
        btn.classList.add('is-active');
        var pane=box.querySelector('[data-pane="'+btn.dataset.target+'"]');
        if(pane) pane.classList.add('is-active');
      });
    });
    function num(sel){var el=box.querySelector(sel);var v=parseFloat(el.value);return isFinite(v)?v:NaN;}
    function calcP(){
      var ph=box.querySelector('[data-f="phase"]').value,v=num('[data-f="v"]'),kw=num('[data-f="kw"]'),pf=num('[data-f="pf"]');
      if(!(v>0&&kw>0&&pf>0&&pf<=1)) return;
      var kU=ph==='three'?Math.sqrt(3)*v:v;
      var a=(kw*1000)/(kU*pf),kva=kw/pf,kvar=kva*Math.sqrt(Math.max(0,(1-pf)*(1+pf)));
      box.querySelector('[data-o="amps"]').textContent=a.toFixed(2)+' A';
      box.querySelector('[data-o="kva"]').textContent=kva.toFixed(2)+' kVA';
      box.querySelector('[data-o="kvar"]').textContent=kvar.toFixed(2)+' kVAr';
    }
    function calcVd(){
      var mv=num('[data-f="mv"]'),i=num('[data-f="vdi"]'),l=num('[data-f="vdl"]'),v=num('[data-f="vdv"]');
      if(!(mv>0&&i>0&&l>0&&v>0)) return;
      var dv=(mv*i*l)/1000,pct=(dv/v)*100;
      box.querySelector('[data-o="dv"]').textContent=dv.toFixed(2)+' V';
      box.querySelector('[data-o="dpct"]').textContent=pct.toFixed(2)+'%';
      box.querySelector('[data-o="loadv"]').textContent=(v-dv).toFixed(2)+' V';
    }
    function calcPfc(){
      var kw=num('[data-f="pkw"]'),p1=num('[data-f="pf1"]'),p2=num('[data-f="pf2"]'),k=num('[data-f="adk"]');
      if(kw>0&&p1>0&&p2>=p1&&p2<=1){
        var qc=kw*(Math.tan(Math.acos(p1))-Math.tan(Math.acos(p2)));
        box.querySelector('[data-o="qc"]').textContent=qc.toFixed(2)+' kVAr';
        box.querySelector('[data-o="kvasave"]').textContent=(kw/p1-kw/p2).toFixed(2)+' kVA';
      }
      if(k>0){
        box.querySelector('[data-o="csa"]').textContent=(Math.sqrt(1000*1000*0.1)/k).toFixed(3)+' mm²';
      }
    }
    box.addEventListener('input',function(){calcP();calcVd();calcPfc();});
    calcP();calcVd();calcPfc();
  }
  document.addEventListener('DOMContentLoaded',function(){
    document.querySelectorAll('.led-ec-box').forEach(initBox);
  });
  document.querySelectorAll('.led-ec-box').forEach(initBox);
})();
</script>
HTML;
        }

        $cls = $dark ? 'led-ec-box led-ec-dark' : 'led-ec-box';
        $disc = htmlspecialchars(self::DISCLAIMER, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return $assets . <<<HTML
<div id="{$id}" class="{$cls}" data-led-ec-widget="1">
  <div class="led-ec-hdr">
    <h3>SI/IEC Electrical Physics Calculator</h3>
    <span>Offline · Set-A Physics Only</span>
  </div>
  <div class="led-ec-tabs">
    <button type="button" class="led-ec-tab is-active" data-target="power">1P / 3P Power</button>
    <button type="button" class="led-ec-tab" data-target="vdrop">Custom Voltage Drop</button>
    <button type="button" class="led-ec-tab" data-target="pfc">PFC &amp; Adiabatic</button>
  </div>
  <div class="led-ec-body">
    <div class="led-ec-pane is-active" data-pane="power">
      <div class="led-ec-grid">
        <label>Phase<select data-f="phase"><option value="three" selected>Three-phase</option><option value="single">Single-phase</option><option value="dc">DC</option></select></label>
        <label>Voltage (V)<input type="number" step="any" value="400" data-f="v"></label>
        <label>Power (kW)<input type="number" step="any" value="15" data-f="kw"></label>
        <label>Power Factor<input type="number" step="0.01" value="0.85" data-f="pf"></label>
      </div>
      <div class="led-ec-res">
        <div class="led-ec-stat"><small>Design Current</small><strong data-o="amps">25.47 A</strong></div>
        <div class="led-ec-stat"><small>Apparent Power</small><strong data-o="kva">17.65 kVA</strong></div>
        <div class="led-ec-stat"><small>Reactive Power</small><strong data-o="kvar">9.30 kVAr</strong></div>
      </div>
    </div>
    <div class="led-ec-pane" data-pane="vdrop">
      <div class="led-ec-grid">
        <label>Caller mV/A/m<input type="number" step="any" value="18" data-f="mv"></label>
        <label>Current I (A)<input type="number" step="any" value="20" data-f="vdi"></label>
        <label>Length L (m)<input type="number" step="any" value="25" data-f="vdl"></label>
        <label>Supply (V)<input type="number" step="any" value="230" data-f="vdv"></label>
      </div>
      <div class="led-ec-res">
        <div class="led-ec-stat"><small>Voltage Drop</small><strong data-o="dv">9.00 V</strong></div>
        <div class="led-ec-stat"><small>Percentage Drop</small><strong data-o="dpct">3.91%</strong></div>
        <div class="led-ec-stat"><small>Load Voltage</small><strong data-o="loadv">221.00 V</strong></div>
      </div>
    </div>
    <div class="led-ec-pane" data-pane="pfc">
      <div class="led-ec-grid">
        <label>Load (kW)<input type="number" step="any" value="100" data-f="pkw"></label>
        <label>Initial PF₁<input type="number" step="0.01" value="0.80" data-f="pf1"></label>
        <label>Target PF₂<input type="number" step="0.01" value="0.95" data-f="pf2"></label>
        <label>Caller k (1kA/0.1s)<input type="number" step="any" value="115" data-f="adk"></label>
      </div>
      <div class="led-ec-res">
        <div class="led-ec-stat"><small>Capacitor Qc</small><strong data-o="qc">42.13 kVAr</strong></div>
        <div class="led-ec-stat"><small>kVA Saved</small><strong data-o="kvasave">19.74 kVA</strong></div>
        <div class="led-ec-stat"><small>Adiabatic S</small><strong data-o="csa">2.750 mm²</strong></div>
      </div>
    </div>
    <div class="led-ec-disc">{$disc}</div>
  </div>
</div>
HTML;
    }
}
