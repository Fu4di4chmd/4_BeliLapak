<?php
/**
 * Loader sederhana untuk file .env di root proyek BeliLapak.
 */

if (!function_exists('belilapak_load_env')) {
    function belilapak_load_env($envPath)
    {
        static $loaded = [];
        $real = realpath($envPath);
        if ($real === false || !is_file($real) || isset($loaded[$real])) {
            return;
        }
        $loaded[$real] = true;

        $lines = file($real, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            if ($key === '') {
                continue;
            }

            if (
                (str_starts_with($val, '"') && str_ends_with($val, '"'))
                || (str_starts_with($val, "'") && str_ends_with($val, "'"))
            ) {
                $val = substr($val, 1, -1);
            }

            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
            if (getenv($key) === false) {
                putenv($key . '=' . $val);
            }
        }
    }
}

if (!function_exists('belilapak_env')) {
    function belilapak_env($key, $default = '')
    {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }
        $val = getenv($key);
        return ($val !== false) ? $val : $default;
    }
}

belilapak_load_env(dirname(__DIR__, 2) . '/.env');
