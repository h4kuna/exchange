<?php declare(strict_types = 1);

use Tester\Environment;
use Tracy\Debugger;

ini_set('date.timezone', 'Europe/Prague');

require_once __DIR__ . '/../vendor/autoload.php';

define('TEMP_DIR', __DIR__ . '/temp');

if (defined('__PHPSTAN_RUNNING__')) {
	return;
}

Environment::setup();

Debugger::enable(false, TEMP_DIR);
