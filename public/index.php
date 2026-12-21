<?php

declare(strict_types=1);

define('PUBLIC_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));
define('APP_DIR', ROOT_DIR . '/app');

require ROOT_DIR . '/vendor/autoload.php';

App\Kernel::run();
