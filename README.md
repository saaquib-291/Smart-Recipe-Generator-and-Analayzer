# Smart Recipe Generator & Analyzer (SRG)

**Smart Recipe Studio** is a WebTech college project built with **HTML5**, **Pure CSS**, **Vanilla JavaScript**, **WebGL**, and **PHP 8 (PDO)**, backed by **MySQL** (XAMPP) with automatic **SQLite** fallback (`database/srg.sqlite`) so it runs even when MySQL is offline.

## Features & Project Phases

- **Phase 1 (Complete):** MySQL/SQLite schema, idempotent database bootstrap & seeding, PHP JSON API endpoints, and Recipe Catalog.
- **Phase 2 (Complete):** Pantry-to-recipe matching engine (`api/generate.php`) with canonical ingredient normalization, alias deduplication, and automatic exclusion of common staples (`salt`, `water`, `oil`, `black pepper`).
- **Phase 3 (Complete):** Recipe & nutrition analyzer (`api/analyze.php`) and expanded multi-cuisine dataset (`210` recipes across `30` culinary regions).
- **Phase 4 (Complete - UI Redesign & Multi-Page Studio):**
  - **Home (`index.php`):** Full-viewport WebGL mosaic sky, rotating pixel-face headline (switches randomly every 1-3 refreshes), borderless liquid-glass composer supporting Dish Search (live autocomplete) and Saved Ingredients matching with dietary/time/difficulty/cuisine/tag/allergen/sort filters, a 6-card template Features & Live Metrics section (live DB counts for total recipes, world cuisines, canonical ingredients, quick <= 30m dishes, veg/vegan recipes, and guided steps), a featured cuisines showcase, and the full-width `SmartRecipe` footer.
  - **Dedicated Results (`results.php`):** Paginated full/partial match results with URL-synced filter refinement and a compact rounded-square `#no-results-modal` popover when zero matches are found.
  - **World Cuisines (`cuisines.php`):** Interactive directory of all 30 cuisines with search, diet quick-chips, parameter filters, and per-cuisine dish inspection.
  - **Split Recipe View (`recipe.php`):** Sticky left dish photograph paired with scrolling right-column content (unboxed floating title/metadata header, boxed taxonomy/nutrition tags, pantry availability check with dynamic servings scaling, step timers, full-screen Cooking Mode, Favourites, Web Share/clipboard copy, and horizontally scrolling Similar Dishes rail).
  - **Profile (`profile.php`):** Unboxed stacked layout with top-pinned `Suggest recipes from my pantry` CTA, horizontal `Name` / `Email` / `Default Diet Preference` rows that auto-save on input/change, horizontal section divider, and `Saved Ingredients` below with alias-aware autocomplete.
  - **History, Favourites & Admin (`history.php`, `favourites.php`, `admin.php`):** Recently viewed log (newest first, single/bulk clear), saved favourites, and role-protected Admin CRUD for recipes, ingredients, and steps.
  - **Navigation, Themes & Animated Pixel Art:** No top navbar; sculpted top-right floating profile menu with Dark/Light mode and Ember/Ice accent switchers, contextual top-left Home/Back buttons on inner pages, toast notifications, theme-matched custom scrollbars, and animated SVG pixel art scenes across empty states (`dog-wag` on empty History, `heart-bowl` on empty Favourites, `pantry-crate` on empty pantry, `pan-sizzle` on empty results, and `empty-plate` on missing recipes).

## Requirements

- **PHP 8.0+** (tested on XAMPP PHP 8.0.30 with `pdo_mysql` and/or `pdo_sqlite` enabled)
- **Optional:** MySQL / MariaDB (via XAMPP Control Panel). If MySQL is unreachable and `SRG_DB_DRIVER=auto`, the app automatically uses `database/srg.sqlite`.
- **Optional:** Python 3 (only needed if regenerating `database/catalog_200.json` via `execution/build_recipe_catalog.py`).

## Commands (Windows / PowerShell & XAMPP)

Run all commands from the repository root directory:

### 1. Start Local Development Server
```powershell
C:\xampp\php\php.exe -S localhost:8000
```
If `php` is already on your system `PATH`:
```powershell
php -S localhost:8000
```
Open `http://localhost:8000` in your browser. Database tables, migrations, seed data (`210` recipes across `30` cuisines), and the default admin account bootstrap automatically on the first HTTP request via `database/init.php`.

