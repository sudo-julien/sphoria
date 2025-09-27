<?php
declare(strict_types=1);
define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');

require APP_PATH . '/core/bootstrap.php';
require APP_PATH . '/core/db.php';
require APP_PATH . '/core/auth.php';
require APP_PATH . '/core/helpers.php';
require APP_PATH . '/core/router.php';
if (is_file(APP_PATH . '/core/csrf.php')) require APP_PATH . '/core/csrf.php';
require APP_PATH . '/routes/web.php';
dispatch();