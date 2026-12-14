<?php
/**
 * Application and Database Configuration
 * Smart Recipe Generator & Analyzer (SRG)
 */

declare(strict_types=1);

define('APP_NAME', 'Smart Recipe Studio');
define('APP_TAGLINE', 'Smart Recipe Generator & Analyzer');
define('APP_VERSION', '2.0.0');

/**
 * Database Driver Mode:
 * - 'auto'   : Try MySQL (XAMPP) first, fall back to local SQLite if MySQL is offline.
 * - 'mysql'  : Force MySQL only (recommended for final XAMPP/phpMyAdmin demo).
 * - 'sqlite' : Force local SQLite file (database/srg.sqlite).
 */
define('DB_DRIVER', getenv('SRG_DB_DRIVER') ?: 'auto');

// MySQL (XAMPP default) settings
define('DB_HOST', getenv('SRG_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SRG_DB_PORT') ?: '3306');
define('DB_NAME', getenv('SRG_DB_NAME') ?: 'srg_db');
define('DB_USER', getenv('SRG_DB_USER') ?: 'root');
define('DB_PASS', getenv('SRG_DB_PASS') !== false ? getenv('SRG_DB_PASS') : '');

// SQLite storage path
define('SQLITE_PATH', __DIR__ . '/../database/srg.sqlite');

// Default fallback recipe image URL
define('DEFAULT_RECIPE_IMAGE', 'https://www.themealdb.com/images/media/meals/wvqpwt1468339226.jpg');

