{{-- Shared look of the owner reports, on top of dashboard-styles. Wrap the page in .owner-dashboard.owner-report. --}}
<style>
        .owner-report .kpi-value { white-space: normal; font-variant-numeric: tabular-nums; }
        .owner-report .series-line { fill: none; stroke-width: 2.5; stroke-linejoin: round; stroke-linecap: round; vector-effect: non-scaling-stroke; }
        .owner-report .series-area { opacity: .1; }
        .owner-report .plot-grid.zero { border-top-color: var(--ds-secondary-color); }

        .owner-report .tab-strip { display: flex; gap: 4px; padding: 4px; border-radius: 12px; background: var(--ds-secondary-bg); overflow-x: auto; }
        .owner-report .tab-strip button { min-height: 38px; padding: 0 14px; border: 0; border-radius: 9px; background: transparent; font-size: .875rem; font-weight: 600; white-space: nowrap; color: var(--ds-secondary-color); transition: background-color .18s, color .18s, box-shadow .18s; }
        .owner-report .tab-strip button:hover { color: var(--ds-body-color); }
        .owner-report .tab-strip button[aria-selected="true"] { background: var(--chart-surface); color: var(--ds-body-color); box-shadow: 0 1px 4px rgba(0, 0, 0, .16); }
        .owner-report .tab-strip button:focus-visible { outline: 2px solid var(--ds-primary); }
        .owner-report .breakdown > :not(caption) > * > * { padding-inline: 10px; }
        .owner-report .daily-labels .at-end { transform: translateX(-100%); }
        .owner-report .daily-labels .at-start { transform: none; }
        .owner-report .breakdown tbody tr { animation: dash-fade .35s ease-out backwards; }
        .owner-report .breakdown tfoot td { font-weight: 700; border-top: 2px solid var(--ds-border-color); }
</style>