### 2. Health & Endpoint Smoke Checks
With the PHP server running on `localhost:8000`:
```powershell
curl.exe http://localhost:8000/api/health.php
```
Or using PowerShell native cmdlets:
```powershell
Invoke-RestMethod http://localhost:8000/api/health.php
```
Expected JSON includes `"status": "ok"`, `"driver": "mysql"` (or `"sqlite"`), and seeded counts (`"recipes": 210`).

### 3. PHP Syntax Lint Check
Lint a single file:
```powershell
C:\xampp\php\php.exe -l index.php
```
Lint every PHP file in the repository:
```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE } }
```

### 4. Database Configuration (Environment Overrides)
By default (`config/config.php`), `SRG_DB_DRIVER` is `auto` (tries MySQL at `127.0.0.1:3306` DB `srg_db`, user `root`, empty password; falls back to `database/srg.sqlite`). Override in your shell before starting PHP:

```powershell
# Force SQLite fallback mode
$env:SRG_DB_DRIVER = "sqlite"
C:\xampp\php\php.exe -S localhost:8000

# Force XAMPP MySQL mode with custom settings
$env:SRG_DB_DRIVER = "mysql"
$env:SRG_DB_HOST = "127.0.0.1"
$env:SRG_DB_PORT = "3306"
$env:SRG_DB_NAME = "srg_db"
$env:SRG_DB_USER = "root"
$env:SRG_DB_PASS = ""
C:\xampp\php\php.exe -S localhost:8000
```

To manually inspect or import the schema into phpMyAdmin / MySQL, import `database/schema.sql`.

### 5. Rebuild Recipe Catalog (Optional)
Regenerate `database/catalog_200.json` deterministically using Python:
```powershell
python execution/build_recipe_catalog.py
```

## Directory Structure

- `index.php` - Home page (WebGL mosaic sky, rotating pixel headline, dual-mode glass composer routing to `results.php`, featured cuisines showcase, full-width footer)
- `results.php` - Search & ingredient match results page with live filters, pagination, and `#no-results-modal`
- `cuisines.php` - World Cuisines explorer across all 30 regions
- `recipe.php` - Sticky split-view recipe page with servings scaling, pantry comparison, step timers, Cooking Mode, and horizontally scrolling Similar Dishes
- `profile.php` - Unboxed account/diet preference settings and categorized pantry ingredients with alias-aware autocomplete
- `login.php`, `register.php`, `logout.php` - Session-based authentication with `password_hash()` and CSRF validation
- `history.php`, `favourites.php` - Recently viewed recipes and saved favourites
- `admin.php` - Role-protected CRUD interface for recipes, ingredients, and steps
- `api/` - JSON endpoints (`admin.php`, `analyze.php`, `auth.php`, `cuisines.php`, `favorites.php`, `generate.php`, `health.php`, `history.php`, `ingredients.php`, `profile.php`, `recipes.php`, `user_ingredients.php`)
- `includes/` - Layout shell (`layout.php`), floating nav (`floating_nav.php`), auth guards (`auth.php`), CSRF & escaping (`security.php`), and recipe helpers (`recipe_helpers.php`)
- `config/` - App metadata and env overrides (`config.php`), PDO connector and `jsonResponse()` (`db.php`)
- `database/` - MySQL schema (`schema.sql`), idempotent initializer/seeder (`init.php`), seed catalog (`seed_data.php`, `catalog_200.json`)
- `assets/css/style.css` - Pure CSS Mosaic Glass styles (Dark/Light + Ember/Ice tokens, custom scrollbars, responsive split layout)
- `assets/js/` - Vanilla JS controllers (`nav.js`, `mosaic-ui.js`, `home.js`, `results.js`, `cuisines.js`, `profile.js`, `recipe.js`, `collections.js`, `admin.js`, legacy `app.js`)
- `execution/` - Deterministic generator script (`build_recipe_catalog.py`)
- `docs/` - Architecture notes and full file inventory (`ARCHITECTURE.md`, `FILE_INVENTORY.md`)

## Default Admin Account

An initial admin user is seeded automatically if no admin exists (configurable via `SRG_ADMIN_EMAIL` and `SRG_ADMIN_PASS` environment variables):

- **Email:** `admin@smartchef.local`
- **Password:** `Admin@12345`
