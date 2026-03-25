<?php
// App
define('APP_NAME',     'Wooble Blog CMS');
define('APP_BASE_URL', 'http://localhost');
define('APP_ENV',      'development');

// Database — uses Docker environment variables
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'woobletestapi');

// JWT
define('JWT_SECRET', 'wooble_super_secret_key_change_in_production');
define('JWT_EXPIRY', 60 * 60 * 24); // 24 hours

// Pagination
define('POSTS_PER_PAGE',   8);
define('ADMIN_POSTS_PAGE', 10);

// Mail
define('MAIL_HOST',       'smtp.gmail.com');
define('MAIL_PORT',       587);
define('MAIL_USERNAME',   'your@gmail.com');
define('MAIL_PASSWORD',   'your_app_password');
define('MAIL_FROM_EMAIL', 'no-reply@wooble.org');
define('MAIL_FROM_NAME',  'Wooble Blog');

// Rate Limiting
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINS', 15);