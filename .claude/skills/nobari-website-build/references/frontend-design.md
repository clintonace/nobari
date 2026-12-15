# Frontend design, themes, SEO and performance

NOBARI is a data and AI company that hires people. The site should feel like a precise, confident tech company with real people behind it: glass surfaces over a quiet data-inspired backdrop, strong typography and a single sharp accent colour. It should not look like an AI template.

## 1. Avoid the "AI-generated" look

Don't use any of these:

- Purple-to-blue or pink gradients, gradient text on every heading, glowing orbs or blurred colour blobs behind the hero
- Sparkle ✨ / robot / brain / circuit-board icons, emoji as icons, 3D abstract renders, generic stock "handshake" photos
- The default sequence of centred hero → three identical icon cards → testimonial carousel → CTA banner, repeated down the page
- "Unlock", "Empower", "Revolutionize", "Seamless" and other filler in UI labels
- Pill badges reading "New ✨" or "AI-powered" above headings
- Equal-weight, centre-aligned everything

Do these instead:

- **Left-aligned, asymmetric layouts** on a 12-column grid. Let some sections break the grid (a wide image beside a narrow text column, a stat that bleeds into the margin).
- **Real photography** of NOBARI people and places, with their consent. Until photos exist, use the data backdrop and typography rather than stock images.
- **Specific copy** from the CMS. The design carries the confidence, so the words don't need hype.
- **Numbered, monospaced labels** as a structural device: `01 — Data Processing`, `02 — Data Analysis`. This reads as "data company" without clichés.
- **One accent colour, used sparingly**: CTAs, active states, a highlight line. Never as large background fills.
- **Simple line icons** (Lucide or Heroicons, 1.5 px stroke), inlined as SVG with no icon font.

## 2. Visual direction: "glass over data"

**Backdrop.** A deep ink base (dark theme) or off-white paper base (light theme). Over it, a subtle data texture drawn in inline SVG or CSS, never a raster image:

- a faint dot or graph-paper grid (`background-image: radial-gradient(...)` or a repeated 24 px SVG pattern) at 4–8% opacity
- in the hero only, a few thin connected lines and nodes (like a sparse network or a contour/scatter plot), drawn as one static inline SVG under 4 KB, with an optional very slow CSS drift that's disabled under `prefers-reduced-motion`

**Glass surfaces.** Used for the header, cards, form panels, filter bars and modals. Never for whole page sections or long text blocks.

```css
.glass {
  background: var(--glass-bg);
  border: 1px solid var(--glass-border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-glass);
  -webkit-backdrop-filter: blur(16px) saturate(140%);
  backdrop-filter: blur(16px) saturate(140%);
}
@supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) {
  .glass { background: var(--glass-fallback); }
}
```

- Add a 1 px top highlight (`inset 0 1px 0 rgb(255 255 255 / .08)`) so the glass edge catches light.
- Glass only works over something. Place glass cards where the grid or network lines show through them.
- **Performance:** `backdrop-filter` is expensive. Allow at most 6–8 glass elements in the viewport, none inside long scrolling lists (job listings use solid cards), and never animate the blur radius.

**Typography.** Two self-hosted families at most, plus a mono:

- Display and headings: a characterful grotesk such as **General Sans** or **Satoshi** (Fontshare, free licence) or **Manrope**. Tight tracking (`-0.02em`) on large sizes.
- Body: the same family, or **Inter** if the display face is distinctive enough.
- Labels, numbers, stats: **JetBrains Mono** or **IBM Plex Mono**, small and uppercase, with wide tracking.
- Use a fluid type scale with `clamp()`: H1 `clamp(2.5rem, 5vw + 1rem, 4.5rem)`. One H1 per page.

**Motion.** 150–250 ms ease-out transitions on hover and focus. Fade-and-rise on scroll should be IntersectionObserver plus CSS only, with no animation library. Respect `prefers-reduced-motion: reduce` by turning off all non-essential motion.

## 3. Themes with `data-theme`

All colours, glass values and shadows are CSS custom properties keyed on `[data-theme]` on `<html>`. Components only ever use the variables, never raw hex values.

```css
/* resources/css/theme.css */
:root,
[data-theme="light"] {
  --bg: #f6f7f9;
  --bg-elevated: #ffffff;
  --text: #0d1321;
  --text-muted: #4a5568;
  --line: rgb(13 19 33 / .08);
  --accent: #0e7c66;          /* deep data-teal; CHANGE in one place */
  --accent-contrast: #ffffff;
  --glass-bg: rgb(255 255 255 / .62);
  --glass-border: rgb(13 19 33 / .08);
  --glass-fallback: rgb(255 255 255 / .94);
  --shadow-glass: 0 8px 32px rgb(13 19 33 / .08);
  --grid-dot: rgb(13 19 33 / .07);
  --radius-lg: 20px;
}

[data-theme="dark"] {
  --bg: #0a0f1a;
  --bg-elevated: #111827;
  --text: #e8ecf3;
  --text-muted: #9aa4b5;
  --line: rgb(255 255 255 / .08);
  --accent: #3ddc97;
  --accent-contrast: #06110c;
  --glass-bg: rgb(17 24 39 / .55);
  --glass-border: rgb(255 255 255 / .09);
  --glass-fallback: rgb(17 24 39 / .96);
  --shadow-glass: 0 8px 40px rgb(0 0 0 / .45), inset 0 1px 0 rgb(255 255 255 / .06);
  --grid-dot: rgb(255 255 255 / .06);
}
```

- **Tailwind v4:** map the variables in `@theme` (`--color-bg: var(--bg);` and so on) and define the dark variant on the attribute:

  ```css
  @import "tailwindcss";
  @custom-variant dark (&:where([data-theme="dark"], [data-theme="dark"] *));
  ```

  (Tailwind v3: `darkMode: ['selector', '[data-theme="dark"]']`.)
