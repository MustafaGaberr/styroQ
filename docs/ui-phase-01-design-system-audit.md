# StyroQ Design System Audit – Phase 01 (proposal, not applied)

> Nothing in this document is applied to the site. It documents the **existing** visual system and proposes tokens for approval before any gradual rollout in later phases.

Source: `public/web_assets/css/style.css` (10,928 lines, "Inobiz"/Bootstrap 5 theme), `color-schemes/red.css`, Blade inline `<style>` blocks, live review of https://styroq.com.

## 1. Brand colour palette (actual usage)
| Role | Value | Where |
|---|---|---|
| Primary / theme | `#00acee` | links hover, buttons, `.bg-theme`, borders, focus, pagination, cart badge, footer accents (red.css – despite the file name, it is the blue scheme) |
| Primary gradient partner | `#3380de` | gradients only |
| Dark surface | `#28292d` (home), `#2c3e50`, `#192837`, `#00162F` | hero wrapper, `bg-semi-dark`, `bg-full-dark`, `bg-ct1` |
| Body text | `#666666` | `body` |
| Heading text | `#252525` | `h1–h6` |
| Link default | `#000000` | `a` |
| Borders | `#e1e1e1`, `#cccccc`, `#c6c9cc`, `#eaeaea` | tables, inputs, filter box (4 different greys) |
| Danger | `#dc3545` (Bootstrap), `rgba(233,66,52,.74)` Google button | Offer badge, errors |
| Third‑party brand | WhatsApp, Gmail/Google | floating buttons (Phase 01: darkened slightly for contrast: `#17803a`, `#d32f35`) |
| Off-palette leftovers | `#1e88e5` (back-to-top), `#007BFF` (3D loader), `#ffc107` (Clear button), `rgba(191,10,48,…)` red remnants of the template, orange/purple gradient pricing colours | inconsistent |

## 2. Typography
- Body: **Arimo** 14px/28px; headings: **Oswald** 500; menu dropdown: **Poppins**; Arabic: **Cairo** (forced with `!important` on `a,p,h1–h6,u,label,input` only – buttons, selects, spans, table cells are not covered).
- Headings: h1 45/48, h2 40/50, h3 24/36, h4 18/30, h5 17/30, h6 15/26 (px). Several pages override inline (22px h2 in contact, 20px/30px in cards, 15px line-height with 30px font in product sidebar).
- Main menu: 12px uppercase, letter-spacing 1px.
- Issue: three Google-font stacks plus Cairo; hierarchy not responsive.

## 3. Spacing
No scale. Mix of Bootstrap utilities (`mb-4`, `pt-5`), template utilities (`pad-top-90`, `margin-bottom-35`, `pad-tb-20`) and inline pixel values. Gutter `1.7rem` on `.row`.

## 4. Border radius
Template helpers 0/5/6/8/10/15/20/30/50%; buttons 4px; header button 30px; blog cards 10px; product images 8%; filter box 4px; sticky pill 50px. 9 different values.

## 5. Buttons
`.btn/.btn-default` 15px/700, padding 11×30, radius 4, `border:1px solid`, background `#00acee`. Hover: text white, border white (!important), **no distinct hover colour for default buttons** (commented out); focus: `background:#333`, `outline:none` (no visible focus ring – accessibility gap). Variants in use: `btn-info`, `btn-warning` (inline `#ffc107`), `btn-danger` (Google), `btn-primary`, `btn-link`. Disabled state not styled.

## 6. Inputs & validation
Border `1px #cccccc`, focus underline only (`border-bottom:1px #00acee`), inputs forced `color:#181818 !important` per page via inline CSS, `select` 40px high, textarea unstyled. Validation: Bootstrap `.is-invalid` only; messages as raw `<ul>` lists; contact form shows red list under fields. The login page marks the *email* field invalid based on `password` errors.

## 7. Dropdowns
Hover-only (`.dropdown:hover > .dropdown-menu`), scaleY animation, min-width 255px, radius `0 0 5px 5px`, shadow `0 16px 50px rgba(0,0,0,.08)`. No keyboard/touch support on desktop; mobile uses the separate drawer. Account dropdown now uses local SVG.

## 8. Cards
Three unrelated card patterns: product card (`.product-item`, no border/shadow), blog card (absolute white content box, 10px radius, `0 8px 20px rgba(0,0,0,.4)` – the heaviest shadow on the site), category/service tiles (owl carousel). Resource cards use Bootstrap `.card`.

