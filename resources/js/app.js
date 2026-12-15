/*
 * NOBARI public site: small, framework-free behaviour for every page.
 * Livewire/Alpine are loaded only by layouts that host a Livewire component.
 */

import { initAnalytics, track } from './analytics';

// Make the self-hosted fonts part of the Vite manifest so the layout can preload them.
import.meta.glob(['../fonts/*.woff2'], { eager: false });

const STORAGE = {
    theme: 'theme',
    localeChosen: 'nobari.locale_chosen',
    suggestionDismissed: 'nobari.locale_suggestion_dismissed',
};

const store = {
    get(key) {
        try {
            return localStorage.getItem(key);
        } catch {
            return null;
        }
    },
    set(key, value) {
        try {
            localStorage.setItem(key, value);
        } catch {
            /* private mode: ignore */
        }
    },
};

/* ------------------------------------------------------------------
 | Theme toggle. The inline script in <head> sets the initial theme
 | before first paint; this only handles switching.
 * ------------------------------------------------------------------ */
function initThemeToggle() {
    const root = document.documentElement;
    const toggles = document.querySelectorAll('[data-theme-toggle]');
    const metas = document.querySelectorAll('meta[name="theme-color"]');

    const apply = (theme) => {
        root.dataset.theme = theme;
        toggles.forEach((button) => button.setAttribute('aria-pressed', String(theme === 'dark')));
        const colour = getComputedStyle(root).getPropertyValue('--bg').trim();
        metas.forEach((meta) => meta.setAttribute('content', colour));
    };

    toggles.forEach((button) => {
        button.setAttribute('aria-pressed', String(root.dataset.theme === 'dark'));
        button.addEventListener('click', () => {
            const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
            apply(next);
            store.set(STORAGE.theme, next);
            track('Theme switch', { theme: next });
        });
    });
}

/* ------------------------------------------------------------------
 | Header: glass at the top, solid after 24px of scroll.
 * ------------------------------------------------------------------ */
function initHeader() {
    const header = document.querySelector('[data-site-header]');
    if (!header) return;

    let ticking = false;
    const update = () => {
        header.toggleAttribute('data-scrolled', window.scrollY > 24);
        ticking = false;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        },
        { passive: true },
    );
    update();
}

/* ------------------------------------------------------------------
 | Mobile menu.
 * ------------------------------------------------------------------ */
function initMobileMenu() {
    const button = document.querySelector('[data-menu-toggle]');
    const menu = button && document.getElementById(button.getAttribute('aria-controls'));
    if (!button || !menu) return;

    const setOpen = (open) => {
        button.setAttribute('aria-expanded', String(open));
        menu.hidden = !open;
        button.querySelector('[data-icon-open]')?.toggleAttribute('hidden', open);
        button.querySelector('[data-icon-close]')?.toggleAttribute('hidden', !open);
    };

    button.addEventListener('click', () => setOpen(button.getAttribute('aria-expanded') !== 'true'));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            button.focus();
        }
    });

    // Close when the viewport grows past the desktop breakpoint.
    window.matchMedia('(min-width: 80rem)').addEventListener('change', (event) => {
        if (event.matches) setOpen(false);
    });
}

/* ------------------------------------------------------------------
 | Language: remember an explicit choice, and suggest (never force)
 | the browser language on a first visit.
 * ------------------------------------------------------------------ */
function initLanguage() {
    document.querySelectorAll('[data-locale-choice]').forEach((link) => {
        link.addEventListener('click', () => store.set(STORAGE.localeChosen, link.dataset.localeChoice));
    });

    const banners = document.querySelectorAll('[data-locale-suggestion]');
    if (!banners.length) return;
    if (store.get(STORAGE.localeChosen) || store.get(STORAGE.suggestionDismissed)) return;

    const pageLocale = document.documentElement.lang;
    const supported = Array.from(banners, (banner) => banner.dataset.localeSuggestion).concat(pageLocale);
    const browser = (navigator.languages?.length ? navigator.languages : [navigator.language || ''])
        .map((tag) => tag.slice(0, 2).toLowerCase())
        .find((code) => supported.includes(code));

    if (!browser || browser === pageLocale) return;

    const banner = document.querySelector(`[data-locale-suggestion="${browser}"]`);
    if (!banner) return;

    banner.hidden = false;
    banner.querySelector('[data-locale-suggestion-dismiss]')?.addEventListener('click', () => {
        banner.hidden = true;
        store.set(STORAGE.suggestionDismissed, '1');
    });
}

