<?php
/**
 * FindTag Campus – application settings.
 * Edit the values below to match your XAMPP installation.
 */

define('APP_NAME', 'FindTag Campus');
define('APP_TAGLINE', 'Smart Campus Recovery Network');
define('UNIVERSITY_NAME', 'Your University');

// ---- Database (XAMPP defaults: user "root", empty password) ----
// On Railway these come from the MySQL service's variables (MYSQLHOST etc.);
// on XAMPP none are set, so the local defaults on the right are used.
define('DB_HOST', getenv('MYSQLHOST') ?: '127.0.0.1');
define('DB_PORT', getenv('MYSQLPORT') ?: '3306');
define('DB_NAME', getenv('MYSQLDATABASE') ?: 'findtag_campus');
define('DB_USER', getenv('MYSQLUSER') ?: 'root');
define('DB_PASS', getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '');

/*
 * BASE_URL is the address that is printed inside every QR code.
 * Leave it empty to auto-detect from the browser address you are using.
 *
 * To scan QR codes with a real phone on the same Wi-Fi, open the app using
 * your computer's LAN IP (e.g. http://192.168.1.20/findtag-campus/) before
 * viewing the QR code, or set it here explicitly, for example:
 *   define('BASE_URL', 'http://192.168.1.20/findtag-campus');
 */
define('BASE_URL', getenv('BASE_URL') ?: '');

// Maximum size of a finder's photo upload (bytes) – 3 MB.
define('UPLOAD_MAX_BYTES', 3 * 1024 * 1024);

// Show detailed error messages (turn off for a public demo).
// Off on Railway (set APP_DEBUG=1 there only while fixing a problem).
define('APP_DEBUG', getenv('RAILWAY_ENVIRONMENT') ? (bool)getenv('APP_DEBUG') : true);

date_default_timezone_set('Asia/Kuala_Lumpur');
