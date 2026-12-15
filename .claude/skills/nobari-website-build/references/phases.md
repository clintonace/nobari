# Build phases

Each phase ends in something testable. Phases 0–7 give the launch-ready public site with a basic admin; 8–9 finish the admin and hardening; 10 is the candidate dashboard; 11 is deployment. Estimates assume one developer.

| Phase | Part | Estimate |
| --- | --- | --- |
| 0 Docker and skeleton | Setup | ½ day |
| 1 Layout, themes, EN/DE | Landing site | 2–3 days |
| 2 Admin foundation | Admin | 2–3 days |
| 3 CMS and public pages | Landing site | 3–4 days |
| 4 Careers | Landing site | 3 days |
| 5 Registration and applications | Landing site | 4–5 days |
| 6 Emails and basic admin | Admin | 3 days |
| 7 CV autofill | Landing site | 4–5 days |
| 8 Recruitment management | Admin | 4–5 days |
| 9 SEO, analytics, security, performance | All | 2–3 days |
| 10 Candidate dashboard | Candidate | 3–4 weeks |
| 11 Deployment | All | 2–3 days |

---

## Phase 0: Docker and Laravel skeleton

**Goal:** Laravel at localhost:8090, database connected, tests running.

Tasks:
1. Create the project and add the Docker files exactly as in `docker.md`.
2. Set the .env values for Docker (DB host `mysql`, Mailpit SMTP, database queue).
3. Install Pest and convert the default tests.
4. Create the `jobs` and `failed_jobs` tables.
5. Add a `/health` route returning JSON `{status: ok, db: true|false}`, with a Pest test.

Test checklist:
- [ ] `docker compose up -d --build` has no errors and `docker compose ps` shows everything up
- [ ] localhost:8090 shows Laravel; `/health` returns `db: true`
- [ ] phpMyAdmin (8091) and Mailpit (8025) open
- [ ] `docker compose exec app php artisan test` passes

## Phase 1: Layout, themes and EN/DE

**Goal:** The public site shell in the final visual style, with light/dark themes and both languages. Every page exists as a placeholder.

Read `frontend-design.md` in full before starting.

Tasks:
1. Tailwind v4 via Vite and Livewire 3. Set `inject_assets => false`, and add Livewire scripts only to the layouts that need them.
2. `theme.css` with the `[data-theme]` variables, the Tailwind `@theme` mapping and the dark variant on `[data-theme="dark"]`; the no-flash inline script; a theme toggle.
3. Self-hosted, subset woff2 fonts with preload and fallback metrics.
4. mcamara/laravel-localization with locales `en` and `de` and translated slugs (`/en/careers`, `/de/karriere`). The EN | DE switch keeps the visitor on the same page; the choice is remembered in a cookie, and the browser language is suggested on first visit (not forced).
5. Main layout: sticky glass header (solid after scrolling), nav, EN | DE, theme toggle, Join button, mobile menu, footer with legal links; data-grid backdrop.
6. Reusable Blade components: `x-glass-card`, `x-button` (primary, ghost), `x-section-label` (mono `01 —`), `x-seo` (title, description, canonical, hreflang, OG, JSON-LD slot).
7. Placeholder views for every page, using translation keys only.
8. Pest tests: every page returns 200 in both languages; language switching keeps the page; hreflang is present.

Test checklist:
- [ ] Every nav link works in /en and /de; EN → DE on Careers lands on /de/karriere
- [ ] Dark/light toggle works and is remembered; no flash when reloading in dark mode
- [ ] Mobile menu works at 360 px
- [ ] Lighthouse mobile on Home: Performance 90+ in both themes; no Livewire JS on Home
- [ ] Tests pass

## Phase 2: Admin dashboard foundation

**Goal:** Filament admin at /admin with roles, 2FA and site settings.

