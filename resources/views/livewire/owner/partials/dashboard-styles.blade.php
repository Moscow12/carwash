{{-- Shared look of the owner dashboards. Wrap the page in .owner-dashboard. --}}
<style>
    /* Chart colours: one fixed colour per measure, checked for colour-blind separation on light and dark cards */
    .owner-dashboard {
        --series-revenue: #2a78d6;
        --series-expenses: #eb6834;
        --series-purchases: #4a3aa7;
        --series-profit: #00a76f;
        --chart-surface: var(--ds-card-bg, var(--ds-body-bg));
        --axis-width: 48px;
    }
    @media (prefers-color-scheme: dark) {
        :root:where(:not([data-bs-theme="light"])) .owner-dashboard { --series-revenue: #3987e5; --series-expenses: #d95926; --series-purchases: #9085e9; --series-profit: #199e70; }
    }
    :root[data-bs-theme="dark"] .owner-dashboard { --series-revenue: #3987e5; --series-expenses: #d95926; --series-purchases: #9085e9; --series-profit: #199e70; }

    .owner-dashboard .card { border: 1px solid var(--ds-border-color) !important; border-radius: 16px; animation: dash-rise .4s ease-out backwards; }
    .owner-dashboard .kpi-card { transition: transform .18s, box-shadow .18s; }
    @media (hover: hover) { .owner-dashboard .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0, 0, 0, .08) !important; } }
    .owner-dashboard .kpi-icon { width: 40px; height: 40px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .owner-dashboard .kpi-value { font-size: clamp(1rem, .8rem + 1vw, 1.65rem); white-space: nowrap; font-weight: 700; line-height: 1.2; }
    .owner-dashboard .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .owner-dashboard .legend-swatch { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }

    /* Mini columns on the KPI cards: past months quiet, selected month in colour */
    .owner-dashboard .spark { display: flex; align-items: flex-end; gap: 3px; height: 34px; }
    .owner-dashboard .spark span { width: 8px; min-height: 2px; border-radius: 3px 3px 0 0; background: var(--ds-gray-300); animation: dash-grow .6s cubic-bezier(.2, .8, .2, 1) backwards; }
    .owner-dashboard .spark span:last-child { background: var(--spark-color); }

    /* Shared plot frame: axis values on the left, hairline grid behind the marks */
    .owner-dashboard .plot { position: relative; height: 230px; margin-left: var(--axis-width); }
    .owner-dashboard .plot-grid { position: absolute; left: 0; right: 0; border-top: 1px solid var(--ds-border-color); }
    .owner-dashboard .plot-grid > span { position: absolute; right: 100%; top: -.6em; padding-right: 8px; font-size: .72rem; line-height: 1.2; color: var(--ds-secondary-color); white-space: nowrap; font-variant-numeric: tabular-nums; }
    .owner-dashboard .chart-tooltip { position: absolute; z-index: 5; min-width: 190px; width: max-content; white-space: nowrap; padding: 10px 12px; border-radius: 10px; background: var(--chart-surface); border: 1px solid var(--ds-border-color); box-shadow: 0 8px 24px rgba(0, 0, 0, .16); font-size: .8rem; text-align: left; color: var(--ds-body-color); pointer-events: none; }
    .owner-dashboard .line-key { width: 12px; height: 3px; border-radius: 2px; display: inline-block; vertical-align: middle; }

    /* Monthly columns */
    .owner-dashboard .trend { position: absolute; inset: 0; display: grid; grid-template-columns: repeat(6, 1fr); }
    .owner-dashboard .trend-month { position: relative; height: 100%; display: flex; align-items: flex-end; justify-content: center; gap: 2px; border-radius: 8px 8px 0 0; padding: 0; background: transparent; border: 0; transition: background-color .15s; }
    .owner-dashboard .trend-month.selected { background: rgba(var(--ds-primary-rgb), .08); }
    .owner-dashboard .trend-month:hover { background: rgba(var(--ds-primary-rgb), .13); }
    .owner-dashboard .trend-month:focus-visible { outline: 2px solid var(--ds-primary); outline-offset: -2px; }
    .owner-dashboard .trend-bar { width: min(24px, 34%); transition: height .5s cubic-bezier(.2, .8, .2, 1); animation: dash-grow .7s cubic-bezier(.2, .8, .2, 1) backwards; animation-delay: inherit; }
    .owner-dashboard .trend-bar.revenue { background: var(--series-revenue); border-radius: 4px 4px 0 0; }
    .owner-dashboard .trend-bar.costs { display: flex; flex-direction: column; justify-content: flex-end; gap: 2px; }
    .owner-dashboard .trend-bar.costs > span:first-child { border-radius: 4px 4px 0 0; }
    .owner-dashboard .trend-month .chart-tooltip { display: none; top: 8px; left: calc(100% - 6px); }
    .owner-dashboard .trend-month:nth-child(n+4) .chart-tooltip { left: auto; right: calc(100% - 6px); }
    .owner-dashboard .trend-month:hover .chart-tooltip, .owner-dashboard .trend-month:focus-visible .chart-tooltip { display: block; animation: dash-fade .15s ease-out; }
    .owner-dashboard .trend-labels { display: grid; grid-template-columns: repeat(6, 1fr); margin-left: var(--axis-width); text-align: center; }
    .owner-dashboard .trend-labels .row-title { position: absolute; right: 100%; bottom: 0; padding-right: 8px; }

    /* Daily curve */
    .owner-dashboard .daily { cursor: crosshair; touch-action: pan-y; border-radius: 6px; }
    .owner-dashboard .daily:focus-visible { outline: 2px solid var(--ds-primary); outline-offset: 4px; }
    .owner-dashboard .daily svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; animation: dash-reveal 1.1s ease-out; }
    .owner-dashboard .daily-line { fill: none; stroke: var(--series-revenue); stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; vector-effect: non-scaling-stroke; }
    .owner-dashboard .daily-area { fill: var(--series-revenue); opacity: .1; }
    .owner-dashboard .daily-dot { position: absolute; width: 12px; height: 12px; margin: -6px 0 0 -6px; border-radius: 50%; background: var(--series-revenue); border: 2px solid var(--chart-surface); pointer-events: none; }
    .owner-dashboard .daily-dot.end { animation: dash-fade .3s 1s backwards; }
    .owner-dashboard .daily-cross { position: absolute; top: 0; bottom: 0; width: 1px; background: var(--ds-secondary-color); pointer-events: none; }
    .owner-dashboard .daily-labels { position: relative; height: 1.4em; margin: 8px 0 0 var(--axis-width); }
    .owner-dashboard .daily-labels span { position: absolute; transform: translateX(-50%); font-size: .75rem; color: var(--ds-secondary-color); }

    /* Where the money went */
    .owner-dashboard .split-bar { display: flex; gap: 2px; height: 28px; animation: dash-reveal .9s ease-out; }
    .owner-dashboard .split-bar > span { min-width: 3px; border-radius: 4px; display: flex; align-items: center; padding-left: 8px; font-size: .75rem; font-weight: 600; color: #fff; transition: flex-grow .5s; }
    :root[data-bs-theme="dark"] .owner-dashboard .split-bar > span { color: #0b0b0b; }

    .owner-dashboard .meter { height: 8px; border-radius: 999px; background: var(--ds-secondary-bg); overflow: hidden; }
    .owner-dashboard .meter > span { display: block; height: 100%; border-radius: 999px; transition: width .5s; animation: dash-widen .8s ease-out backwards; }
    .owner-dashboard .location-icon { width: 38px; height: 38px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .owner-dashboard .table thead th { font-size: .75rem; text-transform: uppercase; letter-spacing: .03em; color: var(--ds-secondary-color); white-space: nowrap; }
    .owner-dashboard .table-view summary { cursor: pointer; font-size: .8rem; color: var(--ds-secondary-color); width: fit-content; }

    @media (max-width: 575.98px) {
        .owner-dashboard { --axis-width: 40px; }
        .owner-dashboard .plot { height: 190px; }
        .owner-dashboard .chart-tooltip { min-width: 160px; padding: 8px 10px; }
    }

    @keyframes dash-rise { from { opacity: 0; transform: translateY(12px); } }
    @keyframes dash-grow { from { height: 0; } }
    @keyframes dash-widen { from { width: 0; } }
    @keyframes dash-fade { from { opacity: 0; } }
    @keyframes dash-reveal { from { clip-path: inset(-20px 100% -20px -20px); } to { clip-path: inset(-20px -20px -20px -20px); } }

    @media (prefers-reduced-motion: reduce) {
        .owner-dashboard, .owner-dashboard * { animation: none !important; transition: none !important; }
    }
</style>