- **No flash of the wrong theme:** add a tiny inline script as the first thing in `<head>`, before CSS:

  ```html
  <script>
    (function(){try{var t=localStorage.getItem('theme');
    if(!t){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}
    document.documentElement.dataset.theme=t}catch(e){document.documentElement.dataset.theme='light'}})();
  </script>
  ```

- The theme toggle (sun/moon SVG, with an `aria-label` from the translation files) sits in the header next to EN | DE. It sets `data-theme` and saves to localStorage.
- Set `<meta name="theme-color">` for both schemes, and `color-scheme: light dark` on `:root`.
- Check contrast in both themes: body text at least 4.5:1, and the accent on its background at least 3:1 for large text and UI.
- The Filament admin uses its own theming. Match its primary colour to `--accent` but don't apply glass there.

## 4. Key components

- **Header**: sticky glass bar, which goes solid once the page has scrolled 24 px (one class toggled by a scroll listener with `{passive:true}`). Contains logo, nav, EN | DE, theme toggle and the Join button (accent).
- **Hero**: left-aligned H1 (the CMS headline), a supporting line, two buttons (primary accent, secondary ghost) and the network SVG on the right. On mobile, the network sits behind the text at lower opacity.
- **What We Do**: four glass cards in a 2×2 grid, each with a mono label `01 —`, a line icon, a title and one sentence.
- **Stats strip** (only with real, approved numbers): large mono figures with small labels, no glass.
- **How to Join**: a horizontal stepper (vertical on mobile), numbered in mono, with a thin accent line linking the steps.
- **Job cards**: solid surfaces (no blur), with title, workstream chip, arrangement, location, deadline and a whole-card link. Filters sit in a glass bar above.
- **Registration form**: a glass panel with a mono step counter `STEP 2 / 3` and a progress line. Inputs are 48 px tall with clear focus rings in `--accent` and errors below each field. The CV autofill drop zone is a dashed border area with an upload icon and plain text.
- **FAQ**: native `<details>`/`<summary>` accordions (no JS), styled with a rotating chevron.

## 5. SEO requirements

- Translated slugs per language. Store old slugs and 301-redirect them when a slug changes.
- Each page has a unique `<title>` (≤ 60 characters) and meta description (≤ 155), set from CMS fields, plus `<link rel="canonical">`.
- hreflang `en`, `de` and `x-default` on every public page.
- Open Graph and Twitter card tags with a 1200×630 share image per page and per job role.
- JSON-LD: `Organization` on Home, `JobPosting` on every role page (with `validThrough` from the deadline and `employmentType`), `FAQPage` on FAQs, and `BreadcrumbList` on role pages.
- Semantic HTML: `header`, `nav`, `main`, `section` with headings, `footer`. One `h1`, and don't skip heading levels.
- Sitemap per language including live roles; robots.txt pointing to it. Add `noindex` to /admin, the candidate dashboard, thank-you pages and verification pages.
- Real `<a href>` links for navigation and filters (Livewire filters also update the URL query string so filtered views can be shared).

## 6. Load-time budget and rules

Budgets on a mid-range phone over 4G (Lighthouse mobile):

| Metric | Target |
| --- | --- |
| LCP | < 2.0 s |
| CLS | < 0.05 |
| INP | < 200 ms |
| Lighthouse Performance | 90+ |
| JS on content pages (gzip) | < 60 KB |
| CSS total (gzip) | < 30 KB |
| Fonts | ≤ 3 woff2 files, ≤ 120 KB total |

Rules:

- **Livewire/Alpine only where needed.** Set `'inject_assets' => false` in `config/livewire.php` and add `@livewireScripts` only to the layouts for Careers (filters), Join (form), Contact and the candidate dashboard. Content pages ship no framework JS.
- **Fonts:** self-host woff2 files subset to Latin and Latin-1 (this covers German ä ö ü ß). Use `font-display: swap`, preload only the heading font used in the H1, and set fallback metrics with `size-adjust` to avoid layout shift.
- **Images:** generate WebP and AVIF variants on upload. Use `<picture>` with `srcset`/`sizes`, and set `width`/`height` on every image. The hero or LCP image gets `fetchpriority="high"` and no lazy loading; everything else gets `loading="lazy" decoding="async"`.
- **Page caching:** spatie/laravel-responsecache for public pages, cleared when CMS content or a role is published. Skip it for pages with forms that carry CSRF tokens, or use cached shells with Livewire components.
- **nginx:** gzip on, and long-lived `Cache-Control: public, max-age=31536000, immutable` for `/build/` (Vite hashed assets) and fonts (see `docker.md`).
- **Production Laravel:** `config:cache`, `route:cache`, `view:cache`, `event:cache`, and opcache on.
- **Third-party scripts:** only cookieless analytics, loaded with `defer`. No jQuery, sliders, animation libraries or web-font CDNs. Load Cloudflare Turnstile only on pages that have a form.
- Inline the small SVG backdrop. Don't use background images for decoration.

## 7. Checks before calling a front-end phase done

- [ ] Lighthouse mobile: Performance 90+, Accessibility 95+, Best Practices 95+, SEO 100, in **both themes**
- [ ] No theme flash when reloading in dark mode
- [ ] Glass falls back cleanly (test in Firefox with `layout.css.backdrop-filter.enabled` off)
- [ ] `prefers-reduced-motion` turns off the drift and the scroll animations
- [ ] Every page works at 360 px wide; tap targets are at least 44 px
- [ ] Content pages load no Livewire JS (check the Network tab)
- [ ] Rich Results Test detects JobPosting and FAQPage
- [ ] Nothing on the page would look out of place on a generic AI landing template (check against section 1)
