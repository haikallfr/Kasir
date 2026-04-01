<?php
// Copy this file to config.php and fill in credentials
define('DB_DRIVER', getenv('DB_DRIVER') ?: 'pgsql');
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '5432');
define('DB_NAME', getenv('DB_NAME') ?: 'kasir');
define('DB_USER', getenv('DB_USER') ?: 'postgres');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DATABASE_URL', getenv('DATABASE_URL') ?: '');

// App settings
define('APP_BASE_URL', ''); // e.g., '' for root or '/pos' if deployed in subfolder
