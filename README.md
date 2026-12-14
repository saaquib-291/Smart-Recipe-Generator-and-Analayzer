# Smart Recipe Generator & Analyzer (SRG)

A WebTech college project built with **HTML5**, **Pure CSS**, **Vanilla JavaScript**, and **PHP 8 (PDO)** with support for **MySQL** (XAMPP) and automatic **SQLite** fallback.

## Project Phases
- **Phase 1 (Complete):** Project setup, MySQL/SQLite schema & seed data, PHP REST endpoints, and Recipe Catalog.
- **Phase 2 (Complete):** Smart Pantry-to-Recipe Generator (`api/generate.php`) with ingredient normalization, substitute detection, and staple exclusions.
- **Phase 3 (Complete):** Interactive Recipe & Nutrition Analyzer (`api/analyze.php`) supporting catalog and custom ingredient-line parsing.
- **Phase 4 (Complete - Redesign):** Multi-page redesign with floating navigation (no top navbar), authentication & CSRF security, user profile with categorized pantry autocomplete, dual-mode Home (dish search + saved-ingredient matching + regional popularity), interactive Recipe Page (servings scaling, step timers, Cooking Mode, share, similar dishes), History & Favourites, and protected Admin CRUD.

## Structure
- `index.php` - Home page (WebGL mosaic sky, pixel headline, glass composer routing to `results.php`, and featured cuisines showcase)
- `results.php` - Dedicated results page for dish search and intelligent pantry matching with live parameter refinement
- `cuisines.php` - Dedicated World Cuisines directory page with per-cuisine stats, diet breakdown, and dish explorer
- `recipe.php` - Recipe detail page (servings scaler, pantry comparison, step timers, Cooking Mode, favourites, share, similar dishes)
- `login.php`, `register.php`, `logout.php` - Session-based authentication with CSRF protection
- `profile.php` - User name, default diet preference, and categorized pantry ingredients with alias-aware autocomplete
- `history.php`, `favourites.php` - Recently viewed recipes (newest first) and saved favourites
- `admin.php` - Admin-only CRUD for recipes, ingredients, and cooking steps
- `api/` - PHP JSON endpoints (`auth.php`, `health.php`, `recipes.php`, `cuisines.php`, `ingredients.php`, `generate.php`, `analyze.php`, `profile.php`, `user_ingredients.php`, `favorites.php`, `history.php`, `admin.php`)
- `includes/` - Security/CSRF (`security.php`), auth guards (`auth.php`), shared layout & floating nav with Dark/Light + Ember/Ice theme switcher (`layout.php`, `floating_nav.php`), and recipe helpers (`recipe_helpers.php`)
- `database/` - MySQL schema (`schema.sql`), idempotent migrator & seeder (`init.php`), and seed data (`seed_data.php` + `catalog_200.json`, 210 recipes across 30 cuisines)
- `execution/` - Deterministic catalog builder (`build_recipe_catalog.py`)
- `assets/css/style.css` - Pure CSS Mosaic Glass design system supporting Dark/Light modes and Ember/Ice accents
- `assets/js/` - Page controllers (`nav.js`, `mosaic-ui.js`, `home.js`, `cuisines.js`, `profile.js`, `recipe.js`, `collections.js`, `admin.js`)

## Running Locally (Windows / XAMPP)
```powershell
C:\xampp\php\php.exe -S localhost:8000
```
Open `http://localhost:8000` in your browser. If XAMPP MySQL is running, `srg_db` is created/migrated and seeded automatically; otherwise, the app falls back to `database/srg.sqlite`.

## Default Admin Account
An initial admin account is seeded automatically if no admin exists (configurable via `SRG_ADMIN_EMAIL` and `SRG_ADMIN_PASS` environment variables):
- Email: `admin@smartchef.local`
- Password: `Admin@12345`
