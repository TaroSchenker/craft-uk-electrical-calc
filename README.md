# UK Electrical Physics Calculator for Craft CMS 4 & 5

Offline MIT Craft CMS 4 & 5 Twig plugin providing pure SI/IEC electrical engineering physics helpers and an interactive zero-credit-link widget, maintained by [London Electrical Distributors](https://londonelectricaldistributors.co.uk/).

> **Disclaimer:** Reference electrical physics calculator only — does not verify BS 7671 regulatory compliance or replace design/sign-off by a qualified electrician. Zero copyrighted regulatory tables are included; voltage drop (`mV/A/m`) and adiabatic (`k`) methods strictly require caller-supplied constants.

## Twig Usage

```twig
{# Render interactive zero-external-link widget (paper or cobalt theme) #}
{{ craft.ukElectricalCalc.render('paper') }}

{# Server-side Twig helpers #}
{% set threeP = craft.ukElectricalCalc.powerCurrent('three', 400, 15, 0.85) %}
Design current: {{ threeP.current_a }} A ({{ threeP.apparent_kva }} kVA)

{% set vd = craft.ukElectricalCalc.voltageDrop(18, 20, 25, 230) %}
Voltage drop: {{ vd.drop_v }} V ({{ vd.drop_pct }}%)
```

## Links

- Online calculators: [https://londonelectricaldistributors.co.uk/tools](https://londonelectricaldistributors.co.uk/tools)
- Methodology: [https://londonelectricaldistributors.co.uk/methodology](https://londonelectricaldistributors.co.uk/methodology)
- London Electrical Distributors: [https://londonelectricaldistributors.co.uk/](https://londonelectricaldistributors.co.uk/)