Tasks:
1. Filament at `/admin`, with the primary colour matched to `--accent`.
2. spatie/laravel-permission and Filament Shield; roles `super_admin`, `content_editor` and `recruiter`; a seeder with one user per role.
3. Two-factor authentication required for all admins.
4. Settings page (super_admin only): contact email, phone, address, WhatsApp number, social links, and a routing email per contact topic.
5. spatie/laravel-activitylog for admin logins and settings changes.
6. Tests: guests are redirected from /admin; a content_editor cannot open Settings.

Test checklist:
- [ ] Each role sees a different menu; 2FA is forced on first login
- [ ] Settings changes show in the public footer
- [ ] Tests pass

## Phase 3: CMS content and public pages

**Goal:** Home, About, What We Do, Why NOBARI, German Lessons, FAQs and Contact with real CMS content in both languages, in the final design.

Tasks:
1. `Page` model (translatable): title, sections (JSON blocks), meta title, meta description, share image, status (draft/published), published_at, plus a slug history for 301 redirects.
2. Filament PageResource with EN/DE tabs, a preview link and a translation-missing flag.
3. `Faq` model (translatable, sortable), rendered as native `<details>` accordions with FAQPage JSON-LD.
4. Seed the copy from the NOBARI requirements doc (English; German placeholders marked missing).
5. Homepage per `frontend-design.md` §4: hero with network SVG, What We Do 2×2 glass cards, Why NOBARI, German Lessons, How to Join stepper, Featured Opportunities (hidden when there are no live roles), FAQ teaser, sticky mobile Join button.
6. German Lessons interest form: name, email, CEFR level (None/A1–C2), preferred time, online/in-person. Store as a waitlist; attach to an existing candidate when the email matches.
7. Contact form with a topic selector routed through Settings, rate limiting, honeypot and Turnstile (loaded only on this page).
8. Media uploads produce WebP/AVIF variants; `<picture>` with width and height set.
9. Response cache on content pages, cleared on publish.
10. Tests: drafts return 404 for guests; contact validation, rate limit and routing work; publishing clears the cache.

Test checklist:
- [ ] Edit homepage text in admin → the change shows on the site immediately
- [ ] A draft is hidden; preview works for admins
- [ ] Contact email arrives in Mailpit at the routed address; the 6th quick submission is blocked
- [ ] Lighthouse mobile 90+ / SEO 100 on Home, About and FAQs in both themes
- [ ] Tests pass

## Phase 4: Careers

**Goal:** Recruiters post roles; candidates browse, filter and open role pages.

Tasks:
1. `JobRole` model (translatable): title, slug, workstream, summary, responsibilities, required/preferred skills, location, work arrangement, engagement type, optional salary range, deadline, status (draft/published/closed).
2. Filament JobRoleResource for recruiter and super_admin.
3. `/careers` with Livewire filters (workstream, arrangement, location, type) and keyword search. Filters sync to the URL query string. Use solid job cards (no blur) and a glass filter bar. The empty state points to Join the Talent Network.
4. Role page `/careers/{slug}`: Apply Now, share buttons (LinkedIn, WhatsApp, X, copy link), OG image, JobPosting and BreadcrumbList JSON-LD.
5. A scheduled command closes roles after their deadline; closed URLs show a "closed" message, not a 404.
6. Tests: only published roles are listed; filters work; the command closes roles; JobPosting JSON is valid.

Test checklist:
- [ ] A new role appears on /careers and on the homepage
- [ ] A filtered URL can be shared and reopens with the same filters
- [ ] A past deadline plus `php artisan schedule:run` → the role closes
- [ ] Tests pass

## Phase 5: Talent registration and applications

**Goal:** Multi-step registration and applications, with the CV stored privately.

