{{--
    Look and motion shared by the public pages. Put it first inside a .site-page element, then:
      data-reveal   the block fades in when scrolled to (blocks side by side follow one another)
      data-count    the number in the text counts up from zero
      tone-*        colour of an industry card
    Motion is run by the browser's animation API rather than by adding classes, so Livewire updates don't undo it.
--}}
<style>
    .site-page .hero-section, .site-page .site-cta { background: linear-gradient(-45deg, #1a1a2e, #16213e, #0f3460, #16213e); background-size: 300% 300%; animation: site-gradient 18s ease infinite; }
    .site-page .hero-section .text-white-50, .site-page .site-cta .text-white-50 { color: rgba(255, 255, 255, .75) !important; }
    .site-cta { position: relative; overflow: hidden; }
    .site-page .site-cta h2 { color: #fff; }
    /* Page titles are centred in the space below the fixed menu bar */
    .site-page:not(.home-page) > .hero-section { padding-top: 80px; }
    .site-cta > .container { position: relative; z-index: 1; }

    .site-orb { position: absolute; border-radius: 50%; filter: blur(80px); opacity: .3; pointer-events: none; animation: site-drift 16s ease-in-out infinite alternate; }
    .site-orb-1 { width: 420px; height: 420px; top: -60px; left: -120px; background: #00b4d8; }
    .site-orb-2 { width: 380px; height: 380px; bottom: -80px; right: -60px; background: #0d6efd; animation-delay: -7s; }

    /* Header text arrives line by line */
    .site-intro > * { animation: site-rise .7s cubic-bezier(.2, .8, .2, 1) both; }
    .site-intro > :nth-child(2) { animation-delay: .12s; }
    .site-intro > :nth-child(3) { animation-delay: .24s; }
    .site-intro > :nth-child(4) { animation-delay: .36s; }

    /* Icons floating beside a page header */
    .site-floaters i { position: absolute; width: 68px; height: 68px; border-radius: 22px; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; color: #fff; background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .18); animation: site-float 6s ease-in-out infinite; }
    .site-floaters i:nth-child(1) { top: 28%; left: 6%; }
    .site-floaters i:nth-child(2) { top: 34%; right: 7%; animation-delay: -1.5s; }
    .site-floaters i:nth-child(3) { bottom: 14%; left: 13%; animation-delay: -3s; }
    .site-floaters i:nth-child(4) { bottom: 10%; right: 14%; animation-delay: -4.5s; }

    .tone-hotel { --from: #0077b6; --to: #00b4d8; }
    .tone-restaurant { --from: #c2410c; --to: #fb923c; }
    .tone-retail { --from: #047857; --to: #34d399; }
    .tone-bar { --from: #9d174d; --to: #f472b6; }
    .tone-rental { --from: #92600a; --to: #fbbf24; }
    .tone-carwash { --from: #1d4ed8; --to: #60a5fa; }

    .site-page .feature-card, .site-page .service-card { position: relative; overflow: hidden; }
    .site-page .feature-card::before { content: ''; position: absolute; z-index: 1; inset: 0 0 auto; height: 4px; background: linear-gradient(90deg, #00b4d8, #0d6efd); transform: scaleX(0); transform-origin: left; transition: transform .4s ease; }
    .site-page .feature-card:hover::before { transform: scaleX(1); }
    .site-page .feature-icon { transition: transform .35s cubic-bezier(.3, 1.6, .6, 1); }
    .site-page .feature-card:hover .feature-icon, .site-page [data-reveal]:hover > .d-flex > .feature-icon, .site-page .d-flex:hover > .feature-icon { transform: rotate(-8deg) scale(1.1); }

    .site-page .service-card-img { position: relative; overflow: hidden; background: linear-gradient(135deg, var(--from), var(--to)); }
    .site-page .service-card-img::before, .site-page .service-card-img::after { content: ''; position: absolute; border-radius: 50%; background: rgba(255, 255, 255, .13); transition: transform .6s ease; }
    .site-page .service-card-img::before { width: 170px; height: 170px; top: -60px; right: -40px; }
    .site-page .service-card-img::after { width: 120px; height: 120px; bottom: -50px; left: -20px; }
    .site-page .service-card:hover .service-card-img::before, .site-page .service-card:hover .service-card-img::after { transform: scale(1.5); }
    .site-page .service-card-img i { position: relative; z-index: 1; color: #fff; transition: transform .4s cubic-bezier(.3, 1.6, .6, 1); }
    .site-page .service-card:hover .service-card-img i { transform: scale(1.2) rotate(-6deg); }

    .site-page .listing-card { border-radius: 16px; transition: transform .3s ease, box-shadow .3s ease; }
    .site-page .listing-card:hover { transform: translateY(-8px); box-shadow: 0 20px 45px rgba(0, 0, 0, .14) !important; }
    .site-page .listing-card img { transition: transform .6s ease; }
    .site-page .listing-card:hover img { transform: scale(1.08); }

    .site-pulse { animation: site-pulse 2.4s ease-out infinite; }

    @keyframes site-gradient { 0%, 100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
    @keyframes site-drift { to { transform: translate(80px, 60px) scale(1.15); } }
    @keyframes site-rise { from { opacity: 0; transform: translateY(28px); } to { opacity: 1; transform: none; } }
    @keyframes site-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
    @keyframes site-pulse { 0% { box-shadow: 0 0 0 0 rgba(0, 180, 216, .55); } 70%, 100% { box-shadow: 0 0 0 18px rgba(0, 180, 216, 0); } }

    @media (prefers-reduced-motion: reduce) {
        .site-page *, .site-page *::before, .site-page *::after { animation: none !important; transition: none !important; }
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (! ('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const onceVisible = (el, run) => new IntersectionObserver((entries, observer) => {
            if (! entries.some((entry) => entry.isIntersecting)) return;
            observer.disconnect();
            run();
        }, { threshold: 0.1 }).observe(el);

        document.querySelectorAll('.site-page [data-reveal]').forEach((el) => {
            const sideBySide = [...el.parentElement.children].filter((other) => other.matches('[data-reveal]') && other.offsetTop === el.offsetTop);
            const reveal = el.animate(
                [{ opacity: 0, transform: 'translateY(36px)' }, { opacity: 1, transform: 'none' }],
                { duration: 700, delay: sideBySide.indexOf(el) * 110, easing: 'cubic-bezier(.2, .8, .2, 1)', fill: 'backwards' },
            );
            reveal.pause();
            onceVisible(el, () => reveal.play());
        });

        document.querySelectorAll('.site-page [data-count]').forEach((el) => {
            const [, total, suffix] = el.textContent.trim().match(/^(\d+)(.*)$/) ?? [];
            if (! total) return;
            onceVisible(el, () => {
                const start = performance.now();
                const tick = (now) => {
                    const progress = Math.min(Math.max((now - start) / 1600, 0), 1);
                    el.textContent = Math.round(total * (1 - (1 - progress) ** 3)) + suffix;
                    if (progress < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            });
        });
    });
</script>
