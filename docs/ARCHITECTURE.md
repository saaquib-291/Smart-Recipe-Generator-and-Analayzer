# Architecture & Design Overview

This document summarizes the technical architecture, database abstraction, UI system, and security conventions for **Smart Recipe Studio (SRG)**.

## 1. Runtime & Database Layer

- **Server Stack:** Pure PHP 8.0+ (`declare(strict_types=1)`) without Composer dependencies or build pipelines.
- **Database Manager (`config/db.php`):**
  - `Database::getConnection()` connects to MySQL first using `SRG_DB_*` environment overrides (or XAMPP defaults `127.0.0.1:3306`, DB `srg_db`, user `root`, empty password) when `SRG_DB_DRIVER` is `auto` or `mysql`.
  - When `SRG_DB_DRIVER=auto` and MySQL is unreachable, it transparently falls back to `database/srg.sqlite`.
  - `database/init.php` runs idempotently to ensure tables, columns, seed data (`210` recipes across `30` cuisines), and the default admin user exist on first request.
- **Prepared Statements:** Every SQL query uses PDO prepared statements. User input is never interpolated into SQL.

## 2. Backend Pages & JSON APIs

- **Page Controllers (`*.php`):** Server-rendered HTML shells using shared helpers from `includes/layout.php`, `includes/floating_nav.php`, `includes/auth.php`, and `includes/security.php`.
- **JSON Endpoints (`api/*.php`):** Always require `config/db.php`, catch `Throwable`, and emit responses via `jsonResponse()`. State-changing POST/PUT/PATCH/DELETE calls validate CSRF tokens sent via `X-CSRF-Token` or `_csrf_token`.

## 3. UI & Design System

- **Theme Engine (`assets/css/style.css`, `assets/js/nav.js`):**
  - Supports 4 persisted combinations: `data-theme="dark" | "light"` paired with `data-accent="ember" | "ice"`.
  - Global custom scrollbars read `--scrollbar-track`, `--scrollbar-thumb`, `--scrollbar-thumb-hover`, and `--scrollbar-thumb-active` per active theme and accent (`::-webkit-scrollbar*` plus `@supports not selector(::-webkit-scrollbar)` fallback).
- **Home Mosaic & Typography (`index.php`, `assets/js/mosaic-ui.js`):**
  - WebGL GLSL sky canvas (`mosaic-sky`) and `SmartRecipe` footer render exclusively on `index.php`.
  - Below the 100svh hero, `index.php` renders a 6-card template `.mpt-features-grid` (`#features-section`) displaying live PDO-queried catalog metrics (total recipes, cuisines, canonical ingredients, `<= 30m` quick meals, veg/vegan dishes, and total steps) with pointer radial sheen and 3D tilt (`.mpt-tilt`).
  - Inline SVG pixel-face headings render glyph matrices defined in `GLYPHS` (`mosaic-ui.js`). The Home hero rotates across `$heroHeadlines` randomly every 1-3 refreshes via PHP session state.
- **Navigation & Notifications (`includes/floating_nav.php`, `assets/js/nav.js`):**
  - Floating top-right profile trigger + dropdown (Profile, History, Favourites, Theme/Accent switchers, Logout) and top-left Home/Back buttons on non-Home pages.
  - Reusable toast notifications via `window.SRG.toast()` and a compact rounded-square `#no-results-modal` with `big-x` pixel art.
- **Page-Specific Layouts:**
  - `recipe.php`: Two-column split (`.recipe-split`) with sticky left dish photograph (`.recipe-stage-left`), unboxed floating overview header (`.recipe-floating-header`), right-column Ingredients & Instructions panels, and horizontally scrolling `.similar-rail`.
  - `profile.php`: Stacked unboxed layout with top-pinned `#go-suggest-btn`, horizontal `.profile-kv-row` account/diet fields (auto-saved via `api/profile.php` on input/change), `.profile-divider`, and Saved Ingredients below.
  - **Animated SVG Pixel Art (`assets/js/mosaic-ui.js`, `assets/css/style.css`):** Multi-frame CSS-stepped SVG pixel sprites (`window.MosaicUI.hydratePixelArt()`) rendered across empty and 404 states (`dog-wag`, `heart-bowl`, `pantry-crate`, `pan-sizzle`, `empty-plate`).

## 4. Verification Checklist

Since no automated test framework is configured:
1. Run `C:\xampp\php\php.exe -l <file>` on all modified PHP files.
2. Start the dev server with `C:\xampp\php\php.exe -S localhost:8000` and verify `/api/health.php` returns HTTP `200` and `"status": "ok"`.
3. Confirm rendered pages (`index.php`, `results.php`, `cuisines.php`, `recipe.php`, `login.php`, `register.php`) return HTTP `200` cleanly.
