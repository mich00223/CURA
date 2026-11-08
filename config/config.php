`<?php
// CURA configuration loader. Reads settings from the .env file in the project root.
define('CURA_ROOT', dirname(__DIR__));

function env(string $key, $default = null)
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = CURA_ROOT . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $vars[trim($k)] = trim(trim($v), "\"'");
            }
        }
    }
    return (array_key_exists($key, $vars) && $vars[$key] !== '') ? $vars[$key] : $default;
}

define('APP_ENV', (string) env('APP_ENV', 'production'));      // local | production
define('BASE_PATH', rtrim((string) env('BASE_PATH', '/cura'), '/'));

// Secret used to protect OTP codes. Generated once and stored in storage/app.key (never web accessible).
function app_key(): string
{
    static $k = null;
    if ($k === null) {
        $f = CURA_ROOT . '/storage/app.key';
        $handle = @fopen($f, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Unable to open storage/app.key. Check that the storage directory is writable.');
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock storage/app.key.');
            }
            try {
                rewind($handle);
                $stored = stream_get_contents($handle);
                if ($stored === false) {
                    throw new RuntimeException('Unable to read storage/app.key.');
                }
                $key = trim($stored);
                if ($key === '') {
                    $key = bin2hex(random_bytes(32));
                    rewind($handle);
                    if (!ftruncate($handle, 0) || fwrite($handle, $key) !== strlen($key) || !fflush($handle)) {
                        throw new RuntimeException('Unable to write storage/app.key.');
                    }
                }
                if (!preg_match('/\A[a-f0-9]{64}\z/i', $key)) {
                    throw new RuntimeException('storage/app.key must contain a 64-character hexadecimal key.');
                }
                $k = $key;
            } finally {
                flock($handle, LOCK_UN);
            }
        } finally {
            fclose($handle);
        }
    }
    return $k;
}