/* ------------------------------------------------------------------
 | Homepage, phones: show the sticky Join button once the hero has
 | scrolled out of view.
 * ------------------------------------------------------------------ */
function initStickyJoin() {
    const button = document.querySelector('[data-sticky-join]');
    const hero = document.querySelector('[data-hero]');
    if (!button || !hero || !('IntersectionObserver' in window)) return;

    new IntersectionObserver(([entry]) => {
        button.hidden = entry.isIntersecting;
    }).observe(hero);
}

/* ------------------------------------------------------------------
 | Homepage hero globe: its code and data load separately, after the
 | page is idle, so they never delay the first paint.
 * ------------------------------------------------------------------ */
function initGlobe() {
    const container = document.querySelector('[data-globe]');
    if (!container || !('ResizeObserver' in window)) return;

    const load = () => import('./globe.js').then(({ initGlobe: start }) => start(container));
    'requestIdleCallback' in window ? requestIdleCallback(load, { timeout: 2000 }) : setTimeout(load, 200);
}

/* ------------------------------------------------------------------
 | Share links: "Copy link" buttons (hidden until this runs).
 * ------------------------------------------------------------------ */
function initCopyLinks() {
    document.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.hidden = false;
        const label = button.querySelector('span');
        const original = label?.textContent;
        const status = button.closest('div')?.querySelector('[data-copy-status]');

        button.addEventListener('click', async () => {
            const url = button.dataset.copyLink;
            try {
                await navigator.clipboard.writeText(url);
            } catch {
                window.prompt('', url); // no clipboard access: let the visitor copy it by hand
                return;
            }
            if (label) label.textContent = button.dataset.copiedLabel;
            if (status) status.textContent = button.dataset.copiedLabel;
            setTimeout(() => {
                if (label) label.textContent = original;
                if (status) status.textContent = '';
            }, 2500);
        });
    });
}

/* ------------------------------------------------------------------
 | Forms sent to the server (contact, consent renewal): when the page
 | comes back with errors, focus the first field with one, or the form's
 | own message, so a screen reader reads it out (Phase 10).
 * ------------------------------------------------------------------ */
function initFormErrors() {
    if (document.querySelector('main [wire\\:id]')) return; // Livewire forms handle their own
    const field = document.querySelector('main form [aria-invalid="true"]');
    const message = document.querySelector('main [role="alert"]');
    const target = field || message;
    if (!target) return;
    if (!field) target.setAttribute('tabindex', '-1');
    // On the next frame, after the browser's own jump to #contact-form.
    requestAnimationFrame(() => {
        target.scrollIntoView({ block: 'center' });
        target.focus({ preventScroll: true });
    });
}

/* ------------------------------------------------------------------
 | Homepage German lessons section (Phase 11 addition): phrase cards
 | flip on click, "Show in English" adds the translation under each
 | chat message, and the chat and level bars animate in once they
 | scroll into view (not under reduced motion; without this script
 | everything simply shows).
 * ------------------------------------------------------------------ */
