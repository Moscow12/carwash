{{-- Look and animations shared by the public sign-in and register pages. Put it inside an .auth-page element. --}}
<style>
    .auth-page .hero-section { background: linear-gradient(-45deg, #1a1a2e, #16213e, #0f3460, #16213e); background-size: 300% 300%; animation: auth-gradient 18s ease infinite; }
    .auth-orb { position: absolute; border-radius: 50%; filter: blur(70px); opacity: .35; pointer-events: none; animation: auth-drift 16s ease-in-out infinite alternate; }
    .auth-orb-1 { width: 380px; height: 380px; top: 8%; left: -90px; background: #00b4d8; }
    .auth-orb-2 { width: 320px; height: 320px; bottom: 4%; right: -70px; background: #0d6efd; animation-delay: -6s; }

    .auth-page .auth-card { animation: auth-rise .7s cubic-bezier(.2, .8, .2, 1) both; }
    .auth-page .auth-sidebar { background: linear-gradient(160deg, #10243f 0%, #0b4a6f 60%, #0089b3 100%); }
    .auth-logo { display: inline-flex; align-items: center; justify-content: center; width: 110px; height: 110px; border-radius: 30px; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .2); animation: auth-float 4s ease-in-out infinite; }
    .auth-page .auth-sidebar .text-white-50 { color: rgba(255, 255, 255, .8) !important; }
    .auth-perk { animation: auth-slide .5s ease both; }
    .auth-perk:nth-child(1) { animation-delay: .35s; }
    .auth-perk:nth-child(2) { animation-delay: .45s; }
    .auth-perk:nth-child(3) { animation-delay: .55s; }
    .auth-perk:nth-child(4) { animation-delay: .65s; }

    /* Form rows appear one after another */
    .auth-form > .row > * { animation: auth-rise .5s ease both; animation-delay: .5s; }
    .auth-form > .row > :nth-child(1) { animation-delay: .15s; }
    .auth-form > .row > :nth-child(2) { animation-delay: .22s; }
    .auth-form > .row > :nth-child(3) { animation-delay: .29s; }
    .auth-form > .row > :nth-child(4) { animation-delay: .36s; }
    .auth-form > .row > :nth-child(5) { animation-delay: .43s; }
    .auth-form > .row > .auth-reveal { animation: auth-reveal .4s ease both; }

    /* The whole input group reads as one field */
    .auth-form .input-group { border: 2px solid #e3e8ee; border-radius: 12px; background: #f8fafc; overflow: hidden; transition: border-color .2s, box-shadow .2s, background-color .2s; }
    .auth-form .input-group > * { border: 0 !important; background-color: transparent !important; box-shadow: none !important; }
    .auth-form .input-group > .input-group-text i { transition: color .2s, transform .2s; }
    .auth-form .input-group:focus-within { border-color: var(--bims-accent); background: #fff; box-shadow: 0 0 0 4px rgba(0, 180, 216, .15); }
    .auth-form .input-group:focus-within > .input-group-text:first-child i { color: #0089b3 !important; transform: scale(1.15); }
    .auth-form .input-group:has(.is-invalid) { border-color: #dc3545; animation: auth-shake .35s ease; }
    .auth-form input.form-control-site { color: #1e293b; text-overflow: ellipsis; }
    .auth-form input::placeholder { color: #8a97a8; text-overflow: ellipsis; }
    .auth-form input.is-invalid { background-image: none !important; padding-right: .5rem; }

    .auth-eye { width: 46px; justify-content: center; color: #64748b; cursor: pointer; }
    .auth-eye:hover, .auth-eye:focus-visible { color: #0089b3; }
    .auth-eye:focus-visible { outline: 2px solid #0089b3; outline-offset: -4px; border-radius: 10px !important; }
    .auth-eye.is-on i { animation: auth-pop .3s ease; }

    .auth-meter { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
    .auth-meter span { height: 6px; border-radius: 6px; background: #e3e8ee; overflow: hidden; }
    .auth-meter span::after { content: ''; display: block; height: 100%; background: var(--auth-level); transform: scaleX(0); transform-origin: left; transition: transform .35s ease, background-color .35s ease; }
    .auth-meter span.is-on::after { transform: scaleX(1); }
    .auth-rule { color: #64748b; transition: color .2s; }
    .auth-rule.is-ok { color: #157347; }
    .auth-rule.is-bad { color: #dc3545; }
    .auth-rule.is-ok i { animation: auth-pop .3s ease; }

    .auth-switch { background: #f8fafc; border: 2px solid #e3e8ee; border-radius: 14px; transition: border-color .25s, background-color .25s; }
    .auth-switch:hover, .auth-switch.is-on { border-color: var(--bims-accent); }
    .auth-switch.is-on { background: #eefafd; }

    .auth-submit { position: relative; overflow: hidden; }
    .auth-submit::after { content: ''; position: absolute; inset: 0 auto 0 -60%; width: 40%; background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .4), transparent); transform: skewX(-20deg); }
    .auth-submit:hover::after { left: 120%; transition: left .7s ease; }
    .auth-submit:active { transform: scale(.98); }

    @keyframes auth-gradient { 0%, 100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
    @keyframes auth-drift { to { transform: translate(70px, -50px) scale(1.15); } }
    @keyframes auth-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    @keyframes auth-rise { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: none; } }
    @keyframes auth-slide { from { opacity: 0; transform: translateX(-18px); } to { opacity: 1; transform: none; } }
    @keyframes auth-reveal { from { opacity: 0; transform: translateY(-10px) scale(.98); } to { opacity: 1; transform: none; } }
    @keyframes auth-pop { 0% { transform: scale(.5); } 60% { transform: scale(1.25); } 100% { transform: scale(1); } }
    @keyframes auth-shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-5px); } 75% { transform: translateX(5px); } }

    @media (prefers-reduced-motion: reduce) {
        .auth-page *, .auth-page *::after { animation: none !important; transition: none !important; }
    }
</style>
