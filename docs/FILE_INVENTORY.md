# File Inventory

| Path | Role |
| --- | --- |
| `index.php` | Home page with WebGL mosaic sky, pixel headline, glass composer, and featured cuisines showcase |
| `results.php` | Dedicated results page for dish search and intelligent pantry matches with parameter refinement |
| `cuisines.php` | Dedicated World Cuisines directory with per-cuisine stats, diet breakdown, and dish explorer |
| `recipe.php` | Recipe detail page with servings scaling, pantry check, timers, Cooking Mode, share, and similar dishes |
| `login.php` | User sign-in page with CSRF protection |
| `register.php` | User registration page with password hashing and default diet preference |
| `logout.php` | CSRF-protected POST logout handler |
| `profile.php` | Authenticated profile page for name, diet preference, and categorized saved ingredients |
| `history.php` | Authenticated recently viewed recipes page (newest first, remove one / clear all) |
| `favourites.php` | Authenticated saved favourites page |
| `admin.php` | Role-protected Admin CRUD interface for recipes, ingredients, and steps |
| `config/config.php` | Application metadata and database environment overrides |
| `config/db.php` | PDO connection manager (MySQL primary, SQLite fallback) and `jsonResponse()` |
| `database/schema.sql` | Full MySQL schema |
| `database/init.php` | Idempotent table creator, column migrator, seeder, and default admin initializer |
| `database/seed_data.php` | Canonical seeded ingredients (with aliases/staples) and recipes (merged with `catalog_200.json`) |
| `database/catalog_200.json` | 200 normalized multi-cuisine recipes and 72 canonical ingredients |
| `execution/build_recipe_catalog.py` | Deterministic catalog generator script for `database/catalog_200.json` |
| `includes/security.php` | Secure session starter, HTML escaping `e()`, CSRF helpers, flash messages, redirect sanitizer, error logging |
| `includes/auth.php` | Current user loader, `loginUser()`, `logoutUser()`, `requireAuth()`, `requireAdmin()` |
| `includes/recipe_helpers.php` | Ingredient normalization, staple check, recipe hydration, and step/favourite queries |
| `includes/layout.php` | Shared HTML shell, CSRF meta tag, and flash banner renderer |
| `includes/floating_nav.php` | Floating top-right profile dropdown and top-left Back/Home buttons (omitted on Home) |
| `api/auth.php` | JSON auth status and login/register/logout API |
| `api/health.php` | System & database health endpoint |
| `api/recipes.php` | Recipe search, live dish suggestions, filtering, and popular-by-region endpoint |
| `api/cuisines.php` | World cuisines metadata endpoint with dish counts, diet breakdown, and featured top cuisines |
| `api/ingredients.php` | Ingredients catalog and alias-aware autocomplete endpoint |
| `api/generate.php` | Saved-ingredient recipe matcher (excludes staples from missing count; full matches first) |
| `api/analyze.php` | Nutrition & allergen analyzer endpoint (retained) |
| `api/profile.php` | Authenticated profile update API |
| `api/user_ingredients.php` | Authenticated pantry add/remove API with canonical alias deduplication |
| `api/favorites.php` | Authenticated favourites toggle/list/remove API |
| `api/history.php` | Authenticated viewing history list/remove/clear API |
| `api/admin.php` | Admin-protected CRUD API for recipes, ingredients, and recipe steps |
| `assets/favicon.svg` | Geometric pixel-style SVG application icon |
| `assets/css/style.css` | Pure CSS mobile-first stylesheet |
| `assets/js/nav.js` | Floating navigation dropdown, back button, Dark/Light + Ember/Ice theme switcher, CSRF fetch wrapper |
| `assets/js/mosaic-ui.js` | Inline SVG pixel-face headline renderer, card pointer sheen, and typing placeholder |
| `assets/js/home.js` | Home page composer routing, live dish suggestions, chip toggles, and featured cuisines |
| `assets/js/results.js` | Dedicated results page search/ingredients controller with pagination and URL sync |
| `assets/js/cuisines.js` | World Cuisines directory filter and per-cuisine dish explorer controller |
| `assets/js/profile.js` | Profile preferences and ingredient autocomplete/category controller |
| `assets/js/recipe.js` | Servings scaler, step timers, Cooking Mode, favourite toggle, and share controller |
| `assets/js/collections.js` | History and Favourites removal/clear controller |
| `assets/js/admin.js` | Admin CRUD controller for recipes, ingredients, and steps |
| `assets/js/app.js` | Legacy Phase 1-3 SPA controller (retained) |
