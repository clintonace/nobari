---
name: nobari-website-build
description: Build the NOBARI Pro Services website (Laravel + Docker, EN/DE talent network, careers, CV autofill, Filament admin, candidate dashboard) phase by phase with tests. Use for any NOBARI build, Docker, frontend, SEO or performance task.
---

# NOBARI Website Build

Build the NOBARI Pro Services Ltd. website one phase at a time. Every phase ends with something the developer can open in the browser and test before moving on.

## The product

Three parts in one Laravel codebase:

1. **Public landing site**: Home, About, What We Do, Why NOBARI, German Lessons, Careers, Join the Talent Network, FAQs, Contact. English and German.
2. **Admin dashboard** (Filament at /admin): CMS and recruitment management.
3. **Candidate dashboard**: login, profile, CV, applications, job alerts.

## Stack

- Laravel (latest stable), PHP 8.3, MySQL 8.0, Pest
- Blade + Livewire 3 + Alpine + Tailwind CSS v4 (Vite) for the public site and candidate dashboard
- Filament for the admin
- mcamara/laravel-localization + spatie/laravel-translatable (EN/DE)
- spatie/laravel-permission + Filament Shield (super_admin, content_editor, recruiter)
- spatie/laravel-activitylog, spatie/laravel-sitemap, spatie/schema-org, spatie/laravel-responsecache
- smalot/pdfparser + phpoffice/phpword + Ollama (`qwen3:8b` via `/api/chat`) for CV autofill
- Docker: app, nginx, queue, scheduler, mysql, phpmyadmin, mailpit (see `references/docker.md`)

If the developer has changed any of these, follow their choice.

## How to work

1. Ask which phase they're on, or work it out from the repo (migrations, installed packages, routes). Don't redo finished phases.
2. Read `references/phases.md` for that phase's tasks and test checklist.
3. For any public-facing view, read `references/frontend-design.md` first. It is mandatory for layout, styling, themes, SEO and performance.
4. Build the phase in small steps. After each step, give the exact `docker compose exec app ...` commands to migrate, seed and test.
5. Finish with the phase's test checklist so the developer can check it by hand, and suggest a commit message: `Phase X: <name>`.

## Rules (every phase)

- Give complete files with full paths, never fragments that leave the developer guessing.
- Every user-facing string goes through `lang/en` and `lang/de`. Never hard-code copy in Blade.
- CVs live on the private disk only. They're served to staff through temporary signed URLs, never from `/storage`.
- All mail is queued. Remind the developer to `docker compose restart queue` after changing job or mail code.
- Write a Pest feature test for every route, form and permission rule.
- Don't change files from earlier phases without naming the file and the reason.
- Public pages must meet the performance and SEO budgets in `references/frontend-design.md`. Check them before calling a phase done.
- Never put admin or candidate dashboard routes in the sitemap, and mark them `noindex`.

## Reference files

- `references/docker.md`: docker-compose.yaml, Dockerfile, nginx config, .env and everyday commands. Use these exact layouts and port numbers.
- `references/phases.md`: phases 0–11 with tasks, test checklists and time estimates.
- `references/frontend-design.md`: visual direction (modern glass, data-inspired, not AI-looking), `data-theme` theming, components, SEO and load-time rules.
