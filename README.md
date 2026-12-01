# Smart Recipe Generator & Analyzer (SRG)

A WebTech college project built with **HTML5**, **CSS3**, **Vanilla JavaScript**, and **PHP (PDO)** with support for **MySQL** (XAMPP) and automatic **SQLite** fallback.

## Project Phases
- **Phase 1 (Complete):** Project setup, MySQL/SQLite schema & seed data (10 recipes, 28 ingredients), PHP REST endpoints, and responsive Recipe Catalog UI.
- **Phase 2 (Planned):** Smart Pantry-to-Recipe Generator (ingredient matching, match %, substitutions).
- **Phase 3 (Planned):** Interactive Recipe & Nutrition Analyzer (calories, macros, allergens, serving scaler).
- **Phase 4 (Planned):** User authentication, saved favorites, custom recipe CRUD, and shopping list export.

## Structure
- `index.php` — Main application shell
- `assets/css/style.css` — Responsive minimalist stylesheet
- `assets/js/app.js` — Frontend controller using `fetch()`
- `api/` — PHP JSON endpoints (`health.php`, `recipes.php`, `ingredients.php`)
- `config/` — App configuration and PDO connection (`config.php`, `db.php`)
- `database/` — MySQL schema (`schema.sql`), idempotent initializer (`init.php`), and seed data (`seed_data.php`)

## Running Locally (Windows / XAMPP)
```powershell
C:\xampp\php\php.exe -S localhost:8000
```
Open `http://localhost:8000` in your browser. If XAMPP MySQL is running, `srg_db` will be created and seeded automatically; otherwise, the app falls back to `database/srg.sqlite`.
