# Vite Landing Stack — Orphan Inventory

The **approved live home** is Garcon (`landing.garcon` via `HomeController@index`).

The following Vite “premium SaaS” landing is **not** the home page and must not replace Garcon without a separate product decision.

## Files (orphan / secondary)

- `core/resources/views/landing/layout.blade.php`
- `core/resources/views/landing/hero.blade.php`
- `core/resources/views/landing/fund-emptying.blade.php`
- `core/resources/views/landing/order-flow.blade.php`
- `core/resources/views/landing/process-merge.blade.php`
- `core/resources/views/landing/command-center.blade.php` (commented out in classic home)
- `core/resources/views/landing/video-showcase.blade.php` (unused include)
- `core/resources/views/landing/contact.blade.php` (extends layout; empty content)
- `core/resources/views/templates/classic/home/index.blade.php` (not routed as `/`)
- `core/resources/css/landing.css`
- `core/resources/js/landing-*.js` section scripts (hero-rotator, fund-emptying, order-flow, process-merge, command-center, video-showcase, landing-scroll)
- `landing/order-flow-*.png`

## Still shared with Garcon (KEEP)

- `core/resources/js/landing-toast.js`
- `core/resources/js/landing-footer-form.js`

## npm deps only needed by Vite landing sections

- `gsap` (npm) — Garcon uses vendored `plugin.js` instead
- `lenis` — Vite landing only
- Tailwind content paths pointing at landing blades

## Safe retirement (optional later)

1. Confirm `/contact` strategy (Garcon footer vs Vite layout).
2. Remove unused Vite inputs from `core/vite.config.js`.
3. Delete unused section blades/CSS/JS/assets.
4. Re-evaluate removing `gsap`/`lenis` from `package.json` if nothing else imports them.