Tasks:
1. `Candidate`: name, email (unique), phone (E.164), country, city, discipline, job title, experience level, skills (many-to-many with a managed `Skill` list), preferred role, LinkedIn/portfolio, availability, work arrangement, statement, preferred_locale, source (UTM), email_verified_at, status, autofill_used, fields_edited_count.
2. `Consent`: candidate_id, type (application / talent_pool), wording version, granted_at, expires_at.
3. `Application`: candidate_id, job_role_id, status, applied_at.
4. A 3-step Livewire form in a glass panel: About you → Experience & skills → CV, consent & submit. It has a mono step counter, a progress line, an international phone input, skills type-ahead, and progress saved in localStorage.
5. CV: PDF/DOCX only, max 5 MB, stored on the private disk with a random filename.
6. Two unticked consent checkboxes; save the wording version and timestamp.
7. A duplicate email updates the existing candidate and tells them so.
8. Signed email-verification link; the profile becomes active only after verification.
9. Apply Now pre-selects the role; UTM parameters are saved to `source`.
10. The thank-you and verification pages are `noindex`.
11. Tests: validation per step; wrong file type or size is rejected; the CV is not reachable by any public URL; a duplicate email updates the record; consent rows are saved.

Test checklist:
- [ ] Complete the form on a 360 px screen; refreshing mid-form keeps the answers
- [ ] A .jpg and a 6 MB PDF are rejected; a guessed /storage URL for the CV → 404
- [ ] The verification email arrives in Mailpit and works
- [ ] Tests pass

## Phase 6: Emails and basic recruitment admin

**Goal:** Queued, bilingual, editable emails; recruiters can see and download submissions. This completes launch scope.

Tasks:
1. `EmailTemplate` (translatable subject/body with placeholders `{first_name}`, `{role_title}`, `{verify_link}`) in Filament.
2. Queued mailables: acknowledgement, new-submission alert, verification, contact. Each is sent in the candidate's `preferred_locale`. The email layout uses NOBARI's colours (inline CSS, no glass).
3. `EmailLog`: candidate_id, template, status (queued/sent/failed/bounced), sent_at, error.
4. Filament CandidateResource (recruiter, super_admin): search, filters (role, skills, experience, status), a view page, CV download via a temporary signed URL, a status field and CSV export.
5. CV downloads and record views are written to the activity log.
6. Tests: mail is queued; the right language is used; a content_editor cannot see candidates; the CV link expires.

Test checklist:
- [ ] Registering in German → a German email in Mailpit
- [ ] Stop the queue container, register, then start it → the email still sends
- [ ] The CV link expires, and the download is logged
- [ ] Tests pass

## Phase 7: CV autofill

**Goal:** An optional CV upload pre-fills registration. The form still works fully without it.

Tasks:
1. A `CvTextExtractor` service (smalot/pdfparser, phpoffice/phpword) that detects image-only PDFs and returns a failure for them.
2. A `CvParser` service: POST `{OLLAMA_URL}/api/chat` with `model: OLLAMA_MODEL`, `stream: false`, `format: "json"`, and a prompt requesting exactly these keys: name, email, phone, country, city, job_title, years_experience, skills[], education[], languages[], linkedin_url, portfolio_url (null when not found). Validate the JSON.
3. `ParseCvJob` (queued, 60 s timeout). The file goes in a private temporary folder under a token.
4. UI: a dashed drop zone, "Upload your CV to fill this form automatically, or fill it in manually." Show progress while polling. After 30 s or on failure, show a friendly message and continue manually.
5. Pre-fill the form and highlight empty fields. Nothing is saved until Submit; on Submit, move the file to permanent storage.
6. A scheduled cleanup deletes temporary uploads older than 24 hours.
7. Record `autofill_used` and `fields_edited_count`.
8. Tests with a faked HTTP response: field mapping; invalid JSON, timeout and Ollama being down all fall back to manual; cleanup works.

Test checklist:
- [ ] 10 real CVs (EN + DE, mixed layouts): name, email and phone are right on at least 9
- [ ] A scanned image CV → a friendly message and the manual form
- [ ] Ollama turned off → the form still works
- [ ] Tests pass

## Phase 8: Full recruitment management

**Goal:** Recruiters run the whole pipeline in the admin.