function initGermanLessons() {
    document.querySelectorAll('[data-phrase-card]').forEach((card) => {
        card.addEventListener('click', () => {
            card.setAttribute('aria-pressed', card.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
        });
    });

    document.querySelectorAll('[data-lesson-gloss]').forEach((button) => {
        const chat = button.closest('[data-lesson-chat]');
        button.addEventListener('click', () => {
            const on = button.getAttribute('aria-pressed') !== 'true';
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            button.querySelector('[data-gloss-show]').hidden = on;
            button.querySelector('[data-gloss-hide]').hidden = !on;
            chat?.querySelectorAll('.lesson-gloss').forEach((gloss) => { gloss.hidden = !on; });
        });
    });

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const animated = document.querySelectorAll('[data-lesson-chat], #german-lessons .illustration-growth');
    if (reduced || !animated.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.setAttribute('data-in-view', '');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.3 });

    animated.forEach((element) => {
        element.setAttribute('data-animate', '');
        observer.observe(element);
    });
}

/* ------------------------------------------------------------------
 | Section dividers: draw the line in once it scrolls into view
 | (.section-divider in app.css). Reduced motion: a still line.
 * ------------------------------------------------------------------ */
function initSectionDividers() {
    const dividers = document.querySelectorAll('[data-section-divider]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced || !dividers.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.setAttribute('data-in-view', '');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -15% 0px' });

    dividers.forEach((divider) => {
        divider.setAttribute('data-animate', '');
        observer.observe(divider);
    });
}

/* ------------------------------------------------------------------
 | Scroll reveal (Phase 11 addition): the closing panel and the footer
 | (resources/css/closing.css). A [data-reveal] container that is still
 | below the fold gets data-animate (its items hide), then data-in-view
 | once it scrolls in (they play in, one after another). One already on
 | screen, and every one under reduced motion, only gets data-in-view,
 | so nothing visible ever disappears.
 * ------------------------------------------------------------------ */
function initReveal() {
    const containers = document.querySelectorAll('[data-reveal]');
    if (!containers.length) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced || !('IntersectionObserver' in window)) {
        containers.forEach((container) => container.setAttribute('data-in-view', ''));
        return;
    }

    const seen = new WeakSet();
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            const first = !seen.has(entry.target);
            seen.add(entry.target);

            if (entry.isIntersecting) {
                entry.target.setAttribute('data-in-view', '');
                observer.unobserve(entry.target);
            } else if (first) {
                entry.target.setAttribute('data-animate', '');
            }
        });
    }, { rootMargin: '0px 0px -12% 0px' });

    containers.forEach((container) => observer.observe(container));
}

/* ------------------------------------------------------------------
 | Pointer highlight (Phase 11 addition): a soft light that follows the
 | mouse across [data-spotlight] panels. Mouse and trackpad only.
 * ------------------------------------------------------------------ */
function initSpotlight() {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    document.querySelectorAll('[data-spotlight]').forEach((panel) => {
        let frame = 0;
        let point = null;

        panel.addEventListener('pointermove', (event) => {
            point = event;
            if (frame) return;
            frame = requestAnimationFrame(() => {
                const box = panel.getBoundingClientRect();
                panel.style.setProperty('--mx', `${Math.round(point.clientX - box.left)}px`);
                panel.style.setProperty('--my', `${Math.round(point.clientY - box.top)}px`);
                frame = 0;
            });
        });

        panel.addEventListener('pointerleave', () => {
            panel.style.removeProperty('--mx');
            panel.style.removeProperty('--my');
        });
    });
}

/* ------------------------------------------------------------------
 | Show/hide password (Phase 11 addition, talent sign-in): the button
 | stays hidden without JavaScript, so it never shows without working.
 * ------------------------------------------------------------------ */
function initPasswordToggle() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;

        button.hidden = false;
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
            button.querySelectorAll('[data-toggle-show]').forEach((element) => { element.hidden = show; });
            button.querySelectorAll('[data-toggle-hide]').forEach((element) => { element.hidden = !show; });
            input.focus();
        });
    });
}

initAnalytics();
initFormErrors();
initThemeToggle();
initHeader();
initMobileMenu();
initLanguage();
initStickyJoin();
initGlobe();
initCopyLinks();
initGermanLessons();
initSectionDividers();
initReveal();
initSpotlight();
initPasswordToggle();
