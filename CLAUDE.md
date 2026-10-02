# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Mugiwara Box: a CrossFit box's marketing site plus a custom users/roles/class-booking system that replaces WodBuster. Public site is static HTML + Tailwind CSS (Play CDN, no build step) + Alpine.js. Backend is plain PHP (PDO + native sessions) + MySQL/MariaDB — no frameworks, no Composer, no Node.

## Commands

There is no build step, package manager, or test suite (no `package.json`/`composer.json`, no test files). "Testing" in this repo means exercising the flow for real in a browser or with `curl` against a running PHP server — see README.md's phase-by-phase sections for examples of how each feature was actually verified (e.g. two concurrent `curl` requests racing for the last seat).

```bash
# Serve the whole site (needed for contact.php, reviews-proxy.php, and everything under php/)
php -S localhost:8000

# Without PHP, index.html can be opened directly by double-click — everything
# works except the contact form and live Google reviews (they show fallback content).

# Create the database (5 tables: usuarios, coaches, clases, reservas, password_resets)
mysql -u root < sql/schema.sql

# Apply migrations (only needed on a DB created before the corresponding change)
mysql -u root mugiwara_box < sql/migrations/001_motivo_cancelacion.sql
mysql -u root mugiwara_box < sql/migrations/002_reservas_confirmacion_automatica.sql
mysql -u root mugiwara_box < sql/migrations/003_solicitud_eliminacion.sql

# Create the first admin user (public registration can only ever create 'cliente' accounts)
php php/setup/create-admin.php
# or: php php/setup/create-admin.php "Nombre" email@x.com contraseña
```

`config/config.php` (gitignored; copy from `config/config.example.php`) holds DB credentials, the Google Places API key/place ID, and SMTP settings. Missing Google/SMTP config degrades gracefully (fallback reviews, a contact-form error) rather than breaking the site — don't add hard failures there.

## Architecture

### Two independent halves sharing one design system

- **Public marketing site** (`index.html`, `legal/*.html`): all sections live in the single `index.html`, styled with Tailwind utility classes plus `assets/css/style.css` for what Tailwind can't do, and `assets/css/animaciones.css` for scroll/hover motion. Interactivity is a handful of Alpine components registered in `assets/js/app.js` (`siteHeader`, `schedule`, `faq`, `contactForm`, `cookieConsent`, plus the global `Alpine.store('cookies')`) and `assets/js/reviews.js` (Google reviews carousel). `assets/js/animaciones.js` (IntersectionObserver-based reveal/counter/magnetic-button effects) is independent of Alpine and safe to load alongside it.
- **Backend app** (`php/`): session-based auth with two roles, `cliente` and `admin`, each with its own dashboard tree (`php/cliente/`, `php/admin/`) and a shared layout module per tree (`_layout.php`) that prints header/footer and holds a per-tree flash-message helper (`cliente_flash_set/render`, same pattern in admin). Both trees share `php/ui-helpers.php` (avatars, badges, `render_aforo_squares()`, the weekly-opening-rule helpers) and `php/db.php`'s `get_pdo()`.
- Design tokens (colors, fonts, letter-spacing) live in `assets/js/tailwind-config.js` and are loaded into every page (including `php/*/_layout.php` pages) via the Tailwind Play CDN — there is no compiled Tailwind build, so editing that file changes the design system everywhere at once.

**Script load order matters**: on every page, any script that calls `Alpine.data(...)` (`app.js`, `reviews.js`) must be tagged `defer` and appear *before* the Alpine core `<script>` tag. If Alpine loads first it auto-inits before those components exist and the whole page's interactivity silently breaks.

### Auth/authorization pattern

Every protected page under `php/admin/*.php` or `php/cliente/*.php` starts with:
```php
require_once __DIR__ . '/../auth/session-check.php';
$usuario = require_role('admin'); // or require_role(['cliente', 'admin'])
```
`require_role()` (`php/auth/session-check.php`) redirects to login if unauthenticated, 403s if the role doesn't match. Public registration (`php/auth/register.php`) can never create an `admin` — that role only comes from `php/setup/create-admin.php`, a CLI script that refuses to run over HTTP. Every POST that mutates data checks `csrf_verify()` (`php/csrf.php`) in addition to the role check.

