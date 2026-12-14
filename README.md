# Smart Recipe Generator & Analyzer (SRG)

A WebTech college project built with **HTML5**, **CSS3**, **Vanilla JavaScript**, and **PHP (PDO)** with support for **MySQL** (XAMPP) and automatic **SQLite** fallback.

## Project Phases
- **Phase 1 (Complete):** Project setup, MySQL/SQLite schema & seed data (10 recipes, 28 ingredients), PHP REST endpoints, and responsive Recipe Catalog UI.
- **Phase 2 (Complete):** Smart Pantry-to-Recipe Generator (`api/generate.php`) with ingredient normalization, match percentage scoring, pantry substitute detection, and time/diet/difficulty filters.
- **Phase 3 (Complete):** Interactive Recipe & Nutrition Analyzer (`api/analyze.php`) supporting catalog and custom ingredient-line parsing, serving scaling, calories/macros, allergen detection, and swap suggestions.
- **Phase 4 (Planned):** User authentication, saved favorites, custom recipe CRUD, and shopping list export.

## Structure
- `index.php` — Main application shell (Catalog, Generator, Analyzer)
- `assets/css/style.css` — Minimalist responsive stylesheet
- `assets/js/app.js` — Frontend controller using `fetch()`
- `api/` — PHP JSON endpoints (`health.php`, `recipes.php`, `ingredients.php`, `generate.php`, `analyze.php`)
- `includes/` — Shared recipe hydration and ingredient normalization helpers (`recipe_helpers.php`)
- `config/` — App configuration and PDO connection (`config.php`, `db.php`)
- `database/` — MySQL schema (`schema.sql`), idempotent initializer (`init.php`), and seed data (`seed_data.php`)

## Running Locally (Windows / XAMPP)
```powershell
C:\xampp\php\php.exe -S localhost:8000
```
Open `http://localhost:8000` in your browser. If XAMPP MySQL is running, `srg_db` will be created and seeded automatically; otherwise, the app falls back to `database/srg.sqlite`.
