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

        /* Ranked bars on one scale */
        .owner-report .rank-row { animation: dash-rise .4s ease-out backwards; }
        .owner-report .rank-bar { height: 10px; border-radius: 0 4px 4px 0; min-width: 2px; animation: dash-widen .8s cubic-bezier(.2, .8, .2, 1) backwards; animation-delay: inherit; }

        /* A part of a split bar that filters the page when clicked */
        .owner-report .option-row { width: 100%; display: flex; align-items: center; gap: 12px; padding: 12px; border: 1px solid var(--ds-border-color); border-radius: 12px; background: transparent; color: inherit; text-align: left; transition: background-color .18s, border-color .18s, transform .18s; }
        .owner-report .option-row:hover { background: rgba(var(--ds-primary-rgb), .06); transform: translateY(-1px); }
        .owner-report .option-row[aria-pressed="true"] { border-color: var(--ds-primary); background: rgba(var(--ds-primary-rgb), .08); }
        .owner-report .filter-panel { animation: dash-rise .25s ease-out; }
</style>
