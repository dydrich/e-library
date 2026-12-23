<?php

/**
 * Lightweight .env loader with zero external dependencies.
 * Loads variables from the project root .env file into $_ENV and getenv()
 * without overwriting variables already provided by the web server / OS.
 */
function load_dotenv($envPath = null) {
	static $loaded = false;
	if ($loaded) {
		return;
	}
	$loaded = true;

	if ($envPath === null) {
		$envPath = dirname(__DIR__) . '/.env';
	}
	if (!is_readable($envPath)) {
		return;
	}

	$lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if ($lines === false) {
		return;
	}

	foreach ($lines as $line) {
		$trimmed = trim($line);
		if ($trimmed === '' || strpos($trimmed, '#') === 0) {
			continue;
		}
		$pos = strpos($trimmed, '=');
		if ($pos === false) {
			continue;
		}
		$name = trim(substr($trimmed, 0, $pos));
		$value = trim(substr($trimmed, $pos + 1));

		if ($name === '') {
			continue;
		}

		$len = strlen($value);
		if ($len >= 2 && (($value[0] === '"' && $value[$len - 1] === '"') || ($value[0] === "'" && $value[$len - 1] === "'"))) {
			$value = substr($value, 1, -1);
		}

		if (getenv($name) === false && !array_key_exists($name, $_ENV)) {
			putenv($name . '=' . $value);
			$_ENV[$name] = $value;
		}
	}
}

function env_value($key, $default = null) {
	load_dotenv();
	if (array_key_exists($key, $_ENV)) {
		return $_ENV[$key];
	}
	$val = getenv($key);
	return $val !== false ? $val : $default;
}