Tasks:
1. Statuses: New, Received, Under Review, Shortlisted, Assessment, Interview, Selected, Not Selected, Talent Pool, Withdrawn.
2. A Kanban page in Filament with drag-and-drop status changes, each one logged.
3. Reviewer assignment, internal notes (author and time) and tags.
4. A MySQL FULLTEXT index over the extracted CV text and profile fields.
5. Bulk actions: change status, add a tag, send a templated email.
6. Shortlist and outcome emails from templates.
7. Candidate data export (JSON + CV) and deletion (confirmed, logged, file removed).
8. A scheduled job sends a reminder 30 days before talent-pool consent expires and anonymises expired records.
9. Tests for every action and permission.

Test checklist:
- [ ] Drag to Shortlisted → the status is saved and logged, and the email is sent if chosen
- [ ] A search for "Power BI" finds the matching CVs
- [ ] Deleting a candidate removes the CV from disk
- [ ] Tests pass

## Phase 9: SEO, analytics, security and performance

**Goal:** Every check in `frontend-design.md` §7 passes.

Tasks:
1. spatie/laravel-sitemap: a sitemap per language including live roles; robots.txt; `noindex` on the admin, candidate dashboard, thank-you and verification pages.
2. Check the Organization, JobPosting, FAQPage and BreadcrumbList output.
3. Cookieless analytics (Plausible or Umami, URL in .env) loaded with `defer`. Events: Explore click, Join click, each registration step, submit, autofill used, language switch, theme switch.
4. A security headers middleware (CSP allowing only own assets, Turnstile and analytics; X-Frame-Options; Referrer-Policy; HSTS in production).
5. Rate limits on all public forms and the CV parse endpoint.
6. ClamAV scan on CV upload (an extra container plus a job); reject infected files.
7. A performance pass against the budget table: fonts, image sizes, LCP element, Livewire only where needed, response cache.
8. An accessibility pass: labels, focus rings, contrast in both themes, announced errors, reduced motion.

Test checklist:
- [ ] Every item in `frontend-design.md` §7 passes
- [ ] /sitemap.xml lists both languages and the live roles
- [ ] The EICAR test file is rejected
- [ ] Registration can be completed with the keyboard only

## Phase 10: Candidate dashboard

**Goal:** Candidates log in, update their profile and CV, and see their applications.

Tasks:
1. Laravel Fortify on a candidate guard, separate from the admin. A candidate claims their account by setting a password from the verification email; also login, password reset and optional 2FA.
2. Dashboard in the same design system (glass panels, themes): profile edit, CV replace with version history, German level.
3. My applications, with candidate-friendly status labels mapped from the internal statuses.
4. Quick apply with the saved profile.
5. Opt-in job alerts matched on discipline and skills.
6. Download my data and delete my account.
7. All dashboard routes are `noindex`.
8. Tests: candidates cannot access other candidates' data; the guards are separate.

Test checklist:
- [ ] An existing candidate sets a password and logs in
- [ ] A replaced CV shows for recruiters, and the old one stays in history
- [ ] Changing an ID in the URL never shows another candidate's data
- [ ] Tests pass

## Phase 11: Deployment

**Goal:** Live on the NOBARI domain with HTTPS, backups and monitoring.

Tasks:
1. A production compose override: no exposed phpMyAdmin or Mailpit, `APP_ENV=production`, `APP_DEBUG=false`, opcache tuned, code baked into the image (no bind mount), `npm run build` output included.
2. nginx for the real domain with Let's Encrypt and an HTTP→HTTPS redirect. Keep the gzip and cache rules from `docker.md`.
3. A transactional email provider; SPF, DKIM and DMARC DNS records.
4. Daily backups of the database and private storage to off-server storage, plus a restore script.
5. Uptime monitoring and error alerts.
6. A deploy script: pull, build, `migrate --force`, cache config/routes/views/events, restart queue.
7. Google Search Console with the sitemaps submitted.

Test checklist:
- [ ] HTTPS works and http redirects
- [ ] A real-inbox email scores 9+/10 on mail-tester.com
- [ ] Last night's backup restores to a test database
- [ ] The Phase 9 checks pass on the live site
