/*
 * Cookieless analytics events (Phase 10): Plausible or Umami.
 *
 * The layout prints the provider's script (defer) and a JSON config
 * (#nobari-analytics) only when analytics is set up in .env. Without it,
 * track() does nothing.
 *
 * Events:
 * - Explore Opportunities  a click on any link to the careers page    { from }
 * - Join                   a click on any link to the join page       { from }
 * - Language switch        a click on the other language              { to }
 * - Theme switch           the theme button                          { theme }
 * - Registration step      each step of the Talent Network form       { step }
 * - Autofill used          AI autofill finished, or a first copy/fill
 *                          from the CV scanner panel                 { method }
 * - Registration submitted the thanks page after a real submission   { method }
 *   (and any other [data-analytics-event] element on page load)
 *
 * "from" is the link's data-track, or where it sits (header, footer, page).
 */

const config = (() => {
    try {
        return JSON.parse(document.getElementById('nobari-analytics')?.textContent || 'null');
    } catch {
        return null;
    }
})();

const pending = [];

const send = (name, props) => {
    if (config.provider === 'plausible' && typeof window.plausible === 'function') {
        window.plausible(name, { props });
        return true;
    }
    if (config.provider === 'umami' && typeof window.umami?.track === 'function') {
        window.umami.track(name, props);
        return true;
    }
    return false;
};

export function track(name, props = {}) {
    if (!config) return;
    const clean = Object.fromEntries(
        Object.entries(props).filter(([, value]) => value !== undefined && value !== null && value !== '').map(([key, value]) => [key, String(value)]),
    );
    if (!send(name, clean)) pending.push([name, clean]);
}

const flush = () => {
    while (pending.length && send(...pending[0])) pending.shift();
};

const place = (element) => element.dataset.track
    || (element.closest('header') ? 'header' : element.closest('footer') ? 'footer' : 'page');

export function initAnalytics() {
    if (!config) return;

    // Plausible queues calls made before its script has loaded; Umami does not,
    // so events from page load wait here until it has.
    if (config.provider === 'plausible') {
        window.plausible = window.plausible || function () { (window.plausible.q = window.plausible.q || []).push(arguments); };
        if (config.init) {
            window.plausible.init = window.plausible.init || function (options) { window.plausible.o = options || {}; };
            window.plausible.init();
        }
    }
    document.getElementById('nobari-analytics-script')?.addEventListener('load', flush);
    window.addEventListener('load', flush);

    document.addEventListener('click', (event) => {
        const link = event.target.closest?.('a[href]');
        if (!link) return;

        if (link.dataset.localeChoice) {
            if (link.getAttribute('aria-current') !== 'true') track('Language switch', { to: link.dataset.localeChoice });
            return;
        }

        let path;
        try {
            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin) return;
            path = url.pathname.replace(/\/+$/, '');
        } catch {
            return;
        }

        if (path === config.explore) track('Explore Opportunities', { from: place(link) });
        else if (path === config.join) track('Join', { from: place(link) });
    });

    document.querySelectorAll('[data-analytics-event]').forEach((element) => {
        let props = {};
        try { props = JSON.parse(element.dataset.analyticsProps || '{}'); } catch { /* no props */ }
        track(element.dataset.analyticsEvent, props);
    });

    // For the Livewire forms (@script blocks), which are not bundled.
    window.nobariTrack = track;
}