### Booking concurrency: row locking, not optimistic counting

`php/cliente/reserva-crear.php` is the canonical example of the pattern used anywhere seat counts matter: wrap the check-then-write in a transaction and `SELECT ... FOR UPDATE` the `clases` row first, so InnoDB serializes concurrent bookings for the same class instead of letting two requests both read "1 seat left" and both insert. There is no `pendiente` (pending/approval) state anymore — a booking is `confirmada` immediately if a seat is free, rejected immediately otherwise (see "Confirmación automática de reservas" in README.md for the migration history if you see references to a pending/approval flow in comments).

### Weekly booking-opening rule

A class in week N (Mon–Sat) can't be booked until the Sunday immediately before that week, 00:00. This is computed on the fly from the class date — `fecha_apertura_semana()` / `reserva_semana_abierta()` / `mensaje_apertura_semana()` / `etiqueta_apertura_semana()` in `php/ui-helpers.php` — not stored anywhere, so it needs no maintenance as time passes. It's enforced both in `reserva-crear.php` (backend, checked before the seat-locking transaction) and in the calendar UI (button replaced with an info label); it never applies to `admin`.

### Capacity display has a privacy split

`render_aforo_squares()` (`php/ui-helpers.php`) renders the "one square per seat" widget used in three places, but with different data:
- Admin (`admin/reservas.php`) and client dashboard (`cliente/calendario.php`) get real customer initials.
- The **public**, unauthenticated schedule on `index.html` (`#horarios`) calls `php/horario-publico.php` instead, which only counts confirmed reservations and never queries customer names — anonymous filled/empty squares only. Don't wire the public schedule to the authenticated helper or its data source.

### Per-class-type capacity is a constant, not a DB default

`AFORO_POR_TIPO` in `php/admin/generar-horario.php` defines real capacity per class type (Wod/Funcional: 10, Open Box/Hybrid: 5). It's duplicated by necessity in `clase-form.php` (autofill when creating a single class). The real weekly schedule itself is also duplicated by hand between `assets/js/app.js` (public display) and `generar-horario.php` (what actually gets created in the DB) — there is no single source of truth between frontend and backend for either of these; if the box's real schedule or capacities change, update both places.

### GDPR/LOPDGDD/LSSICE compliance is load-bearing, not decorative

- Cookie consent (`Alpine.store('cookies')` in `app.js`, `mugiwara_cookie_consent` in `localStorage`) gates loading the YouTube and Google Maps embeds (`<template x-if="cargado || $store.cookies.terceros">`) — don't make third-party embeds load unconditionally.
- Account deletion is two-step by design: `php/cliente/solicitar-eliminacion.php` only flags `usuarios.solicitud_eliminacion`; an admin performs the actual deletion by hand from `admin/usuarios.php` after checking for anything that legally must be retained. Don't wire the client-facing button to an immediate delete.
- The privacy-policy checkbox in registration is validated server-side (`$_POST['acepta_privacidad']`), not just via the HTML `required` attribute — any new consent checkbox should follow the same pattern (checked, unticked by default, validated in PHP).

### Accessibility baseline

The `#horarios` section was audited with axe-core to 0 WCAG 2.0/2.1 A/AA violations, including fixing `.btn-primary`'s white-on-brand-500 text (now `color: var(--ink)`, ~6.3:1) — that class is shared across the entire site (marketing, auth, admin, client), so changing it again affects every button at once. The day-selector/type-filter pattern (`role="tablist"`/`role="radiogroup"` with roving-tabindex arrow-key navigation, `aria-selected`/`aria-checked`) in `assets/js/app.js`'s `schedule` component is the established pattern to reuse for any similar multi-option selector.

## Conventions to follow

- PHP files use `declare(strict_types=1);` and PDO prepared statements exclusively (`PDO::ATTR_EMULATE_PREPARES => false` is set globally in `get_pdo()`) — never interpolate variables into SQL.
- Non-obvious decisions get a comment explaining *why*, in Spanish, matching the existing style — this codebase doubles as the author's TFG (capstone) writeup, and README.md is the durable log of what changed and why; check it before assuming something is a stray TODO versus a deliberate, already-reasoned-through choice.
- User-facing text, code comments, and commit messages in this repo are Spanish.