## 9. Icons
Five parallel icon sources: Themify (`ti-`), Simple Line (`icon-`), Bootstrap Icons (`bi-`), Font Awesome 4 local, Font Awesome 6 Pro local (`6.4.0` served at `/assets/fontawesome/css/all.css`) **and** Font Awesome 6.5 free from cdnjs. On live production `https://styroq.com`, `fa-thin fa-envelope` (Gmail) and `fa-brands fa-whatsapp` (WhatsApp) render cleanly from the local Font Awesome Pro build, and `.fa-door-open` is defined in that stylesheet. Per owner decision in Phase 01, WhatsApp and Gmail retain their original working Font Awesome icons (with improved contrast `#17803a`/`#d32f35`, `aria-label`, `aria-hidden="true"`, and `focus-visible`), while `web/partials/icon.blade.php` (inline SVG, `currentColor`, `aria-hidden`) covers `logout`, `user`, and `cart`. Recommended standard for upcoming phases: **stroke 2px, 24px grid, `currentColor`, 1em sizing, local SVG where icons break or fail to load**.

## 10. Shadows & borders
Eight different shadow recipes (`box-shadow`, `box-shadow1/2`, dropdown, cards, sticky). Borders: 1px solid in 4 greys; dashed in lists; 5–15px thick decorative borders in unused template components.

## 11. Responsive breakpoints
16 distinct `max-width` values (320, 360, 480, 580, 640, 767, 768, 980, 991, 992, 1024) and `min-width` 768/992/1025 – overlapping and mixed with Bootstrap's 576/768/992/1200/1400.

## 12. RTL / LTR
`<html>` `lang` previously fixed to `en` (fixed in Phase 01). `dir` is applied per section (`dir="{{ __('web.dir') }}"` on rows) rather than on `<html>`; theme `.rtl …` rules in `style.css` (§35) are therefore mostly inactive; positions use physical `left/right` (e.g. sticky buttons anchored `right:0`, `margin-right:20px`) instead of logical properties. Cart/checkout tables are not mirrored.

## Inconsistencies (summary)
1. Titles: duplicate/incorrect `<title>` tags per page; fixed in Phase 01.
2. Icons: five libraries; two broken on production; fixed for the affected ones.
3. Colour: borders/greys, off-palette blues and yellows.
4. Radius & shadow: no scale.
5. Focus states: removed globally.
6. Text colours forced via inline `!important` on inputs.
7. Arabic font only on part of the elements.
8. Hard-coded physical left/right values.

## Proposed tokens (for approval)
```css
:root {
  /* colour – values already used on the site */
  --sq-primary:#00acee; --sq-primary-hover:#0090c9; /* derived: -15% lightness */
  --sq-ink:#252525;  --sq-text:#666666; --sq-surface-dark:#28292d; --sq-surface-deep:#192837;
  --sq-border:#e1e1e1; --sq-danger:#dc3545; --sq-success:#17803a;
  /* type */
  --sq-font-body:'Arimo',sans-serif; --sq-font-heading:'Oswald',sans-serif; --sq-font-ar:'Cairo',sans-serif;
  --sq-fs-h1:clamp(32px,4vw,45px); --sq-fs-h2:clamp(26px,3vw,36px); --sq-fs-h3:24px; --sq-fs-body:14px;
  /* space (4px base) */
  --sq-space-1:4px; --sq-space-2:8px; --sq-space-3:12px; --sq-space-4:16px; --sq-space-6:24px; --sq-space-8:32px; --sq-space-12:48px;
  /* radius */
  --sq-radius-sm:4px; --sq-radius-md:8px; --sq-radius-lg:12px; --sq-radius-pill:999px;
  /* shadow */
  --sq-shadow-1:0 2px 8px rgba(0,0,0,.08); --sq-shadow-2:0 16px 50px rgba(0,0,0,.08);
  /* breakpoints: 576 / 768 / 992 / 1200 (Bootstrap) */
}
```
Component standards: primary button (primary bg, white text, hover `--sq-primary-hover`, visible 2px focus ring offset 2px); secondary outline; input 44px height, border `--sq-border`, focus ring primary, inline error text with icon; card = radius-md + shadow-1; dropdown opens on hover **and** focus/click; all icons local SVG; logical CSS properties (`margin-inline-end`, `inset-inline`) for RTL.

Recommended rollout: Phase 02 header/nav + buttons/focus, Phase 03 forms (auth/contact/checkout), Phase 04 shop cards/filters, Phase 05 blog/footer/RTL logical properties.
