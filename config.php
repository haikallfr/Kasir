<?php
// Copy this file to config.php and fill in credentials
define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql');
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'Kasir');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: 'root');
define('DATABASE_URL', getenv('DATABASE_URL') ?: '');

// App settings
define('APP_BASE_URL', ''); // e.g., '' for root or '/pos' if deployed in subfolder
