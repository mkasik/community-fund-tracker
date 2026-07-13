<?php
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'communityfund');
define('DB_USER', getenv('DB_USER') ?: 'your_db_user');
define('DB_PASS', getenv('DB_PASS') ?: 'your_db_password');
define('SITE_URL', '/tools/community-fund-tracker');
define('SITE_NAME', 'Community Fund Tracker');
define('TIMEZONE', 'Asia/Dhaka');

date_default_timezone_set(TIMEZONE);
