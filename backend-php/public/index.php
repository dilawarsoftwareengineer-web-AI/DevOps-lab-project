<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\App;
use App\Http\Request;

/** @var array<string, mixed> $config */
$config = require dirname(__DIR__) . '/config/config.php';

App::fromConfig($config)->handle(Request::fromGlobals())->send();
