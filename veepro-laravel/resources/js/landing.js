const bootLanding = () => {
    const body = document.body;
    const nav = document.querySelector('[data-landing-nav]');
    const mobileButton = document.querySelector('[data-mobile-toggle]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    const themeButton = document.querySelector('[data-landing-theme]');
    const setTheme = (theme) => {
        body.dataset.theme = theme;
        localStorage.setItem('veepro-landing-theme', theme);
        themeButton?.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
    };
    setTheme(localStorage.getItem('veepro-landing-theme') || 'light');
    themeButton?.addEventListener('click', () => setTheme(body.dataset.theme === 'dark' ? 'light' : 'dark'));
    mobileButton?.addEventListener('click', () => { const open = mobileMenu?.classList.toggle('is-open'); mobileButton.setAttribute('aria-expanded', open ? 'true' : 'false'); });
    mobileMenu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => mobileMenu.classList.remove('is-open')));
    document.addEventListener('click', (event) => { if (mobileMenu?.classList.contains('is-open') && !mobileMenu.contains(event.target) && !mobileButton.contains(event.target)) mobileMenu.classList.remove('is-open'); });
    const onScroll = () => nav?.classList.toggle('is-scrolled', window.scrollY > 24);
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
    document.querySelectorAll('[data-reveal]').forEach((element) => new IntersectionObserver(([entry], observer) => { if (entry.isIntersecting) { element.classList.add('is-visible'); observer.disconnect(); } }, { threshold: .12 }).observe(element));
    document.querySelectorAll('[data-faq]').forEach((item) => item.querySelector('button')?.addEventListener('click', () => { document.querySelectorAll('[data-faq]').forEach((other) => { if (other !== item) other.classList.remove('is-open'); }); item.classList.toggle('is-open'); }));
    document.querySelectorAll('[data-pricing-toggle] button').forEach((button) => button.addEventListener('click', () => { document.querySelectorAll('[data-pricing-toggle] button').forEach((other) => other.classList.toggle('is-active', other === button)); document.querySelectorAll('[data-monthly],[data-yearly]').forEach((price) => price.hidden = button.dataset.pricingToggle !== price.dataset.pricePeriod); }));
    document.querySelectorAll('[data-showcase-tab]').forEach((button) => button.addEventListener('click', () => { document.querySelectorAll('[data-showcase-tab]').forEach((other) => other.classList.toggle('is-active', other === button)); document.querySelectorAll('[data-showcase-panel]').forEach((panel) => panel.hidden = panel.dataset.showcasePanel !== button.dataset.showcaseTab); }));
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootLanding); else bootLanding();
