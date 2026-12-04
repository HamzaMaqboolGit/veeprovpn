const bootLanding = () => {
    const body = document.body;
    const nav = document.querySelector('[data-landing-nav]');
    const mobileButton = document.querySelector('[data-mobile-toggle]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    const themeButtons = [...document.querySelectorAll('[data-landing-theme]')];
    const setTheme = (theme) => {
        body.dataset.theme = theme;
        localStorage.setItem('veepro-landing-theme', theme);
        document.querySelectorAll('[data-light-logo]').forEach((logo) => { logo.src = theme === 'dark' ? (logo.dataset.darkLogo || logo.dataset.lightLogo) : logo.dataset.lightLogo; });
        themeButtons.forEach((button) => button.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false'));
    };
    setTheme(localStorage.getItem('veepro-landing-theme') || body.dataset.theme || 'light');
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
    const showcaseTabs = [...document.querySelectorAll('[data-showcase-tab]')];
    const showcasePanels = [...document.querySelectorAll('[data-showcase-panel]')];
    const activateShowcase = (button) => { showcaseTabs.forEach((other) => { const active = other === button; other.classList.toggle('is-active', active); other.setAttribute('aria-selected', active ? 'true' : 'false'); }); showcasePanels.forEach((panel) => { const active = panel.dataset.showcasePanel === button.dataset.showcaseTab; panel.hidden = !active; panel.classList.toggle('is-active', active); }); };
    showcaseTabs.forEach((button, index) => { button.addEventListener('click', () => activateShowcase(button)); button.addEventListener('keydown', (event) => { if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return; event.preventDefault(); const next = event.key === 'Home' ? 0 : event.key === 'End' ? showcaseTabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + showcaseTabs.length) % showcaseTabs.length; showcaseTabs[next].focus(); activateShowcase(showcaseTabs[next]); }); });
    if (showcaseTabs[0]) activateShowcase(showcaseTabs[0]);
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootLanding); else bootLanding();
