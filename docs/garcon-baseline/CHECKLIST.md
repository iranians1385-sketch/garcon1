# Garcon Landing — Visual Regression Baseline

Use this checklist **before and after** any CSS/JS cleanup on the approved Garcon home (`/`).

## Capture method

1. Open `/` logged-out (and `/` with `?garcon_full_css=1` if comparing slim vs full CSS).
2. Screenshot at **1440**, **1024**, **768**, **390** widths.
3. Capture dark + light theme (header toggle).
4. Record a short desktop scroll pass covering animations below.

Store screenshots under this folder when available (not committed by default).

## Checklist

- [ ] Desktop / tablet / mobile overall composition
- [ ] Header + sticky hamburger + offcanvas
- [ ] Dark mode toggle
- [ ] Hero: brand H1, subline, CTAs, throwable chips (Matter)
- [ ] Feature tabs (4) + point-waves canvas
- [ ] Four-step order path cards + images
- [ ] Plans rows, prices, CTAs
- [ ] Video / poster scroll-zoom section + play control
- [ ] FAQ accordion
- [ ] Blog section (hidden when no published posts; otherwise Swiper on mobile)
- [ ] Footer demo form + toast success/error
- [ ] Fonts: Iran Sans body, Reith/Yekan titles, Nassim/Noon/Gandom accents
- [ ] Animations: rise/fade, reveal-text-fa, ScrollSmoother, scroll-zoom
- [ ] Magic cursor on desktop only; absent on touch / reduced-motion

## CSS switch

| Mode | URL | File |
|------|-----|------|
| Full template (**default**) | `/` | `landing/garcon/assets/css/main.css` |
| Slim extract (experimental) | `/?garcon_slim_css=1` | `landing/garcon/assets/css/main-garcon.css` |

Slim CSS previously dropped the `[data-bs-theme=dark]` token remap (white page + dark-looking footer). That block was restored in `main-garcon.css`, but production still defaults to full `main.css` until slim passes the checklist.

## Pass rule

No cleanup ships if a checklist item regresses without explicit product approval.
