const bootLanding = () => {
    const body = document.body;
    const nav = document.querySelector('[data-landing-nav]');
    const mobileButton = document.querySelector('[data-mobile-toggle]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    const themeButtons = [...document.querySelectorAll('[data-landing-theme]')];
    const setTheme = (theme) => {
        body.dataset.theme = theme;
        localStorage.setItem('veepro-landing-theme', theme);
        themeButtons.forEach((button) => button.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false'));
    };
    setTheme(localStorage.getItem('veepro-landing-theme') || 'light');
    themeButtons.forEach((button) => button.addEventListener('click', () => setTheme(body.dataset.theme === 'dark' ? 'light' : 'dark')));
    mobileButton?.addEventListener('click', () => { const open = mobileMenu?.classList.toggle('is-open'); mobileButton.setAttribute('aria-expanded', open ? 'true' : 'false'); });
    mobileMenu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => { mobileMenu.classList.remove('is-open'); mobileButton?.setAttribute('aria-expanded', 'false'); }));
    document.addEventListener('click', (event) => { if (mobileMenu?.classList.contains('is-open') && !mobileMenu.contains(event.target) && !mobileButton.contains(event.target)) mobileMenu.classList.remove('is-open'); });
    let scrollFrame = 0; let scrolled = false;
    const onScroll = () => { if (scrollFrame) return; scrollFrame = requestAnimationFrame(() => { scrollFrame = 0; const next = window.scrollY > 24; if (next !== scrolled) { scrolled = next; nav?.classList.toggle('is-scrolled', next); } }); };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
    const sectionLinks = [...document.querySelectorAll('[data-section-links] a')];
    const sections = sectionLinks.map((link) => document.querySelector(link.getAttribute('href'))).filter(Boolean);
    const sectionObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => { if (!entry.isIntersecting) return; sectionLinks.forEach((link) => link.classList.toggle('is-current', link.getAttribute('href') === '#' + entry.target.id)); });
    }, { rootMargin: '-35% 0px -55% 0px' });
    sections.forEach((section) => sectionObserver.observe(section));
    document.querySelectorAll('[data-reveal]').forEach((element) => new IntersectionObserver(([entry], observer) => { if (entry.isIntersecting) { element.classList.add('is-visible'); observer.disconnect(); } }, { threshold: .12 }).observe(element));
    document.querySelectorAll('[data-faq]').forEach((item) => item.querySelector('button')?.addEventListener('click', () => { document.querySelectorAll('[data-faq]').forEach((other) => { if (other !== item) other.classList.remove('is-open'); }); item.classList.toggle('is-open'); }));
    document.querySelectorAll('[data-pricing-toggle] button').forEach((button) => button.addEventListener('click', () => { document.querySelectorAll('[data-pricing-toggle] button').forEach((other) => other.classList.toggle('is-active', other === button)); document.querySelectorAll('[data-monthly],[data-yearly]').forEach((price) => price.hidden = button.dataset.pricingToggle !== price.dataset.pricePeriod); }));
    document.querySelectorAll('[data-showcase-tab]').forEach((button) => button.addEventListener('click', () => { document.querySelectorAll('[data-showcase-tab]').forEach((other) => other.classList.toggle('is-active', other === button)); document.querySelectorAll('[data-showcase-panel]').forEach((panel) => panel.hidden = panel.dataset.showcasePanel !== button.dataset.showcaseTab); }));
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootLanding); else bootLanding();
